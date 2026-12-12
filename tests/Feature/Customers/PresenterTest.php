<?php

declare(strict_types=1);

/*
 | The presenter behavior (S09 4.3): full numbers with
 | customers.view_phone, the mask without it, the copy/tel
 | affordances disappearing, and the hidden serialization.
 */

use App\Modules\Customers\Actions\CreateCustomer;
use App\Modules\Customers\DTOs\CustomerData;
use App\Modules\Customers\Enums\CreationSource;
use App\Modules\Customers\Presenters\CustomerPresenter;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

test('the presenter masks phones without the view_phone permission', function (): void {
    $suffix = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

    [$shop, $membership, $user] = make_shop(phone: '0912130'.$suffix);

    [$member] = join_shop($shop, MembershipRole::Custom, '0912131'.$suffix, ['customers.view']);

    app(ShopContext::class)->set($shop->id);

    $customer = app(CreateCustomer::class)(
        CustomerData::fromArray(['phone' => '0912132'.$suffix, 'name' => 'نیلوفر مرادی']),
        Actor::membership($member->id, ''),
        CreationSource::Seller,
    );

    // The owner sees the full number; the masked member only the mask.
    as_shop_member($membership);

    expect(CustomerPresenter::for($customer)->phone())
        ->toBe(fa_number('0912132'.$suffix))
        ->and(CustomerPresenter::for($customer)->copyValue())
        ->toBe('0912132'.$suffix)
        ->and(CustomerPresenter::for($customer)->inputPhone())
        ->toBe('0912132'.$suffix);

    as_shop_member($member);

    $masked = CustomerPresenter::for($customer);

    expect($masked->phone())->toBe('۰۹۱۲•••'.fa_number($suffix))
        ->and($masked->copyValue())->toBeNull()
        ->and($masked->telLink())->toBeNull()
        ->and($masked->inputPhone())->toBeNull()
        ->and($customer->toArray())->not->toHaveKey('phone')
        ->and($customer->toArray())->not->toHaveKey('phone_hash')
        ->and($customer->toArray())->not->toHaveKey('recipient_phone');
});
