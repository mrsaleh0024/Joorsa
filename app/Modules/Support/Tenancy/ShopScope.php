<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy;

use App\Modules\Support\Tenancy\Exceptions\TenantContextMissing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * The global scope behind BelongsToShop (S05 4.1): with a shop
 * context every query is constrained to that shop; inside a bypass
 * the constraint is dropped (and the bypass itself was logged);
 * anything else throws — fail-closed in every environment, so a
 * missing context can never leak another shop's rows.
 *
 * @implements Scope<Model>
 */
final class ShopScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(ShopContext::class);

        if ($context->isBypassed()) {
            return;
        }

        $shopId = $context->id();

        if ($shopId === null) {
            throw new TenantContextMissing;
        }

        $builder->where(
            $model->qualifyColumn('shop_id'),
            '=',
            $shopId,
        );
    }
}
