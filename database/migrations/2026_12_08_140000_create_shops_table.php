<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | The tenant itself (S08 3.1): the shop. Not tenant-owned (no
 | shop_id). status/blocking stay raw columns — the admin panel
 | around them arrives with S19; blocked_reason is deliberately
 | shown TO the seller. contact_policy ships with the config
 | defaults as the database-level fallback.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->string('name', 60);
            $table->string('status', 10)->default('active');
            $table->string('blocked_reason', 255)->nullable();
            $table->timestampTz('blocked_at', 6)->nullable();
            $table->timestampTz('archived_at', 6)->nullable();
            $table->timestampTz('verified_at', 6)->nullable();
            $table->char('referral_code', 8);
            $table->string('sales_profile', 12);
            $table->unsignedSmallInteger('default_margin_percent')->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->timestampTz('logo_updated_at', 6)->nullable();
            $table->string('instagram_id', 32)->nullable();
            $table->string('telegram_id', 32)->nullable();
            $table->string('bale_id', 32)->nullable();
            $table->string('eitaa_id', 32)->nullable();
            $table->string('payment_note', 500)->nullable();
            $table->jsonb('contact_policy');
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->unique('referral_code');
            $table->index('status');
        });

        DB::statement("ALTER TABLE shops ADD CONSTRAINT shops_status_check CHECK (status IN ('active', 'blocked', 'archived'))");
        DB::statement("ALTER TABLE shops ADD CONSTRAINT shops_sales_profile_check CHECK (sales_profile IN ('consumable', 'apparel', 'durable', 'other'))");
        DB::statement('ALTER TABLE shops ADD CONSTRAINT shops_margin_check CHECK (default_margin_percent IS NULL OR (default_margin_percent BETWEEN 1 AND 99))');
        // Uppercase letters and digits without the ambiguous 0 O 1 I L.
        DB::statement("ALTER TABLE shops ADD CONSTRAINT shops_referral_format_check CHECK (referral_code ~ '^[2-9A-HJKMNP-Z]{8}$')");
        DB::statement(sprintf(
            "ALTER TABLE shops ALTER COLUMN contact_policy SET DEFAULT '%s'::jsonb",
            json_encode([
                'daily_cap' => 30,
                'min_gap_days' => 7,
                'hours_start' => 9,
                'hours_end' => 21,
            ]),
        ));
    }

    public function down(): void
    {
        DB::statement('DROP TABLE IF EXISTS shops');
    }
};
