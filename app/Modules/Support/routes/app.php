<?php

declare(strict_types=1);

/*
 | Local-only app-shell demo routes (S04 section 6). They exist ONLY
 | so the navigation contract (config/navigation.php) and the
 | layouts/app shell can be exercised in the /_ui style guide before
 | the real sections (S07+) define these names. Later sections simply
 | replace these placeholders with real routes of the same names.
 */

use App\Modules\Support\Http\Controllers\LayoutDemoController;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

if (app()->isLocal()) {
    // Simulated abilities of the permission registry (S07+): every
    // navigation `can` resolves to true, except with ?role=limited —
    // the restricted-role layout demo (acceptance criterion 11).
    $abilities = [
        'opportunities.view', 'invoices.view', 'invoices.create',
        'customers.view', 'catalog.manage', 'leads.manage',
        'team.manage', 'shop.settings',
    ];

    $limited = [
        'invoices.create', 'catalog.manage', 'leads.manage',
        'team.manage', 'shop.settings',
    ];

    $restricted = request()->query('role') === 'limited';

    // Note: the closure must accept guests explicitly ($user = null) —
    // Laravel denies guest checks otherwise (no session, S04 local demo).
    foreach ($abilities as $ability) {
        Gate::define($ability, fn ($user = null) => ! ($restricted && in_array($ability, $limited, true)));
    }

    Route::get('/', [LayoutDemoController::class, 'today'])->name('today');
    Route::get('/invoices', [LayoutDemoController::class, 'invoices'])->name('invoices.index');
    Route::get('/invoices/new', [LayoutDemoController::class, 'invoices'])->name('invoices.create');
    Route::get('/customers', [LayoutDemoController::class, 'customers'])->name('customers.index');
    Route::get('/catalog', [LayoutDemoController::class, 'generic'])->name('catalog.index');
    Route::get('/leads', [LayoutDemoController::class, 'generic'])->name('leads.index');
    Route::get('/segments', [LayoutDemoController::class, 'generic'])->name('segments.index');
    Route::get('/team', [LayoutDemoController::class, 'generic'])->name('team.index');
    Route::get('/settings/shop', [LayoutDemoController::class, 'generic'])->name('settings.shop');

    // NOTE: app.help stays undefined on purpose — a nav item without a
    // route is hidden (S04 section 3.2).
}
