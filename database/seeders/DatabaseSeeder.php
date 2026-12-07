<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Intentionally empty: the default Laravel seeder seeded a User
     * that no longer exists (S01 dropped the skeleton users table and
     * model; Identity owns users from S07). Demo data lives in
     * DemoSeeder instead.
     */
    public function run(): void
    {
        //
    }
}
