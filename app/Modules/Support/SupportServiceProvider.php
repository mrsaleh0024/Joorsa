<?php

declare(strict_types=1);

namespace App\Modules\Support;

use App\Modules\Support\Http\Controllers\HealthzController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class SupportServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Support';
    }

    public function register(): void
    {
        // Global helpers of this module (toast() — S03).
        require_once __DIR__.'/helpers.php';
    }

    public function boot(): void
    {
        parent::boot();

        $this->configureRateLimiters();

        // The health endpoint deliberately stays outside the module
        // route groups: it must not start sessions or require CSRF.
        Route::get('/healthz', HealthzController::class)
            ->middleware('throttle:healthz')
            ->name('public.healthz');
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('healthz', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Local fake upload endpoint (S04 section 5).
        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(20)->by($request->ip());
        });
    }
}
