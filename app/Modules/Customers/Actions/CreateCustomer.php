<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ActorType;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Services\EventRecorder;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Create a customer (S09 4.1/4.2): normalized phone + hash, unique
 * per shop including archived rows (a violation carries the
 * existing row's uid and archived flag for the "bring her back?"
 * UI), tags normalized, search_text rebuilt, the customer.created
 * event with the creation source. The consent tick of the form
 * lands as a consent row (seller source) in the same transaction.
 */
final class CreateCustomer
{
    /** @use InTransaction<Customer> */
    use InTransaction;

    public function __construct(
        private readonly EventRecorder $events,
        private readonly RecordConsent $recordConsent,
    ) {}

    public function __invoke(CustomerData $data, Actor $actor, CreationSource $source): Customer
    {
        $phone = Phone::normalize($data->phone());

        if ($phone === null) {
            throw new BusinessRuleException(ErrorCode::ValidationFailed, field: 'phone');
        }

        try {
            return $this->create($data, $actor, $source, $phone);
        } catch (UniqueConstraintViolationException) {
            // Two concurrent creates of one phone: the unique index
            // decides, the loser answers CUSTOMER_PHONE_EXISTS.
            $existing = Customer::query()->where('phone', $phone)->first();

            throw new BusinessRuleException(
                ErrorCode::CustomerPhoneExists,
                field: 'phone',
                meta: [
                    'customer_uid' => $existing?->uid,
                    'archived' => $existing?->isArchived() ?? false,
                ],
            );
        }
    }

    private function create(CustomerData $data, Actor $actor, CreationSource $source, string $phone): Customer
    {
        return $this->inTransaction(function () use ($data, $actor, $source, $phone): Customer {
            $existing = Customer::query()->where('phone', $phone)->first();

            if ($existing !== null) {
                throw new BusinessRuleException(
                    ErrorCode::CustomerPhoneExists,
                    field: 'phone',
                    meta: [
                        'customer_uid' => $existing->uid,
                        'archived' => $existing->isArchived(),
                    ],
                );
            }

            $customer = new Customer([
                'phone' => $phone,
                'phone_hash' => Phone::hash($phone),
                'created_by_membership_id' => $actor->type === ActorType::Membership
                    ? $actor->id
                    : null,
            ]);

            $this->apply($customer, $data);

            $customer->save();

            $this->events->record(
                EventType::CustomerCreated,
                $customer,
                ['creation_source' => $source->value],
                $actor,
                $customer->shop_id,
            );

            if ($data->has('marketing_consent') && $data->consentGranted()) {
                ($this->recordConsent)($customer, true, ConsentSource::Seller, $actor, null);
            }

            return $customer;
        });
    }

    /**
     * Copy the present fields (normalized), then rebuild the
     * searchable text.
     */
    private function apply(Customer $customer, CustomerData $data): void
    {
        foreach ($data->present() as $field => $value) {
            if (in_array($field, ['phone', 'marketing_consent'], true)) {
                continue; // handled by the callers
            }

            $customer->{$field} = $value;
        }

        if ($data->has('name')) {
            $customer->name = Normalizer::clean($data->get('name')) ?: null;
        }

        $customer->rebuildSearchText();
    }
}
