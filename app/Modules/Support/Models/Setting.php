<?php

declare(strict_types=1);

namespace App\Modules\Support\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * A platform setting row (S05 3.4/4.4): written only through the
 * Settings service — encrypted values arrive already encrypted.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property bool $is_encrypted
 * @property string|null $updated_by
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
final class Setting extends Model
{
    protected $fillable = ['key', 'value', 'is_encrypted', 'updated_by'];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }
}
