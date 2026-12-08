<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Queries;

use App\Modules\Catalog\Models\Product;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The catalog list (S10 4.4): the same matching as the suggest
 * endpoint but without the 8-row ceiling — offset pagination at 40
 * rows with a "more" button. The single-choice category chips
 * (all / a category / uncategorized / inactive) compose with the
 * search. Default order: last_used_at DESC NULLS LAST, id DESC.
 * The total carries the active filter.
 */
final class ProductListQuery
{
    public function __construct(private readonly ShopContext $context) {}

    /**
     * @param  array<string, mixed>  $filters  search, category (''|null=all, '__none'=no category, '__inactive'=inactive, else a category name), page
     * @return array{products: LengthAwarePaginator<int, Product>, total: int, categories: array<int, array{name: string, count: int}>}
     */
    public function list(int $shopId, array $filters = []): array
    {
        return $this->context->bypass(
            'lookup: product list',
            fn () => DB::transaction(function () use ($shopId, $filters) {
                $search = Normalizer::normalizeText((string) ($filters['search'] ?? ''));

                $base = Product::query()->where('shop_id', $shopId);

                $this->applyArms($base, $shopId, $search);
                $this->applyCategory($base, (string) ($filters['category'] ?? ''));

                $page = $base
                    ->orderByRaw('last_used_at desc nulls last, id desc')
                    ->paginate((int) config('joorsa.catalog.page_size'));

                $total = (clone $this->filtered($shopId, $filters))->toBase()->count();

                return [
                    'products' => $page,
                    'total' => $total,
                    'categories' => $this->categories($shopId),
                ];
            }),
        );
    }

    /**
     * The category chips: the top 8 categories of the shop with
     * their product counts.
     *
     * @return array<int, array{name: string, count: int}>
     */
    public function categories(int $shopId): array
    {
        return $this->context->bypass(
            'lookup: product categories',
            static fn (): array => DB::table('products')
                ->where('shop_id', $shopId)
                ->whereNotNull('category_key')
                ->selectRaw('category, count(*) as total')
                ->groupBy('category', 'category_key')
                ->orderByDesc('total')
                ->limit(8)
                ->get()
                ->map(static fn ($row): array => ['name' => (string) $row->category, 'count' => (int) $row->total])
                ->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    private function filtered(int $shopId, array $filters): Builder
    {
        $search = Normalizer::normalizeText((string) ($filters['search'] ?? ''));

        $query = Product::query()->where('shop_id', $shopId);

        $this->applyArms($query, $shopId, $search);
        $this->applyCategory($query, (string) ($filters['category'] ?? ''));

        return $query;
    }

    /**
     * The text arm: prefix, substring, word-similarity, aliases.
     */
    /**
     * @param  Builder<Product>  $query
     */
    private function applyArms(Builder $query, int $shopId, string $search): void
    {
        if ($search === '') {
            return;
        }

        $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $threshold = (string) config('joorsa.catalog.similarity_threshold');

        $aliasProductIds = DB::table('product_aliases')
            ->where('shop_id', $shopId)
            ->where('normalized_name', 'ILIKE', '%'.$like.'%')
            ->pluck('product_id');

        $query->where(function ($q) use ($like, $search, $threshold, $aliasProductIds): void {
            $q->where('normalized_name', 'ILIKE', '%'.$like.'%')
                ->orWhereRaw('word_similarity(?, search_text) >= '.$threshold, [$search])
                ->orWhereIn('id', $aliasProductIds);
        });
    }

    /**
     * The single-choice category chip.
     */
    /**
     * @param  Builder<Product>  $query
     */
    private function applyCategory(Builder $query, string $category): void
    {
        match ($category) {
            '' => null, // "all"
            '__none' => $query->whereNull('category_key'),
            '__inactive' => $query->where('is_active', false),
            default => $query->where('category_key', Normalizer::normalizeText($category)),
        };
    }
}
