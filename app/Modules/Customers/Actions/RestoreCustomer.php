<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\EventRecorder;

/**
 * Bring an archived customer back (S09 4.6) — from the detail
 * page, the archived filter or the undo toast. Only the event;
 * archive itself is the only audited step of the pair.
 */
final class RestoreCustomer
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(Customer $customer, Actor $actor): void
    {
        $this->inTransaction(function () use ($customer, $actor): null {
            if (! $customer->isArchived()) {
                return null;
            }

            $customer->archived_at = null;
            $customer->save();

            $this->events->record(
                EventType::CustomerUpdated,
                $customer,
                ['changed' => ['archived_at']],
                $actor,
                $customer->shop_id,
            );

            return null;
        });
    }
}
