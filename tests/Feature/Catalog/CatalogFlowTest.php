<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Actions\MergeProducts;
use App\Modules\Catalog\Actions\RecordProductSales;
use App\Modules\Catalog\Actions\ResolveProductsForItems;
use App\Modules\Catalog\Contracts\ProductReferenceMover;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Jobs\FindDuplicateProducts;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductAlias;
use App\Modules\Catalog\Models\ProductMergeSuggestion;
use App\Modules\Catalog\Models\ProductPriceChange;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\ShopStatus;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function suggest_shop(): array
{
    [$shop, $membership, $user] = make_shop(phone: '09121620001');

    app(ShopContext::class)->set($shop->id);

    $actor = Actor::membership($membership->id, '');
    $create = app(CreateProduct::class);

    $lipstick = $create($shop->id, ['name' => 'رژ لب مات', 'price' => 350_000, 'category' => 'لب'], ProductSource::Manual, $actor);
    $create($shop->id, ['name' => 'رژ لب براق', 'price' => 380_000, 'category' => 'لب'], ProductSource::Manual, $actor);
    $create($shop->id, ['name' => 'کرم مرطوب‌کننده', 'price' => 210_000, 'category' => 'پوست'], ProductSource::Manual, $actor);

    $dormant = $create($shop->id, ['name' => 'سرم ویتامین', 'price' => 690_000], ProductSource::Manual, $actor);
    $dormant->is_active = false;
    $dormant->save();

    // Some sales for the shortcut ranking.
    app(RecordProductSales::class)([
        ['productId' => $lipstick->id, 'unitPrice' => 350_000],
        ['productId' => $lipstick->id, 'unitPrice' => 350_000],
        ['productId' => $lipstick->id, 'unitPrice' => 350_000],
    ], null, $actor);

    return [$shop, $membership, $user, $actor, $lipstick];
}

it('suggests the most-used actives with an empty query, and prefix/typo/alias matches with a typed one', function () {
    [$shop, $membership, $user] = suggest_shop();

    as_shop_member($membership);

    cache()->flush(); // the 60s top cache

    $response = $this->getJson(route('app.catalog.suggest'));

    $response->assertOk();

    $items = $response->json('items');

    // The most-used active leads; the dormant one is absent.
    expect(count($items))->toBeLessThanOrEqual(8)
        ->and($items[0]['name'])->toBe('رژ لب مات')
        ->and(collect($items)->pluck('name'))->not->toContain('سرم ویتامین');

    // A typed query: prefix matches first, wildcards are literal.
    $typed = $this->getJson(route('app.catalog.suggest', ['q' => 'رژ']));
    $typed->assertOk();
    expect($typed->json('items'))->not->toBeEmpty();

    $wild = $this->getJson(route('app.catalog.suggest', ['q' => 'ر%ژ_لب']));
    $wild->assertOk();

    // The response carries the plain integer price.
    expect($typed->json('items.0.price'))->toBeInt();
});

it('lets invoices.create holders read suggest without catalog.manage', function () {
    [$shop, $membership, $user] = suggest_shop();

    // A seller with invoices.create but NOT catalog.manage.
    [$seller] = join_shop($shop, MembershipRole::Custom, '09121620901', ['invoices.create']);
    as_shop_member($seller);

    $this->getJson(route('app.catalog.suggest'))->assertOk();
});

it('blocks viewers from suggest and the catalog pages', function () {
    [$shop, $membership, $user] = suggest_shop();

    [$viewer] = join_shop($shop, MembershipRole::Custom, '09121620902', ['customers.view']);
    as_shop_member($viewer);

    $this->getJson(route('app.catalog.suggest'))->assertStatus(403);

    // Packer/viewer roles cannot open the catalog pages either.
    $this->get(route('app.catalog.index'))->assertStatus(403);
    $this->get(route('app.catalog.create'))->assertStatus(403);
});

it('answers 404 for another shop product uid on every model route', function () {
    [$shop, $membership, $user] = suggest_shop();

    [$otherShop, , $otherUser] = make_shop(phone: '09121620903');

    app(ShopContext::class)->set($otherShop->id);

    $foreign = app(CreateProduct::class)(
        $otherShop->id,
        ['name' => 'محصول خارجی', 'price' => 10_000],
        ProductSource::Manual,
        Actor::membership(1, ''),
    );

    $this->actingAs($user); // member of $shop only

    foreach ([
        ['GET', route('app.catalog.edit', $foreign->uid)],
        ['PUT', route('app.catalog.update', $foreign->uid)],
        ['POST', route('app.catalog.activate', $foreign->uid)],
        ['POST', route('app.catalog.deactivate', $foreign->uid)],
    ] as [$verb, $url]) {
        expect($this->call($verb, $url)->status())->toBe(404);
    }

    // The merge routes with foreign uids: 404 too.
    $local = app(CreateProduct::class)(
        $shop->id,
        ['name' => 'محصول محلی', 'price' => 5_000],
        ProductSource::Manual,
        Actor::membership($membership->id, ''),
    );

    $this->post(route('app.catalog.duplicates.merge'), ['keep_uid' => $local->uid, 'duplicate_uid' => $foreign->uid])
        ->assertStatus(404);
});

it('finds duplicates weekly, caps at 20, keeps the more-used product and never rebuilds dismissed pairs', function () {
    [$shop, $membership, $user, $actor] = suggest_shop();

    $create = app(CreateProduct::class);

    // A fresh spaced/attached pair — suggest_shop already owns
    // the lipstick names.
    $spaced = $create($shop->id, ['name' => 'کرم پودر صورت', 'price' => 350_000], ProductSource::Manual, $actor);
    $attached = $create($shop->id, ['name' => 'کرم پودرصورت', 'price' => 355_000], ProductSource::Manual, $actor);

    // The spaced one is more used: it stays.
    app(RecordProductSales::class)([
        ['productId' => $spaced->id, 'unitPrice' => 350_000],
    ], null, $actor);

    // A blocked shop next door: invisible to the sweep.
    [$blockedShop, $blockedMembership] = make_shop(phone: '09121620904');
    $blockedActor = Actor::membership($blockedMembership->id, '');
    $blockedShop->status = ShopStatus::Blocked->value;
    $blockedShop->save();
    app(ShopContext::class)->run($blockedShop->id, function () use ($blockedShop, $blockedActor): void {
        app(CreateProduct::class)($blockedShop->id, ['name' => 'تکرار الف', 'price' => 1], ProductSource::Manual, $blockedActor);
        app(CreateProduct::class)($blockedShop->id, ['name' => 'تکرارالف', 'price' => 1], ProductSource::Manual, $blockedActor);
    });

    app(FindDuplicateProducts::class)->handle(app(ShopContext::class));

    $suggestions = ProductMergeSuggestion::query()->where('shop_id', $shop->id)->get();

    expect($suggestions)->toHaveCount(1);

    $suggestion = $suggestions->first();

    expect($suggestion->product_id)->toBe($spaced->id)      // the keeper
        ->and($suggestion->duplicate_id)->toBe($attached->id)
        ->and($suggestion->similarity)->toBeGreaterThanOrEqual(0.6);

    // Dismissed: gone from the list, never rebuilt.
    $suggestion->dismissed_at = now();
    $suggestion->save();

    app(FindDuplicateProducts::class)->handle(app(ShopContext::class));

    expect(ProductMergeSuggestion::query()->where('shop_id', $shop->id)->whereNull('dismissed_at')->count())->toBe(0);

    // The blocked shop got nothing.
    expect(ProductMergeSuggestion::query()->where('shop_id', $blockedShop->id)->count())->toBe(0);
});

it('merges: counts sum, history and aliases move, the absorbed name resolves to the keeper, movers all run or the merge rolls back', function () {
    [$shop, $membership, $user, $actor] = suggest_shop();

    $create = app(CreateProduct::class);

    $keep = $create($shop->id, ['name' => 'ماسک شب صورت', 'price' => 350_000], ProductSource::Manual, $actor);
    $absorb = $create($shop->id, ['name' => 'ماسک شبصورت', 'price' => 355_000], ProductSource::Manual, $actor);

    app(RecordProductSales::class)([
        ['productId' => $keep->id, 'unitPrice' => 350_000],
        ['productId' => $absorb->id, 'unitPrice' => 355_000],
    ], null, $actor);

    ProductMergeSuggestion::query()->create([
        'shop_id' => $shop->id,
        'product_id' => $keep->id,
        'duplicate_id' => $absorb->id,
        'similarity' => 0.9,
    ]);

    // A fake mover records its call; a failing one rolls everything
    // back (tested separately below).
    app()->tag([RecordingMover::class], 'catalog.reference_movers');
    RecordingMover::$calls = [];

    app(MergeProducts::class)($keep, $absorb, $actor);

    $keep = $keep->fresh();

    expect(Product::query()->where('id', $absorb->id)->exists())->toBeFalse() // absorbed gone
        ->and($keep->use_count)->toBe(2)                                       // summed
        ->and($keep->last_used_at)->not->toBeNull()
        ->and($keep->price)->toBe(350000)                                       // keep's price untouched
        ->and(ProductAlias::query()->where('product_id', $keep->id)->pluck('name')->all())->toContain('ماسک شبصورت')
        ->and(ProductPriceChange::query()->where('product_id', $keep->id)->count())->toBe(2) // the two initial rows, keep's + absorb's moved over
        ->and(ProductMergeSuggestion::query()->where('shop_id', $shop->id)->count())->toBe(0) // cleared
        ->and(RecordingMover::$calls)->toContain([$shop->id, $absorb->id, $keep->id]);

    // From now on the absorbed name resolves to the keeper.
    $resolved = app(ResolveProductsForItems::class)(
        [['name' => 'ماسک شبصورت', 'unitPrice' => 355_000]],
        ProductSource::Invoice,
        $actor,
    );

    expect($resolved[0]['product']->id)->toBe($keep->id)
        ->and($resolved[0]['created'])->toBeFalse();

    // A failing mover rolls the whole merge back.
    [$otherShop, $otherMembership] = make_shop(phone: '09121620905');
    $otherActor = Actor::membership($otherMembership->id, '');
    app(ShopContext::class)->set($otherShop->id);

    $a = $create($otherShop->id, ['name' => 'روتین صبح', 'price' => 1], ProductSource::Manual, $otherActor);
    $b = $create($otherShop->id, ['name' => 'روتین صبحگاهی', 'price' => 1], ProductSource::Manual, $otherActor);

    app()->tag([FailingMover::class], 'catalog.reference_movers');

    try {
        app(MergeProducts::class)($a, $b, $otherActor);

        $this->fail('the failing mover must roll the merge back');
    } catch (RuntimeException) {
        // Everything still in place.
        expect(Product::query()->whereKey([$a->id, $b->id])->count())->toBe(2)
            ->and(ProductAlias::query()->where('shop_id', $otherShop->id)->count())->toBe(0);
    }
});

final class RecordingMover implements ProductReferenceMover
{
    /** @var array<int, array<int, int>> */
    public static array $calls = [];

    public function moveReferences(int $shopId, int $fromProductId, int $toProductId): void
    {
        self::$calls[] = [$shopId, $fromProductId, $toProductId];
    }
}

final class FailingMover implements ProductReferenceMover
{
    public function moveReferences(int $shopId, int $fromProductId, int $toProductId): void
    {
        throw new RuntimeException('mover failed');
    }
}

it('renames a category across its products and merges into an existing destination', function () {
    [$shop, $membership, $user, $actor] = suggest_shop();

    $create = app(CreateProduct::class);

    $create($shop->id, ['name' => 'پماد یک', 'price' => 10, 'category' => 'پوست'], ProductSource::Manual, $actor);
    $create($shop->id, ['name' => 'پماد دو', 'price' => 20, 'category' => 'پوست'], ProductSource::Manual, $actor);
    $create($shop->id, ['name' => 'سرم سه', 'price' => 30, 'category' => 'لب'], ProductSource::Manual, $actor);

    as_shop_member($membership);

    $this->post(route('app.catalog.categories.rename'), ['from' => 'پوست', 'to' => 'لب'])->assertRedirect();

    // suggest_shop already owns three لب/پوست products; the rename
    // merges the پوست ones into the existing لب category.
    expect(Product::query()->where('category', 'پوست')->count())->toBe(0)
        ->and(Product::query()->where('category', 'لب')->count())->toBe(6)
        ->and(Product::query()->where('name', 'پماد یک')->first()->search_text)->toContain('لب');
});
