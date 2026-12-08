<?php

declare(strict_types=1);

use App\Modules\Identity\Models\RecoveryCode;
use App\Modules\Identity\Support\RecoveryCodes;
use App\Modules\Support\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    cache()->flush();
});

it('shows the codes exactly once and redirects afterwards', function (): void {
    [$user, $codes] = make_account(phone: '09121100030');

    $this->actingAs($user);

    $this->session([
        'recovery_codes.pending' => Crypt::encryptString((string) json_encode($codes)),
    ]);

    $first = $this->get(route('app.account.recovery.new'));
    $first->assertOk();
    foreach ($codes as $code) {
        $first->assertSee($code);
    }

    // Refresh or back-navigation: the flash is gone.
    $this->get(route('app.account.recovery.new'))
        ->assertRedirect(route('app.account.show'));
});

it('requires the current password to regenerate and issues fresh codes', function (): void {
    [$user, $oldCodes] = make_account(phone: '09121100031');
    $this->actingAs($user);

    $this->post(route('app.account.recovery.store'), ['current_password' => 'Wrong#Password1'])
        ->assertRedirect();
    expect(flashed_errors()['current_password'][0])->toBe(__('validation.current_password'));

    $response = $this->post(route('app.account.recovery.store'), ['current_password' => 'Sabz#Zagros1405']);
    $response->assertRedirect(route('app.account.recovery.new'));

    // Eight fresh rows, none of the old codes still hashes to one.
    $rows = RecoveryCode::query()->where('user_id', $user->id)->pluck('code_hash');
    expect($rows)->toHaveCount(8);

    $rc = app(RecoveryCodes::class);
    foreach ($oldCodes as $code) {
        expect($rows->contains($rc->hash($code)))->toBeFalse();
    }

    // The raw codes travel once through the encrypted flash.
    $cipher = session('recovery_codes.pending');
    expect($cipher)->toBeString();

    $fresh = json_decode((string) Crypt::decryptString($cipher), true);
    expect($fresh)->toHaveCount(8);

    expect(AuditLog::query()->where('action', 'auth.recovery_codes_regenerated')->exists())->toBeTrue();
});
