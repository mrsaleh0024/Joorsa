<?php

declare(strict_types=1);

/*
 | Catalog /app routes (S10 section 5). The suggest endpoint sits
 | BEFORE the {product} binding — its "suggest" would otherwise be
 | read as a uid. Registry permissions ride the can: middleware;
 | the model routes add the ProductPolicy through Gate::authorize
 | (another shop's uid answers 404).
 |
 | suggest needs invoices.create OR catalog.manage: the gate
 | answers OR itself when the middleware array is passed both
 | abilities through the registry Gate::before.
 */

use App\Modules\Catalog\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;

Route::get('/catalog/suggest', [CatalogController::class, 'suggest'])
    ->name('catalog.suggest'); // the OR gate lives in the method

Route::get('/catalog', [CatalogController::class, 'index'])
    ->middleware('can:catalog.manage')
    ->name('catalog.index');

Route::get('/catalog/create', [CatalogController::class, 'create'])
    ->middleware('can:catalog.manage')
    ->name('catalog.create');

Route::post('/catalog', [CatalogController::class, 'store'])
    ->middleware('can:catalog.manage')
    ->name('catalog.store');

Route::get('/catalog/duplicates', [CatalogController::class, 'duplicates'])
    ->middleware('can:catalog.manage')
    ->name('catalog.duplicates');

Route::post('/catalog/duplicates/merge', [CatalogController::class, 'merge'])
    ->middleware('can:catalog.manage')
    ->name('catalog.duplicates.merge');

Route::post('/catalog/duplicates/dismiss', [CatalogController::class, 'dismiss'])
    ->middleware('can:catalog.manage')
    ->name('catalog.duplicates.dismiss');

Route::post('/catalog/categories/rename', [CatalogController::class, 'renameCategory'])
    ->middleware('can:catalog.manage')
    ->name('catalog.categories.rename');

Route::get('/catalog/{product:uid}/edit', [CatalogController::class, 'edit'])
    ->middleware('can:catalog.manage')
    ->name('catalog.edit');

Route::put('/catalog/{product:uid}', [CatalogController::class, 'update'])
    ->middleware('can:catalog.manage')
    ->name('catalog.update');

Route::post('/catalog/{product:uid}/activate', [CatalogController::class, 'activate'])
    ->middleware('can:catalog.manage')
    ->name('catalog.activate');

Route::post('/catalog/{product:uid}/deactivate', [CatalogController::class, 'deactivate'])
    ->middleware('can:catalog.manage')
    ->name('catalog.deactivate');
