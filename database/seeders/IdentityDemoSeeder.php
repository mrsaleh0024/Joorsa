<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Actions\CreateUserAccount;
use Illuminate\Database\Seeder;

/**
 * Local-only demo users (S07 section 13): three sellers with one
 * shared local password (fixed, never passing through the password
 * rules — local only) and eight recovery codes each, printed to
 * the console. S08 connects them to demo shops.
 */
final class IdentityDemoSeeder extends Seeder
{
    private const PASSWORD = 'Joorsa@Demo1405';

    public function run(): void
    {
        $accounts = [
            ['نیلوفر مرادی', '09120000001'],
            ['کیان رضایی', '09120000002'],
            ['سارا احمدی', '09120000003'],
        ];

        foreach ($accounts as [$name, $phone]) {
            $account = app(CreateUserAccount::class)($name, $phone, self::PASSWORD);

            $this->command?->info(sprintf(
                '%s (%s) — رمز: %s',
                $account->user->name,
                $account->user->phone,
                self::PASSWORD,
            ));

            foreach ($account->recoveryCodes as $code) {
                $this->command?->line("  {$code}");
            }
        }
    }
}
