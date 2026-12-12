<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Speculation Rules (S04 section 4.7): a CSP-safe external JSON file
 * (application/speculationrules+json) with prefetch — never prerender
 * — rules for the same-origin /app/* pages. Clients sending
 * Save-Data: on get nothing (rule 3). The Speculation-Rules response
 * header points at this file and is set by the SpeculationRules
 * middleware for app pages.
 */
final class SpeculationRulesController
{
    public function __invoke(Request $request): JsonResponse
    {
        if ($request->headers->get('Save-Data') === 'on') {
            return response()->json(['prefetch' => []]);
        }

        return response()->json([
            'prefetch' => [
                [
                    'source' => 'document',
                    'where_href_matches' => '(^|/)app/.*',
                    'eagerness' => 'moderate',
                ],
            ],
        ])->header('Content-Type', 'application/speculationrules+json');
    }
}
