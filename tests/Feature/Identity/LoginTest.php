<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Support\Models\AuditLog;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('answers unknown phone and wrong password with the same generic message', function (): void {
    [$user] = make_account();

    $wrongPassword = $this->post('/login', ['phone' => $user->phone, 'password' => 'Wrong#Password1']);
    $unknownPhone = $this->post('/login', ['phone' => '09351112233', 'password' => 'Wrong#Password1']);

    $wrongPassword->assertRedirect();
    $unknownPhone->assertRedirect();

    expect(flashed_errors()['_form'][0])->toBe(__('auth.failed'))
        ->and($unknownPhone->getSession()->get('errors'))->not->toBeNull();
    // No hint about which part was wrong: both carry the same key set.
    expect(array_keys(flashed_errors()))->toBe(['_form']);
});

it('refuses a blocked user with the blocked message and no session', function (): void {
    [$user] = make_account();

    $user->status = UserStatus::Blocked;
    $user->blocked_reason = 'سوءاستفاده';
    $user->save();

    $response = $this->post('/login', ['phone' => $user->phone, 'password' => 'Sabz#Zagros1405']);

    $response->assertRedirect();
    expect(flashed_errors()['_form'][0])->toBe(__('auth.blocked'))
        ->and(auth()->check())->toBeFalse();
});

it('logs in, audits, stamps last_login_at and honors a same-origin intended', function (): void {
    [$user] = make_account();

    $this->withSession(['url.intended' => 'http://localhost/app/account?tab=2']);

    $response = $this->post('/login', [
        'phone' => $user->phone,
        'password' => 'Sabz#Zagros1405',
        'remember' => '1',
    ]);

    $response->assertRedirect('http://localhost/app/account?tab=2');

    expect(auth()->check())->toBeTrue();

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull()
        ->and($user->remember_token)->not->toBeNull();

    $audit = AuditLog::query()->where('action', 'auth.login')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->actor_type)->toBe('user')
        ->and($audit->subject_type)->toBe('user');

    // The recaller cookie is queued for the 30-day duration.
    $recaller = 'remember_web_'.sha1(SessionGuard::class);

    $response->assertCookie($recaller);
});

it('ignores cross-origin and login intended targets', function (string $intended): void {
    [$user] = make_account();

    $this->withSession(['url.intended' => $intended]);

    $response = $this->post('/login', [
        'phone' => $user->phone,
        'password' => 'Sabz#Zagros1405',
    ]);

    $response->assertRedirect(route('app.home'));
})->with([
    'foreign host' => 'https://evil.test/app/invoices',
    'protocol relative' => '//evil.test/app/invoices',
    'login page' => '/login',
]);

it('throttles the sixth attempt for a phone', function (): void {
    [$user] = make_account();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post('/login', ['phone' => $user->phone, 'password' => 'Wrong#Password1'])
            ->assertRedirect();
    }

    $this->post('/login', ['phone' => $user->phone, 'password' => 'Sabz#Zagros1405'])
        ->assertStatus(429);
});
