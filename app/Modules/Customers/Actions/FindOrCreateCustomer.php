<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Services\EventRecorder;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * The shared customer entry point of every later module (S09 4.2 —
 * invoices, leads, forms, imports): a customer for a phone —
 * created or found — without ever clobbering what the shop already
 * knows. Only EMPTY fields (name, geo, address, postal code,
 * recipient phone, social ids, source label) are filled; phone,
 * contact_status, tags and note never change. An archived customer
 * is RESTORED (they are active again) with their contact status
 * intact. A consent tick lands as a public-form consent row; no
 * tick never revokes a previous grant.
 */
final class FindOrCreateCustomer
{
    /** @use InTransaction<array{customer: Customer, created: bool, restored: bool}> */
    use InTransaction;

    public function __construct(
        private readonly EventRecorder $events,
        private readonly CreateCustomer $createCustomer,
        private readonly RecordConsent $recordConsent,
    ) {}

    /**
     * @param  array<string, mixed>  $fill  candidate values for empty fields
     * @return array{customer: Customer, created: bool, restored: bool}
     */
    public function __invoke(int $shopId, string $phone, array $fill, Actor $actor, bool $consentGranted = false): array
    {
        $normalized = Phone::normalize($phone);

        if ($normalized === null) {
            throw new \InvalidArgumentException('A canonical mobile number is required.');
        }

        try {
            return $this->inTransaction(function () use ($normalized, $fill, $actor, $consentGranted): array {
                /** @var Customer|null $customer */
                $customer = Customer::query()->where('phone', $normalized)->first();

                if ($customer === null) {
                    $fields = array_intersect_key($fill, array_flip([
                        'name', 'province_id', 'city_id', 'address', 'postal_code',
                        'recipient_phone', 'instagram_id', 'telegram_id', 'bale_id',
                        'eitaa_id', 'source_label',
                    ]));

                    $customer = ($this->createCustomer)(
                        CustomerData::fromArray(['phone' => $normalized, ...$fields]),
                        $actor,
                        CreationSource::PublicForm,
                    );

                    $this->maybeRecordConsent($customer, $consentGranted, $actor);

                    return ['customer' => $customer, 'created' => true, 'restored' => false];
                }

                $restored = false;

                if ($customer->isArchived()) {
                    // The customer is back — unarchive, keep everything else.
                    $customer->archived_at = null;
                    $customer->save();

                    $this->events->record(
                        EventType::CustomerUpdated,
                        $customer,
                        ['changed' => ['archived_at']],
                        $actor,
                        $customer->shop_id,
                    );

                    $restored = true;
                }

                $filled = false;

                // Only the EMPTY fields take the incoming values.
                foreach ([
                    'name', 'province_id', 'city_id', 'address', 'postal_code',
                    'recipient_phone', 'instagram_id', 'telegram_id', 'bale_id',
                    'eitaa_id', 'source_label',
                ] as $field) {
                    if (isset($fill[$field]) && $fill[$field] !== '' && $customer->getAttribute($field) === null) {
                        $customer->{$field} = $fill[$field];
                        $filled = true;
                    }
                }

                if ($filled) {
                    $customer->rebuildSearchText();
                    $customer->save();
                }

                $this->maybeRecordConsent($customer, $consentGranted, $actor);

                return ['customer' => $customer, 'created' => false, 'restored' => $restored];
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent call created the row between our SELECT
            // and INSERT — read it back as "found".
            $customer = Customer::query()->where('phone', $normalized)->firstOrFail();

            return ['customer' => $customer, 'created' => false, 'restored' => false];
        }
    }

    private function maybeRecordConsent(Customer $customer, bool $granted, Actor $actor): void
    {
        if ($granted) {
            ($this->recordConsent)(
                $customer,
                true,
                ConsentSource::PublicForm,
                $actor,
                null,
            );
        }
    }
}
