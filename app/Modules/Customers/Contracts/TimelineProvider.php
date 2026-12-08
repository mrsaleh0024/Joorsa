<?php

declare(strict_types=1);

namespace App\Modules\Customers\Contracts;

use App\Modules\Customers\DTOs\TimelineItem;
use App\Modules\Customers\Models\Customer;

/**
 * The timeline contract (S09 4.9): every module that has something
 * to say about a customer registers a provider under the
 * customers.timeline tag; the detail page merges the items,
 * newest first, capped by the page. Providers must filter to what
 * the CURRENT member may see.
 */
interface TimelineProvider
{
    /**
     * @return iterable<TimelineItem>
     */
    public function items(Customer $customer, int $limit): iterable;
}
