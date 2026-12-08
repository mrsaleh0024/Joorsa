<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\Persian\Normalizer;

/**
 * Rename a category (S10 4.4): every product of the "from"
 * category moves to "to" in one transaction, category_key
 * rebuilds — a "to" that already exists simply merges the two
 * categories into one.
 */
final class RenameCategory
{
    /** @use InTransaction<int> */
    use InTransaction;

    public function __invoke(int $shopId, string $from, string $to): int
    {
        return $this->inTransaction(function () use ($shopId, $from, $to): int {
            $fromKey = Normalizer::normalizeText($from);
            $toKey = Normalizer::normalizeText($to);

            if ($fromKey === '' || $toKey === '' || $fromKey === $toKey) {
                return 0;
            }

            $products = Product::query()
                ->where('shop_id', $shopId)
                ->where('category_key', $fromKey)
                ->get();

            foreach ($products as $product) {
                $product->category = $to; // the saving hook rebuilds category_key
                $product->rebuildSearchText();
                $product->save();
            }

            return $products->count();
        });
    }
}
