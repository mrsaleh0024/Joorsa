<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Product aliases (S10 3.2): the names that merged INTO a product
 | stay here, so a later invoice with the absorbed name resolves
 | to the surviving product. Uniqueness rides on the normalized
 | form, shop-wide.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_aliases', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('product_id');
            $table->string('name', 120);
            $table->string('normalized_name', 120);
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->index(['shop_id', 'product_id']);
        });

        DB::statement('CREATE UNIQUE INDEX product_aliases_shop_normalized ON product_aliases (shop_id, normalized_name)');

        Schema::table('product_aliases', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_aliases');
    }
};
