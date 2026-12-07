<?php

declare(strict_types=1);

namespace App\Modules\Support;

use App\Modules\Support\Http\Controllers\HealthzController;
use App\Modules\Support\Http\Controllers\OfflineController;
use App\Modules\Support\Http\Controllers\SpeculationRulesController;
use App\Modules\Support\Money\Money;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Services\DomainEventBus;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

class SupportServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Support';
    }

    public function register(): void
    {
        // Global helpers of this module (toast — S03; helpers — S05).
        require_once __DIR__.'/helpers.php';

        // The ambient shop of the current request/job, forgotten by
        // the container between requests and queue jobs (S05 4.1).
        $this->app->scoped(ShopContext::class);

        // Handler registrations must survive the whole request;
        // EventRecorder and friends resolve through the container.
        $this->app->singleton(DomainEventBus::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->configureRateLimiters();

        $this->registerValidationRules();

        // Model::query()->withoutShopScope('reason', fn ($q) => …) —
        // the shortcut over the explicit ShopContext::bypass; both
        // leave the same tenant.scope_bypassed log line (S05 4.1.3).
        Builder::macro(
            'withoutShopScope',
            fn (string $reason, \Closure $callback): mixed => app(ShopContext::class)
                ->bypass($reason, fn (): mixed => $callback($this)),
        );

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

    private function registerValidationRules(): void
    {
        // Iranian mobile after canonicalization (S05 4.8): accepts
        // every shape Phone::normalize understands, Persian digits
        // included.
        Validator::extend(
            'ir_mobile',
            static fn (string $attribute, mixed $value): bool => Phone::isValid(is_string($value) ? $value : null),
        );

        // Postal code: exactly 10 digits, Persian digits normalized.
        Validator::extend(
            'postal_code',
            static function (string $attribute, mixed $value): bool {
                if (! is_string($value)) {
                    return false;
                }

                return preg_match('/^\d{10}$/', Normalizer::digitsToLatin($value)) === 1;
            },
        );

        // Toman amount: an integer between 0 and Money::MAX — either
        // already normalized to int or a parsable string.
        Validator::extend(
            'money',
            static function (string $attribute, mixed $value): bool {
                if (is_int($value)) {
                    return $value >= 0 && $value <= Money::MAX;
                }

                return is_string($value) && Money::parse($value) !== null;
            },
        );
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
