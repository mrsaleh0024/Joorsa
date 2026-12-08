<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Actions\ResetPasswordWithCode;
use App\Modules\Identity\Http\Requests\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * GET/POST /forgot-password (S07 4.4): one phone, one recovery code,
 * one new password — no SMS, no email, no token table. Failures are
 * uniform (auth.forgot.failed) and throttled by password-reset.
 */
final class ForgotPasswordController
{
    public function __construct(private readonly ResetPasswordWithCode $reset) {}

    public function form(): Response
    {
        return response()
            ->view('modules.identity.forgot')
            ->header('Cache-Control', 'no-store');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $data = $request->validated();

        ($this->reset)(
            (string) $data['phone'],
            (string) $data['code'],
            (string) $data['password'],
        );

        // Deliberately no auto-login (S07 4.4-3): the fresh password
        // must be typed on the login form.
        toast('success', __('auth.toast.reset_done'));

        return redirect()->route('auth.login');
    }
}
