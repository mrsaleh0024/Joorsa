<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Models\Consent;
use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ActorType;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\EventRecorder;

/**
 * The consent ledger write (S09 4.8): append one row, sync
 * customers.marketing_consent in the SAME transaction. A value
 * equal to the last row writes nothing; a real change emits
 * customer.updated with changed=['marketing_consent']. Consent
 * never limits transactions — it only feeds the follow-up queue
 * (S27).
 */
final class RecordConsent
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(
        Customer $customer,
        bool $granted,
        ConsentSource $source,
        Actor $actor,
        ?int $invoiceId = null,
    ): void {
        $this->inTransaction(function () use ($customer, $granted, $source, $actor, $invoiceId): null {
            $last = Consent::query()
                ->where('customer_id', $customer->id)
                ->where('kind', 'marketing')
                ->orderByDesc('recorded_at')
                ->first();

            // The same answer as the last row: the ledger stays
            // append-only, not append-noisy.
            if ($last !== null && $last->granted === $granted) {
                return null;
            }

            Consent::query()->create([
                'shop_id' => $customer->shop_id,
                'customer_id' => $customer->id,
                'kind' => 'marketing',
                'granted' => $granted,
                'source' => $source->value,
                'invoice_id' => $invoiceId,
                'recorded_by_membership_id' => $actor->type === ActorType::Membership
                    ? $actor->id
                    : null,
                'recorded_at' => now(),
            ]);

            $customer->marketing_consent = $granted;
            $customer->save();

            if ($customer->wasChanged('marketing_consent')) {
                $this->events->record(
                    EventType::CustomerUpdated,
                    $customer,
                    ['changed' => ['marketing_consent']],
                    $actor,
                    $customer->shop_id,
                );
            }

            return null;
        });
    }
}
