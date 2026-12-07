<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Fresh CSRF token for fetch-based requests (S02).
 *
 * lib/http.js calls this once when a request answers 419: the meta
 * token is refreshed and the request retried a single time. The
 * response is never cached and the token never appears in a URL or log.
 */
final class CsrfTokenController
{
    public function __invoke(): JsonResponse
    {
        return response()
            ->json(['token' => csrf_token()])
            ->header('Cache-Control', 'no-store');
    }
}
