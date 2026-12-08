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
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Create a product (S10 4.1): the name's normalized form is the
 * identity — an existing product OR an existing alias answers
 * PRODUCT_EXISTS with the row's uid for the "open it?" flow. The
 * initial price lands as the first history row (old_price NULL),
 * no event beyond product.created (price_changed is only for
 * changes).
 */
final class CreateProduct
{
    /** @use InTransaction<Product> */
    use InTransaction;

    public function __construct(private readonly EventRecorder $events) {}

    /**
     * @param  array{name: string, price: int, unit?: ProductUnit, category?: ?string}  $data
     */
    public function __invoke(
        int $shopId,
        array $data,
        ProductSource $source,
        Actor $actor,
    ): Product {
        $normalized = Normalizer::normalizeText((string) $data['name']);

        try {
            return $this->inTransaction(function () use ($shopId, $data, $source, $actor, $normalized): Product {
                $existing = Product::query()->where('normalized_name', $normalized)->first();

                if ($existing !== null) {
                    throw new BusinessRuleException(
                        ErrorCode::ProductExists,
                        field: 'name',
                        meta: ['product_uid' => $existing->uid, 'name' => $existing->name],
                    );
                }

                $alias = ProductAlias::query()->where('normalized_name', $normalized)->first();

                if ($alias !== null) {
                    // The alias always has its product (FK cascade).
                    $owner = Product::query()->findOrFail($alias->product_id);

                    throw new BusinessRuleException(
                        ErrorCode::ProductExists,
                        field: 'name',
                        meta: ['product_uid' => $owner->uid, 'name' => $owner->name],
                    );
                }

                $product = new Product([
                    'shop_id' => $shopId,
                    'name' => $data['name'],
                    'price' => max(0, $data['price']),
                    'unit' => ($data['unit'] ?? ProductUnit::Piece)->value,
                    'category' => $data['category'] ?? null,
                    'is_active' => true,
                    'source' => $source->value,
                    'created_by_membership_id' => $actor->type === ActorType::Membership
                        ? $actor->id
                        : null,
                ]);

                $product->rebuildSearchText();
                $product->save();

                ProductPriceChange::query()->create([
                    'shop_id' => $shopId,
                    'product_id' => $product->id,
                    'old_price' => null,
                    'new_price' => $product->price,
                    'source' => $source->value,
                    'changed_by_membership_id' => $actor->type === ActorType::Membership
                        ? $actor->id
                        : null,
                    'changed_at' => now(),
                ]);

                $this->events->record(
                    EventType::ProductCreated,
                    $product,
                    ['source' => $source->value],
                    $actor,
                    $shopId,
                );

                return $product;
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent create of the same normalized name: the
            // index decides, the loser answers PRODUCT_EXISTS.
            $existing = Product::query()->where('normalized_name', $normalized)->first();

            $existing = Product::query()->where('normalized_name', $normalized)->first();

            throw new BusinessRuleException(
                ErrorCode::ProductExists,
                field: 'name',
                meta: ['product_uid' => $existing?->uid, 'name' => $existing?->name],
            );
        }
    }
}
