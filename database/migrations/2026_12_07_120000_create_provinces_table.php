<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | Global reference data (S06 3.1): provinces carry no shop_id and
 | no uid — a deliberate exception (reference data is shared by all
 | shops, not sensitive, never routed by uid). Timestamps stay UTC
 | at microsecond precision.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60);
            $table->string('normalized_name', 60);
            $table->string('slug', 80);
            $table->string('source_code', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('normalized_name');
            $table->unique('slug');
            $table->unique('source_code');
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provinces');
    }
};
