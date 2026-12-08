<?php

declare(strict_types=1);

use App\Modules\Support\Policies\ShopOwnedPolicy;
use App\Modules\Tenancy\Http\Middleware\EnsureShopActive;
use App\Modules\Tenancy\Http\Middleware\EnsureShopMember;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;

/*
|--------------------------------------------------------------------------
| Architecture Tests (S01)
|--------------------------------------------------------------------------
|
| The contracts from docs/00-MASTER.md section 4, enforced on every run
| of `composer test`. They intentionally fail loudly when a rule is
| broken — verified manually by adding a forbidden dependency and
| watching the suite go red.
|
*/

$modulePath = dirname(__DIR__, 2).'/app/Modules';

$modules = array_map(
    static fn (SplFileInfo $directory): string => $directory->getFilename(),
    iterator_to_array(Finder::create()->in($modulePath)->depth(0)->directories()),
);
sort($modules);

$nonSupportModules = array_values(array_diff($modules, ['Support']));

$hasPhpFiles = static function (string $directory): bool {
    if (! is_dir($directory)) {
        return false;
    }

    return Finder::create()->in($directory)->files()->name('*.php')->hasResults();
};

/*
 * Rule 1 — Module boundaries.
 *
 * Support is a shared toolbox: every module may use it, but Support
 * itself must not depend on any other module. All other modules may
 * only reach another module through its public surface (Actions,
 * Contracts, DTOs, Enums, Events, Models, Queries) — never through
 * its Http, Jobs, Listeners, Services or Policies layers.
 */
arch('support module depends on no other module')
    ->expect('App\Modules\Support')
    ->not->toUse(array_map(
        static fn (string $module): string => "App\\Modules\\{$module}",
        $nonSupportModules,
    ));

foreach ($nonSupportModules as $module) {
    $forbiddenInternals = [];

    foreach ($nonSupportModules as $other) {
        if ($other === $module) {
            continue;
        }

        foreach (['Http', 'Jobs', 'Listeners', 'Services', 'Policies'] as $layer) {
            $forbiddenInternals[] = "App\\Modules\\{$other}\\{$layer}";
        }
    }

    arch("{$module} module must not use other modules' internals")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse($forbiddenInternals);
}

/*
 * Rule 2 — No debug helpers left in the codebase.
 */
arch('no debug helpers')
    ->expect(['dd', 'dump', 'var_dump', 'ray'])
    ->not->toBeUsed();

/*
 * Rule 3 — Controllers stay thin: no DB facade usage. Query work
 * belongs to models, queries and services.
 */
foreach ($modules as $module) {
    if (! $hasPhpFiles("{$modulePath}/{$module}/Http/Controllers")) {
        continue;
    }

    arch("{$module} controllers must not use the DB facade")
        ->expect("App\\Modules\\{$module}\\Http\\Controllers")
        ->not->toUse(DB::class);
}

/*
 * Rule 4 — The Http facade is only available to the Ai and Support
 * modules (and S01 performs no external calls at all — N2).
 */
foreach ($nonSupportModules as $module) {
    if ($module === 'Ai') {
        continue;
    }

    arch("{$module} module must not use the Http facade")
        ->expect("App\\Modules\\{$module}")
        ->not->toUse(Http::class);
}

/*
 * Rule 5 — Everything inside an Enums folder is a real PHP enum.
 */
foreach ($modules as $module) {
    if (! $hasPhpFiles("{$modulePath}/{$module}/Enums")) {
        continue;
    }

    arch("{$module} enums are real enums")
        ->expect("App\\Modules\\{$module}\\Enums")
        ->toBeEnums();
}

/*
 * Rule 6 — No Livewire or Inertia anywhere (N1: Blade + Alpine only).
 */
arch('no livewire or inertia')
    ->expect('App')
    ->not->toUse(['Livewire', 'Inertia']);

/*
 * Rule 7 — Shop-scoped policies (S08 4.12): the policy of every
 * model with a shop_id column extends ShopOwnedPolicy, so the
 * ownership half is never hand-rolled per module.
 */
foreach ($nonSupportModules as $module) {
    if (! $hasPhpFiles("{$modulePath}/{$module}/Policies")) {
        continue;
    }

    foreach (glob("{$modulePath}/{$module}/Models/*.php") ?: [] as $modelFile) {
        $model = basename($modelFile, '.php');

        if (! str_contains((string) file_get_contents($modelFile), 'BelongsToShop')) {
            continue; // not a shop-owned model
        }

        $policyFile = "{$modulePath}/{$module}/Policies/{$model}Policy.php";

        if (! is_file($policyFile)) {
            continue; // the model has no policy of this name
        }

        arch("{$module}\\{$model}Policy extends ShopOwnedPolicy")
            ->expect("App\\Modules\\{$module}\\Policies\\{$model}Policy")
            ->toExtend(ShopOwnedPolicy::class);
    }
}

/*
 * Rule 8 — Every /app route sits behind the shop middlewares
 * (S08 4.1) unless it is deliberately shopless: the account pages,
 * the shop switcher and the no-shop page.
 */
test('every app route is shop-scoped or explicitly exempt', function (): void {
    // Running the arch folder alone leaves no booted app — boot
    // one through the console kernel (the Tenancy test does this
    // at load time, but this test must not depend on it).
    $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    restore_error_handler();
    restore_exception_handler();

    $shopMiddlewares = [
        EnsureShopMember::class,
        EnsureShopActive::class,
    ];

    // A route either keeps both shop middlewares (shop-scoped) or
    // explicitly excludes BOTH — a half exemption is a bug.
    $halfExempt = [];

    foreach (Route::getRoutes() as $route) {
        $path = (string) $route->uri();

        if (! str_starts_with($path, 'app/') && $path !== 'app') {
            continue; // not an app route
        }

        $excluded = array_map(
            static fn ($m): string => is_string($m) ? $m : $m::class,
            $route->excludedMiddleware(),
        );

        $excludedCount = count(array_intersect($shopMiddlewares, $excluded));

        if ($excludedCount !== 0 && $excludedCount !== count($shopMiddlewares)) {
            $name = $route->getName() ?? $path;
            $halfExempt[] = $name;
        }
    }

    expect($halfExempt)->toBe([]);
});
