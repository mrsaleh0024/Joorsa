<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Products (S10 3.1): the self-growing catalog. Every invoice line
 | becomes a product; the price is always the LAST sold price and
 | stays freely editable on each invoice. normalized_name (Yeh/Keh,
 | ZWNJ, digits canonicalized) is unique per shop INCLUDING
 | inactive products — a disabled product still owns its name.
 | Reserved phase-2 columns (unit_cost, sku, attributes) exist but
 | stay null in v1.
 */
return new class extends Migration
{
    public function up(): void
    {
        // pg_trgm must segment Persian letters (S09 3.1 check).
        $similarity = DB::selectOne("select similarity('نیلوفر', 'نیلوفرا') as s")?->s;

        if ($similarity === null || (float) $similarity <= 0.0) {
            throw new RuntimeException(
                'pg_trgm cannot compare Persian text: similarity(نیلوفر, نیلوفرا) = 0. '
                .'The database needs a unicode LC_CTYPE — create it with C.UTF-8 or en_US.UTF-8.',
            );
        }

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->unsignedBigInteger('shop_id');
            $table->string('name', 120);
            $table->string('normalized_name', 120);
            $table->unsignedBigInteger('price')->default(0);
            $table->string('unit', 8)->default('piece');
            $table->string('category', 40)->nullable();
            $table->string('category_key', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('source', 8)->default('manual');
            $table->unsignedInteger('use_count')->default(0);
            $table->timestampTz('last_used_at', 6)->nullable();
            $table->text('search_text')->default('');
            $table->unsignedBigInteger('unit_cost')->nullable(); // reserved, phase 2
            $table->string('sku', 40)->nullable(); // reserved
            $table->jsonb('attributes')->nullable(); // reserved (color/size/model v2)
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->index(['shop_id', 'is_active', 'use_count'], 'products_suggest_idx');
            $table->index(['shop_id', 'category_key']);
            $table->index('created_by_membership_id');
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_check CHECK (price >= 0 AND price <= 999999999999)');
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_unit_check CHECK (unit IN ('piece', 'pack', 'box', 'pair', 'set'))");
        DB::statement("ALTER TABLE products ADD CONSTRAINT products_source_check CHECK (source IN ('manual', 'invoice', 'import', 'ai'))");

        // The name identity: unique per shop over the normalized
        // form — "رژ لب" and "رژلب" are the same product.
        DB::statement('CREATE UNIQUE INDEX products_shop_normalized ON products (shop_id, normalized_name)');

        // The default list page: newest use first.
        DB::statement('CREATE INDEX products_list ON products (shop_id, last_used_at DESC, id DESC)');

        // Fuzzy search over name + aliases + category.
        DB::statement('CREATE INDEX products_search_trgm ON products USING gin (search_text gin_trgm_ops)');

        // The name identity under ILIKE/word-similarity (S10 3.1).
        DB::statement('CREATE INDEX products_name_trgm ON products USING gin (normalized_name gin_trgm_ops)');

        Schema::table('products', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('created_by_membership_id')->references('id')->on('memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
