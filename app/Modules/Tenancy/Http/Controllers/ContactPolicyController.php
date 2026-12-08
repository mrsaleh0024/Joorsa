<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use App\Modules\Tenancy\Actions\UpdateContactPolicy;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Http\Requests\ContactPolicyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * Contact policy settings (S08 4.7): four values with range
 * validation and hours_start < hours_end, plus the
 * reset-to-defaults button.
 */
final class ContactPolicyController
{
    public function __construct(private readonly UpdateContactPolicy $update) {}

    public function edit(): Response
    {
        return response()
            ->view('modules.tenancy.settings.contact', [
                'policy' => app(CurrentShopContext::class)->requireShop()->contactPolicy(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function update(ContactPolicyRequest $request): RedirectResponse
    {
        $shop = app(CurrentShopContext::class)->requireShop();

        ($this->update)($shop, $request->policyInput());

        toast('success', __('tenancy.toast.settings_saved'));

        return redirect()->route('app.settings.contact_policy');
    }
}
