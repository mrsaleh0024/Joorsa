<?php

declare(strict_types=1);

namespace App\Modules\Identity\Drivers;

use App\Modules\Identity\Contracts\ShopProvisioner;
use App\Modules\Identity\DTOs\NewShopData;

/**
 * The pre-S08 no-op provisioner (S07 4.1): registration runs, but
 * no shop is created yet. Production boot refuses it — S07 without
 * S08 is not deployable.
 */
final class NullShopProvisioner implements ShopProvisioner
{
    public function provision(NewShopData $data): void
    {
        // Deliberately nothing.
    }
}
