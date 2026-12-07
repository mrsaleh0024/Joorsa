<?php

declare(strict_types=1);

namespace App\Modules\Support\Tenancy;

/**
 * Queue jobs that act on behalf of one shop (S05 4.1.6): the job
 * carries its shop id and runs inside ShopContext::run through the
 * WithShopContext middleware, so the shop scope behaves exactly as
 * in an HTTP request.
 */
interface ShopScopedJob
{
    public function shopId(): int;
}
