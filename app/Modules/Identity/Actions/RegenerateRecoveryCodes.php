<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\RecoveryCodes;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Regenerate the recovery code batch (S07 4.3-5): requires the
 * current password, deletes every previous code (consumed or not)
 * and issues eight fresh ones in one transaction, audits
 * auth.recovery_codes_regenerated and rotates the remember token
 * — regeneration is itself a security event.
 */
final class RegenerateRecoveryCodes
{
    /** @use InTransaction<array<int, string>> */
    use InTransaction;

    public function __construct(
        private readonly RecoveryCodes $recoveryCodes,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return array<int, string>
     */
    public function __invoke(User $user, string $currentPassword): array
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('validation.current_password'),
            ]);
        }

        return $this->inTransaction(function () use ($user): array {
            $user->recoveryCodes()->delete();

            $codes = $this->recoveryCodes->generate();

            $this->recoveryCodes->store($user, $codes);

            $user->setRememberToken(Str::random(60));
            $user->save();

            $this->audit->log(
                AuditAction::AuthRecoveryCodesRegenerated,
                Actor::user($user->id, $user->name),
                null,
                $user,
            );

            return $codes;
        });
    }
}
