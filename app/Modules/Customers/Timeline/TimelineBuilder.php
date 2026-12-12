<?php

declare(strict_types=1);

namespace App\Modules\Customers\Timeline;

use App\Modules\Customers\Contracts\TimelineProvider;
use App\Modules\Customers\DTOs\TimelineItem;
use App\Modules\Customers\Models\Customer;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;

/**
 * The timeline assembly (S09 4.9): every provider registered under
 * the customers.timeline tag contributes its items — filtered to
 * what the CURRENT member may see — and the merged, newest-first,
 * capped list feeds the detail page. S15/S27/S28 only add tagged
 * providers.
 */
final class TimelineBuilder
{
    public function __construct(private readonly Container $container) {}

    /**
     * @return Collection<int, TimelineItem>
     */
    public function build(Customer $customer, int $limit): Collection
    {
        $items = new Collection;

        foreach ($this->providers() as $provider) {
            $items = $items->merge(
                iterator_to_array($provider->items($customer, $limit), false),
            );
        }

        // Microsecond precision — several events can share a
        // second.
        return $items
            ->sortByDesc(fn (TimelineItem $item): float => (float) $item->at->format('U.u'))
            ->values()
            ->take($limit);
    }

    /**
     * @return array<int, TimelineProvider>
     */
    private function providers(): array
    {
        $providers = [];

        foreach ($this->container->tagged('customers.timeline') as $provider) {
            $providers[] = $provider instanceof TimelineProvider ? $provider : null;
        }

        return array_values(array_filter($providers));
    }
}
