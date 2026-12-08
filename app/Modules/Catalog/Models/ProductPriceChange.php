<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One price-history row (S10 3.3): append-only, no updates, no
 * deletes. old_price NULL marks the initial registration;
 * everything after it is a real change with its source.
 *
 * @property int $id
 * @property int $shop_id
 * @property int $product_id
 * @property int|null $old_price
 * @property int $new_price
 * @property string $source
 * @property int|null $invoice_id
 * @property int|null $changed_by_membership_id
 * @property CarbonInterface $changed_at
 */
final class ProductPriceChange extends Model
{
    use BelongsToShop;

    public const UPDATED_AT = null;

    /** The ledger has no created_at either — changed_at IS the moment. */
    public const CREATED_AT = null;

    protected $fillable = [
        'shop_id', 'product_id', 'old_price', 'new_price', 'source',
        'invoice_id', 'changed_by_membership_id', 'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'product_id' => 'integer',
            'old_price' => 'integer',
            'new_price' => 'integer',
            'invoice_id' => 'integer',
            'changed_by_membership_id' => 'integer',
            'changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new \LogicException('Price history rows are append-only (S10 3.3).');
        });

        self::deleting(static function (): never {
            throw new \LogicException('Price history rows are append-only (S10 3.3).');
        });
    }
}
