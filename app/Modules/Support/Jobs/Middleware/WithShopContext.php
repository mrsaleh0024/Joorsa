<?php

declare(strict_types=1);

namespace App\Modules\Support\Jobs\Middleware;

use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Support\Tenancy\ShopScopedJob;
use Closure;

/**
 * Queue middleware that wraps ShopScopedJob executions inside
 * ShopContext::run (S05 4.1.6) — the job's queries then flow
 * through the regular shop scope.
 */
final class WithShopContext
{
    public function handle(mixed $job, Closure $next): mixed
    {
        if ($job instanceof ShopScopedJob) {
            return app(ShopContext::class)->run($job->shopId(), fn (): mixed => $next($job));
        }

        return $next($job);
    }
}
