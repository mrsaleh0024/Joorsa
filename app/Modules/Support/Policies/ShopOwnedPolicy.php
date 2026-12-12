<?php

declare(strict_types=1);

namespace App\Modules\Support\Policies;

use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * The base policy for every shop-owned model (S08 4.12): the
 * permission half rides Gate::before on the CURRENT membership —
 * the caller must already be inside a shop context — and the
 * ownership half compares the model's shop_id with the ambient
 * ShopContext. Extending policies never see a raw shop_id check
 * of their own. Lives in Support on purpose: every module may
 * extend it, so it may not depend on any module.
 */
abstract class ShopOwnedPolicy
{
    /**
     * The registry-key half: answered by Gate::before against the
     * current membership.
     */
    protected function allows(string $ability): bool
    {
        return Gate::allows($ability);
    }

    /**
     * The ownership half: the row belongs to the current shop.
     */
    protected function owns(Model $model): bool
    {
        return (int) $model->getAttribute('shop_id') === app(ShopContext::class)->require();
    }
}
