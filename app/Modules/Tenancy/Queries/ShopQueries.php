<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Queries;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\DTOs\PublicShopProfile;
use App\Modules\Tenancy\Enums\ShopStatus;
use App\Modules\Tenancy\Models\Shop;

/**
 * The public read side of shops (S08 4.12): publicProfile for the
 * invoice page (S13) and the join header. Deliberately unscoped —
 * the public logo and join routes address shops by uid without any
 * session — and therefore wrapped in a logged bypass.
 */
final class ShopQueries
{
    public function __construct(private readonly ShopContext $context) {}

    public function publicProfile(int $shopId): PublicShopProfile
    {
        $shop = $this->context->bypass(
            'lookup: public shop profile',
            fn () => Shop::query()->findOrFail($shopId),
        );

        return new PublicShopProfile(
            name: $shop->name,
            logoUrl: $shop->logoUrl(),
            verified: $shop->verified_at !== null,
            referralCode: $shop->referral_code,
            socialLinks: $shop->socialLinks(),
            status: $shop->status->value,
        );
    }

    /**
     * For the public /join header: only an active, non-archived
     * shop is invitable.
     */
    public function forInvitation(int $shopId): ?Shop
    {
        return $this->context->bypass(
            'lookup: invitation shop',
            fn () => Shop::query()
                ->where('id', $shopId)
                ->whereIn('status', [ShopStatus::Active->value, ShopStatus::Blocked->value])
                ->first(),
        );
    }
}
