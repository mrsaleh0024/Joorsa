<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Contracts\ProductReferenceMover;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAlias;
use App\Modules\Catalog\Models\ProductMergeSuggestion;
use App\Modules\Catalog\Models\ProductPriceChange;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Merge duplicates (S10 4.6.3): absorb into keep, in one
 * transaction with both rows locked in id order (no deadlock).
 * use_count sums, last_used_at takes the maximum, the price
 * history moves over, the absorbed name (and its aliases) become
 * aliases of the keeper — so future invoices with the old name
 * resolve to it — the related suggestions die, search_text
 * rebuilds, the absorbed row disappears. keep's own price and
 * category stay untouched. Every registered ProductReferenceMover
 * runs in the same transaction; one failure rolls it all back.
 */
final class MergeProducts
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly Container $container) {}

    public function __invoke(Product $keep, Product $absorb, Actor $actor): void
    {
        $this->inTransaction(function () use ($keep, $absorb): null {
            if ($keep->id === $absorb->id) {
                return null; // nothing to merge into itself
            }

            // Lock in a stable order — two opposite merges can
            // never deadlock — then reload BOTH rows: the caller's
            // models may be stale (a sale recorded between the
            // lookup and the merge would otherwise be lost).
            [$first, $second] = $keep->id < $absorb->id ? [$keep, $absorb] : [$absorb, $keep];

            Product::query()->whereKey([$first->id, $second->id])->lockForUpdate()->get();

            $keep = Product::query()->findOrFail($keep->id);
            $absorb = Product::query()->findOrFail($absorb->id);

            // Cross-module references first — a failing mover
            // aborts before anything of ours changes.
            foreach ($this->container->tagged('catalog.reference_movers') as $mover) {
                if ($mover instanceof ProductReferenceMover) {
                    $mover->moveReferences($keep->shop_id, $absorb->id, $keep->id);
                }
            }

            // use_count sums; last_used takes the max.
            $keep->use_count += $absorb->use_count;
            $keep->last_used_at = $keep->last_used_at !== null && $absorb->last_used_at !== null
                ? max($keep->last_used_at, $absorb->last_used_at)
                : ($keep->last_used_at ?? $absorb->last_used_at);

            // The absorbed name becomes an alias of the keeper.
            ProductAlias::query()->create([
                'shop_id' => $keep->shop_id,
                'product_id' => $keep->id,
                'name' => $absorb->name,
                'normalized_name' => $absorb->normalized_name,
                'created_at' => now(),
            ]);

            // The absorbed aliases move over (the unique index
            // keeps the shop safe; same-name rows simply skip).
            foreach ($absorb->aliases()->get() as $alias) {
                ProductAlias::firstOrCreate(
                    [
                        'shop_id' => $keep->shop_id,
                        'normalized_name' => $alias->normalized_name,
                    ],
                    [
                        'product_id' => $keep->id,
                        'name' => $alias->name,
                        'created_at' => now(),
                    ],
                );
            }

            // The price history moves over.
            ProductPriceChange::query()
                ->where('product_id', $absorb->id)
                ->update(['product_id' => $keep->id]);

            // The suggestions involving either side die.
            ProductMergeSuggestion::query()
                ->where(function ($query) use ($keep, $absorb): void {
                    $query->where('product_id', $absorb->id)
                        ->orWhere('duplicate_id', $absorb->id)
                        ->orWhere('product_id', $keep->id)
                        ->orWhere('duplicate_id', $keep->id);
                })
                ->delete();

            $keep->rebuildSearchText();
            $keep->save();

            $absorb->delete();

            // The keeper grew — the popular cache is stale now.
            DB::afterCommit(fn () => Cache::forget('catalog.top.'.$keep->shop_id));

            // No product.created / price_changed events: nothing
            // was created and the price did not change. The merge
            // itself is not a domain event in v1.

            return null;
        });
    }
}
