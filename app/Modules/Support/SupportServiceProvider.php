<?php

declare(strict_types=1);

namespace App\Modules\Support;

use App\Modules\Support\Http\Controllers\HealthzController;
use App\Modules\Support\Http\Controllers\OfflineController;
use App\Modules\Support\Http\Controllers\SpeculationRulesController;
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

        if (app()->isLocal()) {
            // Local-only placeholder for the auth.logout navigation
            // contract (S04); S07 replaces it with the real logout.
            Route::post('/_ui/fake/logout', fn () => redirect()->route('app.today'))
                ->name('auth.logout');
        }

        // Offline page (S04 4.6): outside the session groups and
        // publicly cached — S20 precaches it.
        Route::get('/offline', OfflineController::class)->name('public.offline');

        // Speculation Rules (S04 4.7): external, CSP-safe, prefetch
        // only; nothing for Save-Data clients.
        Route::get('/speculation-rules.json', SpeculationRulesController::class)
            ->middleware('throttle:speculation')
            ->name('public.speculation');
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

        // Speculation-rules file (S04 section 5): public data, mild
        // limiting is enough.
        RateLimiter::for('speculation', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });
    }
}
