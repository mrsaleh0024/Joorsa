<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use App\Modules\Tenancy\Models\Membership;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A catalog product (S10 3.1). The price is always the last sold
 * price — never a list price — and stays editable on every
 * invoice. normalized_name is the identity: Yeh/Keh, ZWNJ and
 * digits canonicalized, unique per shop. The reserved phase-2
 * columns (unit_cost, sku, attributes) exist in the schema but no
 * v1 code reads or writes them.
 *
 * @property int $id
 * @property string $uid
 * @property int $shop_id
 * @property string $name
 * @property string $normalized_name
 * @property int $price
 * @property string $unit
 * @property string|null $category
 * @property string|null $category_key
 * @property bool $is_active
 * @property string $source
 * @property int $use_count
 * @property CarbonInterface|null $last_used_at
 * @property string $search_text
 * @property int|null $created_by_membership_id
 */
final class Product extends Model
{
    use BelongsToShop, HasUid;

    protected $fillable = [
        'shop_id', 'name', 'normalized_name', 'price', 'unit', 'category',
        'category_key', 'is_active', 'source', 'use_count', 'last_used_at',
        'search_text', 'created_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'price' => 'integer',
            'is_active' => 'boolean',
            'use_count' => 'integer',
            'last_used_at' => 'datetime',
            'created_by_membership_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Identity and search are derived from the name — the
        // canonical pipeline lives in one place.
        self::saving(static function (self $product): void {
            $product->normalized_name = Normalizer::normalizeText($product->name);
            $product->category_key = $product->category !== null && $product->category !== ''
                ? Normalizer::normalizeText($product->category)
                : null;
        });
    }

    /**
     * Rebuild search_text (S10 4.1): the name, the category and
     * every alias — so a merged-away name still finds the product
     * it became.
     */
    public function rebuildSearchText(): void
    {
        $aliasNames = ProductAlias::query()
            ->where('product_id', $this->id)
            ->pluck('name')
            ->all();

        $this->search_text = Normalizer::searchText(
            $this->name,
            ...array_merge($aliasNames, [$this->category]),
        );
    }

    /**
     * @return HasMany<ProductAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(ProductAlias::class);
    }

    /**
     * @return HasMany<ProductPriceChange, $this>
     */
    public function priceChanges(): HasMany
    {
        return $this->hasMany(ProductPriceChange::class);
    }

    /**
     * @return BelongsTo<Membership, $this>
     */
    public function createdByMembership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'created_by_membership_id');
    }
}
