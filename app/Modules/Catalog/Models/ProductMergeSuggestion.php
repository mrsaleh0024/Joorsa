<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A merge suggestion (S10 3.4): the weekly job found two active
 * products with similar normalized names. dismissed_at hides it
 * forever — "they are distinct" is a decision, not a state.
 *
 * @property int $id
 * @property int $shop_id
 * @property int $product_id
 * @property int $duplicate_id
 * @property float $similarity
 * @property CarbonInterface|null $dismissed_at
 */
final class ProductMergeSuggestion extends Model
{
    use BelongsToShop;

    public const UPDATED_AT = null;

    protected $fillable = [
        'shop_id', 'product_id', 'duplicate_id', 'similarity',
        'dismissed_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'product_id' => 'integer',
            'duplicate_id' => 'integer',
            'similarity' => 'float',
            'dismissed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The keeper.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * The one to be absorbed.
     *
     * @return BelongsTo<Product, $this>
     */
    public function duplicate(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'duplicate_id');
    }
}
