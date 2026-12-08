<?php

declare(strict_types=1);

namespace App\Modules\Customers\Timeline;

use App\Modules\Customers\Contracts\TimelineProvider;
use App\Modules\Customers\DTOs\TimelineItem;
use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Tenancy\ShopContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The S09 timeline slice (4.9): the customer's own domain events —
 * created (with the via source), edited, do-not-contact on and
 * off, archived/restored, consent changes. Titles come from the
 * lang file; the payload never contains PII so nothing has to be
 * scrubbed here. Later sections (S15/S27/S28) register more
 * providers through the customers.timeline tag.
 */
final class CustomerEventTimeline implements TimelineProvider
{
    private const ICONS = [
        'customer.created.v1' => 'plus',
        'customer.updated.v1' => 'pencil-line',
        'customer.contact_blocked.v1' => 'ban',
        'customer.contact_allowed.v1' => 'check',
    ];

    public function __construct(private readonly ShopContext $context) {}

    public function items(Customer $customer, int $limit): iterable
    {
        // Read through the ledger table directly: the timeline is
        // a cross-section view, not a tenant-scoped model query.
        $rows = $this->context->bypass(
            'lookup: customer timeline',
            static fn (): array => DB::table('domain_events')
                ->where('shop_id', $customer->shop_id)
                ->where('subject_type', 'customer')
                ->where('subject_id', $customer->id)
                ->whereIn('type', [
                    'customer.created.v1',
                    'customer.updated.v1',
                    'customer.contact_blocked.v1',
                    'customer.contact_allowed.v1',
                ])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit($limit)
                ->get(['type', 'payload', 'occurred_at'])
                ->all(),
        );

        $items = [];

        foreach ($rows as $row) {
            $payload = json_decode((string) $row->payload, true) ?: [];

            $items[] = new TimelineItem(
                at: Carbon::parse($row->occurred_at),
                icon: self::ICONS[$row->type] ?? 'circle',
                title: $this->title($row->type, (array) $payload),
                href: null,
            );
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function title(string $type, array $payload): string
    {
        return match ($type) {
            'customer.created.v1' => __('customers.timeline.created', [
                'via' => __('customers.via.'.((string) ($payload['creation_source'] ?? 'seller'))),
            ]),
            'customer.updated.v1' => $this->updatedTitle((array) ($payload['changed'] ?? [])),
            'customer.contact_blocked.v1' => __('customers.timeline.contact_blocked'),
            'customer.contact_allowed.v1' => __('customers.timeline.contact_allowed'),
            default => '',
        };
    }

    /**
     * @param  array<int, string>  $changed
     */
    private function updatedTitle(array $changed): string
    {
        if ($changed === ['archived_at']) {
            return __('customers.timeline.archived');
        }

        if ($changed === ['marketing_consent']) {
            return __('customers.timeline.consent_changed');
        }

        return __('customers.timeline.updated');
    }
}
