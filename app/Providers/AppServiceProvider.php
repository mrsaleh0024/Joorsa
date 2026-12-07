<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Eloquent strictness contracts (MASTER doc section 5.14):
        // lazy loading, silently discarded attributes and missing
        // attribute reads are exceptions outside production.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Polymorphic types are always morph aliases, never class
        // names; every module registers its own aliases in its
        // provider (S05 4.1.8). Enforcement starts with an empty
        // map — the first module provider adds its aliases.
        Relation::enforceMorphMap([]);

        // Phone hashing must not silently degrade in production:
        // a short key fails boot instead of producing weak hashes
        // (S05 4.1.8).
        if ($this->app->isProduction()
            && mb_strlen((string) config('joorsa.phone_hash_key')) < 32) {
            throw new RuntimeException('PHONE_HASH_KEY must be at least 32 characters long.');
        }
    }
}
