<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Payment cards (S08 3.4): plain digits, Luhn-valid — the format
 | check is digits-only; Luhn runs in the Action because Postgres
 | has no Luhn. Unique per shop; at most five rows per shop is an
 | Action-level guard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_payment_cards', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->unsignedBigInteger('shop_id');
            $table->char('card_number', 16);
            $table->string('holder_name', 60);
            $table->string('bank_name', 40)->nullable();
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->unique(['shop_id', 'card_number']);
            $table->index(['shop_id', 'sort_order']);
        });

        DB::statement('ALTER TABLE shop_payment_cards ADD CONSTRAINT shop_payment_cards_digits_check CHECK (card_number ~ \'^[0-9]{16}$\')');

        Schema::table('shop_payment_cards', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_payment_cards');
    }
};
