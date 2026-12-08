<?php

declare(strict_types=1);

use App\Modules\Customers\Actions\ArchiveCustomer;
use App\Modules\Customers\Actions\BlockContact;
use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\Actions\FindOrCreateCustomer;
use App\Modules\Customers\Actions\RecordConsent;
use App\Modules\Customers\Actions\RestoreCustomer;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\ConsentSource;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Models\Consent;
use App\Modules\Customers\Models\Customer;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Province;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Models\AuditLog;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Phone\Phone;
use App\Modules\Support\Services\OptimisticLock;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

function customer_helper_suffix(): string
{
    return str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
}

it('normalizes Persian digits, +98 and 0098 to one canonical phone with hash', function (string $input) {
    [$shop, $membership, $user] = make_shop();

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => $input, 'name' => 'تست نرمال']),
        $actor,
        CreationSource::Seller,
    );

    expect($customer->phone)->toBe('09121400001')
        ->and($customer->phone_hash)->toBe(Phone::hash('09121400001'));
})->with([
    'persian digits' => '۰۹۱۲۱۴۰۰۰۰۱',
    'plus 98' => '+989121400001',
    'double zero 98' => '00989121400001',
]);

it('refuses a duplicate phone with CUSTOMER_PHONE_EXISTS', function () {
    [$shop, $membership, $user] = make_shop();

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $create = app(CreateCustomer::class);

    $create(CustomerData::fromArray(['phone' => '09121400101']), $actor, CreationSource::Seller);

    $create(CustomerData::fromArray(['phone' => '09121400101']), $actor, CreationSource::Seller);
})->throws(BusinessRuleException::class);

it('answers CUSTOMER_PHONE_EXISTS with uid and archived meta for an archived customer', function () {
    [$shop, $membership, $user] = make_shop();

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $create = app(CreateCustomer::class);
    $archive = app(ArchiveCustomer::class);

    $customer = $create(CustomerData::fromArray(['phone' => '09121400201']), $actor, CreationSource::Seller);
    $archive($customer, $actor);

    try {
        $create(CustomerData::fromArray(['phone' => '09121400201']), $actor, CreationSource::Seller);

        $this->fail('the duplicate create must throw');
    } catch (BusinessRuleException $e) {
        expect($e->errorCode->value)->toBe('CUSTOMER_PHONE_EXISTS')
            ->and($e->meta['customer_uid'])->toBe($customer->uid)
            ->and($e->meta['archived'])->toBeTrue();
    }

    // The same phone is free in ANOTHER shop.
    [$otherShop, $otherMembership, $otherUser] = make_shop(phone: '09121409902');
    app(ShopContext::class)->set($otherShop->id);
    $otherActor = Actor::membership($otherMembership->id, '');

    $elsewhere = $create(CustomerData::fromArray(['phone' => '09121400201']), $otherActor, CreationSource::Seller);

    expect($elsewhere->shop_id)->toBe($otherShop->id);
});

it('finds, fills only empty fields, restores archived customers and never clobbers', function () {
    [$shop, $membership, $user] = make_shop();

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $existing = app(CreateCustomer::class)(
        CustomerData::fromArray([
            'phone' => '09121400301',
            'name' => 'نیلوفر',
            'address' => 'آدرس فعلی',
            'tags' => ['VIP'],
            'note' => 'یادداشت',
        ]),
        $actor,
        CreationSource::Seller,
    );

    $result = app(FindOrCreateCustomer::class)(
        $shop->id,
        '09121400301',
        [
            'name' => 'نام جدید',
            'address' => 'آدرس جدید',
            'source_label' => 'اینستاگرام',
        ],
        $actor,
        false,
    );

    expect($result['created'])->toBeFalse()
        ->and($result['restored'])->toBeFalse()
        ->and($result['customer']->id)->toBe($existing->id)
        ->and($result['customer']->name)->toBe('نیلوفر')          // kept
        ->and($result['customer']->address)->toBe('آدرس فعلی')     // kept
        ->and($result['customer']->source_label)->toBe('اینستاگرام') // filled
        ->and($result['customer']->tags)->toBe(['VIP']);            // kept

    // A ticked consent form writes a public_form row; unticked
    // never revokes a previous grant.
    app(FindOrCreateCustomer::class)($shop->id, '09121400301', [], $actor, true);

    expect($existing->fresh()->marketing_consent)->toBeTrue();

    app(FindOrCreateCustomer::class)($shop->id, '09121400301', [], $actor, false);

    expect($existing->fresh()->marketing_consent)->toBeTrue(); // not revoked

    // An archived customer comes back restored with contact status intact.
    app(ArchiveCustomer::class)($existing, $actor);
    app(BlockContact::class)($existing, $actor);

    $back = app(FindOrCreateCustomer::class)($shop->id, '09121400301', [], $actor, false);

    expect($back['restored'])->toBeTrue()
        ->and($back['customer']->archived_at)->toBeNull()
        ->and($back['customer']->isDoNotContact())->toBeTrue();
});

it('archives with audit and events, restores, and keeps the number reserved', function () {
    [$shop, $membership, $user] = make_shop();

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121400401']),
        $actor,
        CreationSource::Seller,
    );

    app(ArchiveCustomer::class)($customer, $actor);

    expect($customer->fresh()->isArchived())->toBeTrue();

    $audit = AuditLog::query()
        ->where('action', AuditAction::CustomersDeleted->value)
        ->where('subject_id', $customer->id)
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->meta['mode'])->toBe('archive');

    expect(DomainEvent::query()
        ->where('type', EventType::CustomerUpdated->value)
        ->where('subject_id', $customer->id)
        ->whereJsonContains('payload->changed', 'archived_at')
        ->exists())->toBeTrue();

    // The archived row leaves the default list, not the table.
    expect(Customer::query()->notArchived()->count())->toBe(0)
        ->and(Customer::query()->count())->toBe(1);

    app(RestoreCustomer::class)($customer, $actor);

    expect($customer->fresh()->isArchived())->toBeFalse();
});

it('records consents append-only, dedupes same-value rows and syncs the column', function () {
    [$shop, $membership, $user] = make_shop();

    app(ShopContext::class)->set($shop->id);
    $actor = Actor::membership($membership->id, '');

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121400501']),
        $actor,
        CreationSource::Seller,
    );

    $record = app(RecordConsent::class);

    $record($customer, true, ConsentSource::Seller, $actor);
    $record($customer, true, ConsentSource::Seller, $actor); // same value: no row

    expect(Consent::query()->where('customer_id', $customer->id)->count())->toBe(1)
        ->and($customer->fresh()->marketing_consent)->toBeTrue();

    $record($customer, false, ConsentSource::OptOut, $actor); // real change

    $rows = Consent::query()->where('customer_id', $customer->id)->orderBy('id')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows[1]->granted)->toBeFalse()
        ->and($customer->fresh()->marketing_consent)->toBeFalse()
        ->and(DomainEvent::query()
            ->where('subject_id', $customer->id)
            ->whereJsonContains('payload->changed', 'marketing_consent')
            ->exists())->toBeTrue();

    // The ledger refuses edits and deletes.
    $row = $rows[0];

    expect(fn () => $row->update(['granted' => false]))->toThrow(LogicException::class)
        ->and(fn () => $row->delete())->toThrow(LogicException::class);
});

it('validates geo pairing, social normalization, tags and recipient', function () {
    [$shop, $membership, $user] = make_shop();

    $this->actingAs($user);

    $province = Province::query()->where('is_active', true)->firstOrFail();
    $city = City::query()->where('is_active', true)->firstOrFail();

    $response = $this->post(route('app.customers.store'), [
        'phone' => '09121400601',
        'name' => 'تست',
        'city_id' => $city->id,
        'instagram_id' => 'https://www.Instagram.com/Shop.Fan/',
        'tags' => ['VIP', 'vip ', 'عمده'],
        'marketing_consent' => '1',
    ]);

    // city without province fails; fix the pair and retry.
    $response->assertRedirect();
    expect(flashed_errors())->not->toBeEmpty();

    $ok = $this->post(route('app.customers.store'), [
        'phone' => '09121400601',
        'name' => 'تست',
        'province_id' => $city->province_id,
        'city_id' => $city->id,
        'instagram_id' => 'https://www.Instagram.com/Shop.Fan/',
        'telegram_id' => '@ShopFan',
        'tags' => ['VIP', 'vip ', 'عمده'],
        'marketing_consent' => '1',
    ]);

    $ok->assertRedirect();

    $customer = Customer::query()->where('phone', '09121400601')->firstOrFail();

    expect($customer->instagram_id)->toBe('shop.fan')
        ->and($customer->telegram_id)->toBe('shopfan')
        ->and($customer->tags)->toBe(['vip', 'عمده']) // "VIP" and "vip " collapsed into one
        ->and($customer->marketing_consent)->toBeTrue()
        ->and(Consent::query()->where('customer_id', $customer->id)->count())->toBe(1)
        ->and($customer->search_text)->toContain('تست')
        ->and($customer->search_text)->toContain('vip')
        ->and($customer->search_text)->not->toContain('09121400601');

    // The recipient may not mirror the customer's own phone.
    $same = $this->put(route('app.customers.update', $customer->uid), [
        '_method' => 'PUT',
        'recipient_phone' => '09121400601',
        '_version' => OptimisticLock::version($customer),
    ]);

    $same->assertRedirect();
    expect(flashed_errors())->toHaveKey('recipient_phone');
});

it('answers 404 for another shop customer uid on every model route', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121409903');
    [$otherShop, , $otherUser] = make_shop(phone: '09121409904');

    app(ShopContext::class)->set($otherShop->id);

    $foreign = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '09121400701']),
        Actor::membership(1, ''), // the system actor; the row's shop is what matters
        CreationSource::Seller,
    );

    $this->actingAs($user); // member of $shop only

    $routes = [
        ['GET', route('app.customers.show', $foreign->uid)],
        ['GET', route('app.customers.edit', $foreign->uid)],
        ['PUT', route('app.customers.update', $foreign->uid)],
        ['POST', route('app.customers.archive', $foreign->uid)],
        ['POST', route('app.customers.restore', $foreign->uid)],
        ['POST', route('app.customers.contact.block', $foreign->uid)],
        ['POST', route('app.customers.contact.allow', $foreign->uid)],
        ['PUT', route('app.customers.consent', $foreign->uid)],
    ];

    foreach ($routes as [$verb, $url]) {
        $response = $this->call($verb, $url);

        expect($response->status())->toBe(404, "expected 404 for {$verb} {$url}");
    }
});
