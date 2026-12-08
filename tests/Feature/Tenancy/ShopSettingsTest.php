<?php

declare(strict_types=1);

use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Models\AuditLog;
use App\Modules\Support\Services\OptimisticLock;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Queries\PaymentMethodsQuery;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('saves the profile with normalized social handles', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200201');

    $this->actingAs($user);

    $response = $this->put(route('app.settings.shop.update'), [
        'name' => 'پوشاک دیزاین',
        'sales_profile' => 'apparel',
        'default_margin_percent' => '۳۰',
        'instagram_id' => 'https://www.Instagram.com/Shop.Design/?hl=fa',
        'telegram_id' => '@BartarShop',
        'bale_id' => '',
        'eitaa_id' => 'eitaa.com/bartar',
        '_version' => OptimisticLock::version($shop),
    ]);

    $response->assertRedirect(route('app.settings.shop'));

    $shop->refresh();
    expect($shop->instagram_id)->toBe('shop.design')
        ->and($shop->telegram_id)->toBe('bartarshop')
        ->and($shop->bale_id)->toBeNull()
        ->and($shop->eitaa_id)->toBe('bartar')
        ->and($shop->default_margin_percent)->toBe(30);

    // Only the field names are audited — never the values.
    $audit = AuditLog::query()
        ->where('action', AuditAction::ShopSettingsChanged->value)
        ->where('subject_type', 'shop')
        ->where('subject_id', $shop->id)
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->meta['fields'])->toContain('instagram_id')
        ->and($audit->meta)->not->toHaveKey('values');
});

it('rejects a stale _version with CONFLICT', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200202');

    $this->actingAs($user);

    // Someone else saves first.
    $shop->name = 'دستهٔ دوم';
    $shop->save();

    $response = $this->put(route('app.settings.shop.update'), [
        'name' => 'دستهٔ اول',
        'sales_profile' => 'apparel',
        '_version' => '1000000000.000000',
    ]);

    // An HTML form gets the conflict message flashed, not a bare
    // 409 page (the API contract keeps the 409).
    $response->assertRedirect();
    expect(flashed_errors()['_form'][0])->toBe(__('errors.CONFLICT'));

    expect($shop->fresh()->name)->toBe('دستهٔ دوم');
});

it('rejects an invalid social handle with social_id', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200203');

    $this->actingAs($user);

    $response = $this->put(route('app.settings.shop.update'), [
        'name' => 'فروشگاه',
        'sales_profile' => 'apparel',
        'instagram_id' => 'نه-اینطوری!',
        '_version' => OptimisticLock::version($shop),
    ]);

    $response->assertRedirect();
    expect(flashed_errors()['instagram_id'][0])->toBe(__('validation.social_id'));
});

it('saves the contact policy with before/after audit meta', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200204');

    $this->actingAs($user);

    $response = $this->put(route('app.settings.contact_policy.update'), [
        'daily_cap' => '۴۵',
        'min_gap_days' => '۱۰',
        'hours_start' => '۱۰',
        'hours_end' => '۲۰',
    ]);

    $response->assertRedirect(route('app.settings.contact_policy'));

    $shop->refresh();
    expect($shop->contact_policy->toArray())->toBe([
        'daily_cap' => 45,
        'min_gap_days' => 10,
        'hours_start' => 10,
        'hours_end' => 20,
    ]);

    $audit = AuditLog::query()
        ->where('action', AuditAction::ShopContactPolicyChanged->value)
        ->where('subject_type', 'shop')
        ->where('subject_id', $shop->id)
        ->first();

    // jsonb does not preserve key order — compare order-insensitively.
    $sorted = static fn (array $a): array => collect($a)->sortKeys()->all();

    expect($audit)->not->toBeNull()
        ->and($sorted($audit->meta['before']))->toBe(['daily_cap' => 30, 'hours_end' => 21, 'hours_start' => 9, 'min_gap_days' => 7])
        ->and($sorted($audit->meta['after']))->toBe(['daily_cap' => 45, 'hours_end' => 20, 'hours_start' => 10, 'min_gap_days' => 10]);
});

it('rejects overnight contact hours', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200205');

    $this->actingAs($user);

    $response = $this->put(route('app.settings.contact_policy.update'), [
        'daily_cap' => '45',
        'min_gap_days' => '10',
        'hours_start' => '20',
        'hours_end' => '8',
    ]);

    $response->assertRedirect();
    expect(flashed_errors()['hours_start'][0])->toBe(__('validation.contact_hours'));
});

it('adds, copies and deletes Luhn-valid cards and refuses the rest', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200206');

    $this->actingAs($user);

    // A valid card.
    $this->post(route('app.settings.payments.cards.store'), [
        'card_number' => '۶۰۳۷۹۹۷۵۱۲۳۴۵۶۷۰',
        'holder_name' => 'نازنین کریمی',
        'bank_name' => 'ملت',
    ])->assertRedirect(route('app.settings.payments'));

    expect($shop->paymentCards()->count())->toBe(1);
    expect($shop->paymentCards()->first()->card_number)->toBe('6037997512345670');

    // Luhn-invalid: field error, nothing stored.
    $this->post(route('app.settings.payments.cards.store'), [
        'card_number' => '6037997512345671',
        'holder_name' => 'نازنین کریمی',
    ])->assertRedirect();

    expect(flashed_errors()['card_number'])->not->toBeEmpty()
        ->and($shop->paymentCards()->count())->toBe(1);

    // A duplicate of this shop: the same field error.
    $this->post(route('app.settings.payments.cards.store'), [
        'card_number' => '6037997512345670',
        'holder_name' => 'نازنین کریمی',
    ])->assertRedirect();

    expect($shop->paymentCards()->count())->toBe(1);

    // Four more distinct Luhn-valid cards make it five.
    foreach (['6219861012345673', '6274125512345670', '5022293712345671', '6221061202345676'] as $number) {
        $this->post(route('app.settings.payments.cards.store'), [
            'card_number' => $number,
            'holder_name' => 'نازنین کریمی',
        ]);
    }

    expect($shop->paymentCards()->count())->toBe(5);

    $sixth = $this->post(route('app.settings.payments.cards.store'), [
        'card_number' => '6393467012345677',
        'holder_name' => 'نازنین کریمی',
    ]);

    // The HTML form gets the limit message flashed (the API keeps
    // the 422).
    $sixth->assertRedirect();
    expect(flashed_errors()['_form'][0])->toBe(__('errors.PAYMENT_CARD_LIMIT'));

    expect($shop->paymentCards()->count())->toBe(5);

    // Delete one, then the limit opens again.
    $first = $shop->paymentCards()->orderBy('sort_order')->first();

    $this->delete(route('app.settings.payments.cards.destroy', $first))
        ->assertRedirect(route('app.settings.payments'));

    expect($shop->paymentCards()->count())->toBe(4);
});

it('saves the payment note and snapshots cards for an invoice', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200207');

    $this->actingAs($user);

    $this->put(route('app.settings.payments.update'), [
        'payment_note' => 'پرداخت با اسنپ‌پی: sn.p-p/pay',
    ])->assertRedirect(route('app.settings.payments'));

    app(ShopContext::class)->set($shop->id);

    $this->post(route('app.settings.payments.cards.store'), [
        'card_number' => '6037997512345670',
        'holder_name' => 'نازنین کریمی',
    ]);

    $snapshot = app(PaymentMethodsQuery::class)->snapshot($shop->id);

    expect($snapshot->cards)->toHaveCount(1)
        ->and($snapshot->cards[0]['card_number'])->toBe('6037997512345670')
        ->and($snapshot->note)->toBe('پرداخت با اسنپ‌پی: sn.p-p/pay');
});
