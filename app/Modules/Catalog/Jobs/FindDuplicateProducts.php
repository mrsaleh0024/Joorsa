<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Jobs;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductMergeSuggestion;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\ShopStatus;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * The weekly duplicate sweep (S10 4.6.1): every active shop's
 * ACTIVE products are compared pairwise by trigram similarity on
 * the normalized names. Pairs with similarity >= 0.6 — at most 20
 * new suggestions per shop — become merge suggestions; the
 * more-used product is the keeper (ties: the older row). A
 * dismissed or existing pair never comes back. Runs Sundays 03:00
 * Tehran time (routes/console.php); the actor of a merge is the
 * member who taps it, not this job.
 */
final class FindDuplicateProducts implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(private readonly ?int $shopId = null) {}

    public function handle(ShopContext $context): void
    {
        $shops = $this->shopId !== null
            ? Shop::query()->whereKey($this->shopId)->get()
            : Shop::query()->where('status', ShopStatus::Active->value)->get();

        foreach ($shops as $shop) {
            $context->bypass(
                'catalog: duplicate sweep',
                fn () => $this->sweepShop($shop->id),
            );
        }
    }

    private function sweepShop(int $shopId): void
    {
        $threshold = (float) config('joorsa.catalog.duplicate_threshold');
        $maxNew = (int) config('joorsa.catalog.duplicate_max_per_shop');

        // An a×b self-join over the % operator is O(n²) — on a
        // five-thousand-product shop it never finishes. Instead:
        // one GIN-indexed partner query PER product (the operator
        // with a constant on one side answers from the index),
        // walking the actives most-used-first so the keeper falls
        // out of the comparison.
        $actives = Product::query()
            ->where('shop_id', $shopId)
            ->where('is_active', true)
            ->orderByDesc('use_count')
            ->orderBy('id')
            ->get(['id', 'normalized_name', 'use_count']);

        $created = 0;

        foreach ($actives as $product) {
            if ($created >= $maxNew) {
                break;
            }

            $partners = DB::table('products')
                ->where('shop_id', $shopId)
                ->where('is_active', true)
                ->where('id', '>', $product->id)
                ->whereRaw('normalized_name % ?', [$product->normalized_name])
                ->whereRaw('similarity(normalized_name, ?) >= ?', [$product->normalized_name, $threshold])
                ->orderByRaw('similarity(normalized_name, ?) desc', [$product->normalized_name])
                ->limit($maxNew - $created)
                ->get(['id', 'normalized_name', 'use_count']);

            foreach ($partners as $partner) {
                // Who keeps: the more-used product; a tie keeps the
                // older row (the smaller id).
                $keepIsProduct = $product->use_count > $partner->use_count
                    || ($product->use_count === $partner->use_count && $product->id < $partner->id);

                $keepId = $keepIsProduct ? $product->id : (int) $partner->id;
                $duplicateId = $keepIsProduct ? (int) $partner->id : $product->id;

                $exists = ProductMergeSuggestion::query()
                    ->where('shop_id', $shopId)
                    ->where(function ($q) use ($keepId, $duplicateId): void {
                        $q->where(fn ($p) => $p->where('product_id', $keepId)->where('duplicate_id', $duplicateId))
                            ->orWhere(fn ($p) => $p->where('product_id', $duplicateId)->where('duplicate_id', $keepId));
                    })
                    ->exists();

                if ($exists) {
                    continue; // dismissed or already suggested — never again
                }

                ProductMergeSuggestion::query()->create([
                    'shop_id' => $shopId,
                    'product_id' => $keepId,
                    'duplicate_id' => $duplicateId,
                    'similarity' => round((float) DB::selectOne(
                        'select similarity(?, ?) as s',
                        [$product->normalized_name, $partner->normalized_name],
                    )->s, 2),
                    'created_at' => now(),
                ]);

                $created++;
            }
        }

        // Products may have merged since; drop suggestions whose
        // sides no longer exist.
        ProductMergeSuggestion::query()
            ->where('shop_id', $shopId)
            ->where(function ($q): void {
                $q->whereDoesntHave('product')->orWhereDoesntHave('duplicate');
            })
            ->delete();
    }
}
