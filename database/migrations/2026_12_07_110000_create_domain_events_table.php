<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | The append-only domain event ledger (S05 3.2). Deliberately no
 | FK to shops: the ledger must survive shop purges (S19) and an
 | FK with SET NULL is incompatible with the anti-UPDATE trigger.
 | Rows are only ever removed by the S19 purge job. Refs: S05 14.1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domain_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shop_id')->nullable();
            $table->string('type', 80);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('actor_type', 20);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->jsonb('payload')->default('{}');
            $table->timestampTz('occurred_at', 6);
            $table->timestampTz('recorded_at', 6)->useCurrent();

            $table->index(['shop_id', 'type', 'occurred_at']);
            $table->index(['shop_id', 'occurred_at']);
            $table->index(['subject_type', 'subject_id', 'occurred_at']);
        });

        DB::statement("ALTER TABLE domain_events ADD CONSTRAINT domain_events_type_format CHECK (type ~ '^[a-z_]+\\.[a-z_]+\\.v[0-9]+$')");
        DB::statement(
            'ALTER TABLE domain_events ADD CONSTRAINT domain_events_actor_type_check '
            ."CHECK (actor_type IN ('membership', 'customer', 'admin', 'system'))",
        );
        DB::statement(
            'ALTER TABLE domain_events ADD CONSTRAINT domain_events_subject_pair_check '
            .'CHECK ((subject_type IS NULL AND subject_id IS NULL) OR (subject_type IS NOT NULL AND subject_id IS NOT NULL))',
        );

        self::createAppendOnlyFunction();
        self::createNoUpdateTrigger('domain_events');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS domain_events_no_update ON domain_events');
        Schema::dropIfExists('domain_events');
        self::dropAppendOnlyFunction();
    }

    /**
     * The shared append-only guard: any UPDATE on a ledger table
     * raises inside the database itself — direct SQL included.
     * The audit_logs migration (and later sections) reuse it.
     */
    public static function createAppendOnlyFunction(): void
    {
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION joorsa_append_only() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'append-only';
            END;
            $$ LANGUAGE plpgsql
        SQL);
    }

    public static function dropAppendOnlyFunction(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS joorsa_append_only()');
    }

    public static function createNoUpdateTrigger(string $table): void
    {
        DB::statement(sprintf(
            'CREATE TRIGGER %s_no_update BEFORE UPDATE ON %s FOR EACH ROW EXECUTE FUNCTION joorsa_append_only()',
            $table,
            $table,
        ));
    }
};
