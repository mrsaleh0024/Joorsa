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
use App\Modules\Identity\Http\Controllers\RecoveryCodesController;
use App\Modules\Identity\Http\Middleware\EnsurePasswordFresh;
use App\Modules\Tenancy\Http\Middleware\EnsureShopActive;
use App\Modules\Tenancy\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

// The account pages are deliberately shop-free (S08 4.1): a user
// without any usable shop still manages their password and codes.
// app.home moved to Tenancy in S08; the Identity routes below are
// the account pages only.

Route::get('/account', [AccountController::class, 'show'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->name('account.show');

Route::put('/account/profile', [AccountController::class, 'updateProfile'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->name('account.profile.update');

Route::get('/account/password', [PasswordController::class, 'edit'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->withoutMiddleware(EnsurePasswordFresh::class)
    ->name('account.password.edit');

Route::put('/account/password', [PasswordController::class, 'update'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->withoutMiddleware(EnsurePasswordFresh::class)
    ->middleware('throttle:password-reset')
    ->name('account.password.update');

Route::get('/account/recovery-codes', [RecoveryCodesController::class, 'show'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->name('account.recovery.show');

Route::post('/account/recovery-codes', [RecoveryCodesController::class, 'store'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->middleware('throttle:password-reset')
    ->name('account.recovery.store');

Route::get('/account/recovery-codes/new', [RecoveryCodesController::class, 'new'])
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->name('account.recovery.new');
