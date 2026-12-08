<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Identity\Contracts\ShopProvisioner;
use App\Modules\Identity\DTOs\NewShopData;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\DTOs\ContactPolicySettings;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Enums\ShopStatus;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use RuntimeException;

/**
 * The real ShopProvisioner (S08 4.4), replacing S07's Null driver:
 * inside the registration transaction it creates the Shop (clean
 * name, sales profile, default margin, default contact policy, a
 * unique referral code with at most five attempts), the owner
 * Membership (active, stamped) and the shop.created event. A failure
 * rolls back the whole registration — no user, no shop, no
 * membership.
 */
final class ProvisionShop implements ShopProvisioner
{
    /** @use InTransaction<null> */
    use InTransaction;

    private const CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function __construct(
        private readonly ShopContext $context,
        private readonly EventRecorder $events,
    ) {}

    public function provision(NewShopData $data): void
    {
        $this->inTransaction(function () use ($data): null {
            $shop = new Shop([
                'name' => Normalizer::clean($data->shopName),
                'status' => ShopStatus::Active->value,
                'sales_profile' => $data->salesProfile,
                'default_margin_percent' => $data->marginPercent,
                'referral_code' => $this->uniqueReferralCode(),
                'contact_policy' => ContactPolicySettings::defaults(),
            ]);
            $shop->save();

            // The owner membership is created inside a bypass: there
            // is no ambient shop context yet — this call IS the one
            // establishing the tenant.
            $membership = $this->context->bypass(
                'provision: first shop',
                function () use ($shop, $data): Membership {
                    $membership = new Membership([
                        'shop_id' => $shop->id,
                        'user_id' => $data->userId,
                        'role' => MembershipRole::Owner->value,
                        'permissions' => [],
                        'status' => MembershipStatus::Active->value,
                        'joined_at' => now(),
                        'last_used_at' => now(),
                    ]);
                    $membership->save();

                    return $membership;
                },
            );

            $this->events->record(
                EventType::ShopCreated,
                $shop,
                ['sales_profile' => $data->salesProfile->value],
                Actor::user($data->userId, ''),
                $shop->id,
            );

            return null;
        });
    }

    /**
     * Eight characters from the unambiguous alphabet; up to five
     * attempts against the unique index, then a hard failure —
     * 32^8 does not collide twice in a row.
     */
    private function uniqueReferralCode(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = '';

            for ($index = 0; $index < 8; $index++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }

            $taken = Shop::query()
                ->withoutGlobalScopes()
                ->where('referral_code', $code)
                ->exists();

            if (! $taken) {
                return $code;
            }
        }

        throw new RuntimeException('Could not generate a unique referral code.');
    }
}
