<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\ProfileUpdateRequest;
use App\Modules\Identity\Support\RecoveryCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * /app/account (S07 4.5): the info card (editable name, read-only
 * phone with the support note), the password row, the recovery
 * codes status with warning levels and logout.
 */
final class AccountController
{
    public function __construct(private readonly RecoveryCodes $recoveryCodes) {}

    public function show(Request $request): Response
    {
        $user = $request->user();

        return response()
            ->view('modules.identity.account.show', [
                'remaining' => $this->recoveryCodes->remaining($user),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function updateProfile(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->name = (string) $request->validated('name');
        $user->save();

        toast('success', __('auth.toast.profile_saved'));

        return redirect()->route('app.account.show');
    }
}
