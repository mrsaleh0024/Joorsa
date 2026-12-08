<?php

declare(strict_types=1);

use App\Modules\Identity\Contracts\ShopProvisioner;
use App\Modules\Identity\DTOs\NewShopData;
use App\Modules\Identity\Models\RecoveryCode;
use App\Modules\Identity\Models\User;
use App\Modules\Support\Enums\SalesProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    // The array cache carries rate limiter counters between tests
    // of the same run — start each test with a clean budget.
    cache()->flush();
});

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'کیان رضایی',
        'phone' => '۰۹۱۲۱۱۰۰۰۱۰',
        'password' => 'Sabz#Zagros1405',
        'shop_name' => 'فروشگاه سبز',
        'sales_profile' => 'apparel',
        'margin_percent' => '۲۵',
        '_ts' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        'company' => '',
    ], $overrides);
}

it('registers a user with eight recovery codes and provisions the first shop', function (): void {
    $spy = new class implements ShopProvisioner
    {
        /** @var array<int, NewShopData> */
        public array $calls = [];

        public function provision(NewShopData $data): void
        {
            $this->calls[] = $data;
        }
    };
    $this->app->instance(ShopProvisioner::class, $spy);

    $response = $this->post('/register', registerPayload());

    $response->assertRedirect(route('app.account.recovery.new'));

    $user = User::query()->where('phone', '09121100010')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('کیان رضایی')
        ->and($user->status->value)->toBe('active')
        ->and($user->phone_verified_at)->toBeNull()
        ->and($user->recoveryCodes()->count())->toBe(8)
        ->and(RecoveryCode::query()->where('user_id', $user->id)->whereNull('used_at')->count())->toBe(8)
        ->and(count($spy->calls))->toBe(1)
        ->and($spy->calls[0]->shopName)->toBe('فروشگاه سبز')
        ->and($spy->calls[0]->salesProfile)->toBe(SalesProfile::Apparel)
        ->and($spy->calls[0]->marginPercent)->toBe(25)
        ->and($spy->calls[0]->userId)->toBe($user->id);

    // Logged in right away; the raw codes travel in the encrypted flash.
    expect(auth()->check())->toBeTrue();
    expect(session('recovery_codes.pending'))->toBeString();
});

it('rejects a provisioning failure without leaving a user or codes behind', function (): void {
    $codesBefore = RecoveryCode::query()->count();
    $usersBefore = User::query()->count();
    $this->app->singleton(
        ShopProvisioner::class,
        fn () => new class implements ShopProvisioner
        {
            public function provision(NewShopData $data): void
            {
                throw new RuntimeException('shop failed');
            }
        },
    );

    $this->post('/register', registerPayload());

    expect(User::query()->where('phone', '09121100010')->exists())->toBeFalse()
        ->and(User::query()->count())->toBe($usersBefore)
        ->and(RecoveryCode::query()->count())->toBe($codesBefore);
});

it('shows the register-specific message with a duplicate phone, and the race lands there too', function (): void {
    $this->post('/register', registerPayload());

    // The first registration logged the user in; back to guest for
    // the second attempt.
    $this->post('/logout');

    $second = $this->post('/register', registerPayload(['phone' => '۰۹۱۲۱۱۰۰۰۱۰']));

    $second->assertRedirect();
    $errors = flashed_errors();
    expect($errors['phone'][0])->toBe(__('auth.register.phone_taken'));
});

it('silently rejects a honeypot violation with the generic message', function (array $payload) {
    $response = $this->post('/register', $payload);

    $response->assertRedirect();
    expect(flashed_errors()['_form'])->toContain(__('auth.error'));
    expect(User::query()->where('phone', '09121100010')->exists())->toBeFalse();
})->with([
    'company filled' => fn (): array => registerPayload(['company' => 'spam inc']),
    'token too young' => fn (): array => registerPayload(['_ts' => Crypt::encryptString((string) now()->timestamp)]),
    'token too old' => fn (): array => registerPayload(['_ts' => Crypt::encryptString((string) now()->subHours(3)->timestamp)]),
    'token forged' => fn (): array => registerPayload(['_ts' => 'not-a-cipher']),
]);

it('rejects weak passwords with their specific messages', function (string $password, string $message) {
    $response = $this->post('/register', registerPayload(['password' => $password]));

    $response->assertRedirect();
    expect(flashed_errors()['password'][0])->toBe($message);
})->with([
    'common list entry' => fn () => ['qwerty123', __('validation.password.common')],
    'ascending digit run' => fn () => ['12345678', __('validation.password.common')],
    'short tiled pattern' => fn () => ['abababab', __('validation.password.common')],
    'own phone inside' => fn () => ['x09121100010x', __('validation.password.contains_phone')],
]);

it('accepts a Persian-phrase password and normalizes Persian digits', function (): void {
    $this->post('/register', registerPayload(['password' => 'ماه خوب ۱۴۰۵']));

    expect(User::query()->where('phone', '09121100010')->exists())->toBeTrue();
});
