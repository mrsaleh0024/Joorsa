<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Support\Services\OptimisticLock;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Update a customer (S09 4.1/4.3): only the fields the caller sent
 * change; an explicit null clears. A phone change requires the
 * caller to be allowed to see phones (the FormRequest drops the
 * field otherwise) — it re-hashes, clears phone_suspect_at and
 * phone_verified_at, and keeps the shop-wide uniqueness. The
 * customer.updated event carries the changed FIELD NAMES only.
 */
final class UpdateCustomer
{
    /** @use InTransaction<Customer> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(Customer $customer, CustomerData $data, Actor $actor, ?string $clientVersion = null): Customer
    {
        OptimisticLock::assertFresh($customer, $clientVersion);

        try {
            return $this->inTransaction(function () use ($customer, $data, $actor): Customer {
                $changed = [];

                $newPhone = $data->has('phone') ? Phone::normalize($data->get('phone')) : null;

                if ($newPhone !== null && $newPhone !== $customer->phone) {
                    $taken = Customer::query()
                        ->where('phone', $newPhone)
                        ->where('id', '!=', $customer->id)
                        ->exists();

                    if ($taken) {
                        throw new BusinessRuleException(ErrorCode::CustomerPhoneExists, field: 'phone');
                    }

                    $customer->phone = $newPhone;
                    $customer->phone_hash = Phone::hash($newPhone);
                    $customer->phone_suspect_at = null; // a wrong-number mark dies with the old phone
                    $customer->phone_verified_at = null;
                    $changed[] = 'phone';
                }

                foreach ($data->present() as $field => $value) {
                    if (in_array($field, ['phone', 'marketing_consent'], true)) {
                        continue; // phone above, consent has its own action
                    }

                    if ($customer->getAttribute($field) !== $value) {
                        $customer->{$field} = $value;
                        $changed[] = $field;
                    }
                }

                if ($data->has('name')) {
                    $clean = Normalizer::clean((string) $data->get('name')) ?: null;

                    if ($customer->name !== $clean) {
                        $customer->name = $clean;
                        $changed[] = 'name';
                    }
                }

                if ($changed === []) {
                    return $customer;
                }

                $customer->rebuildSearchText();
                $customer->save();

                $this->events->record(
                    EventType::CustomerUpdated,
                    $customer,
                    ['changed' => array_values(array_unique($changed))],
                    $actor,
                    $customer->shop_id,
                );

                return $customer;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException(ErrorCode::CustomerPhoneExists, field: 'phone');
        }
    }
}
