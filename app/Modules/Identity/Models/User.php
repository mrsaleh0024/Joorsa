<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use App\Modules\Tenancy\Models\Membership;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A seller account (S07 3.1) — a global identity, not tenant-owned:
 * one person may hold memberships in several shops (S08 owns that
 * relation). The phone is the login key (canonical 09xxxxxxxxx);
 * there is no email. ULID uid is used for admin URLs only.
 *
 * @property int $id
 * @property string $uid
 * @property string $name
 * @property string $phone
 * @property CarbonInterface|null $phone_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property CarbonInterface|null $password_changed_at
 * @property UserStatus $status
 * @property string|null $blocked_reason
 * @property CarbonInterface|null $blocked_at
 * @property string|null $remember_token
 * @property CarbonInterface|null $last_login_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
final class User extends Authenticatable
{
    use HasUid, Notifiable;

    protected $fillable = [
        'name', 'phone', 'phone_verified_at', 'password',
        'must_change_password', 'password_changed_at', 'status',
        'blocked_reason', 'blocked_at', 'last_login_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'blocked_reason',
    ];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
            'status' => UserStatus::class,
            'blocked_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * The memberships across shops (S08) — a person may work in
     * several shops; the shop scope never applies through this
     * relation from the user side.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * @return HasMany<RecoveryCode, $this>
     */
    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(RecoveryCode::class);
    }

    public function isBlocked(): bool
    {
        return $this->status === UserStatus::Blocked;
    }
}
