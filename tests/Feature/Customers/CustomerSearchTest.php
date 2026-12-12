<?php

declare(strict_types=1);

use App\Modules\Customers\Actions\ArchiveCustomer;
use App\Modules\Customers\Actions\BlockContact;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\Actions\RecordConsent;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Queries\CustomerListQuery;
use App\Modules\Customers\Queries\CustomerSearchQuery;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function seed_search_shop(): array
{
    [$shop, $membership, $user] = make_shop(phone: '09121410001');

    app(ShopContext::class)->set($shop->id);

    $actor = Actor::membership($membership->id, '');
    $create = app(CreateCustomer::class);

    $ny = $create(CustomerData::fromArray(['phone' => '09121410010', 'name' => 'نیلوفر مرادی', 'tags' => ['VIP']]), $actor, CreationSource::Seller);
    $create(CustomerData::fromArray(['phone' => '09121410011', 'name' => 'نیلوفر احمدی']), $actor, CreationSource::Seller);
    $create(CustomerData::fromArray(['phone' => '09121410012', 'name' => 'مینا کریمی']), $actor, CreationSource::Seller);

    app(BlockContact::class)($ny, $actor);

    app(RecordConsent::class)($ny, true, ConsentSource::Seller, $actor);

    return [$shop, $membership, $user, $ny];
}

it('finds the customer by name, Arabic yeh, prefix and typo', function (string $query) {
    [$shop, $membership, $user] = seed_search_shop();

    as_shop_member($membership);

    $result = app(CustomerSearchQuery::class)->search($shop->id, $query);

    // Both "نیلوفر" rows match; the winner depends on the
    // similarity ranking — every hit must be a نیلوفر though.
    expect($result['customers'])->not->toBeEmpty()
        ->and($result['customers']->pluck('search_text')->every(fn ($t) => str_contains($t, 'نیلوفر')))->toBeTrue();
})->with([
    'exact' => 'نیلوفر',
    'arabic yeh' => "نیلو\u{064A}فر",
    'prefix' => 'نیلو',
    'typo' => 'نیلفر',
]);

it('escapes ILIKE wildcards and refuses one-character input', function () {
    [$shop, $membership, $user] = seed_search_shop();

    as_shop_member($membership);
    $search = app(CustomerSearchQuery::class);

    // No crash, no wildcard surprises.
    foreach (['100%', 'a_b', '50\\'] as $query) {
        $result = $search->search($shop->id, $query);

        expect($result['truncated'])->toBeFalse();
    }

    // One character: the minimum message applies.
    $short = $search->search($shop->id, 'ن');
    expect($short['customers'])->toBeEmpty();
});

it('answers nothing for partial digits but the exact row for a full number without view_phone', function () {
    [$shop, $membership, $user, $ny] = seed_search_shop();

    [$masked] = join_shop($shop, MembershipRole::Custom, '09121410999', ['customers.view']);
    as_shop_member($masked);

    $search = app(CustomerSearchQuery::class);

    // Partial digits: nothing — no digit-by-digit fishing.
    $partial = $search->search($shop->id, '0912141');
    expect($partial['customers'])->toBeEmpty();

    // The full number: exactly the one row.
    $full = $search->search($shop->id, '09121410011');

    expect($full['customers'])->toHaveCount(1)
        ->and($full['customers'][0]->phone)->toBe('09121410011');
});

it('gives partial digit matches to roles with view_phone', function () {
    [$shop, $membership, $user] = seed_search_shop();

    as_shop_member($membership);

    $result = app(CustomerSearchQuery::class)->search($shop->id, '4567');

    // All three seed phones share the 141001 prefix — partial
    // digits match every one of them.
    $result = app(CustomerSearchQuery::class)->search($shop->id, '141001');

    expect($result['customers'])->toHaveCount(3);

    // A tighter partial narrows to the exact rows carrying it.
    $tight = app(CustomerSearchQuery::class)->search($shop->id, '1410010');

    expect($tight['customers'])->toHaveCount(1)
        ->and($tight['customers'][0]->phone)->toBe('09121410010');
});

it('filters by status chips, tags and geo, combinably', function () {
    [$shop, $membership, $user, $ny] = seed_search_shop();

    as_shop_member($membership);

    $list = app(CustomerListQuery::class);

    expect($list->list($shop->id, ['status' => 'dnc'])['customers']->pluck('phone')->all())->toBe(['09121410010'])
        ->and($list->list($shop->id, ['status' => 'consent'])['customers']->pluck('phone')->all())->toBe(['09121410010'])
        ->and($list->list($shop->id, ['status' => 'all'])['customers'])->toHaveCount(3)
        ->and($list->list($shop->id, ['status' => 'all', 'tags' => ['VIP']])['customers'])->toHaveCount(1)
        ->and($list->list($shop->id, ['status' => 'dnc', 'tags' => ['VIP']])['customers'])->toHaveCount(1)
        ->and($list->list($shop->id, ['status' => 'dnc', 'tags' => ['عمده']])['customers'])->toHaveCount(0);

    // Archived leaves "all" and shows under "archived".
    app(ArchiveCustomer::class)($ny, Actor::membership($membership->id, ''));

    expect($list->list($shop->id, ['status' => 'all'])['customers'])->toHaveCount(2)
        ->and($list->list($shop->id, ['status' => 'archived'])['customers'])->toHaveCount(1);

    // The default search still finds the OTHER نیلوفر but never
    // the archived row; the archived filter finds exactly her.
    $default = app(CustomerSearchQuery::class)->search($shop->id, 'نیلوفر', ['status' => 'all'])['customers'];

    expect($default->pluck('id'))->not->toContain($ny->id);

    $archived = app(CustomerSearchQuery::class)->search($shop->id, 'نیلوفر', ['status' => 'archived'])['customers'];

    expect($archived)->toHaveCount(1)
        ->and($archived[0]->id)->toBe($ny->id);
});

it('pages with the keyset cursor at page size and counts the filter', function () {
    [$shop, $membership, $user] = make_shop(phone: '09121410101');

    app(ShopContext::class)->set($shop->id);

    $actor = Actor::membership($membership->id, '');
    $create = app(CreateCustomer::class);

    for ($index = 0; $index < 35; $index++) {
        $create(
            CustomerData::fromArray(['phone' => '09121411'.str_pad((string) $index, 3, '0', STR_PAD_LEFT)]),
            $actor,
            CreationSource::Seller,
        );
    }

    as_shop_member($membership);
    $list = app(CustomerListQuery::class);

    config(['joorsa.customers.page_size' => 30]);

    $page1 = $list->list($shop->id, ['status' => 'all']);

    expect(count($page1['customers']))->toBe(30)
        ->and($page1['nextCursor'])->not->toBeNull()
        ->and($page1['total'])->toBe(35)
        ->and($page1['customers'][0]->phone)->toBe('09121411034'); // newest first

    $page2 = $list->list($shop->id, ['status' => 'all'], $page1['nextCursor']);

    // The second page holds the remaining five, no overlap.
    expect(count($page2['customers']))->toBe(5)
        ->and($page2['customers'][0]->phone)->toBe('09121411004')
        ->and(collect($page2['customers'])->pluck('phone'))
        ->not->toContain($page1['customers'][0]->phone);
});
