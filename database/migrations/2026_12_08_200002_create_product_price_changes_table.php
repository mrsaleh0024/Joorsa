<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | The price history (S10 3.3): append-only. old_price NULL marks
 | the initial registration. invoice_id carries NO foreign key on
 | purpose — S11 adds the constraint when invoices exist (the
 | spec's reserved-column pattern, in reverse).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_price_changes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('old_price')->nullable();
            $table->unsignedBigInteger('new_price');
            $table->string('source', 8);
            $table->unsignedBigInteger('invoice_id')->nullable(); // FK comes with S11
            $table->unsignedBigInteger('changed_by_membership_id')->nullable();
            $table->timestampTz('changed_at', 6)->useCurrent();

            $table->index('shop_id');
            $table->index('changed_by_membership_id');
        });

        DB::statement("ALTER TABLE product_price_changes ADD CONSTRAINT ppc_source_check CHECK (source IN ('manual', 'invoice', 'import', 'ai'))");
        DB::statement('CREATE INDEX ppc_product_latest ON product_price_changes (product_id, changed_at DESC)');

        Schema::table('product_price_changes', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('changed_by_membership_id')->references('id')->on('memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_changes');
    }
};
