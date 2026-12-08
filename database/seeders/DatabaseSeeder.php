<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The geo reference data always seeds, even in production — the
     * province/city tables are a prerequisite for customer addresses
     * (S09) and invoice snapshots (S13). Demo data lives in
     * DemoSeeder instead.
     */
    public function run(): void
    {
        $this->call(GeoSeeder::class);

        if (app()->isLocal() || app()->environment('testing')) {
            $this->call(IdentityDemoSeeder::class);
            $this->call(TenancyDemoSeeder::class);
            $this->call(CustomersDemoSeeder::class);
            $this->call(CatalogDemoSeeder::class);
        }
    }
}
