<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\SaveShopLogo;
use App\Modules\Tenancy\Actions\UpdateShopProfile;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Http\Requests\ShopProfileRequest;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The shop profile settings (S08 4.5): the tabbed settings shell
 * renders the profile tab; saving runs the optimistic-locked
 * update with normalized social handles. The logo rides the
 * uploads limiter on its own endpoints.
 */
final class ShopSettingsController
{
    public function __construct(
        private readonly UpdateShopProfile $update,
        private readonly SaveShopLogo $saveLogo,
    ) {}

    public function edit(): Response
    {
        return response()
            ->view('modules.tenancy.settings.shop', [
                'shop' => app(CurrentShopContext::class)->requireShop(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function update(ShopProfileRequest $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        ($this->update)($shop, $request->profileInput(), $request->validated('_version'));

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.shop');
    }

    public function storeLogo(Request $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        $upload = $request->file('logo');

        if ($upload === null || ! $upload->isValid()) {
            return redirect()->route('app.settings.shop')
                ->withErrors(['_form' => __('ui.upload.retry')]);
        }

        ($this->saveLogo)($shop, $upload);

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.shop');
    }

    public function destroyLogo(Request $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        if ($shop->logo_path !== null) {
            $shop->logo_path = null;
            $shop->logo_updated_at = now();
            $shop->save();
        }

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.shop');
    }
}
