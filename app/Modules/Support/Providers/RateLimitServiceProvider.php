<?php

declare(strict_types=1);

namespace App\Modules\Support\Providers;

use App\Modules\Support\Phone\Phone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * The named rate limiters (S05 4.7). Defaults live in
 * config/joorsa.php (rate_limits.*); keys never contain a raw
 * phone number — phones arrive as their HMAC hash, codes hashed
 * into the key.
 */
final class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $limits = [
                Limit::perMinute((int) config('joorsa.rate_limits.login.ip_per_minute'))
                    ->by('ip:'.$request->ip()),
            ];

            if (($phoneKey = $this->phoneKey($request)) !== null) {
                $limits[] = Limit::perMinute((int) config('joorsa.rate_limits.login.per_minute'))
                    ->by($phoneKey.'|'.$request->ip());
            }

            return $limits;
        });

        RateLimiter::for('register', function (Request $request): array {
            return [
                Limit::perHour((int) config('joorsa.rate_limits.register.per_hour'))
                    ->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request): array {
            $limits = [
                Limit::perHour((int) config('joorsa.rate_limits.password_reset.per_hour'))
                    ->by('ip:'.$request->ip()),
            ];

            if (($phoneKey = $this->phoneKey($request)) !== null) {
                $limits[] = Limit::perMinutes(15, (int) config('joorsa.rate_limits.password_reset.per_15min'))
                    ->by($phoneKey.'|'.$request->ip());
            }

            return $limits;
        });

        RateLimiter::for('invitation-accept', function (Request $request): array {
            return [
                Limit::perMinutes(15, (int) config('joorsa.rate_limits.invitation_accept.per_15min'))
                    ->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('public-view', function (Request $request): array {
            $limits = [
                Limit::perMinute((int) config('joorsa.rate_limits.public_view.per_minute'))
                    ->by('ip:'.$request->ip()),
            ];

            if (($codeKey = $this->codeKey($request)) !== null) {
                $limits[] = Limit::perMinute((int) config('joorsa.rate_limits.public_view.code_per_minute'))
                    ->by($codeKey.'|'.$request->ip());
            }

            return $limits;
        });

        RateLimiter::for('public-submit', function (Request $request): array {
            $limits = [
                Limit::perHour((int) config('joorsa.rate_limits.public_submit.per_hour'))
                    ->by('ip:'.$request->ip()),
            ];

            if (($codeKey = $this->codeKey($request)) !== null) {
                $limits[] = Limit::perMinutes(10, (int) config('joorsa.rate_limits.public_submit.per_10min'))
                    ->by($codeKey.'|'.$request->ip());
            }

            return $limits;
        });

        RateLimiter::for('uploads', function (Request $request): array {
            // The User model arrives with S07 (Identity owns it).
            $userId = $request->user()?->getAuthIdentifier();

            if ($userId !== null) {
                return [
                    Limit::perMinute((int) config('joorsa.rate_limits.uploads.user_per_minute'))
                        ->by('user:'.$userId),
                ];
            }

            return [
                Limit::perMinutes(10, (int) config('joorsa.rate_limits.uploads.guest_per_10min'))
                    ->by(($this->codeKey($request) ?? 'guest').'|'.$request->ip()),
            ];
        });

        RateLimiter::for('search', function (Request $request): array {
            // S09 5: the search budget applies to the q requests —
            // plain list browsing never spends it.
            if ($request->query('q') === null) {
                return [];
            }

            return [
                Limit::perMinute((int) config('joorsa.rate_limits.search.per_minute'))
                    ->by('user:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
            ];
        });

        RateLimiter::for('export', function (Request $request): array {
            // S08 maps this key to the membership id of the active
            // session; until then the authenticated user is the
            // closest stable identity.
            return [
                Limit::perHour((int) config('joorsa.rate_limits.export.per_hour'))
                    ->by('membership:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request): array {
            return [
                Limit::perMinutes(15, (int) config('joorsa.rate_limits.admin_login.per_15min'))
                    ->by('ip:'.$request->ip()),
                Limit::perHour((int) config('joorsa.rate_limits.admin_login.per_hour'))
                    ->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('healthz', function (Request $request): array {
            return [
                Limit::perMinute((int) config('joorsa.rate_limits.healthz.per_minute'))
                    ->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('csrf-token', function (Request $request): array {
            return [
                Limit::perMinute((int) config('joorsa.rate_limits.csrf_token.per_minute'))
                    ->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('static', function (Request $request): array {
            // offline page and speculation-rules.json (S04).
            return [
                Limit::perMinute((int) config('joorsa.rate_limits.static.per_minute'))
                    ->by('ip:'.$request->ip()),
            ];
        });
    }

    /**
     * The HMAC phone hash from the request input — never the raw
     * number enters a rate limiter key.
     */
    private function phoneKey(Request $request): ?string
    {
        $phone = Phone::normalize($request->input('phone'));

        return $phone === null ? null : 'phone:'.Phone::hash($phone);
    }

    /**
     * A hashed share code (route parameter or input) for public
     * invoice endpoints.
     */
    private function codeKey(Request $request): ?string
    {
        $code = $request->route('code') ?? $request->input('code');

        if (! is_string($code) || $code === '') {
            return null;
        }

        return 'code:'.hash('sha256', $code);
    }
}
