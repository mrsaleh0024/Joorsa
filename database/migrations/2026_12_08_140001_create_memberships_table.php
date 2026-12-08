<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Memberships (S08 3.2): user × shop with a role and permission
 | keys. Exactly one owner per shop — enforced by a partial unique
 | index on (shop_id) WHERE role='owner'. suspended members keep
 | their row but lose every request. FK to users is RESTRICT: a
 | person with memberships is never deleted by cascade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memberships', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 10);
            $table->jsonb('permissions')->default('[]');
            $table->string('status', 10)->default('active');
            $table->timestampTz('joined_at', 6);
            $table->timestampTz('last_used_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->unique(['shop_id', 'user_id']);
            $table->index(['user_id', 'status']);
            $table->index(['shop_id', 'status']);
        });

        DB::statement("ALTER TABLE memberships ADD CONSTRAINT memberships_role_check CHECK (role IN ('owner', 'manager', 'sales', 'packer', 'viewer', 'custom'))");
        DB::statement("ALTER TABLE memberships ADD CONSTRAINT memberships_status_check CHECK (status IN ('active', 'suspended'))");
        DB::statement("ALTER TABLE memberships ADD CONSTRAINT memberships_owner_permissions_check CHECK (role != 'owner' OR permissions = '[]'::jsonb)");
        DB::statement("CREATE UNIQUE INDEX memberships_one_owner ON memberships (shop_id) WHERE role = 'owner'");

        Schema::table('memberships', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('created_by_membership_id')->references('id')->on('memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memberships');
    }
};
