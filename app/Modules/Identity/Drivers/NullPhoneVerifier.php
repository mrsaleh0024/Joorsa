<?php

declare(strict_types=1);

namespace App\Modules\Identity\Drivers;

use App\Modules\Identity\Contracts\PhoneVerifier;
use App\Modules\Identity\DTOs\VerificationResult;
use App\Modules\Identity\Enums\VerificationPurpose;

/**
 * The v1 no-op driver (S07 4.8): verification is disabled, flows
 * never require a challenge. Registering it in production while
 * PHONE_VERIFICATION_ENABLED=true fails IdentityServiceProvider
 * boot on purpose — a misconfigured environment must not silently
 * skip verification that was promised.
 */
final class NullPhoneVerifier implements PhoneVerifier
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function start(VerificationPurpose $purpose, string $phone): VerificationResult
    {
        return VerificationResult::notRequired();
    }

    public function confirm(string $challengeId, string $code): bool
    {
        return false;
    }
}
