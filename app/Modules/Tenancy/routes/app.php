<?php

declare(strict_types=1);

/*
 | Tenancy /app routes (S08 section 5). The module base wraps them
 | in the app group (auth, user.active, password.fresh, shop.member,
 | shop.active). Exemptions per S08 4.1: the account pages, the shop
 | switcher and this no-shop page never depend on a usable shop.
 */

use App\Modules\Tenancy\Http\Controllers\ContactPolicyController;
use App\Modules\Tenancy\Http\Controllers\HomeController;
use App\Modules\Tenancy\Http\Controllers\InvitationController;
use App\Modules\Tenancy\Http\Controllers\MemberController;
use App\Modules\Tenancy\Http\Controllers\NoShopController;
use App\Modules\Tenancy\Http\Controllers\PaymentMethodsController;
use App\Modules\Tenancy\Http\Controllers\ShopSettingsController;
use App\Modules\Tenancy\Http\Controllers\ShopSwitchController;
use App\Modules\Tenancy\Http\Controllers\TeamController;
use App\Modules\Tenancy\Http\Middleware\EnsureShopActive;
use App\Modules\Tenancy\Http\Middleware\EnsureShopMember;
use Illuminate\Support\Facades\Route;

// The smart home: the first navigable item, or the fallback.
Route::get('/', HomeController::class)->name('home');

// Usable without any current shop.
Route::get('/no-shop', NoShopController::class)
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->name('no_shop');

// Shop switching validates the membership itself, so it runs
// outside both shop middlewares — a blocked shop must stay
// reachable to leave it.
Route::post('/shops/switch', ShopSwitchController::class)
    ->withoutMiddleware([EnsureShopMember::class, EnsureShopActive::class])
    ->name('shops.switch');

// Shop settings (S08 4.5–4.7), behind the shop.settings gate.
Route::get('/settings/shop', [ShopSettingsController::class, 'edit'])
    ->middleware('can:shop.settings')->name('settings.shop');
Route::put('/settings/shop', [ShopSettingsController::class, 'update'])
    ->middleware('can:shop.settings')->name('settings.shop.update');
Route::post('/settings/shop/logo', [ShopSettingsController::class, 'storeLogo'])
    ->middleware('throttle:uploads')
    ->name('settings.shop.logo.store');
Route::delete('/settings/shop/logo', [ShopSettingsController::class, 'destroyLogo'])
    ->name('settings.shop.logo.destroy');

Route::get('/settings/payments', [PaymentMethodsController::class, 'edit'])
    ->middleware('can:shop.settings')
    ->name('settings.payments');
Route::put('/settings/payments', [PaymentMethodsController::class, 'updateNote'])
    ->middleware('can:shop.settings')
    ->name('settings.payments.update');
Route::post('/settings/payments/cards', [PaymentMethodsController::class, 'store'])
    ->middleware('can:shop.settings')
    ->name('settings.payments.cards.store');
Route::put('/settings/payments/cards/{card}', [PaymentMethodsController::class, 'update'])
    ->middleware('can:shop.settings')
    ->name('settings.payments.cards.update');
Route::delete('/settings/payments/cards/{card}', [PaymentMethodsController::class, 'destroy'])
    ->middleware('can:shop.settings')
    ->name('settings.payments.cards.destroy');
Route::put('/settings/payments/order', [PaymentMethodsController::class, 'reorder'])
    ->middleware('can:shop.settings')
    ->name('settings.payments.cards.reorder');

Route::get('/settings/contact-policy', [ContactPolicyController::class, 'edit'])
    ->middleware('can:shop.settings')
    ->name('settings.contact_policy');
Route::put('/settings/contact-policy', [ContactPolicyController::class, 'update'])
    ->middleware('can:shop.settings')
    ->name('settings.contact_policy.update');

// Team (S08 4.8–4.10).
Route::get('/team', [TeamController::class, 'index'])
    ->middleware('can:team.manage')
    ->name('team.index');
Route::get('/team/invite', [InvitationController::class, 'create'])
    ->middleware('can:team.manage')
    ->name('team.invite');
Route::post('/team/invite', [InvitationController::class, 'store'])
    ->middleware('can:team.manage')
    ->name('team.invite.store');
Route::get('/team/invite/link', [InvitationController::class, 'link'])->name('team.invite.link');
Route::post('/team/invitations/{invitation}', [InvitationController::class, 'resend'])
    ->middleware('can:team.manage')
    ->name('team.invitations.resend');
Route::delete('/team/invitations/{invitation}', [InvitationController::class, 'destroy'])
    ->middleware('can:team.manage')
    ->name('team.invitations.destroy');
Route::get('/team/{membership}', [MemberController::class, 'edit'])
    ->middleware('can:team.manage')
    ->name('team.edit');
Route::put('/team/{membership}', [MemberController::class, 'update'])
    ->middleware('can:team.manage')
    ->name('team.update');
Route::post('/team/{membership}/suspend', [MemberController::class, 'suspend'])
    ->middleware('can:team.manage')
    ->name('team.suspend');
Route::post('/team/{membership}/reactivate', [MemberController::class, 'reactivate'])
    ->middleware('can:team.manage')
    ->name('team.reactivate');
Route::delete('/team/{membership}', [MemberController::class, 'destroy'])
    ->middleware('can:team.manage')
    ->name('team.destroy');
