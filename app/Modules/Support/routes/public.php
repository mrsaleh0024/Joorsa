<?php

declare(strict_types=1);

use App\Modules\Support\Http\Controllers\CsrfTokenController;
use App\Modules\Support\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Fresh CSRF token for fetch clients (lib/http.js, S02). Never cached;
// moderate per-IP rate limit since it is called at most once per
// session refresh.
Route::get('/csrf-token', CsrfTokenController::class)
    ->name('csrf-token')
    ->middleware('throttle:30,1');
