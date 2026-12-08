<?php

declare(strict_types=1);

namespace App\Modules\Identity\DTOs;

use App\Modules\Support\Enums\SalesProfile;

/**
 * The first-shop payload registration hands to ShopProvisioner
 * (S07 4.1): what S08 needs to create the shop, the owner
 * membership and the shop.created event — nothing more.
 */
final class NewShopData
{
    public function __construct(
        public readonly int $userId,
        public readonly string $shopName,
        public readonly SalesProfile $salesProfile,
        public readonly ?int $marginPercent = null,
    ) {}
}
