<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Run-once guard for sensitive operations without a uniqueness
 * constraint (S05 4.5.8): the second call within the TTL returns
 * false without running the callback.
 */
final class Once
{
    public static function run(string $key, int $ttlSeconds, Closure $callback): mixed
    {
        if (! Cache::add('once:'.$key, now()->toIso8601String(), now()->addSeconds($ttlSeconds))) {
            return false;
        }

        return $callback();
    }
}
