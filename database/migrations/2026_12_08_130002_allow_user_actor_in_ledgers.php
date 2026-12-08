<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 | The audit actor vocabulary gains 'user' (S07 14-6): a seller
 | acting on their own account. The S05 CHECK constraints on both
 | ledgers are widened in place.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE audit_logs DROP CONSTRAINT audit_logs_actor_type_check');
        DB::statement(
            'ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_actor_type_check '
            ."CHECK (actor_type IN ('membership', 'customer', 'admin', 'system', 'user'))",
        );

        DB::statement('ALTER TABLE domain_events DROP CONSTRAINT domain_events_actor_type_check');
        DB::statement(
            'ALTER TABLE domain_events ADD CONSTRAINT domain_events_actor_type_check '
            ."CHECK (actor_type IN ('membership', 'customer', 'admin', 'system', 'user'))",
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE audit_logs DROP CONSTRAINT audit_logs_actor_type_check');
        DB::statement(
            'ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_actor_type_check '
            ."CHECK (actor_type IN ('membership', 'customer', 'admin', 'system'))",
        );

        DB::statement('ALTER TABLE domain_events DROP CONSTRAINT domain_events_actor_type_check');
        DB::statement(
            'ALTER TABLE domain_events ADD CONSTRAINT domain_events_actor_type_check '
            ."CHECK (actor_type IN ('membership', 'customer', 'admin', 'system'))",
        );
    }
};
