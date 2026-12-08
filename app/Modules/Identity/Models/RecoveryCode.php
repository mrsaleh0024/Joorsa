<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A one-time recovery code (S07 3.2): only the keyed HMAC is
 * stored; consumption flips used_at. Regeneration deletes the
 * previous batch wholesale, so rows are created and consumed, never
 * edited.
 *
 * @property int $id
 * @property int $user_id
 * @property string $code_hash
 * @property CarbonInterface|null $used_at
 * @property CarbonInterface $created_at
 */
final class RecoveryCode extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'code_hash', 'used_at'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
