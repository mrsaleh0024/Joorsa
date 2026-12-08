<?php

declare(strict_types=1);

namespace App\Modules\Tenancy;

use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;

/**
 * The current shop + membership of this request (S08 4.1). Filled
 * once by the shop.member middleware and bound as a scoped
 * singleton: the Gate, the policies and the view composers all
 * read from here, and the container forgets it between requests.
 */
final class CurrentShopContext
{
    private ?Shop $shop = null;

    private ?Membership $membership = null;

    public function set(Shop $shop, Membership $membership): void
    {
        $this->shop = $shop;
        $this->membership = $membership;
    }

    public function shop(): ?Shop
    {
        return $this->shop;
    }

    public function membership(): ?Membership
    {
        return $this->membership;
    }

    public function requireShop(): Shop
    {
        return $this->shop ?? throw new \RuntimeException('No current shop in this context.');
    }

    public function requireMembership(): Membership
    {
        return $this->membership ?? throw new \RuntimeException('No current membership in this context.');
    }
}
