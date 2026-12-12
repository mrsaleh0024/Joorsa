<?php

declare(strict_types=1);

namespace App\Modules\Geo;

use App\Modules\Geo\Http\Controllers\GeoController;
use App\Modules\Support\ModuleServiceProvider as BaseServiceProvider;
use Illuminate\Support\Facades\Route;

class ModuleServiceProvider extends BaseServiceProvider
{
    protected function moduleName(): string
    {
        return 'Geo';
    }

    public function boot(): void
    {
        parent::boot();

        // The geo endpoints stay outside the web group on purpose
        // (S06 4.4/5): no session, no CSRF, no cookie ever — just
        // public cached JSON behind the static rate limiter, like
        // healthz and the offline page.
        Route::get('/geo/provinces', [GeoController::class, 'provinces'])
            ->middleware('throttle:static')
            ->name('geo.provinces');

        Route::get('/geo/cities', [GeoController::class, 'cities'])
            ->middleware('throttle:static')
            ->name('geo.cities');
    }
}
