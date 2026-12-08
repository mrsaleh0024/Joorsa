<?php

declare(strict_types=1);

/*
 | Public shop routes (S08 4.5): the logo of an ACTIVE shop with a
 | logo, cached for a day with an ETag — everything else 404s.
 */

use App\Modules\Tenancy\Http\Controllers\ShopLogoController;
use Illuminate\Support\Facades\Route;

Route::get('/s/{shop:uid}/logo', ShopLogoController::class)
    ->middleware('throttle:static')
    ->name('shop.logo');
