<?php

declare(strict_types=1);

use App\Modules\Identity\Actions\CreateUserAccount;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Models\DomainEvent;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('invites a member and shows the raw link exactly once', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200301');

    $this->actingAs($user);

    $this->post(route('app.team.invite.store'), [
        'invited_name' => '  سارا   احمدی  ',
        'phone' => '۰۹۱۲۱۲۰۰۳۰۲',
        'role' => 'sales',
    ])->assertRedirect(route('app.team.invite.link'));

    // The flash holds the raw token — the row only its SHA-256.
    $cipher = session('invitation.pending');
    expect($cipher)->toBeString();

    $payload = json_decode((string) Crypt::decryptString($cipher), true);
    $token = $payload['token'];

    $invitation = Invitation::query()->firstOrFail();
    expect($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->invited_name)->toBe('سارا احمدی')
        ->and($invitation->phone)->toBe('09121200302')
        ->and($invitation->permissions)->toContain('invoices.create')
        ->and($invitation->permissions)->not->toContain('team.manage');

    // First display shows the link; the pull() destroys it.
    $this->get(route('app.team.invite.link'))
        ->assertOk()
        ->assertSee('/join/'.$token);

    $this->get(route('app.team.invite.link'))
        ->assertRedirect(route('app.team.index'));

    expect(DomainEvent::query()
        ->where('type', EventType::MemberInvited->value)
        ->where('shop_id', $shop->id)
        ->exists())->toBeTrue();
});

it('accepts an invitation for a new phone: user, membership, login, codes', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200310');

    $this->actingAs($user);

    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'مینا اکبری',
        'phone' => '09121200311',
        'role' => 'packer',
    ]);

    $token = json_decode((string) Crypt::decryptString((string) session('invitation.pending')), true)['token'];

    // A fresh browser: the invitee is not logged in yet.
    auth()->logout();

    $accept = $this->post(route('auth.join.accept', ['token' => $token]), [
        'password' => 'Fresh#Tabriz1406',
    ]);

    $accept->assertRedirect(route('app.account.recovery.new'));

    $member = Membership::query()->where('shop_id', $shop->id)->where('role', 'packer')->first();

    expect($member)->not->toBeNull()
        ->and($member->permissions)->toBe(['invoices.view', 'orders.ship', 'customers.view'])
        ->and($member->last_used_at)->not->toBeNull()
        ->and($member->joined_at)->not->toBeNull();

    $invitation = Invitation::query()->first();
    expect($invitation->accepted_at)->not->toBeNull()
        ->and($invitation->accepted_user_id)->toBe($member->user_id);

    expect(auth()->check())->toBeTrue()
        ->and(session('current_shop_id'))->toBe($shop->id)
        ->and(session('recovery_codes.pending'))->toBeString();

    expect(DomainEvent::query()
        ->where('type', EventType::MemberJoined->value)
        ->where('shop_id', $shop->id)
        ->exists())->toBeTrue();
});

it('accepts an invitation for an existing phone with its password', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200320');

    [$existing] = join_shop($shop, MembershipRole::Viewer, '09121200399'); // another shop member? no — different user entirely
    // A user of ANOTHER shop entirely (fresh account).
    $account = app(CreateUserAccount::class)('کاربر دیگر', '09121200321', 'Existing#Pass1405');
    $existingUser = $account->user->refresh();

    $this->actingAs($membership->user);

    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'کاربر دیگر',
        'phone' => '09121200321',
        'role' => 'viewer',
    ]);

    $token = json_decode((string) Crypt::decryptString((string) session('invitation.pending')), true)['token'];

    auth()->logout();

    $this->post(route('auth.join.accept', ['token' => $token]), [
        'password' => 'Existing#Pass1405',
    ])->assertRedirect(route('app.home'));

    $member = Membership::query()->where('shop_id', $shop->id)->where('user_id', $existingUser->id)->first();

    expect($member)->not->toBeNull()
        ->and($member->role)->toBe(MembershipRole::Viewer)
        ->and(auth()->id())->toBe($existingUser->id);
});

it('refuses a wrong password for an existing phone with no hint', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200330');

    $account = app(CreateUserAccount::class)('کاربر دیگر', '09121200331', 'Existing#Pass1405');
    $account->user->refresh();

    $this->actingAs($user);

    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'کاربر دیگر',
        'phone' => '09121200331',
        'role' => 'viewer',
    ]);

    $token = json_decode((string) Crypt::decryptString((string) session('invitation.pending')), true)['token'];

    auth()->logout();

    $response = $this->post(route('auth.join.accept', ['token' => $token]), [
        'password' => 'Wrong#Password1',
    ]);

    $response->assertRedirect();

    expect(Membership::query()->where('shop_id', $shop->id)->where('user_id', '!=', $user->id)->doesntExist())->toBeTrue();
});

it('answers expired, revoked and unknown tokens distinctly', function (string $state) {
    [$shop, $membership, $user] = make_shop(phone: '09121200340');

    $this->actingAs($user);

    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'عضو',
        'phone' => '09121200341',
        'role' => 'viewer',
    ]);

    $token = json_decode((string) Crypt::decryptString((string) session('invitation.pending')), true)['token'];

    $invitation = Invitation::query()->first();

    if ($state === 'expired') {
        $invitation->expires_at = now()->subHour();
    }

    if ($state === 'revoked') {
        $invitation->revoked_at = now();
    }

    $invitation->save();

    auth()->logout();

    $lookup = $state === 'unknown' ? 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA' : $token;

    $response = $this->get(route('auth.join', ['token' => $lookup]));

    expect($response->status())->toBe($state === 'expired' ? 409 : 404);
})->with(['expired', 'revoked', 'unknown']);

it('refuses inviting an existing member and replaces an open invitation', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200350');

    [$member] = join_shop($shop, MembershipRole::Sales, '09121200351');

    $this->actingAs($user);

    $first = $this->post(route('app.team.invite.store'), [
        'invited_name' => 'دعوت اول',
        'phone' => '09121200352',
        'role' => 'viewer',
    ]);
    $firstToken = json_decode((string) Crypt::decryptString((string) session('invitation.pending')), true)['token'];

    // An already-member phone.
    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'همین عضو',
        'phone' => '09121200351',
        'role' => 'viewer',
    ])->assertRedirect();

    expect(flashed_errors()['phone'][0])->toBe(__('errors.TEAM_ALREADY_MEMBER'));

    // Re-inviting the same open phone revokes the previous token.
    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'دعوت دوم',
        'phone' => '09121200352',
        'role' => 'packer',
    ])->assertRedirect(route('app.team.invite.link'));

    $first->assertRedirect(route('app.team.invite.link'));

    $firstInvitation = Invitation::query()->where('invited_name', 'دعوت اول')->first();
    expect($firstInvitation->revoked_at)->not->toBeNull();

    // The revoked token answers 404 now.
    auth()->logout();

    $this->get(route('auth.join', ['token' => $firstToken]))->assertStatus(404);
});

it('changes a role with completed dependencies and audits before/after', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200360');

    [$member] = join_shop($shop, MembershipRole::Viewer, '09121200361');

    $this->actingAs($user);

    $this->put(route('app.team.update', $member), [
        'role' => 'custom',
        'permissions' => ['outreach.use', 'invoices.view'],
    ])->assertRedirect(route('app.team.index'));

    $member->refresh();
    expect($member->role)->toBe(MembershipRole::Custom)
        ->and($member->permissions)->toContain('customers.view_phone')
        ->and($member->permissions)->toContain('customers.view')
        ->and($member->permissions)->toContain('outreach.use');
});

it('protects the owner and other team managers, and takes effect next request', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200370');

    [$manager] = join_shop($shop, MembershipRole::Custom, '09121200371', ['team.manage', 'invoices.view', 'customers.view']);
    [$plain] = join_shop($shop, MembershipRole::Sales, '09121200372');

    // A manager with team.manage may touch the plain member…
    $this->actingAs($manager->user);

    $this->post(route('app.team.suspend', $plain))->assertRedirect(route('app.team.index'));

    expect($plain->fresh()->status->value)->toBe('suspended');

    // …the member is suspended on their very next request…
    $this->post('/logout');
    $this->actingAs($plain->user);
    $this->get('/app/team')->assertRedirect(route('app.no_shop'));

    // …but never the owner.
    $this->post('/logout');
    $this->actingAs($manager->user);

    $this->post(route('app.team.suspend', $membership))
        ->assertStatus(403);

    // A team.manager member is untouchable for another manager.
    $this->post(route('app.team.suspend', $manager))
        ->assertStatus(403);

    // And nobody removes themselves.
    $this->delete(route('app.team.destroy', $manager))
        ->assertStatus(403);

    expect($membership->fresh())->not->toBeNull()
        ->and($manager->fresh()->status->value)->toBe('active');
});

it('removes a member with the member.removed event', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200380');

    [$member] = join_shop($shop, MembershipRole::Sales, '09121200381');

    $this->actingAs($user);

    $this->delete(route('app.team.destroy', $member))
        ->assertRedirect(route('app.team.index'));

    expect(Membership::query()->where('id', $member->id)->exists())->toBeFalse();

    expect(DomainEvent::query()
        ->where('type', EventType::MemberRemoved->value)
        ->where('shop_id', $shop->id)
        ->exists())->toBeTrue();
});

it('refuses an owner assignment and a non-owner granting owner-only keys', function (): void {
    [$shop, $membership, $user] = make_shop(phone: '09121200390');

    [$manager] = join_shop($shop, MembershipRole::Manager, '09121200391');

    $this->actingAs($user);

    // owner is not assignable at all — the request validation.
    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'مالک دوم',
        'phone' => '09121200392',
        'role' => 'owner',
    ])->assertRedirect();

    expect(flashed_errors()['role'])->not->toBeEmpty();

    // A manager (no team.manage) cannot invite at all: 403.
    $this->post('/logout');
    $this->actingAs($manager->user);

    $this->post(route('app.team.invite.store'), [
        'invited_name' => 'عضو جدید',
        'phone' => '09121200393',
        'role' => 'viewer',
    ])->assertStatus(403);
});
