<?php

declare(strict_types=1);

namespace App\Modules\Tenancy;

use App\Modules\Identity\Contracts\ShopProvisioner;
use App\Modules\Identity\Models\User;
use App\Modules\Support\ModuleServiceProvider as BaseServiceProvider;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\Actions\ProvisionShop;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Enums\ShopStatus;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Models\Shop;
use App\Modules\Tenancy\Models\ShopPaymentCard;
use App\Modules\Tenancy\Policies\InvitationPolicy;
use App\Modules\Tenancy\Policies\MembershipPolicy;
use App\Modules\Tenancy\Policies\PaymentCardPolicy;
use App\Modules\Tenancy\Policies\ShopPolicy;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

class ModuleServiceProvider extends BaseServiceProvider
{
    protected function moduleName(): string
    {
        return 'Tenancy';
    }

    public function register(): void
    {
        // The per-request current shop + membership, filled by the
        // shop.member middleware; the container forgets both
        // between requests.
        $this->app->scoped(CurrentShopContext::class);

        // S08 replaces S07's Null provisioner: registration now
        // really creates the shop (this provider loads after
        // Identity on purpose).
        $this->app->singleton(
            ShopProvisioner::class,
            ProvisionShop::class,
        );
    }

    public function boot(): void
    {
        parent::boot();

        // Audit subjects and event subjects are morph aliases.
        Relation::morphMap([
            'shop' => Shop::class,
            'membership' => Membership::class,
            'invitation' => Invitation::class,
            'shop_payment_card' => ShopPaymentCard::class,
        ]);

        // Module policies (no convention path for Modules\*).
        Gate::policy(Shop::class, ShopPolicy::class);
        Gate::policy(Membership::class, MembershipPolicy::class);
        Gate::policy(Invitation::class, InvitationPolicy::class);
        Gate::policy(ShopPaymentCard::class, PaymentCardPolicy::class);

        $this->registerGateBefore();

        // The switcher sheet of the app shell (S08 4.11): the
        // user's active memberships with shop name and logo. The
        // lookup spans shops by nature and runs through a logged
        // bypass; on shopless pages (account, no-shop) this is
        // simply what the sheet shows.
        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();

            if ($user === null) {
                return;
            }

            /** @var list<array{uid: string, name: string, logo_url: ?string, role: string, current: bool, usable: bool}> $switchable */
            $switchable = app(ShopContext::class)->bypass(
                'lookup: switchable shops',
                static fn () => Membership::query()
                    ->where('user_id', $user->id)
                    ->where('status', MembershipStatus::Active->value)
                    ->with('shop:id,uid,name,logo_path,logo_updated_at,status')
                    ->orderByDesc('last_used_at')
                    ->get()
                    ->map(static function (Membership $membership) use ($view): array {
                        $isCurrent = $view->currentShop !== null
                            && $view->currentShop->id === $membership->shop_id;

                        return [
                            'uid' => $membership->shop->uid,
                            'name' => $membership->shop->name,
                            'logo_url' => $membership->shop->logoUrl(),
                            'role' => $membership->role->value,
                            'current' => $isCurrent,
                            'usable' => $membership->shop->status === ShopStatus::Active,
                        ];
                    })
                    ->values()
                    ->all(),
            );

            $view->with('switchableShops', $switchable);
        });
    }

    /**
     * The registry-key half of authorization (S08 4.2):
     * Gate::before answers ONLY for the 22 permission keys —
     * everything else (update, view, …) falls through to the model
     * policies so owner can never bypass ownership checks.
     */
    private function registerGateBefore(): void
    {
        Gate::before(function (?User $user, string $ability): ?bool {
            if (Permission::tryFrom($ability) === null) {
                return null; // not a registry key — the policy decides
            }

            if ($user === null) {
                return false;
            }

            $current = $this->app->make(CurrentShopContext::class);
            $membership = $current->membership();

            if ($membership === null || $membership->user_id !== $user->id) {
                return false;
            }

            if ($membership->status !== MembershipStatus::Active) {
                return false;
            }

            $shop = $current->shop();

            if ($shop === null || $shop->status !== ShopStatus::Active) {
                return false;
            }

            if ($membership->isOwner()) {
                return true;
            }

            return in_array($ability, $membership->permissions ?? [], true);
        });
    }
}
