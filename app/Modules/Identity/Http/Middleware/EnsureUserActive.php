<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every /app/* request passes here (S07 4.7): a blocked user is
 * logged out of the current session (their remember cookie already
 * died when BlockUser rotated the token) and lands on the login
 * page with the generic auth.blocked message — the internal reason
 * is never shown.
 */
final class EnsureUserActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->isBlocked()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('auth.login')
                ->withErrors(['_form' => __('auth.blocked')]);
        }

        return $next($request);
    }
}
