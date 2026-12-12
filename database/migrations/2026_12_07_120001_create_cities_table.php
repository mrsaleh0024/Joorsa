<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Global reference data (S06 3.2): cities belong to a province
 | (FK restrict — a province with cities is never deleted). Rows are
 | only ever deactivated by the importer, never deleted, because
 | customer addresses (S09) and invoice snapshots (S13) reference
 | them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('province_id');
            $table->string('name', 100);
            $table->string('normalized_name', 100);
            $table->string('slug', 120);
            $table->string('county', 80)->nullable();
            $table->string('source_code', 32)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->foreign('province_id')->references('id')->on('provinces')->restrictOnDelete();
            $table->unique(['province_id', 'slug']);
            $table->unique('source_code');
            $table->index(['province_id', 'is_active', 'sort_order']);
        });

        // Same name in the same province is allowed only with a
        // different county (S06 3.2): expression unique index.
        DB::statement(
            'CREATE UNIQUE INDEX cities_unique_in_province '
            ."ON cities (province_id, normalized_name, (coalesce(county, '')))",
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS cities_unique_in_province');
        Schema::dropIfExists('cities');
    }
};
