<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Shop policy (S08 4.12): the model-ability form of shop.settings
 * — the ability name 'settings' is NOT a registry key, so
 * Gate::before falls through to here and even an owner passes the
 * current-shop check. The target must be the current shop of an
 * active request.
 */
final class ShopPolicy
{
    public function __construct(private readonly CurrentShopContext $current) {}

    public function settings(User $user, Shop $shop): Response
    {
        $current = $this->current->shop();

        if ($current === null || $current->id !== $shop->id) {
            return Response::denyAsNotFound(); // another shop's uid: 404
        }

        if (! Gate::allows(Permission::ShopSettings->value)) {
            return Response::deny();
        }

        return Response::allow();
    }
}
