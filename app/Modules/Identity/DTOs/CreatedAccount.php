<?php

declare(strict_types=1);

namespace App\Modules\Identity\DTOs;

use App\Modules\Identity\Models\User;

/**
 * The output of CreateUserAccount (S07 4.8): the persisted user and
 * the raw (not yet shown) recovery codes. The raw codes exist only
 * here and in the one encrypted session flash — never in logs or
 * the database.
 */
final class CreatedAccount
{
    /**
     * @param  array<int, string>  $recoveryCodes
     */
    public function __construct(
        public readonly User $user,
        public readonly array $recoveryCodes,
    ) {}
}
