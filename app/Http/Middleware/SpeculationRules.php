<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Points compliant browsers at /speculation-rules.json for prefetching
 * same-origin app pages (S04 section 4.7). Prefetch only — prerender
 * is forbidden (it would inflate view counts and fire side effects).
 * Users on Save-Data get no header at all (rule 3).
 */
class SpeculationRules
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $isHtml = str_contains($response->headers->get('Content-Type') ?? '', 'text/html');

        if ($isHtml && $request->headers->get('Save-Data') !== 'on') {
            $response->headers->set('Speculation-Rules', '"/speculation-rules.json"');
        }

        return $response;
    }
}
