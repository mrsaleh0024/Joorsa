<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Contracts\ShopProvisioner;
use App\Modules\Identity\DTOs\CreatedAccount;
use App\Modules\Identity\DTOs\NewShopData;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\Enums\SalesProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * The registration flow (S07 4.1): user account and first shop
 * provision inside ONE transaction — a failing provisioner rolls
 * the user and the codes back, so no half-created account
 * survives. The duplicate phone race surfaces as the same
 * register.phone_taken validation error the unique rule produces
 * (the existence leak is deliberate, throttled by the register
 * limiter).
 */
final class RegisterShopOwner
{
    /** @use InTransaction<CreatedAccount> */
    use InTransaction;

    public function __construct(
        private readonly CreateUserAccount $createUserAccount,
        private readonly ShopProvisioner $provisioner,
    ) {}

    /**
     * @param  array{name: string, phone: string, password: string, shop_name: string, sales_profile: SalesProfile, margin_percent?: int|null}  $input
     */
    public function __invoke(array $input): CreatedAccount
    {
        try {
            return $this->inTransaction(function () use ($input): CreatedAccount {
                $account = ($this->createUserAccount)(
                    $input['name'],
                    $input['phone'],
                    $input['password'],
                );

                $this->provisioner->provision(new NewShopData(
                    userId: $account->user->id,
                    shopName: $input['shop_name'],
                    salesProfile: $input['sales_profile'],
                    marginPercent: $input['margin_percent'] ?? null,
                ));

                return $account;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'phone' => __('auth.register.phone_taken'),
            ]);
        }
    }
}
