<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Http\Response;

/**
 * The offline page (S04 section 4.6): registered outside the session
 * groups, cached publicly for a day — it must open from the S20
 * service-worker precache with the network completely gone.
 */
final class OfflineController
{
    public function __invoke(): Response
    {
        return response()
            ->view('offline')
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
