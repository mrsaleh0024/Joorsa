<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\DTOs\VerificationResult;
use App\Modules\Identity\Enums\VerificationPurpose;

/**
 * Phone verification driver (S07 4.8). v1 ships the Null driver —
 * isEnabled() false, start() never requires a challenge — so
 * registration and the future password-reset/phone-change flows
 * already pass through this seam. When SMS arrives, a real driver
 * binds here and nothing else changes.
 */
interface PhoneVerifier
{
    public function isEnabled(): bool;

    public function start(VerificationPurpose $purpose, string $phone): VerificationResult;

    public function confirm(string $challengeId, string $code): bool;
}
