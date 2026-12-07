<?php

declare(strict_types=1);

namespace App\Modules\Support\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class HealthCheck
{
    /**
     * Whether the database and Redis both respond quickly. Failures are
     * reported through the 503 response of the health endpoint, never
     * as technical details to the caller.
     */
    public function isHealthy(): bool
    {
        return $this->databaseResponds() && $this->redisResponds();
    }

    private function databaseResponds(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (\Throwable $exception) {
            Log::warning('health check failed: database unreachable', [
                'reason' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function redisResponds(): bool
    {
        try {
            Redis::connection()->ping();

            return true;
        } catch (\Throwable $exception) {
            Log::warning('health check failed: redis unreachable', [
                'reason' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
