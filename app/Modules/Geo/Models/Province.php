<?php

declare(strict_types=1);

namespace App\Modules\Geo\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A province of Iran — global reference data (S06 3.1): no shop_id,
 * no uid, shared by every shop. Written only by the geo:import
 * importer; never deleted, only deactivated.
 *
 * @property int $id
 * @property string $name
 * @property string $normalized_name
 * @property string $slug
 * @property string|null $source_code
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
final class Province extends Model
{
    protected $fillable = [
        'name', 'normalized_name', 'slug', 'source_code', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<City, $this>
     */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    /**
     * Only active provinces are selectable (S06 4.3); ordering is
     * always the stored Persian sort_order, never the database
     * collation.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
