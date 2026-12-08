<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\PasswordChangeRequest;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Password change (S07 4.5): current + fresh password; the fresh
 * one follows the full section 4.6 policy and must differ from
 * the current. On success: stored, must_change_password cleared,
 * password_changed_at stamped, other devices logged out
 * (AuthenticateSession), the current session regenerated and the
 * remember token rotated, all audited.
 */
final class PasswordController
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function edit(): Response
    {
        return response()
            ->view('modules.identity.account.password')
            ->header('Cache-Control', 'no-store');
    }

    public function update(PasswordChangeRequest $request): RedirectResponse
    {
        $user = $request->user();

        $current = (string) $request->validated('current_password');
        $fresh = (string) $request->validated('password');

        if (! Hash::check($current, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('validation.current_password'),
            ]);
        }

        if (Hash::check($fresh, $user->password)) {
            throw ValidationException::withMessages([
                'password' => __('validation.password.same_as_current'),
            ]);
        }

        // Kill the other sessions through the (still current)
        // password hash first; keep this one alive and fresh.
        Auth::logoutOtherDevices($current);

        $user->password = $fresh;
        $user->must_change_password = false;
        $user->password_changed_at = now();
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate();

        $this->audit->log(
            AuditAction::AuthPasswordChanged,
            Actor::user($user->id, $user->name),
            null,
            $user,
        );

        toast('success', __('auth.toast.password_changed'));

        return redirect()->route('app.account.show');
    }
}
