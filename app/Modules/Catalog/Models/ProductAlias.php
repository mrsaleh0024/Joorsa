<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A merged-away product name (S10 3.2): invoices written with
 * this name resolve to the surviving product. Append-only by
 * convention — nothing rewrites history here.
 *
 * @property int $id
 * @property int $shop_id
 * @property int $product_id
 * @property string $name
 * @property string $normalized_name
 */
final class ProductAlias extends Model
{
    use BelongsToShop;

    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id', 'product_id', 'name', 'normalized_name', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'product_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
