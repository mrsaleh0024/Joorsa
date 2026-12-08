<?php

declare(strict_types=1);

/*
 | Public authentication routes (S07 section 5). The module base
 | wraps these in the auth group (name prefix auth., middleware
 | web); 'guest' bounces logged-in users to the app home.
 */

use App\Modules\Identity\Http\Controllers\ForgotPasswordController;
use App\Modules\Identity\Http\Controllers\LoginController;
use App\Modules\Identity\Http\Controllers\LogoutController;
use App\Modules\Identity\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'form'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [LoginController::class, 'store'])
    ->middleware('guest', 'throttle:login')
    ->name('login.store');

Route::get('/register', [RegisterController::class, 'form'])
    ->middleware('guest')
    ->name('register');

Route::post('/register', [RegisterController::class, 'store'])
    ->middleware('guest', 'throttle:register')
    ->name('register.store');

Route::get('/forgot-password', [ForgotPasswordController::class, 'form'])
    ->middleware('guest')
    ->name('forgot');

Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
    ->middleware('guest', 'throttle:password-reset')
    ->name('forgot.store');

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');
