<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the baseline security headers to every response
 * (MASTER doc section 10). CSP allows no inline scripts; only styles
 * may be inline (Blade may output small inline style attributes).
 * In local development the CSP is relaxed exactly for the Vite dev
 * server (localhost:5173 + websocket).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        if (app()->environment('local')) {
            // Local only: let the Vite dev server (HMR over http/ws on
            // localhost:5173) serve scripts, styles and its websocket.
            return implode('; ', [
                "default-src 'self'",
                "script-src 'self' http://localhost:5173 https://localhost:5173",
                "style-src 'self' 'unsafe-inline' http://localhost:5173 https://localhost:5173",
                "img-src 'self' data: blob:",
                "font-src 'self'",
                "connect-src 'self' http://localhost:5173 https://localhost:5173 ws://localhost:5173 wss://localhost:5173",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]);
        }

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self'",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}
