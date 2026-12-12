<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | The consent ledger (S09 3.2): append-only by design — no
 | updated_at, no edits, no deletes through the model. The LAST row
 | per (customer_id, kind) decides and customers.marketing_consent
 | is synced in the same transaction as the row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('customer_id');
            $table->string('kind', 12)->default('marketing');
            $table->boolean('granted');
            $table->string('source', 12);
            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->unsignedBigInteger('recorded_by_membership_id')->nullable();
            $table->timestampTz('recorded_at', 6)->useCurrent();

        });

        DB::statement('CREATE INDEX consents_customer_latest ON consents (customer_id, kind, recorded_at DESC)');

        DB::statement("ALTER TABLE consents ADD CONSTRAINT consents_kind_check CHECK (kind IN ('marketing'))");
        DB::statement("ALTER TABLE consents ADD CONSTRAINT consents_source_check CHECK (source IN ('public_form', 'seller', 'import', 'opt_out'))");

        Schema::table('consents', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('recorded_by_membership_id')->references('id')->on('memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consents');
    }
};
