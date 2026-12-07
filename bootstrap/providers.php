<?php

declare(strict_types=1);

use App\Modules\Support\SupportServiceProvider;
use App\Modules\Tenancy\ModuleServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\HorizonServiceProvider;

return [
    AppServiceProvider::class,
    HorizonServiceProvider::class,

    // Module providers (route groups and future module services).
    SupportServiceProvider::class,
    ModuleServiceProvider::class,
    App\Modules\Identity\ModuleServiceProvider::class,
    App\Modules\Geo\ModuleServiceProvider::class,
    App\Modules\Customers\ModuleServiceProvider::class,
    App\Modules\Catalog\ModuleServiceProvider::class,
    App\Modules\Invoices\ModuleServiceProvider::class,
    App\Modules\Leads\ModuleServiceProvider::class,
    App\Modules\Opportunities\ModuleServiceProvider::class,
    App\Modules\Outreach\ModuleServiceProvider::class,
    App\Modules\Insights\ModuleServiceProvider::class,
    App\Modules\Segments\ModuleServiceProvider::class,
    App\Modules\Interests\ModuleServiceProvider::class,
    App\Modules\DataExchange\ModuleServiceProvider::class,
    App\Modules\Ai\ModuleServiceProvider::class,
    App\Modules\Admin\ModuleServiceProvider::class,
];
