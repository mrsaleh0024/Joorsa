<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Contracts\View\View;

class HomeController
{
    /**
     * Minimal placeholder home page; S07 turns / into a redirect to
     * the login area.
     */
    public function __invoke(): View
    {
        return view('modules.support.home');
    }
}
