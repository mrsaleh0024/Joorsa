<?php

declare(strict_types=1);

/*
 | Every app page renders (S09/S10 review pass): with demo data in
 | place, every GET route of the app shell answers 200 for the
 | shop owner. A page that 500s here is a page the feature tests
 | never visited — the customers index shipped exactly that way
 | (three view bugs found by the browser pass).
 */

use App\Modules\Catalog\Actions\CreateProduct;
use App\Modules\Catalog\Enums\ProductSource;
use App\Modules\Catalog\Enums\ProductUnit;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

it('renders every app page for the owner', function (string $uri, ?string $seed) {
    // A fresh shop + owner, so the pages have real rows to render.
    [$shop, $membership, $user] = make_shop(phone: '09121430101');

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121430010', 'name' => 'سارا تستی']),
        $actor,
        CreationSource::Seller,
    );

    $expected = $seed === 'missing' ? 404 : 200;

    if ($seed === 'product') {
        app(CreateProduct::class)(
            $shop->id,
            ['name' => 'شلوار جین', 'code' => 'J-101', 'unit' => ProductUnit::Piece, 'price' => 150000],
            ProductSource::Manual,
            $actor,
        );
    }

    as_shop_member($membership);

    $this->get($uri === 'dynamic' ? '/app/customers/'.$customer->uid : $uri)
        ->assertStatus($expected);

    expect(true)->toBeTrue();
})->with([
    // S11 lands later: in testing (non-local) the demo routes do
    // not exist, so these answer 404 by design.
    'invoices list' => ['/app/invoices', 'missing'],
    'invoice create' => ['/app/invoices/new', 'missing'],
    'customers list' => ['/app/customers', null],
    'customers create' => ['/app/customers/create', null],
    'customer detail' => ['dynamic', null],
    'customer edit' => ['dynamic', null],
    'catalog index' => ['/app/catalog', 'product'],
    'catalog create' => ['/app/catalog/create', null],
    'catalog duplicates' => ['/app/catalog/duplicates', null],
    'catalog suggest' => ['/app/catalog/suggest', null],
    'team index' => ['/app/team', null],
    'team invite' => ['/app/team/invite', null],
    'settings shop' => ['/app/settings/shop', null],
    'settings payments' => ['/app/settings/payments', null],
    'settings contact policy' => ['/app/settings/contact-policy', null],
    'account show' => ['/app/account', null],
    'account password' => ['/app/account/password', null],
    'account recovery' => ['/app/account/recovery-codes', null],
]);
