<?php

declare(strict_types=1);

/*
 | Public join routes (S08 section 5). Deliberately NOT guest:
 | a logged-in user of another phone must see the notice and the
 | logout button on the join page itself.
 */

use App\Modules\Tenancy\Http\Controllers\JoinController;
use Illuminate\Support\Facades\Route;

Route::get('/join/{token}', [JoinController::class, 'show'])
    ->middleware('throttle:invitation-accept')
    ->name('join');

Route::post('/join/{token}', [JoinController::class, 'accept'])
    ->middleware('throttle:invitation-accept')
    ->name('join.accept');
