<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Invitations (S08 3.3): one open invitation per (shop, phone) —
 | the partial unique index keeps duplicates out while history
 | (accepted/revoked rows) stays. The state is computed, never a
 | column: pending / expired / accepted / revoked. Only the
 | SHA-256 of the 32-byte token is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitations', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->unsignedBigInteger('shop_id');
            $table->string('invited_name', 60);
            $table->char('phone', 11);
            $table->string('role', 10);
            $table->jsonb('permissions')->default('[]');
            $table->char('token_hash', 64);
            $table->timestampTz('expires_at', 6);
            $table->timestampTz('accepted_at', 6)->nullable();
            $table->timestampTz('revoked_at', 6)->nullable();
            $table->unsignedBigInteger('accepted_user_id')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->unique('token_hash');
            $table->index(['shop_id', 'phone']);
        });

        DB::statement("ALTER TABLE invitations ADD CONSTRAINT invitations_role_check CHECK (role IN ('manager', 'sales', 'packer', 'viewer', 'custom'))");
        DB::statement("ALTER TABLE invitations ADD CONSTRAINT invitations_phone_format CHECK (phone ~ '^09[0-9]{9}$')");
        DB::statement(
            'CREATE UNIQUE INDEX invitations_one_open_per_phone ON invitations (shop_id, phone) '
            .'WHERE accepted_at IS NULL AND revoked_at IS NULL'
        );

        Schema::table('invitations', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('accepted_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('created_by_membership_id')->references('id')->on('memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');
    }
};
