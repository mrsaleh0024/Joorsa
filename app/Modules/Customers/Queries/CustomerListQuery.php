<?php

declare(strict_types=1);

namespace App\Modules\Customers\Queries;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The customer list (S09 4.5): the single-choice status chip plus
 * the additive tag and geo filters, newest first
 * (created_at DESC, id DESC) with cursor (keyset) pagination —
 * no row repeats or gaps when a new customer lands between two
 * pages. The total counter of the current filter rides along.
 */
final class CustomerListQuery
{
    public function __construct(private readonly ShopContext $context) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{customers: CursorPaginator<int|string, Customer>, total: int, nextCursor: ?string}
     */
    public function list(int $shopId, array $filters = [], ?string $cursor = null): array
    {
        [$customers, $total, $nextCursor] = $this->context->bypass(
            'lookup: customer list',
            fn () => DB::transaction(function () use ($shopId, $filters, $cursor) {
                $base = $this->filtered($shopId, $filters);

                $page = $base
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->cursorPaginate(
                        (int) config('joorsa.customers.page_size'),
                        ['*'],
                        'cursor',
                        $cursor,
                    );

                $total = (clone $this->filtered($shopId, $filters))->toBase()->count();

                return [$page, $total, $page->nextCursor()?->encode()];
            }),
        );

        return ['customers' => $customers, 'total' => $total, 'nextCursor' => $nextCursor];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Customer>
     */
    private function filtered(int $shopId, array $filters): Builder
    {
        // The rows print the city name; strict mode forbids lazy
        // loading, so it rides along.
        $query = Customer::query()
            ->with('city:id,name')
            ->where('shop_id', $shopId);

        $status = (string) ($filters['status'] ?? 'all');

        $query->when(
            $status === 'archived',
            fn ($q) => $q->whereNotNull('archived_at'),
            fn ($q) => $q->notArchived(),
        );

        match ($status) {
            'dnc' => $query->where('contact_status', 'do_not_contact'),
            'consent' => $query->where('marketing_consent', true),
            'suspect' => $query->whereNotNull('phone_suspect_at'),
            default => null,
        };

        if (! empty($filters['tags'])) {
            $tags = array_values((array) $filters['tags']);
            $placeholders = implode(',', array_fill(0, count($tags), '?'));

            $query->whereRaw("jsonb_exists_any(tags, array[{$placeholders}])", $tags);
        }

        if (! empty($filters['province_id'])) {
            $query->where('province_id', (int) $filters['province_id']);
        }

        if (! empty($filters['city_id'])) {
            $query->where('city_id', (int) $filters['city_id']);
        }

        return $query;
    }
}
