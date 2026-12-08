<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Support\Str;
use LogicException;

/**
 * Issue a temporary password (S07 4.8) for support: a random
 * 12-character password from the unambiguous alphabet, returned
 * once to the admin and never stored raw. must_change_password
 * goes true, the remember token rotates and the password change
 * itself invalidates the other sessions (AuthenticateSession); the
 * reason is mandatory and audited.
 */
final class IssueTemporaryPassword
{
    /** @use InTransaction<string> */
    use InTransaction;

    /** Letters and digits without 0/O/1/I/l look-alikes. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $user, Actor $admin, string $reason): string
    {
        if (trim($reason) === '') {
            throw new LogicException('Issuing a temporary password requires a reason.');
        }

        return $this->inTransaction(function () use ($user, $admin, $reason): string {
            $password = $this->randomPassword();

            $user->password = $password;
            $user->must_change_password = true;
            $user->setRememberToken(Str::random(60));
            $user->save();

            $this->audit->log(
                AuditAction::AdminTempPasswordIssued,
                $admin,
                null,
                $user,
                $reason,
            );

            return $password;
        });
    }

    private function randomPassword(): string
    {
        $length = (int) config('joorsa.auth.temp_password_length');

        $characters = [];

        for ($index = 0; $index < $length; $index++) {
            $characters[] = self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return implode('', $characters);
    }
}
