<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Support\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('updates the display name through the cleaner', function (): void {
    [$user] = make_account(phone: '09121100050');
    $this->actingAs($user);

    $this->put(route('app.account.profile.update'), ['name' => '  سارا   احمدی  '])
        ->assertRedirect(route('app.account.show'));

    expect($user->fresh()->name)->toBe('سارا احمدی');
});

it('changes the password after checking the current one and the same-as-current rule', function (): void {
    [$user] = make_account(phone: '09121100051');
    $this->actingAs($user);

    $wrong = $this->put(route('app.account.password.update'), [
        'current_password' => 'Wrong#Password1',
        'password' => 'Fresh#Tehran1406',
    ]);
    $wrong->assertRedirect();
    expect(flashed_errors()['current_password'][0])->toBe(__('validation.current_password'));

    $same = $this->put(route('app.account.password.update'), [
        'current_password' => 'Sabz#Zagros1405',
        'password' => 'Sabz#Zagros1405',
    ]);
    $same->assertRedirect();
    expect(flashed_errors()['password'][0])->toBe(__('validation.password.same_as_current'));

    $ok = $this->put(route('app.account.password.update'), [
        'current_password' => 'Sabz#Zagros1405',
        'password' => 'Fresh#Tehran1406',
    ]);
    $ok->assertRedirect(route('app.account.show'));

    $user->refresh();
    expect(Hash::check('Fresh#Tehran1406', $user->password))->toBeTrue()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and(AuditLog::query()->where('action', 'auth.password_changed')->exists())->toBeTrue();
});

it('forces a must-change-password user onto the password page', function (): void {
    [$user] = make_account(phone: '09121100052');
    $user->must_change_password = true;
    $user->save();
    $this->actingAs($user);

    $this->get(route('app.home'))
        ->assertRedirect(route('app.account.password.edit'));

    // The password routes themselves stay reachable.
    $this->get(route('app.account.password.edit'))->assertOk();
});

it('logs a blocked user out on the next /app request', function (): void {
    [$user] = make_account(phone: '09121100053');
    $user->status = UserStatus::Blocked;
    $user->blocked_reason = 'بررسی';
    $user->save();

    $this->actingAs($user);

    $this->get(route('app.home'))
        ->assertRedirect(route('auth.login'));

    expect(auth()->check())->toBeFalse()
        ->and(flashed_errors()['_form'][0])->toBe(__('auth.blocked'));
});

it('bounces a logged-in user away from the guest pages', function (): void {
    [$user] = make_account(phone: '09121100054');

    $this->actingAs($user);

    $this->get(route('auth.login'))
        ->assertRedirect(route('app.home'));

    $this->post('/logout')->assertRedirect(route('auth.login'));

    expect(auth()->check())->toBeFalse();
});
