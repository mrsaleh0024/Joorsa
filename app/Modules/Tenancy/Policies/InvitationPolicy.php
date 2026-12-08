<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Policies\ShopOwnedPolicy;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Invitation;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Invitation policy (S08 4.12): resend/revoke need team.manage and
 * the invitation must belong to the current shop (404 otherwise,
 * never a 403 that confirms it exists).
 */
final class InvitationPolicy extends ShopOwnedPolicy
{
    public function resend(User $user, Invitation $invitation): Response
    {
        return $this->guard($invitation);
    }

    public function revoke(User $user, Invitation $invitation): Response
    {
        return $this->guard($invitation);
    }

    private function guard(Invitation $invitation): Response
    {
        if (! $this->owns($invitation)) {
            return Response::denyAsNotFound(); // another shop's row: 404
        }

        return Gate::allows(Permission::TeamManage->value)
            ? Response::allow()
            : Response::deny();
    }
}
