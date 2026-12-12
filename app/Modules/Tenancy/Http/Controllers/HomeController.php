<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Support\Navigation\NavigationBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * The real GET /app (S08 4.1): redirect to the first navigable
 * item of the app shell — the shop middlewares have already run.
 * A packer without opportunities.view skips «امروز»; with nothing
 * navigable at all we fall back to the shop settings (with the
 * permission) or the account page.
 */
final class HomeController
{
    public function __invoke(): RedirectResponse
    {
        $navigation = NavigationBuilder::for('app');

        foreach (['tab', 'primary', 'more'] as $slot) {
            foreach ($navigation[$slot] ?? [] as $item) {
                return redirect()->to($item['url']);
            }
        }

        if (Gate::allows('shop.settings')) {
            return redirect()->route('app.settings.shop');
        }

        return redirect()->route('app.account.show');
    }
}
