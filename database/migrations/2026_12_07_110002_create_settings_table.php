<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Platform-wide settings (S05 3.4): key/value rows; sensitive
 | values (like the AI api key) are stored Laravel-encrypted with
 | is_encrypted=true. Shop-level settings are columns/jsonb on the
 | shops table (S08), not here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('updated_by', 64)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();
        });

        DB::statement("ALTER TABLE settings ADD CONSTRAINT settings_key_format CHECK (key ~ '^[a-z0-9_.]+$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
