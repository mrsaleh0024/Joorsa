<?php

declare(strict_types=1);

/*
 | Customers /app routes (S09 section 5). The module base wraps
 | them in the app group (auth, the shop middlewares). Registry
 | permissions ride the can: middleware — Gate::before answers
 | them against the current membership; the model routes add the
 | CustomerPolicy through Gate::authorize in the controller.
 */

use App\Modules\Customers\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

Route::get('/customers', [CustomerController::class, 'index'])
    ->middleware('can:customers.view', 'throttle:search')
    ->name('customers.index');

Route::get('/customers/create', [CustomerController::class, 'create'])
    ->middleware('can:customers.edit')
    ->name('customers.create');

Route::post('/customers', [CustomerController::class, 'store'])
    ->middleware('can:customers.edit')
    ->name('customers.store');

Route::get('/customers/{customer:uid}', [CustomerController::class, 'show'])
    ->middleware('can:customers.view')
    ->name('customers.show');

Route::get('/customers/{customer:uid}/edit', [CustomerController::class, 'edit'])
    ->middleware('can:customers.edit')
    ->name('customers.edit');

Route::put('/customers/{customer:uid}', [CustomerController::class, 'update'])
    ->middleware('can:customers.edit')
    ->name('customers.update');

Route::post('/customers/{customer:uid}/archive', [CustomerController::class, 'archive'])
    ->middleware('can:customers.edit')
    ->name('customers.archive');

Route::post('/customers/{customer:uid}/restore', [CustomerController::class, 'restore'])
    ->middleware('can:customers.edit')
    ->name('customers.restore');

Route::post('/customers/{customer:uid}/contact-block', [CustomerController::class, 'blockContact'])
    ->middleware('can:customers.edit')
    ->name('customers.contact.block');

Route::post('/customers/{customer:uid}/contact-allow', [CustomerController::class, 'allowContact'])
    ->middleware('can:customers.edit')
    ->name('customers.contact.allow');

Route::put('/customers/{customer:uid}/consent', [CustomerController::class, 'consent'])
    ->middleware('can:customers.edit')
    ->name('customers.consent');
