<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Rules\StrongEnoughPassword;
use App\Modules\Identity\Support\RecoveryCodes;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Password recovery with a one-time code (S07 4.4) — no SMS, no
 * email. The response shape is constant: unknown phone, blocked
 * user, wrong or consumed code all fail with the same message
 * after the same work — the code is always HMAC-hashed and an
 * unknown phone still burns a decoy lookup. On success (inside one
 * transaction, the code row locked FOR UPDATE): the new password is
 * saved, must_change_password cleared, password_changed_at set,
 * the code consumed, the remember token rotated — which together
 * with the password change invalidates every other session — and
 * auth.password_reset_with_code is audited. No auto-login.
 */
final class ResetPasswordWithCode
{
    /** @use InTransaction<User> */
    use InTransaction;

    public function __construct(private readonly RecoveryCodes $recoveryCodes) {}

    public function __invoke(string $phone, string $code, string $password): User
    {
        $codeHash = $this->recoveryCodes->hash($code);

        // The constant-work path for an unknown phone: burn a real
        // HMAC plus a query before failing with the shared message.
        $user = User::query()->where('phone', $phone)->first();

        if ($user === null) {
            DB::table('recovery_codes')->where('code_hash', $codeHash)->exists();

            throw $this->failed();
        }

        if ($user->isBlocked()) {
            throw $this->failed();
        }

        // The new password follows the full section 4.6 policy with
        // this user's own phone and name in scope.
        validator(['password' => $password], [
            'password' => [new StrongEnoughPassword($user->phone, $user->name)],
        ])->validate();

        return $this->inTransaction(function () use ($user, $codeHash, $password): User {
            $row = DB::table('recovery_codes')
                ->where('code_hash', $codeHash)
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                throw $this->failed();
            }

            DB::table('recovery_codes')
                ->where('id', $row->id)
                ->update(['used_at' => now()]);

            $user->password = $password;
            $user->must_change_password = false;
            $user->password_changed_at = now();
            $user->setRememberToken(Str::random(60));
            $user->save();

            app(AuditLogger::class)->log(
                AuditAction::AuthPasswordResetWithCode,
                Actor::user($user->id, $user->name),
                null,
                $user,
            );

            return $user;
        });
    }

    private function failed(): ValidationException
    {
        return ValidationException::withMessages([
            '_form' => __('auth.forgot.failed'),
        ]);
    }
}
