<?php

declare(strict_types=1);

namespace App\Modules\Customers;

use App\Modules\Support\ModuleServiceProvider as BaseServiceProvider;

class ModuleServiceProvider extends BaseServiceProvider
{
    protected function moduleName(): string
    {
        return 'Customers';
    }
}
