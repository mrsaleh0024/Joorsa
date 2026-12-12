<?php

declare(strict_types=1);

namespace App\Modules\Geo\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A city of Iran — global reference data (S06 3.2). `county` only
 * distinguishes duplicated names inside one province. Written only
 * by the geo:import importer; never deleted, only deactivated
 * (customer addresses and invoice snapshots reference old rows).
 *
 * @property int $id
 * @property int $province_id
 * @property string $name
 * @property string $normalized_name
 * @property string $slug
 * @property string|null $county
 * @property string|null $source_code
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
final class City extends Model
{
    protected $fillable = [
        'province_id', 'name', 'normalized_name', 'slug', 'county', 'source_code', 'sort_order', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'province_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Province, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /**
     * Active cities of a province in stored Persian order (S06 4.3).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
