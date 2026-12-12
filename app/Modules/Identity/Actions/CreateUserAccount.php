<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Contracts\PhoneVerifier;
use App\Modules\Identity\DTOs\CreatedAccount;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\VerificationPurpose;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\RecoveryCodes;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\Persian\Normalizer;

/**
 * Create a user account with its first batch of recovery codes
 * (S07 4.8). The caller has validated the input; this action only
 * persists: user active with phone_verified_at null, eight codes,
 * and the register leg of the PhoneVerifier (a no-op with the Null
 * driver). Registration (S07) and the /join/{token} invitation
 * accept (S08) both build on it. Everything runs in one
 * transaction, so a failure leaves no half-created user.
 */
final class CreateUserAccount
{
    /** @use InTransaction<CreatedAccount> */
    use InTransaction;

    public function __construct(
        private readonly RecoveryCodes $recoveryCodes,
        private readonly PhoneVerifier $phoneVerifier,
    ) {}

    public function __invoke(string $name, string $phone, string $password): CreatedAccount
    {
        return $this->inTransaction(function () use ($name, $phone, $password): CreatedAccount {
            $user = User::query()->create([
                'name' => Normalizer::clean($name),
                'phone' => $phone,
                'password' => $password,
                'status' => UserStatus::Active->value,
            ]);

            $codes = $this->recoveryCodes->generate();

            $this->recoveryCodes->store($user, $codes);

            $this->phoneVerifier->start(VerificationPurpose::Register, $user->phone);

            return new CreatedAccount($user, $codes);
        });
    }
}
