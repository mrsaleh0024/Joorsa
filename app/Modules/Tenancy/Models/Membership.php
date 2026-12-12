<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\MembershipStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A user's membership in a shop (S08 3.2): role + explicit
 * permission keys (owner carries none — the Gate grants all).
 * Read through the shop scope; the current-shop middleware binds
 * one of these as CurrentMembership on every request.
 *
 * @property int $id
 * @property string $uid
 * @property int $shop_id
 * @property int $user_id
 * @property MembershipRole $role
 * @property array<int, string> $permissions
 * @property MembershipStatus $status
 * @property CarbonInterface $joined_at
 * @property CarbonInterface|null $last_used_at
 * @property int|null $created_by_membership_id
 */
final class Membership extends Model
{
    use BelongsToShop, HasUid;

    protected $fillable = [
        'shop_id', 'user_id', 'role', 'permissions', 'status',
        'joined_at', 'last_used_at', 'created_by_membership_id',
    ];

    protected function casts(): array
    {
        return [
            'shop_id' => 'integer',
            'user_id' => 'integer',
            'role' => MembershipRole::class,
            'permissions' => 'array',
            'status' => MembershipStatus::class,
            'joined_at' => 'datetime',
            'last_used_at' => 'datetime',
            'created_by_membership_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function isOwner(): bool
    {
        return $this->role === MembershipRole::Owner;
    }

    public function isSuspended(): bool
    {
        return $this->status === MembershipStatus::Suspended;
    }

    public function hasPermission(string $key): bool
    {
        return $this->isOwner() || in_array($key, $this->permissions ?? [], true);
    }
}
