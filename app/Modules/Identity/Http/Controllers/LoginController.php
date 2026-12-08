<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Models\User;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Login by phone + password (S07 4.2). Failure is uniform: the
 * same generic message, no hint whether the phone exists — and a
 * decoy bcrypt check keeps the response time flat when it doesn't.
 * Success regenerates the session, stamps last_login_at, rehashes
 * an old-cost password and audits auth.login.
 */
final class LoginController
{
    /** A real cost-12 bcrypt hash, used to equalize timing. */
    private const DECOY_HASH = '$2y$12$YMvhG/0wgVEJvNp/vlRIXeujz1P95IeyjiLrEnukAMX6FeJ9eEdoO';

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * GET /login — the form.
     */
    public function form(): Response
    {
        return response()
            ->view('modules.identity.login')
            ->header('Cache-Control', 'no-store');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::query()->where('phone', $data['phone'])->first();

        if ($user === null) {
            $this->decoyCheck((string) $data['password']);

            throw $this->failed();
        }

        if (! Hash::check((string) $data['password'], $user->password)) {
            throw $this->failed();
        }

        if ($user->isBlocked()) {
            throw $this->blocked();
        }

        Auth::login($user, (bool) ($data['remember'] ?? false));

        $request->session()->regenerate();

        $user->last_login_at = now();

        // Old bcrypt cost rehashed transparently on login (S07 4.2-4).
        if (Hash::needsRehash($user->password)) {
            $user->password = (string) $data['password'];
        }

        $user->save();

        $this->audit->log(
            AuditAction::AuthLogin,
            Actor::user($user->id, $user->name),
            null,
            $user,
        );

        return $this->intended($request);
    }

    /**
     * Only same-origin relative targets under /app count as the
     * post-login destination (S07 4.2-4) — an absolute URL must be
     * our own origin; anything else (//evil.test, /login, foreign
     * hosts) is ignored and falls back to the app home.
     */
    private function intended(Request $request): RedirectResponse
    {
        $target = $request->session()->pull('url.intended');

        if (is_string($target) && $target !== '') {
            $parts = parse_url($target);

            if ($parts !== false) {
                // APP_URL may be empty (local/test); the host that
                // actually served the request is always trustworthy.
                $knownHost = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

                if ($knownHost === '') {
                    $knownHost = (string) $request->getHost();
                }

                $sameOrigin = ! isset($parts['host'])
                    || strcasecmp((string) $parts['host'], $knownHost) === 0;

                $path = $parts['path'] ?? '';

                if ($sameOrigin && str_starts_with($path, '/app')) {
                    $query = isset($parts['query']) ? '?'.$parts['query'] : '';

                    return redirect()->to($path.$query);
                }
            }
        }

        return redirect()->route('app.home');
    }

    private function failed(): ValidationException
    {
        return ValidationException::withMessages([
            '_form' => __('auth.failed'),
        ]);
    }

    private function blocked(): ValidationException
    {
        return ValidationException::withMessages([
            '_form' => __('auth.blocked'),
        ]);
    }

    /**
     * Burning the same bcrypt cost on a missing phone keeps the
     * wrong-password and unknown-phone timings indistinguishable.
     */
    private function decoyCheck(string $password): void
    {
        Hash::check($password, self::DECOY_HASH);
    }
}
