<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | The append-only audit ledger (S05 3.3). Same no-FK decision as
 | domain_events (S05 14.1): audit trails outlive shop purges.
 | Deletes only through the S19 purge job.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_label', 64)->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('reason', 255)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->jsonb('meta')->default('{}');
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->index(['shop_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });

        DB::statement(
            'ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_actor_type_check '
            ."CHECK (actor_type IN ('membership', 'customer', 'admin', 'system'))",
        );
        DB::statement(
            "ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_action_format CHECK (action ~ '^[a-z_]+\\.[a-z_]+$')",
        );
        DB::statement(
            'ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_subject_pair_check '
            .'CHECK ((subject_type IS NULL AND subject_id IS NULL) OR (subject_type IS NOT NULL AND subject_id IS NOT NULL))',
        );

        // Same guard as domain_events (its migration, one step
        // earlier, owns the function): UPDATE never works, DELETE
        // belongs to S19.
        DB::statement(
            'CREATE TRIGGER audit_logs_no_update BEFORE UPDATE ON audit_logs '
            .'FOR EACH ROW EXECUTE FUNCTION joorsa_append_only()',
        );
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS audit_logs_no_update ON audit_logs');
        Schema::dropIfExists('audit_logs');
    }
};
