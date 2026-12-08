<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\Product;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The invoice-time suggestions (S10 4.3): GET /app/catalog/suggest.
 * An empty query returns the shop's most-used active products
 * (use_count, then last_used_at) — the shortcut chips — from a
 * 60-second Redis cache keyed by shop. A typed query ranks
 * prefix-matches first, then ILIKE/word-similarity over
 * search_text (name + aliases + category), then use_count, then
 * newest; aliases answer with their parent product. Wildcards in
 * the input are literals.
 */
final class ProductSuggestQuery
{
    public function __construct(private readonly ShopContext $context) {}

    /**
     * @return array<int, array{uid: string, name: string, price: int, unit: string, category: ?string}>
     */
    public function suggest(int $shopId, string $query): array
    {
        $limit = (int) config('joorsa.catalog.suggest_limit');

        $normalized = Normalizer::normalizeText($query);

        if ($normalized === '') {
            return $this->top($shopId, $limit);
        }

        $products = $this->context->bypass(
            'lookup: product suggest',
            fn () => DB::transaction(function () use ($shopId, $normalized, $limit) {
                DB::selectOne(
                    'select set_config(\'pg_trgm.similarity_threshold\', ?, true)',
                    [(string) config('joorsa.catalog.similarity_threshold')],
                );

                $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $normalized);
                $threshold = (string) config('joorsa.catalog.similarity_threshold');

                // Alias hits answer with the parent product.
                $aliasProductIds = DB::table('product_aliases')
                    ->where('shop_id', $shopId)
                    ->where('normalized_name', 'ILIKE', '%'.$like.'%')
                    ->pluck('product_id');

                // word_similarity as the <% operator: the GIN
                // index answers it, the plain function call cannot.
                return Product::query()
                    ->where('shop_id', $shopId)
                    ->where('is_active', true)
                    ->where(function ($q) use ($like, $normalized, $aliasProductIds): void {
                        $q->where('normalized_name', 'ILIKE', $like.'%')
                            ->orWhere('normalized_name', 'ILIKE', '%'.$like.'%')
                            ->orWhereRaw('search_text <% ?', [$normalized])
                            ->orWhereIn('id', $aliasProductIds);
                    })
                    ->orderByRaw(
                        '(normalized_name ILIKE ?) desc, (use_count > 0) desc, use_count desc, last_used_at desc nulls last, id desc',
                        [$like.'%'],
                    )
                    ->limit($limit)
                    ->get(['uid', 'name', 'price', 'unit', 'category']);
            }),
        );

        return $products
            ->map(static fn (Product $product): array => [
                'uid' => $product->uid,
                'name' => $product->name,
                'price' => (int) $product->price,
                'unit' => $product->unit,
                'category' => $product->category,
            ])
            ->all();
    }

    /**
     * The most-used actives — the shortcut chips. Redis, 60s, per
     * shop; invalidated by sales, merges and toggles.
     *
     * @return array<int, array{uid: string, name: string, price: int, unit: string, category: ?string}>
     */
    public function top(int $shopId, ?int $limit = null): array
    {
        $limit ??= (int) config('joorsa.catalog.suggest_limit');

        return Cache::remember(
            'catalog.top.'.$shopId,
            60,
            fn () => $this->context->bypass(
                'lookup: product top',
                fn () => Product::query()
                    ->where('shop_id', $shopId)
                    ->where('is_active', true)
                    ->orderByDesc('use_count')
                    ->orderByRaw('last_used_at desc nulls last')
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get(['uid', 'name', 'price', 'unit', 'category'])
                    ->map(static fn (Product $product): array => [
                        'uid' => $product->uid,
                        'name' => $product->name,
                        'price' => (int) $product->price,
                        'unit' => $product->unit,
                        'category' => $product->category,
                    ])
                    ->all(),
            ),
        );
    }
}
