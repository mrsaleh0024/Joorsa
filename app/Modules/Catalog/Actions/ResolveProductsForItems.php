<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Models\Product;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\ShopContext;

/**
 * The learning half of the catalog (S10 4.2): every saved invoice
 * line resolves to a product — found by normalized name, by
 * merged-away alias, or CREATED with the line's price as the
 * initial price. A zero-price line (a gift, a sample) only ever
 * binds to an existing product and never creates or reprices
 * one. Same-name lines within one call resolve once. A dormant
 * product that comes back is reactivated. Not idempotent; the
 * caller (S11, on invoice save) owns the single call, inside its
 * transaction.
 */
final class ResolveProductsForItems
{
    public function __construct(private readonly CreateProduct $createProduct) {}

    /**
     * A single input line: whatever name the seller typed and the
     * unit price the invoice carries.
     *
     * @return array{name: string, unitPrice: int}
     */
    public static function item(string $name, int $unitPrice): array
    {
        return ['name' => $name, 'unitPrice' => $unitPrice];
    }

    /**
     * @param  array<int, array{name: string, unitPrice: int}>  $items
     * @return array<int, array{item: array{name: string, unitPrice: int}, product: ?Product, created: bool}>
     */
    public function __invoke(array $items, ProductSource $source, Actor $actor): array
    {
        $resolved = [];

        /** @var array<string, array{item: array{name: string, unitPrice: int}, product: ?Product, created: bool}> $byName */
        $byName = [];

        foreach ($items as $item) {
            $normalized = Normalizer::normalizeText((string) $item['name']);

            // An empty name after normalization is ignored (null
            // product; the invoice keeps its free-text line).
            if ($normalized === '') {
                $resolved[] = ['item' => $item, 'product' => null, 'created' => false];

                continue;
            }

            // Same name within one call resolves ONCE — the first
            // (or a previously created) product answers for all.
            if (isset($byName[$normalized])) {
                $resolved[] = $byName[$normalized];

                continue;
            }

            $product = Product::query()->where('normalized_name', $normalized)->first()
                ?? Product::query()
                    ->whereHas(
                        'aliases',
                        fn ($query) => $query->where('normalized_name', $normalized),
                    )
                    ->first();

            $created = false;

            if ($product === null && $item['unitPrice'] > 0) {
                $product = ($this->createProduct)(
                    app(ShopContext::class)->require(),
                    ['name' => $item['name'], 'price' => $item['unitPrice']],
                    $source,
                    $actor,
                );

                $created = true;
            }

            if ($product !== null && ! $product->is_active) {
                // A dormant product is back.
                $product->is_active = true;
                $product->save();
            }

            $entry = ['item' => $item, 'product' => $product, 'created' => $created];
            $byName[$normalized] = $entry;
            $resolved[] = $entry;
        }

        return $resolved;
    }
}
