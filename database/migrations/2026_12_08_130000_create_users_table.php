<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Seller accounts (S07 3.1). Not tenant-owned: one person may belong
 | to several shops, so there is no shop_id (a deliberate exception —
 | users are global identities). No email; the phone is the login
 | key, stored in its canonical 09xxxxxxxxx shape with a format CHECK.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->string('name', 60);
            $table->char('phone', 11);
            $table->timestampTz('phone_verified_at', 6)->nullable();
            $table->string('password', 255);
            $table->boolean('must_change_password')->default(false);
            $table->timestampTz('password_changed_at', 6)->nullable();
            $table->string('status', 10)->default('active');
            $table->string('blocked_reason', 255)->nullable();
            $table->timestampTz('blocked_at', 6)->nullable();
            $table->rememberToken();
            $table->timestampTz('last_login_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->unique('phone');
            $table->index('status');
        });

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_phone_format CHECK (phone ~ '^09[0-9]{9}$')");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_status_check CHECK (status IN ('active', 'blocked'))");
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS users');
    }
};
