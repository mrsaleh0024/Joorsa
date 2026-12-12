<?php

declare(strict_types=1);

use App\Modules\Support\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('resets the password with a valid code and logs nobody in', function (): void {
    [$user, $codes] = make_account(phone: '09121100040');

    $response = $this->post(route('auth.forgot.store'), [
        'phone' => $user->phone,
        'code' => strtolower($codes[0]),
        'password' => 'Fresh#Tehran1406',
    ]);

    $response->assertRedirect(route('auth.login'));

    $user->refresh();
    expect(Hash::check('Fresh#Tehran1406', $user->password))->toBeTrue()
        ->and($user->password_changed_at)->not->toBeNull()
        ->and($user->must_change_password)->toBeFalse()
        ->and($user->recoveryCodes()->whereNull('used_at')->count())->toBe(7)
        ->and(auth()->check())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'auth.password_reset_with_code')->exists())->toBeTrue();
});

it('answers a wrong code, an unknown phone and a consumed code with the same message', function (?string $code): void {
    [$user, $codes] = make_account(phone: '09121100041');

    if ($code === null) {
        // burn the first code first
        $this->post(route('auth.forgot.store'), [
            'phone' => $user->phone,
            'code' => $codes[0],
            'password' => 'Fresh#Tehran1406',
        ]);
        $code = $codes[0];
    }

    $response = $this->post(route('auth.forgot.store'), [
        'phone' => $user->phone,
        'code' => $code,
        'password' => 'Fresh#Tehran1406',
    ]);

    $response->assertRedirect();
    expect(flashed_errors()['_form'][0])->toBe(__('auth.forgot.failed'));
})->with([
    'wrong code' => 'XXXX-XXXX-XXXX',
    'unknown phone (code ignored)' => fn () => 'ABCD-EFGH-JKMP',
    'already consumed code' => null,
]);

it('rejects a weak new password under the full policy', function (): void {
    [$user, $codes] = make_account(phone: '09121100042');

    $response = $this->post(route('auth.forgot.store'), [
        'phone' => $user->phone,
        'code' => $codes[0],
        'password' => $user->phone, // contains the user's own phone
    ]);

    $response->assertRedirect();
    expect(flashed_errors()['password'][0])->toBe(__('validation.password.contains_phone'))
        ->and(Hash::check($user->phone, $user->fresh()->password))->toBeFalse();
});
