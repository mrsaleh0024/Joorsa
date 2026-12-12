<?php

declare(strict_types=1);

namespace App\Modules\Customers;

use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Policies\CustomerPolicy;
use App\Modules\Customers\Timeline\CustomerEventTimeline;
use App\Modules\Support\ModuleServiceProvider as BaseServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;

class ModuleServiceProvider extends BaseServiceProvider
{
    protected function moduleName(): string
    {
        return 'Customers';
    }

    public function register(): void
    {
        // The timeline providers (S09 4.9) — later sections add
        // theirs through the same tag.
        $this->app->tag(
            [CustomerEventTimeline::class],
            'customers.timeline',
        );
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'customer' => Customer::class,
        ]);

        Gate::policy(Customer::class, CustomerPolicy::class);
    }
}
