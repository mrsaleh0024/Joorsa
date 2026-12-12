<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Http\Controllers;

use Illuminate\Http\Response;

/**
 * GET /app/no-shop (S08 4.1): the page a user without an active
 * membership lands on. A suspended-only user sees the halted
 * message via the flash the middleware set on the way here.
 */
final class NoShopController
{
    public function __invoke(): Response
    {
        return response()
            ->view('modules.tenancy.no_shop', [
                'suspended' => (bool) session('shop.suspended', false),
            ])
            ->header('Cache-Control', 'no-store');
    }
}
