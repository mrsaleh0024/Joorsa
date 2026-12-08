<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\RecordProductSales;
use App\Modules\Catalog\Actions\ResolveProductsForItems;
use App\Modules\Catalog\Actions\UpdateProduct;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Enums\ProductUnit;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPriceChange;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

function catalog_shop(): array
{
    [$shop, $membership, $user] = make_shop(phone: '09121610001');

    app(ShopContext::class)->set($shop->id);

    return [$shop, $membership, $user, Actor::membership($membership->id, '')];
}

it('treats ZWNJ, space and Arabic Keh spellings as the same name', function () {
    [$shop, $membership, $user, $actor] = catalog_shop();

    $create = app(CreateProduct::class);

    $create($shop->id, ['name' => 'رژ لب', 'price' => 100_000], ProductSource::Manual, $actor);

    foreach (['رژ‌لب', 'رژ لب ', 'رژ لب'] as $same) {
        try {
            $create($shop->id, ['name' => $same, 'price' => 120_000], ProductSource::Manual, $actor);

            $this->fail("'{$same}' must collide with 'رژ لب'");
        } catch (BusinessRuleException $e) {
            expect($e->errorCode->value)->toBe('PRODUCT_EXISTS')
                ->and($e->meta['product_uid'])->not->toBeEmpty();
        }
    }

    // Arabic Keh «كرم» == «کرم».
    $create($shop->id, ['name' => 'کرم', 'price' => 50_000], ProductSource::Manual, $actor);

    try {
        $create($shop->id, ['name' => 'كرم', 'price' => 60_000], ProductSource::Manual, $actor);

        $this->fail('Arabic Keh must collide');
    } catch (BusinessRuleException $e) {
        expect($e->errorCode->value)->toBe('PRODUCT_EXISTS');
    }

    // The same name is free in ANOTHER shop.
    [$otherShop, $otherMembership, , $otherActor] = catalog_shop2();

    $elsewhere = app(CreateProduct::class)($otherShop->id, ['name' => 'رژ لب', 'price' => 100_000], ProductSource::Manual, $otherActor);

    // The ambient context is the OTHER shop now — count through
    // the ledger directly.
    expect($elsewhere->shop_id)->toBe($otherShop->id)
        ->and(DB::table('products')->where('shop_id', $shop->id)->count())->toBe(2)
        ->and(DB::table('products')->where('shop_id', $otherShop->id)->count())->toBe(1);
});

function catalog_shop2(): array
{
    [$shop, $membership, $user] = make_shop(phone: '09121610002');

    app(ShopContext::class)->set($shop->id);

    return [$shop, $membership, $user, Actor::membership($membership->id, '')];
}

it('normalizes Persian-digit and separated prices and rejects out-of-range ones', function () {
    [$shop, $membership, $user, $actor] = catalog_shop();

    $this->actingAs($user);

    $ok = $this->post(route('app.catalog.store'), [
        'name' => 'سرم ویتامین',
        'price' => '۱۲۰٬۰۰۰',
        'unit' => 'piece',
    ]);

    $ok->assertRedirect();
    expect(Product::query()->where('name', 'سرم ویتامین')->first()->price)->toBe(120000);

    $ok2 = $this->post(route('app.catalog.store'), [
        'name' => 'ماسک مو',
        'price' => '120,000',
        'unit' => 'pack',
    ]);

    $ok2->assertRedirect();
    expect(Product::query()->where('name', 'ماسک مو')->first()->price)->toBe(120000);

    foreach (['0', '-5', '12.5', '1000000000000'] as $bad) {
        $bad = $this->post(route('app.catalog.store'), [
            'name' => 'قیمت بد '.random_int(1, 999),
            'price' => $bad,
            'unit' => 'piece',
        ]);

        $bad->assertRedirect();
        expect(flashed_errors())->toHaveKey('price');
    }

    $unit = $this->post(route('app.catalog.store'), [
        'name' => 'واحد بد',
        'price' => '5000',
        'unit' => 'liter',
    ]);

    $unit->assertRedirect();
    expect(flashed_errors())->toHaveKey('unit');

    $category = $this->post(route('app.catalog.store'), [
        'name' => 'دسته بلند',
        'price' => '5000',
        'unit' => 'piece',
        'category' => str_repeat('د', 41),
    ]);

    $category->assertRedirect();
    expect(flashed_errors())->toHaveKey('category');
});

it('creates a product with an initial price row and a product.created event, and keeps the reserved columns null', function () {
    [$shop, $membership, $user, $actor] = catalog_shop();

    $product = app(CreateProduct::class)(
        $shop->id,
        ['name' => 'رژ لب مات', 'price' => 350_000, 'unit' => ProductUnit::Piece, 'category' => 'لب'],
        ProductSource::Manual,
        $actor,
    );

    expect($product->normalized_name)->toBe('رژ لب مات')
        ->and($product->category_key)->not->toBeNull()
        ->and($product->search_text)->toContain('رژ لب مات')
        ->and($product->unit_cost)->toBeNull()
        ->and($product->sku)->toBeNull()
        ->and($product->attributes)->toBeNull()
        ->and(ProductPriceChange::query()->where('product_id', $product->id)->count())->toBe(1);

    $first = ProductPriceChange::query()->where('product_id', $product->id)->first();

    expect($first->old_price)->toBeNull()
        ->and($first->new_price)->toBe(350000);

    $event = DomainEvent::query()
        ->where('type', EventType::ProductCreated->value)
        ->where('subject_id', $product->id)
        ->first();

    expect($event)->not->toBeNull()
        ->and($event->payload['source'])->toBe('manual')
        ->and(json_encode($event->payload))->not->toContain('رژ'); // no names in the payload
});

it('learns from invoice lines: resolves, creates, reactivates and never creates on zero', function () {
    [$shop, $membership, $user, $actor] = catalog_shop();

    $existing = app(CreateProduct::class)(
        $shop->id,
        ['name' => 'رژ لب مات', 'price' => 350_000],
        ProductSource::Manual,
        $actor,
    );

    $resolve = app(ResolveProductsForItems::class);

    // Same-name lines resolve once; an existing name reuses its
    // product; a new name creates one (source=invoice) with the
    // line's price.
    $result = $resolve([
        ['name' => 'رژ لب مات', 'unitPrice' => 400_000],
        ['name' => 'رژ لب مات', 'unitPrice' => 420_000], // same name, same call
        ['name' => 'براق لب', 'unitPrice' => 120_000],
        ['name' => '   ', 'unitPrice' => 90_000], // empty after normalization
    ], ProductSource::Invoice, $actor);

    expect($result[0]['product']->id)->toBe($existing->id)
        ->and($result[1]['product']->id)->toBe($existing->id)
        ->and($result[1]['created'])->toBeFalse()
        ->and($result[2]['created'])->toBeTrue()
        ->and($result[2]['product']->price)->toBe(120000)
        ->and($result[2]['product']->source)->toBe('invoice')
        ->and($result[3]['product'])->toBeNull()
        ->and(DomainEvent::query()->where('type', EventType::ProductCreated->value)->where('subject_id', $result[2]['product']->id)->exists())->toBeTrue();

    // Zero price only BINDS: no new product, no reprice.
    $zero = $resolve([
        ['name' => 'هدیه نمونه', 'unitPrice' => 0],
        ['name' => 'رژ لب مات', 'unitPrice' => 0],
    ], ProductSource::Invoice, $actor);

    expect($zero[0]['product'])->toBeNull()
        ->and($zero[1]['product']->id)->toBe($existing->id)
        ->and($existing->fresh()->price)->toBe(350000); // untouched

    // A dormant product comes back active.
    $existing->is_active = false;
    $existing->save();

    $back = $resolve([['name' => 'رژ لب مات', 'unitPrice' => 350_000]], ProductSource::Invoice, $actor);

    expect($back[0]['product']->is_active)->toBeTrue();
});

it('records sales: counts, timestamps, reprices with history — only on demand, once per product', function () {
    [$shop, $membership, $user, $actor] = catalog_shop();

    $create = app(CreateProduct::class);

    $a = $create($shop->id, ['name' => 'شامپو', 'price' => 200_000], ProductSource::Manual, $actor);
    $b = $create($shop->id, ['name' => 'ماسک مو', 'price' => 300_000], ProductSource::Manual, $actor);

    $record = app(RecordProductSales::class);

    // Two lines of the SAME product: the last price wins, count +1.
    $record([
        ['productId' => $a->id, 'unitPrice' => 210_000],
        ['productId' => $a->id, 'unitPrice' => 220_000],
        ['productId' => $b->id, 'unitPrice' => 300_000], // same price: no history, no event
    ], 77, $actor);

    $a = $a->fresh();
    $b = $b->fresh();

    expect($a->use_count)->toBe(1)
        ->and($a->price)->toBe(220000)
        ->and($a->last_used_at)->not->toBeNull()
        ->and($b->use_count)->toBe(1)
        ->and($b->price)->toBe(300000)
        ->and($b->last_used_at)->not->toBeNull();

    // Exactly one new history row (a's reprice), none for b.
    expect(ProductPriceChange::query()->where('product_id', $a->id)->count())->toBe(2) // initial + reprice
        ->and(ProductPriceChange::query()->where('product_id', $b->id)->count())->toBe(1); // initial only

    $reprice = ProductPriceChange::query()->where('product_id', $a->id)->orderByDesc('id')->first();

    expect($reprice->old_price)->toBe(200000)
        ->and($reprice->new_price)->toBe(220000)
        ->and($reprice->source)->toBe('invoice')
        ->and($reprice->invoice_id)->toBe(77);

    $event = DomainEvent::query()
        ->where('type', EventType::ProductPriceChanged->value)
        ->where('subject_id', $a->id)
        ->first();

    expect($event->payload)->toEqualCanonicalizing(['old_price' => 200000, 'new_price' => 220000, 'source' => 'invoice']);
});

it('writes manual price history and events from the form, but nothing when the price stays', function () {
    [$shop, $membership, $user, $actor] = catalog_shop();

    $update = app(UpdateProduct::class);

    $product = app(CreateProduct::class)(
        $shop->id,
        ['name' => 'کرم ضد آفتاب', 'price' => 300_000],
        ProductSource::Manual,
        $actor,
    );

    // A name-only change: no new history, no event.
    $update($product, ['name' => 'کرم ضدآفتاب'], $actor);

    expect(ProductPriceChange::query()->where('product_id', $product->id)->count())->toBe(1)
        ->and(DomainEvent::query()->where('type', EventType::ProductPriceChanged->value)->where('subject_id', $product->id)->exists())->toBeFalse();

    // A manual reprice: history + event.
    $update($product, ['price' => 320_000], $actor);

    expect(ProductPriceChange::query()->where('product_id', $product->id)->count())->toBe(2);

    $row = ProductPriceChange::query()->where('product_id', $product->id)->orderByDesc('id')->first();

    expect($row->source)->toBe('manual');

    $event = DomainEvent::query()
        ->where('type', EventType::ProductPriceChanged->value)
        ->where('subject_id', $product->id)
        ->first();

    expect($event->payload)->toEqualCanonicalizing(['old_price' => 300000, 'new_price' => 320000, 'source' => 'manual']);
});
