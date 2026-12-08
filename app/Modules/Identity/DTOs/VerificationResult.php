<?php

declare(strict_types=1);

namespace App\Modules\Identity\DTOs;

/**
 * The outcome of PhoneVerifier::start (S07 4.8): required=false
 * means the flow continues without a challenge (the Null driver in
 * v1); required=true would carry the challengeId to confirm.
 */
final class VerificationResult
{
    public function __construct(
        public readonly bool $required,
        public readonly ?string $challengeId = null,
    ) {}

    public static function notRequired(): self
    {
        return new self(required: false);
    }

    public static function challenge(string $challengeId): self
    {
        return new self(required: true, challengeId: $challengeId);
    }
}
