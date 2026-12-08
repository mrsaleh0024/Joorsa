<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use App\Modules\Tenancy\Enums\MembershipRole;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A team invitation (S08 3.3). Status is computed, never stored:
 * pending / expired / accepted / revoked — accepted_at and
 * revoked_at decide, then expires_at. Only the SHA-256 of the
 * 32-byte token lives here.
 *
 * @property int $id
 * @property string $uid
 * @property int $shop_id
 * @property string $invited_name
 * @property string $phone
 * @property MembershipRole $role
 * @property array<int, string> $permissions
 * @property string $token_hash
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $accepted_at
 * @property CarbonInterface|null $revoked_at
 * @property int|null $accepted_user_id
 * @property int|null $created_by_membership_id
 */
final class Invitation extends Model
{
    use BelongsToShop, HasUid;

    protected $fillable = [
        'shop_id', 'invited_name', 'phone', 'role', 'permissions',
        'token_hash', 'expires_at', 'accepted_at', 'revoked_at',
        'accepted_user_id', 'created_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'role' => MembershipRole::class,
            'permissions' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'accepted_user_id' => 'integer',
            'created_by_membership_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null
            && $this->revoked_at === null
            && $this->expires_at->isFuture();
    }

    public function state(): string
    {
        if ($this->accepted_at !== null) {
            return 'accepted';
        }

        if ($this->revoked_at !== null) {
            return 'revoked';
        }

        return $this->expires_at->isFuture() ? 'pending' : 'expired';
    }
}
