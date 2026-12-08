<?php

declare(strict_types=1);
use App\Modules\Identity\Actions\CreateUserAccount;
use App\Modules\Identity\DTOs\NewShopData;
use App\Modules\Identity\Models\User;
use App\Modules\Support\Enums\SalesProfile;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Actions\ProvisionShop;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use App\Modules\Tenancy\Support\PermissionDependencies;
use App\Modules\Tenancy\Support\RolePresets;

/*
 | Shared Tenancy test helpers. Loaded from Pest.php; the Feature
 | tests run against the live database with DatabaseTransactions.
 */

if (! function_exists('make_shop')) {
    /**
     * A real shop with its owner: the full S07 registration flow
     * with the real provisioner, so the owner membership, referral
     * code and shop.created event all exist.
     *
     * @return array{0: Shop, 1: Membership, 2: User}
     */
    function make_shop(string $name = 'فروشگاه تست', string $phone = '09121200001', string $password = 'Test#Joorsa1405'): array
    {
        $account = app(CreateUserAccount::class)('صاحب تست', $phone, $password);

        $user = $account->user->refresh();

        $data = new NewShopData(
            userId: $user->id,
            shopName: $name,
            salesProfile: SalesProfile::Apparel,
            marginPercent: 25,
        );

        app(ProvisionShop::class)->provision($data);

        // Reading the membership back needs no ambient shop context.
        $load = app(ShopContext::class)->bypass(
            'test: load provisioned membership',
            static fn (): array => [
                Shop::query()
                    ->whereHas('memberships', fn ($q) => $q->where('user_id', $user->id))
                    ->firstOrFail(),
                Membership::query()
                    ->where('user_id', $user->id)
                    ->firstOrFail(),
            ],
        );

        $load[1]->setRelation('shop', $load[0]);

        return [$load[0], $load[1], $user];
    }
}

if (! function_exists('join_shop')) {
    /**
     * A member joined to the given shop with the role preset.
     *
     * @return array{0: Membership, 1: User}
     */
    function join_shop(
        Shop $shop,
        MembershipRole $role,
        string $phone = '09121200010',
        array $permissions = [],
    ): array {
        $account = app(CreateUserAccount::class)('عضو تست', $phone, 'Test#Joorsa1405');

        $user = $account->user->refresh();

        $resolved = $role === MembershipRole::Custom
            ? PermissionDependencies::complete($permissions)
            : array_map(
                static fn (Permission $p): string => $p->value,
                RolePresets::permissions($role) ?? [],
            );

        $membership = app(ShopContext::class)->bypass(
            'test: join member',
            fn () => Membership::create([
                'shop_id' => $shop->id,
                'user_id' => $user->id,
                'role' => $role->value,
                'permissions' => $resolved,
                'status' => 'active',
                'joined_at' => now(),
            ]),
        );

        $membership->setRelation('shop', $shop);
        $membership->setRelation('user', $user);

        return [$membership, $user];
    }
}

if (! function_exists('as_shop_member')) {
    /**
     * Log the user in AND establish the ambient shop context for
     * direct Gate checks (no middleware ran in this test).
     */
    function as_shop_member(Membership $membership): User
    {
        $user = $membership->user;

        test()->actingAs($user);

        $shop = $membership->shop ?? app(ShopContext::class)->bypass(
            'test: membership shop',
            fn () => Shop::query()->whereKey($membership->shop_id)->firstOrFail(),
        );

        app(ShopContext::class)->set($membership->shop_id);

        app(CurrentShopContext::class)->set($shop, $membership);

        return $user;
    }
}
