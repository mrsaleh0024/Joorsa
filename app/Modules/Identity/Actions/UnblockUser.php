<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use LogicException;

/**
 * Unblock a seller account (S07 4.8): status back to active, the
 * block fields cleared, the reason audited (admins must also say
 * why they lift a block).
 */
final class UnblockUser
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $user, string $reason, Actor $actor): void
    {
        if (trim($reason) === '') {
            throw new LogicException('Unblocking a user requires a reason.');
        }

        $this->inTransaction(function () use ($user, $reason, $actor): null {
            $user->status = UserStatus::Active;
            $user->blocked_reason = null;
            $user->blocked_at = null;
            $user->save();

            $this->audit->log(
                AuditAction::AdminUserUnblocked,
                $actor,
                null,
                $user,
                $reason,
            );

            return null;
        });
    }
}
