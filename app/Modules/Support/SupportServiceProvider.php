<?php

declare(strict_types=1);

namespace App\Modules\Support;

class SupportServiceProvider extends ModuleServiceProvider
{
    protected function moduleName(): string
    {
        return 'Support';
    }
}
