<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | One-time recovery codes (S07 3.2): only the HMAC-SHA256 of the
 | normalized code is ever stored; the raw code exists in one
 | encrypted session flash between registration and its single
 | display. No updated_at — rows are created, consumed and replaced
 | by regeneration, never edited.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recovery_codes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->char('code_hash', 64);
            $table->timestampTz('used_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->index('user_id');
            $table->unique('code_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recovery_codes');
    }
};
