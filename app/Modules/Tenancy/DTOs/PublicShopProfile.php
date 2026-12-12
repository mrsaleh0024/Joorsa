<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\DTOs;

/**
 * The public shop profile (S08 4.12) — everything the public
 * invoice page (S13) and the join page need: name, logo, verified
 * flag, referral code, social links, status.
 */
final class PublicShopProfile
{
    /**
     * @param  array<string, string>  $socialLinks
     */
    public function __construct(
        public readonly string $name,
        public readonly ?string $logoUrl,
        public readonly bool $verified,
        public readonly string $referralCode,
        public readonly array $socialLinks,
        public readonly string $status,
    ) {}
}
