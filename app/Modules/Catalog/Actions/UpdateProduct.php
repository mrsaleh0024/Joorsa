<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Enums\ProductUnit;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAlias;
use App\Modules\Catalog\Models\ProductPriceChange;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ActorType;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Support\Services\OptimisticLock;

/**
 * Update a product (S10 4.5): name/unit/category changes ride
 * along; a MANUAL price change writes a history row and emits
 * product.price_changed — an update that keeps the price writes
 * neither. A name change to an existing identity answers
 * PRODUCT_EXISTS. The search text is rebuilt on every write.
 */
final class UpdateProduct
{
    /** @use InTransaction<Product> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @param  array{name?: string, price?: int, unit?: ProductUnit, category?: ?string}  $data
     */
    public function __invoke(Product $product, array $data, Actor $actor, ?string $clientVersion = null): Product
    {
        OptimisticLock::assertFresh($product, $clientVersion);

        return $this->inTransaction(function () use ($product, $data, $actor): Product {
            if (isset($data['name'])) {
                $normalized = Normalizer::normalizeText((string) $data['name']);

                if ($normalized !== $product->normalized_name) {
                    $taken = Product::query()
                        ->where('normalized_name', $normalized)
                        ->where('id', '!=', $product->id)
                        ->first();

                    if ($taken !== null) {
                        throw new BusinessRuleException(
                            ErrorCode::ProductExists,
                            field: 'name',
                            meta: ['product_uid' => $taken->uid, 'name' => $taken->name],
                        );
                    }

                    $aliasOwner = ProductAlias::query()
                        ->where('normalized_name', $normalized)
                        ->where('product_id', '!=', $product->id)
                        ->first();

                    if ($aliasOwner !== null) {
                        throw new BusinessRuleException(ErrorCode::ProductExists, field: 'name');
                    }

                    $product->name = $data['name'];
                }
            }

            $priceChanged = false;

            if (isset($data['price']) && (int) $data['price'] !== $product->price) {
                $oldPrice = $product->price;
                $product->price = (int) $data['price'];
                $priceChanged = true;

                ProductPriceChange::query()->create([
                    'shop_id' => $product->shop_id,
                    'product_id' => $product->id,
                    'old_price' => $oldPrice,
                    'new_price' => $product->price,
                    'source' => ProductSource::Manual->value,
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
                        'new_price' => $product->price,
                        'source' => ProductSource::Manual->value,
                    ],
                    $actor,
                    $product->shop_id,
                );
            }

            if (isset($data['unit'])) {
                $product->unit = $data['unit']->value;
            }

            if (array_key_exists('category', $data)) {
                $product->category = $data['category'] !== null && $data['category'] !== ''
                    ? $data['category']
                    : null;
            }

            $product->rebuildSearchText();
            $product->save();

            return $product;
        });
    }
}
