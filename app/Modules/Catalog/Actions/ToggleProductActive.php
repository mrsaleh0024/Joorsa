<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Support\Actions\InTransaction;
use Illuminate\Support\Facades\Cache;

/**
 * Activate / deactivate a product (S10 4.5): a deactivated
 * product leaves the invoice suggestions but stays on the list
 * (under the "inactive" chip) and on every past invoice. Deletion
 * does not exist — merging is the only way a product disappears.
 */
final class ToggleProductActive
{
    /** @use InTransaction<Product> */
    use InTransaction;

    public function __invoke(Product $product, bool $active): Product
    {
        return $this->inTransaction(function () use ($product, $active): Product {
            if ($product->is_active !== $active) {
                $product->is_active = $active;
                $product->save();

                Cache::forget('catalog.top.'.$product->shop_id);
            }

            return $product;
        });
    }
}
