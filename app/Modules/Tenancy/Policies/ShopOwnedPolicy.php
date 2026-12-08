<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\Permission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * The base policy for every shop-owned model (S08 4.12): the
 * permission half rides Gate::before on the current membership,
 * the ownership half compares the model's shop_id with the ambient
 * ShopContext. Extending policies never see a raw shop_id check
 * of their own.
 */
abstract class ShopOwnedPolicy
{
    protected function hasPermission(User $user, Permission $permission): bool
    {
        // Registry keys are answered by Gate::before against the
        // CURRENT membership — the caller must already be inside a
        // shop context.
        return Gate::forUser($user)->allows($permission->value);
    }

    protected function owns(Model $model): bool
    {
        return (int) $model->getAttribute('shop_id') === app(ShopContext::class)->require();
    }
}
