<?php

declare(strict_types=1);

use App\Modules\Support\Http\Controllers\CsrfTokenController;
use App\Modules\Support\Http\Controllers\FakeOptionsController;
use App\Modules\Support\Http\Controllers\FakeUploadController;
use App\Modules\Support\Http\Controllers\HomeController;
use App\Modules\Support\Http\Controllers\StyleGuideController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Fresh CSRF token for fetch clients (lib/http.js, S02). Never cached;
// moderate per-IP rate limit since it is called at most once per
// session refresh.
Route::get('/csrf-token', CsrfTokenController::class)
    ->name('csrf-token')
    ->middleware('throttle:csrf-token');

/*
 | Local-only style guide (S02 section 3.7). The whole /_ui group is
 | registered exclusively in local environments; anywhere else these
 | paths answer 404. Sections S03/S04 add their own pages here.
 */
if (app()->isLocal()) {
    Route::prefix('_ui')->name('ui.')->group(function (): void {
        Route::get('/', [StyleGuideController::class, 'index'])->name('index');
        Route::get('/forms', [StyleGuideController::class, 'forms'])->name('forms');
        Route::get('/feedback', [StyleGuideController::class, 'feedback'])->name('feedback');

        Route::post('/forms', [StyleGuideController::class, 'forms'])->name('forms.submit');

        // Remote-options contract demos (S04 section 3.1); slow=1 and
        // fail=1 simulate latency and outages.
        Route::get('/fake/provinces', [FakeOptionsController::class, 'provinces'])->name('fake.provinces');
        Route::get('/fake/cities', [FakeOptionsController::class, 'cities'])->name('fake.cities');
        Route::post('/fake/upload', FakeUploadController::class)->middleware('throttle:uploads')->name('fake.upload');

        Route::post('/feedback', [StyleGuideController::class, 'feedbackSubmit'])->name('feedback.submit');

        // Selects / calendar / uploader / layouts / errors (S04).
        Route::get('/select', [StyleGuideController::class, 'selects'])->name('select');
        Route::get('/uploader', [StyleGuideController::class, 'uploader'])->name('uploader');
        Route::get('/layouts', [StyleGuideController::class, 'layouts'])->name('layouts');
        Route::get('/layouts/auth', [StyleGuideController::class, 'layoutsAuth'])->name('layouts.auth');
        Route::get('/layouts/public', [StyleGuideController::class, 'layoutsPublic'])->name('layouts.public');
        Route::get('/layouts/admin', [StyleGuideController::class, 'layoutsAdmin'])->name('layouts.admin');
        Route::get('/errors/{code}', [StyleGuideController::class, 'errors'])->name('errors');

        Route::post('/simulate/{scenario}', [StyleGuideController::class, 'simulate'])
            ->name('simulate')
            ->whereIn('scenario', ['419', '422', '429', '500', 'slow']);
    });
}
