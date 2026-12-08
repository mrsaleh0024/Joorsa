<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Merge suggestions (S10 3.4): the weekly job's findings. A
 | dismissed pair is never rebuilt; an existing pair is never
 | duplicated — the unique key over (shop_id, product_id,
 | duplicate_id) enforces both.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_merge_suggestions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shop_id');
            $table->unsignedBigInteger('product_id'); // the keeper
            $table->unsignedBigInteger('duplicate_id'); // the absorbed one
            $table->decimal('similarity', 3, 2);
            $table->timestampTz('dismissed_at', 6)->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();

            $table->index('shop_id');
        });

        DB::statement('CREATE UNIQUE INDEX pms_pair_unique ON product_merge_suggestions (shop_id, product_id, duplicate_id)');

        Schema::table('product_merge_suggestions', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('duplicate_id')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_merge_suggestions');
    }
};
