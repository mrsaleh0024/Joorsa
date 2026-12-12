<?php

declare(strict_types=1);

namespace App\Modules\Customers\Queries;

use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The tag suggestions of the form (S09 4.5/10): the 20 most used
 * tags of the shop over its non-archived customers, cached in
 * Redis for five minutes per shop.
 *
 * @return array<int, array{tag: string, count: int}>
 */
final class PopularTagsQuery
{
    private const CACHE_TTL = 300;

    public function __construct(private readonly ShopContext $context) {}

    /**
     * @return array<int, array{tag: string, count: int}>
     */
    public function top(int $shopId): array
    {
        return Cache::remember(
            "customers.tags.{$shopId}",
            self::CACHE_TTL,
            fn () => $this->context->bypass(
                'lookup: popular tags',
                fn () => DB::query()
                    ->fromSub(
                        DB::table('customers')
                            ->where('shop_id', $shopId)
                            ->whereNull('archived_at')
                            ->selectRaw('jsonb_array_elements_text(tags) as tag'),
                        'expanded',
                    )
                    ->selectRaw('tag, count(*) as total')
                    ->groupBy('tag')
                    ->orderByDesc('total')
                    ->limit(20)
                    ->get()
                    ->map(fn ($row) => ['tag' => (string) $row->tag, 'count' => (int) $row->total])
                    ->all(),
            ),
        );
    }

    public function flush(int $shopId): void
    {
        Cache::forget("customers.tags.{$shopId}");
    }
}
