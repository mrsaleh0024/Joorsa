<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

/**
 * The cross-module reference mover (S10 4.6.4): every module that
 * stores a product_id registers an implementation under the
 * catalog.reference_movers tag. MergeProducts calls every one
 * INSIDE its transaction — a failing mover rolls the whole merge
 * back. Without any registered mover, the merge moves only the
 * catalog's own data.
 */
interface ProductReferenceMover
{
    public function moveReferences(int $shopId, int $fromProductId, int $toProductId): void;
}
