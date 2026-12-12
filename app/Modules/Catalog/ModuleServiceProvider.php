<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Policies\ProductPolicy;
use App\Modules\Support\ModuleServiceProvider as BaseServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;

class ModuleServiceProvider extends BaseServiceProvider
{
    protected function moduleName(): string
    {
        return 'Catalog';
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap([
            'product' => Product::class,
        ]);

        Gate::policy(Product::class, ProductPolicy::class);
    }
}
