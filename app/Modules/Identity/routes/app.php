<?php

declare(strict_types=1);

/*
 | Authenticated /app routes (S07 section 5). The module base wraps
 | them in the app group: auth, user.active, password.fresh and
 | AuthenticateSession (cross-device invalidation). The password
 | routes are exempt from password.fresh — a flagged user may
 | change the password and log out, nothing else.
 */

use App\Modules\Identity\Http\Controllers\AccountController;
use App\Modules\Identity\Http\Controllers\PasswordController;
use App\Modules\Identity\Http\Controllers\PlaceholderHomeController;
use App\Modules\Identity\Http\Controllers\RecoveryCodesController;
use App\Modules\Identity\Http\Middleware\EnsurePasswordFresh;
use Illuminate\Support\Facades\Route;

// The temporary S07 home: "your account is ready". S08 swaps the
// handler for the real dashboard and keeps the route name.
Route::get('/', PlaceholderHomeController::class)->name('home');

Route::get('/account', [AccountController::class, 'show'])
    ->name('account.show');

Route::put('/account/profile', [AccountController::class, 'updateProfile'])
    ->name('account.profile.update');

Route::get('/account/password', [PasswordController::class, 'edit'])
    ->withoutMiddleware(EnsurePasswordFresh::class)
    ->name('account.password.edit');

Route::put('/account/password', [PasswordController::class, 'update'])
    ->withoutMiddleware(EnsurePasswordFresh::class)
    ->middleware('throttle:password-reset')
    ->name('account.password.update');

Route::get('/account/recovery-codes', [RecoveryCodesController::class, 'show'])
    ->name('account.recovery.show');

Route::post('/account/recovery-codes', [RecoveryCodesController::class, 'store'])
    ->middleware('throttle:password-reset')
    ->name('account.recovery.store');

Route::get('/account/recovery-codes/new', [RecoveryCodesController::class, 'new'])
    ->name('account.recovery.new');
