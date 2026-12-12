<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Enable the pg_trgm extension used for Persian fuzzy search
     * (normalized search_text columns, GIN indexes) in later sections.
     *
     * Note: creating an extension requires elevated privileges on the
     * PostgreSQL server (superuser or the CREATEROLE/rights to create
     * extensions). If the deployment user lacks these rights, a DBA must
     * run "CREATE EXTENSION IF NOT EXISTS pg_trgm;" manually once.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
    }

    public function down(): void
    {
        DB::statement('DROP EXTENSION IF EXISTS pg_trgm');
    }
};
