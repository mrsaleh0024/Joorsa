<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPriceChange;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ActorType;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\EventRecorder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The catalog's sales learning (S10 4.2): called ONLY when an
 * invoice is sent/shared (S12) — never on a draft. For every
 * product on the invoice: use_count +1 (an atomic UPDATE),
 * last_used_at, and when the price differs (and is > 0) the
 * product price becomes it, a source=invoice history row lands
 * and product.price_changed fires. Each product counts once per
 * invoice — its LAST line wins the price. Not idempotent; the
 * caller owns the single call, inside the invoice's transaction.
 */
final class RecordProductSales
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @param  array<int, array{productId: int, unitPrice: int}>  $lines
     */
    public function __invoke(array $lines, ?int $invoiceId, Actor $actor): void
    {
        $this->inTransaction(function () use ($lines, $invoiceId, $actor): null {
            // The last line of each product wins.
            $byProduct = [];

            foreach ($lines as $line) {
                $byProduct[(int) $line['productId']] = (int) $line['unitPrice'];
            }

            $products = Product::query()->whereKey(array_keys($byProduct))->get()->keyBy('id');

            foreach ($byProduct as $productId => $unitPrice) {
                $product = $products->get($productId);

                if ($product === null) {
                    continue;
                }

                if ($unitPrice > 0 && $unitPrice !== $product->price) {
                    $oldPrice = $product->price;

                    $product->price = $unitPrice;
                    $product->save();

                    ProductPriceChange::query()->create([
                        'shop_id' => $product->shop_id,
                        'product_id' => $productId,
                        'old_price' => $oldPrice,
                        'new_price' => $unitPrice,
                        'source' => 'invoice',
                        'invoice_id' => $invoiceId,
                        'changed_by_membership_id' => $actor->type === ActorType::Membership
                            ? $actor->id
                            : null,
                        'changed_at' => now(),
                    ]);

                    $this->events->record(
                        EventType::ProductPriceChanged,
                        $product,
                        [
                            'old_price' => $oldPrice,
                            'new_price' => $unitPrice,
                            'source' => 'invoice',
                        ],
                        $actor,
                        $product->shop_id,
                    );
                }

                // Atomic: two invoices landing together never lose
                // a count, and no later save overwrites it.
                Product::query()
                    ->whereKey($productId)
                    ->update([
                        'use_count' => DB::raw('use_count + 1'),
                        'last_used_at' => now(),
                    ]);
            }

            // The popular suggestions cache died with this sale —
            // once per shop, not per product.
            if ($products->isNotEmpty()) {
                Cache::forget('catalog.top.'.$products->first()->shop_id);
            }

            return null;
        });
    }
}
