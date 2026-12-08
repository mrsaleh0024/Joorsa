<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\RegisterShopOwner;
use App\Modules\Identity\Http\Requests\RegisterRequest;
use App\Modules\Support\Enums\SalesProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;

/**
 * Registration (S07 4.1): the request has validated the fields and
 * the honeypot; RegisterShopOwner runs user + codes + shop
 * provision in one transaction. On success the user is logged in
 * immediately, the raw codes travel to their single display
 * through an encrypted session flash, and the browser lands on
 * that page.
 */
final class RegisterController
{
    public function __construct(private readonly RegisterShopOwner $register) {}

    /**
     * GET /register — the form.
     */
    public function form(): Response
    {
        return response()
            ->view('modules.identity.register')
            ->header('Cache-Control', 'no-store');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $account = ($this->register)([
            'name' => (string) $data['name'],
            'phone' => (string) $data['phone'],
            'password' => (string) $data['password'],
            'shop_name' => (string) $data['shop_name'],
            'sales_profile' => $data['sales_profile'] instanceof SalesProfile
                ? $data['sales_profile']
                : SalesProfile::from((string) $data['sales_profile']),
            'margin_percent' => isset($data['margin_percent']) ? (int) $data['margin_percent'] : null,
        ]);

        Auth::login($account->user, true);

        $request->session()->regenerate();

        $request->session()->flash(
            'recovery_codes.pending',
            Crypt::encryptString(json_encode($account->recoveryCodes) ?: ''),
        );

        return redirect()->route('app.account.recovery.new');
    }
}
