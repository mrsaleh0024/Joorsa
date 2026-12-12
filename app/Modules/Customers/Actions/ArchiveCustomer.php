<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Support\Services\EventRecorder;

/**
 * Archive (S09 4.6) — the module's "delete": archived_at is set,
 * the row leaves every default list/search/segment (through the
 * notArchived scope the later modules must use), the phone stays
 * reserved, open opportunities close themselves through the
 * customer.updated event. Audited as customers.deleted with
 * meta.mode='archive'; the UI offers undo through RestoreCustomer.
 */
final class ArchiveCustomer
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(
        private readonly EventRecorder $events,
        private readonly AuditLogger $audit,
    ) {}

    public function __invoke(Customer $customer, Actor $actor): void
    {
        $this->inTransaction(function () use ($customer, $actor): null {
            if ($customer->isArchived()) {
                return null;
            }

            $customer->archived_at = now();
            $customer->save();

            $this->events->record(
                EventType::CustomerUpdated,
                $customer,
                ['changed' => ['archived_at']],
                $actor,
                $customer->shop_id,
            );

            $this->audit->log(
                AuditAction::CustomersDeleted,
                $actor,
                $customer->shop_id,
                $customer,
                null,
                ['mode' => 'archive'],
            );

            return null;
        });
    }
}
