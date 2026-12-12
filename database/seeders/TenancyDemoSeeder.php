<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Identity\Actions\CreateUserAccount;
use App\Modules\Identity\Models\User;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use App\Modules\Tenancy\Models\ShopPaymentCard;
use App\Modules\Tenancy\Support\RolePresets;
use Illuminate\Database\Seeder;

/**
 * Two demo shops with three members each (S08 4.18): the owner of
 * the apparel shop doubles as the member in the household shop, so
 * the switcher has something to switch. Phones are deterministic
 * for the same reason as the identity seeder.
 */
class TenancyDemoSeeder extends Seeder
{
    public function run(): void
    {
        $creator = app(CreateUserAccount::class);

        $context = app(ShopContext::class);

        $shops = [
            [
                'name' => 'پوشاک دیزاین',
                'sales_profile' => 'apparel',
                'owner' => ['نازنین کریمی', '09121100001'],
                'members' => [
                    ['رضا محمدی', '09121100002', MembershipRole::Sales],
                    ['مینا اکبری', '09121100003', MembershipRole::Viewer],
                ],
                'cards' => [
                    ['6037997512345670', 'نازنین کریمی', 'ملت'],
                    ['6219861012345673', 'نازنین کریمی', 'سامان'],
                ],
                'social' => ['instagram_id' => 'design.apparel'],
            ],
            [
                'name' => 'لوازم خانگی برتر',
                'sales_profile' => 'durable',
                'owner' => ['حسین رضایی', '09121100004'],
                'members' => [
                    ['نازنین کریمی', '09121100001', MembershipRole::Manager], // switches shops
                ],
                'cards' => [
                    ['6274125512345670', 'حسین رضایی', 'اقتصاد نوین'],
                ],
                'social' => ['telegram_id' => 'bartar_home'],
            ],
        ];

        foreach ($shops as $config) {
            $shop = Shop::create([
                'name' => $config['name'],
                'status' => 'active',
                'sales_profile' => $config['sales_profile'],
                'referral_code' => $this->uniqueCode(),
                'contact_policy' => [
                    'daily_cap' => 30,
                    'min_gap_days' => 7,
                    'hours_start' => 9,
                    'hours_end' => 21,
                ],
                ...$config['social'],
            ]);

            $context->bypass('seed: memberships', function () use ($config, $shop, $creator): void {
                // The owner account may already exist from the
                // identity seeder (reused across shops).
                $owner = User::query()
                    ->where('phone', $config['owner'][1])
                    ->first();

                $ownerId = $owner?->id
                    ?? $creator($config['owner'][0], $config['owner'][1], 'Demo#Joorsa1405')->user->id;

                Membership::create([
                    'shop_id' => $shop->id,
                    'user_id' => $ownerId,
                    'role' => MembershipRole::Owner->value,
                    'permissions' => [],
                    'status' => MembershipStatus::Active->value,
                    'joined_at' => now(),
                    'last_used_at' => now(),
                ]);

                foreach ($config['members'] as [$name, $phone, $role]) {
                    $member = User::query()
                        ->where('phone', $phone)
                        ->first();

                    $userId = $member?->id
                        ?? $creator($name, $phone, 'Demo#Joorsa1405')->user->id;

                    Membership::create([
                        'shop_id' => $shop->id,
                        'user_id' => $userId,
                        'role' => $role->value,
                        'permissions' => array_map(
                            static fn ($p): string => $p->value,
                            RolePresets::permissions($role) ?? [],
                        ),
                        'status' => MembershipStatus::Active->value,
                        'joined_at' => now(),
                        'last_used_at' => now(),
                    ]);
                }
            });

            $context->bypass('seed: payment cards', function () use ($config, $shop): void {
                foreach ($config['cards'] as $index => [$number, $holder, $bank]) {
                    ShopPaymentCard::create([
                        'shop_id' => $shop->id,
                        'card_number' => $number,
                        'holder_name' => $holder,
                        'bank_name' => $bank,
                        'sort_order' => $index,
                    ]);
                }
            });
        }
    }

    /**
     * Deterministic-enough codes from the unambiguous alphabet.
     */
    private function uniqueCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

        do {
            $code = substr(str_shuffle($alphabet), 0, 8);

            $taken = Shop::query()->withoutGlobalScopes()
                ->where('referral_code', $code)
                ->exists();
        } while ($taken);

        return $code;
    }
}
