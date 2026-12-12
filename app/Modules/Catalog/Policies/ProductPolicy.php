<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Policies;

use App\Modules\Catalog\Models\Product;
use App\Modules\Support\Policies\ShopOwnedPolicy;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Product policy (S10 section 5): catalog.manage + current-shop
 * ownership — another shop's uid answers 404, never 403.
 */
final class ProductPolicy extends ShopOwnedPolicy
{
    public function update(mixed $user, Product $product): Response
    {
        return $this->guard($product);
    }

    public function activate(mixed $user, Product $product): Response
    {
        return $this->guard($product);
    }

    private function guard(Product $product): Response
    {
        if (! $this->owns($product)) {
            return Response::denyAsNotFound(); // another shop's uid: 404
        }

        return Gate::allows('catalog.manage')
            ? Response::allow()
            : Response::deny();
    }
}
