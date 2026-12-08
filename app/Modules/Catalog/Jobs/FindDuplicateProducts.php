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
 * ACTIVE products are pairwise-compared by trigram similarity on
 * the normalized names (the % operator over the GIN index). Pairs
 * with similarity >= 0.6 — same-category or both-uncategorized
 * pairs preferred — become at most 20 new suggestions per shop;
 * the more-used product is the keeper (ties: the older row).
 * Dismissed or existing pairs never come back. Runs Sundays 03:00
 * Tehran time (ScheduleProvider); the actor of a merge is the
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

        // Candidate pairs from the GIN index — active products
        // only, the more-used (then older) side first so "keeper"
        // falls out of the row order.
        $pairs = DB::select('
            select a.id as keep_id, b.id as duplicate_id,
                   similarity(a.normalized_name, b.normalized_name) as sim,
                   (a.category_key is not distinct from b.category_key) as same_category
            from products a
            join products b
              on a.normalized_name % b.normalized_name
             and a.id < b.id
            where a.shop_id = ?
              and a.is_active and b.is_active
              and similarity(a.normalized_name, b.normalized_name) >= ?
            order by same_category desc, sim desc, a.use_count desc, a.id asc
            limit ?
        ', [$shopId, $threshold, $maxNew * 3]);

        $created = 0;

        foreach ($pairs as $pair) {
            if ($created >= $maxNew) {
                break;
            }

            // Who keeps: the more-used product; a tie keeps the
            // older row. The query orders by (use_count, id) of
            // the lower id — re-check against the actual pair.
            [$keepId, $duplicateId] = $this->keeperOrder((int) $pair->keep_id, (int) $pair->duplicate_id);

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
                'similarity' => round((float) $pair->sim, 2),
                'created_at' => now(),
            ]);

            $created++;
        }

        // Products may have merged since the pair query ran; drop
        // suggestions whose sides no longer exist.
        ProductMergeSuggestion::query()
            ->where('shop_id', $shopId)
            ->whereNull('dismissed_at')
            ->whereDoesntHave('product')
            ->orWhereDoesntHave('duplicate')
            ->delete();
    }

    /**
     * The keeper is the more-used product; a tie keeps the older
     * row (smaller id).
     *
     * @return array{0: int, 1: int} [keepId, duplicateId]
     */
    private function keeperOrder(int $aId, int $bId): array
    {
        $a = Product::query()->findOrFail($aId, ['id', 'use_count']);
        $b = Product::query()->findOrFail($bId, ['id', 'use_count']);

        $aCount = $a->use_count;
        $bCount = $b->use_count;

        if ($aCount > $bCount || ($aCount === $bCount && $aId < $bId)) {
            return [$aId, $bId];
        }

        return [$bId, $aId];
    }
}
