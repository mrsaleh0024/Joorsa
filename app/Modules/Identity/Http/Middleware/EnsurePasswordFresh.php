<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A user flagged must_change_password may only reach the password
 * change and logout until they set a new password (S07 4.7) — the
 * flag comes from support's temporary password.
 */
final class EnsurePasswordFresh
{
    /** Route names exempt from the gate. */
    private const ALLOWED = [
        'app.account.password.edit',
        'app.account.password.update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user !== null
            && $user->must_change_password
            && ! in_array($request->route()?->getName(), self::ALLOWED, true)
        ) {
            toast('warning', __('auth.must_change'));

            return redirect()->route('app.account.password.edit');
        }

        return $next($request);
    }
}
