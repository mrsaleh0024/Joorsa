<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\EventRecorder;

/**
 * "Do not contact" on (S09 4.7): contact_status flips with its
 * timestamp and the customer.contact_blocked event — later modules
 * (S17/S27) refuse every follow-up attempt on this signal with
 * CUSTOMER_DO_NOT_CONTACT.
 */
final class BlockContact
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    public function __invoke(Customer $customer, Actor $actor): void
    {
        $this->inTransaction(function () use ($customer, $actor): null {
            if ($customer->isDoNotContact()) {
                return null;
            }

            $customer->contact_status = 'do_not_contact';
            $customer->contact_status_changed_at = now();
            $customer->save();

            $this->events->record(
                EventType::CustomerContactBlocked,
                $customer,
                [],
                $actor,
                $customer->shop_id,
            );

            return null;
        });
    }
}
