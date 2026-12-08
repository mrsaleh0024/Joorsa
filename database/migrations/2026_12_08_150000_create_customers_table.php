<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 | Customers (S09 3.1): tenant-owned rows behind BelongsToShop/uid.
 | Phone is unique per shop (archived included — the number stays
 | reserved) and carries the cross-shop identity hash. search_text
 | deliberately holds NO phone digits: name, tags, city, province,
 | social ids, source — searchable through pg_trgm without leaking
 | numbers to the fuzzy index.
 */
return new class extends Migration
{
    public function up(): void
    {
        // pg_trgm must actually segment Persian letters, not bytes:
        // on a database with a non-unicode LC_CTYPE every Persian
        // similarity is 0 and fuzzy search would be dead (S09 3.1).
        $similarity = DB::selectOne("select similarity('نیلوفر', 'نیلوفرا') as s")?->s;

        if ($similarity === null || (float) $similarity <= 0.0) {
            throw new RuntimeException(
                'pg_trgm cannot compare Persian text: similarity(نیلوفر, نیلوفرا) = 0. '
                .'The database needs a unicode LC_CTYPE — create it with C.UTF-8 or en_US.UTF-8.',
            );
        }

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->char('uid', 26);
            $table->unsignedBigInteger('shop_id');
            $table->char('phone', 11);
            $table->char('phone_hash', 64);
            $table->string('name', 80)->nullable();
            $table->char('recipient_phone', 11)->nullable();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('address', 500)->nullable();
            $table->char('postal_code', 10)->nullable();
            $table->string('instagram_id', 32)->nullable();
            $table->string('telegram_id', 32)->nullable();
            $table->string('bale_id', 32)->nullable();
            $table->string('eitaa_id', 32)->nullable();
            $table->jsonb('tags')->default('[]');
            $table->string('note', 1000)->nullable();
            $table->string('source_label', 60)->nullable();
            $table->string('contact_status', 16)->default('allowed');
            $table->timestampTz('contact_status_changed_at', 6)->nullable();
            $table->boolean('marketing_consent')->default(false);
            $table->timestampTz('phone_verified_at', 6)->nullable();
            $table->timestampTz('phone_suspect_at', 6)->nullable();
            $table->text('search_text')->default('');
            $table->timestampTz('archived_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->timestampTz('created_at', 6)->useCurrent();
            $table->timestampTz('updated_at', 6)->useCurrent();

            $table->unique('uid');
            $table->index(['shop_id', 'city_id']);
            $table->index('phone_hash');
            $table->index('created_by_membership_id');
        });

        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_phone_check CHECK (phone ~ '^09[0-9]{9}$')");
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_recipient_check CHECK (recipient_phone IS NULL OR recipient_phone ~ '^09[0-9]{9}$')");
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_contact_status_check CHECK (contact_status IN ('allowed', 'do_not_contact'))");
        DB::statement("ALTER TABLE customers ADD CONSTRAINT customers_postal_check CHECK (postal_code IS NULL OR postal_code ~ '^[0-9]{10}$')");
        DB::statement('ALTER TABLE customers ADD CONSTRAINT customers_geo_pair_check CHECK (city_id IS NULL OR province_id IS NOT NULL)');

        // One phone per shop — archived rows included, so a deleted
        // customer keeps the number reserved.
        DB::statement('CREATE UNIQUE INDEX customers_shop_phone ON customers (shop_id, phone)');

        // The default list page: newest not-archived per shop.
        DB::statement('CREATE INDEX customers_list ON customers (shop_id, created_at DESC, id DESC) WHERE archived_at IS NULL');
        DB::statement("CREATE INDEX customers_dnc ON customers (shop_id) WHERE contact_status = 'do_not_contact'");

        // Fuzzy search: trigram on the phone-free search text and on
        // the phone itself (full-phone lookups for masked roles);
        // tag containment through jsonb_path_ops.
        DB::statement('CREATE INDEX customers_search_trgm ON customers USING gin (search_text gin_trgm_ops)');
        DB::statement('CREATE INDEX customers_phone_trgm ON customers USING gin ((phone::text) gin_trgm_ops)');
        DB::statement('CREATE INDEX customers_tags_gin ON customers USING gin (tags jsonb_path_ops)');

        Schema::table('customers', function (Blueprint $table): void {
            $table->foreign('shop_id')->references('id')->on('shops')->cascadeOnDelete();
            $table->foreign('province_id')->references('id')->on('provinces')->restrictOnDelete();
            $table->foreign('city_id')->references('id')->on('cities')->restrictOnDelete();
            $table->foreign('created_by_membership_id')->references('id')->on('memberships')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
