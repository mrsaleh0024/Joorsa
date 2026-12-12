<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * POST /logout (S07 4.2): audited, CSRF-protected, and it kills
 * the remember cookie too — logout() cycles the remember token, so
 * an old cookie can never log the user back in.
 */
final class LogoutController
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->audit->log(
                AuditAction::AuthLogout,
                Actor::user($user->id, $user->name),
                null,
                $user,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        toast('success', __('auth.toast.logged_out'));

        return redirect()->route('auth.login');
    }
}
