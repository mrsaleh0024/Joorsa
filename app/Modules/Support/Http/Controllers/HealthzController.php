<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use App\Modules\Support\Services\HealthCheck;
use Illuminate\Http\JsonResponse;

class HealthzController
{
    public function __invoke(HealthCheck $health): JsonResponse
    {
        if (! $health->isHealthy()) {
            // Fail closed, without leaking any technical detail.
            return response()->json(['status' => 'error'], 503);
        }

        return response()->json(['status' => 'ok']);
    }
}
