<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\DTOs\NewShopData;

/**
 * First-shop provisioning (S07 4.1): registration creates the user
 * account and then hands the shop payload to this contract. S08
 * binds the real implementation — Shop + Membership(owner) +
 * shop.created event — inside the same transaction. Until then the
 * Null driver is bound and S07 is not production-deployable, by
 * design.
 */
interface ShopProvisioner
{
    public function provision(NewShopData $data): void;
}
