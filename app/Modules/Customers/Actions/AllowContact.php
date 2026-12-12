<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\EventRecorder;

/**
 * Back to "allowed" (S09 4.7): the UI asks for confirmation —
 * contacting a customer who asked to be left alone is how
 * complaints start — and the customer.contact_allowed event lands.
 */
final class AllowContact
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(Customer $customer, Actor $actor): void
    {
        $this->inTransaction(function () use ($customer, $actor): null {
            if (! $customer->isDoNotContact()) {
                return null;
            }

            $customer->contact_status = 'allowed';
            $customer->contact_status_changed_at = now();
            $customer->save();

            $this->events->record(
                EventType::CustomerContactAllowed,
                $customer,
                [],
                $actor,
                $customer->shop_id,
            );

            return null;
        });
    }
}
