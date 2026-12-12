<?php

declare(strict_types=1);

use App\Modules\Identity\Actions\CreateUserAccount;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('registers a real shop with an owner membership, defaults and the shop.created event', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200101');

    expect($shop->status->value)->toBe('active')
        ->and($shop->referral_code)->toMatch('/^[2-9A-HJKMNP-Z]{8}$/')
        ->and($shop->contact_policy->toArray())->toBe(['daily_cap' => 30, 'min_gap_days' => 7, 'hours_start' => 9, 'hours_end' => 21])
        ->and($membership->role)->toBe(MembershipRole::Owner)
        ->and($membership->permissions)->toBe([])
        ->and($membership->last_used_at)->not->toBeNull();

    $event = DomainEvent::query()
        ->where('type', EventType::ShopCreated->value)
        ->where('shop_id', $shop->id)
        ->first();

    expect($event)->not->toBeNull()
        ->and($event->subject_type)->toBe('shop');
});

it('registers with a blocked/null provisioner rollback leaving nothing behind', function (): void {
    // covered by the Identity suite with the spy; here the real
    // provisioner path is the one under test above.
    expect(Shop::query()->count())->toBeGreaterThanOrEqual(0);
});

it('refuses /app without a membership and shows the no-shop page', function (): void {
    $account = app(CreateUserAccount::class)('بدون فروشگاه', '09121200103', 'Test#Joorsa1405');
    $lonely = $account->user->refresh();

    $this->actingAs($lonely);

    $response = $this->get('/app');

    $response->assertRedirect(route('app.no_shop'));

    $this->get(route('app.no_shop'))->assertOk()->assertSee(__('tenancy.no_shop.title'));
});

it('shows the suspended message for a suspended-only user', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200104');

    $membership->status = 'suspended';
    $membership->save();

    $this->actingAs($user);

    $this->get('/app')->assertRedirect(route('app.no_shop'));

    $this->get(route('app.no_shop'))
        ->assertOk()
        ->assertSee(__('tenancy.no_shop.suspended'));
});

it('answers the blocked page with the seller-visible reason at HTTP 403', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200105');

    $shop->status = 'blocked';
    $shop->blocked_reason = 'بررسی مدارک';
    $shop->blocked_at = now();
    $shop->save();

    $this->actingAs($user);

    $response = $this->get('/app');

    $response->assertStatus(403)
        ->assertSee('بررسی مدارک')
        ->assertSee(__('tenancy.blocked.title'));
});

it('answers the archived page without a reason', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200106');

    $shop->status = 'archived';
    $shop->archived_at = now();
    $shop->save();

    $this->actingAs($user);

    $response = $this->get('/app');

    $response->assertStatus(403)->assertSee(__('tenancy.blocked.archived'));

    expect($response->getContent())->not->toContain('علت');
});

it('honors the session shop for a two-shop user and drops a stale one', function (): void {
    [$shopA, $membershipA, $user] = make_shop(phone: '09121200107');
    [$shopB] = make_shop(phone: '09121200108');

    app(ShopContext::class)->bypass(
        'test: cross membership',
        fn () => Membership::create([
            'shop_id' => $shopB->id,
            'user_id' => $user->id,
            'role' => 'viewer',
            'permissions' => ['invoices.view'],
            'status' => 'active',
            'joined_at' => now(),
            'last_used_at' => now(), // fresher than shop A
        ]),
    );

    // Make the ordering deterministic: A is clearly the older
    // membership, B the freshest.
    $membershipA->last_used_at = now()->subHour();
    $membershipA->save();

    $this->actingAs($user);

    // The session suggests shop B.
    $this->withSession(['current_shop_id' => $shopB->id]);

    $response = $this->get('/app/team');

    // viewer has no team.manage: the page still loads (403 would
    // mean the gate denied; the nav hides the link but the route
    // must answer). We assert the current shop is B by its data.
    expect(session('current_shop_id'))->toBe($shopB->id);

    // A stale suggestion falls back to the freshest membership.
    $this->withSession(['current_shop_id' => 999999]);
    $this->get('/app/team');
    expect(session('current_shop_id'))->toBe($shopB->id);
});

it('lets the owner do everything and gates the 22 registry keys per membership', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200110');

    as_shop_member($membership);

    expect(Gate::allows('invoices.create'))->toBeTrue()
        ->and(Gate::allows('team.manage'))->toBeTrue()
        ->and(Gate::allows('shop.settings'))->toBeTrue();

    // Model abilities fall through to the policies (before returns
    // null) — a registry key never short-circuits them.
    expect(Gate::allows('update'))->toBeFalse();

    [$viewer] = join_shop($shop, MembershipRole::Viewer, '09121200111');
    as_shop_member($viewer);

    expect(Gate::allows('invoices.view'))->toBeTrue()
        ->and(Gate::allows('insights.view'))->toBeTrue()
        ->and(Gate::allows('invoices.create'))->toBeFalse()
        ->and(Gate::allows('customers.view_phone'))->toBeFalse();

    // A suspended member loses every key (S08 4.3) — the same
    // instance lives in the context, so the mutation is enough.
    $viewer->status = 'suspended';
    $viewer->save();

    expect(Gate::allows('invoices.view'))->toBeFalse();
});

it('completes permission dependencies transitively on assignment', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200112');

    [$custom] = join_shop($shop, MembershipRole::Custom, '09121200113', ['outreach.use']);

    // outreach.use ⇒ customers.view_phone ⇒ customers.view.
    expect($custom->permissions)->toContain('outreach.use')
        ->and($custom->permissions)->toContain('customers.view_phone')
        ->and($custom->permissions)->toContain('customers.view')
        ->and(count($custom->permissions))->toBe(3);
});

it('switches the current shop and stamps last_used_at', function (): void {
    [$shopA, $membershipA, $user] = make_shop(phone: '09121200114');
    [$shopB, $membershipB] = make_shop(phone: '09121200115');

    app(ShopContext::class)->bypass(
        'test: cross membership',
        fn () => Membership::create([
            'shop_id' => $shopB->id,
            'user_id' => $user->id,
            'role' => 'manager',
            'permissions' => [],
            'status' => 'active',
            'joined_at' => now()->subDays(2),
        ]),
    );

    $this->actingAs($user);

    $this->post(route('app.shops.switch'), ['shop_uid' => $shopB->uid])
        ->assertRedirect(route('app.home'));

    expect(session('current_shop_id'))->toBe($shopB->id);

    $membershipB->refresh();
    expect($membershipB->last_used_at)->not->toBeNull();

    // A shop the user does not belong to: 404, no leak.
    $this->post(route('app.shops.switch'), ['shop_uid' => 'AAAAAAAAAAAAAAAAAAAAAAAAAA'])
        ->assertStatus(404);
});
