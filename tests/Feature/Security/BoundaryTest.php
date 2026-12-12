<?php

declare(strict_types=1);

/*
 | Cross-tenant boundary review: every shop-scoped model route of
 | the built modules (S08 team, S09 customers, S10 catalog) must
 | answer 404 for another shop's uid — never a 403 that confirms
 | the id exists — and 403 for a member whose role lacks the
 | registry permission.
 */

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\ShopPaymentCard;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('answers 404 for another shop uid on every catalog and team route', function () {
    // The victim shop with real rows.
    [$victim, $victimOwner, $victimUser] = make_shop(phone: '09121440101');

    app(ShopContext::class)->set($victim->id);
    $victimActor = Actor::membership($victimOwner->id, '');

    $product = app(CreateProduct::class)(
        $victim->id,
        ['name' => 'محصول قربانی', 'price' => 100],
        ProductSource::Manual,
        $victimActor,
    );

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121440010']),
        $victimActor,
        CreationSource::Seller,
    );

    $victimMember = Membership::query()
        ->where('shop_id', $victim->id)
        ->where('role', 'owner')
        ->firstOrFail();

    $card = ShopPaymentCard::query()->where('shop_id', $victim->id)->first()
        ?? ShopPaymentCard::query()->create([
            'shop_id' => $victim->id,
            'card_number' => '6037997512345670',
            'holder_name' => 'قربانی',
            'bank_name' => 'ملت',
        ]);

    // The attacker: a different shop's owner.
    [$attacker, $attackerOwner, $attackerUser] = make_shop(phone: '09121440102');

    as_shop_member($attackerOwner);

    $routes = [
        ['GET', route('app.catalog.edit', $product->uid)],
        ['PUT', route('app.catalog.update', $product->uid)],
        ['POST', route('app.catalog.activate', $product->uid)],
        ['GET', route('app.customers.show', $customer->uid)],
        ['GET', route('app.customers.edit', $customer->uid)],
        ['PUT', route('app.customers.update', $customer->uid)],
        ['POST', route('app.customers.archive', $customer->uid)],
        ['GET', route('app.team.edit', $victimMember)],
        ['PUT', route('app.team.update', $victimMember)],
    ];

    foreach ($routes as [$verb, $url]) {
        expect($this->call($verb, $url)->status())
            ->toBe(404, "expected 404 for {$verb} {$url}");
    }

    // The payment card routes take the id, not the uid.
    $cardRoutes = [
        ['PUT', route('app.settings.payments.cards.update', $card)],
        ['DELETE', route('app.settings.payments.cards.destroy', $card)],
    ];

    foreach ($cardRoutes as [$verb, $url]) {
        expect($this->call($verb, $url)->status())
            ->toBe(404, "expected 404 for {$verb} {$url}");
    }
});

it('denies the write routes to a role without the permission and keeps the pages readable', function () {
    [$shop, $membership, $user] = make_shop(phone: '09121440201');

    [$viewer] = join_shop($shop, MembershipRole::Custom, '09121440202', ['customers.view']);
    as_shop_member($viewer);

    expect($this->get(route('app.customers.index'))->status())->toBe(200)
        ->and($this->get(route('app.customers.create'))->status())->toBe(403)
        ->and($this->get(route('app.catalog.index'))->status())->toBe(403)
        ->and($this->get(route('app.team.index'))->status())->toBe(403)
        ->and($this->get(route('app.settings.shop'))->status())->toBe(403);
});
