<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use Illuminate\Http\Response;

/**
 * The temporary GET /app (S07 4.1/5): after registration or login
 * there must be something behind app.home even before shops
 * exist. S08 replaces this handler with the real dashboard and
 * keeps the route name — the placeholder deliberately lives in
 * the Identity module until then.
 */
final class PlaceholderHomeController
{
    public function __invoke(): Response
    {
        return response()
            ->view('modules.identity.home')
            ->header('Cache-Control', 'no-store');
    }
}
