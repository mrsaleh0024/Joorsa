<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Policies\ShopOwnedPolicy;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\ShopPaymentCard;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Payment card policy (S08 4.12): the payment settings ability plus
 * current-shop ownership of the card row.
 */
final class PaymentCardPolicy extends ShopOwnedPolicy
{
    public function update(User $user, ShopPaymentCard $card): Response
    {
        return $this->guard($card);
    }

    public function delete(User $user, ShopPaymentCard $card): Response
    {
        return $this->guard($card);
    }

    private function guard(ShopPaymentCard $card): Response
    {
        if (! $this->owns($card)) {
            return Response::denyAsNotFound(); // another shop's row: 404
        }

        return Gate::allows(Permission::ShopSettings->value)
            ? Response::allow()
            : Response::deny();
    }
}
