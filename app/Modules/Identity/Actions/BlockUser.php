<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Support\Str;
use LogicException;

/**
 * Block a seller account (S07 4.8) — an admin action with a
 * mandatory reason. The status flips, the reason lands in
 * blocked_reason/blocked_at, and the remember token rotates so
 * remember-me cookies die immediately; on the next /app request the
 * user.active middleware logs the blocked user out and shows
 * auth.blocked.
 */
final class BlockUser
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $user, string $reason, Actor $actor): void
    {
        if (trim($reason) === '') {
            throw new LogicException('Blocking a user requires a reason.');
        }

        $this->inTransaction(function () use ($user, $reason, $actor): null {
            $user->status = UserStatus::Blocked;
            $user->blocked_reason = $reason;
            $user->blocked_at = now();
            $user->setRememberToken(Str::random(60));
            $user->save();

            $this->audit->log(
                AuditAction::AdminUserBlocked,
                $actor,
                null,
                $user,
                $reason,
            );

            return null;
        });
    }
}
