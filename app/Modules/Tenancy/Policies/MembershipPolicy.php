<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Policies\ShopOwnedPolicy;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Membership;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Membership policy (S08 4.3/4.12): the delegation guards on top
 * of team.manage —
 *   · the owner is untouchable (OWNER_PROTECTED);
 *   · nobody acts on themselves;
 *   · a member with team.manage may only be touched by the owner;
 *   · the actor may only grant permissions they hold themselves;
 *     team.manage and shop.settings are owner-only to give.
 * The target must belong to the current shop (404 otherwise).
 */
final class MembershipPolicy extends ShopOwnedPolicy
{
    public function __construct(private readonly CurrentShopContext $current) {}

    public function update(User $user, Membership $membership): Response
    {
        return $this->guard($user, $membership);
    }

    public function suspend(User $user, Membership $membership): Response
    {
        return $this->guard($user, $membership);
    }

    public function remove(User $user, Membership $membership): Response
    {
        return $this->guard($user, $membership);
    }

    /**
     * The may-grant matrix for role/permission assignment.
     *
     * @param  array<int, string>  $permissions
     */
    public function mayGrant(User $user, Membership $membership, array $permissions): bool
    {
        $actor = $this->current->membership();

        if ($actor === null || $actor->id === $membership->id) {
            return false;
        }

        $actorIsOwner = $actor->isOwner();

        // Only the owner may hand out team.manage / shop.settings.
        foreach ($permissions as $key) {
            if (in_array($key, [Permission::TeamManage->value, Permission::ShopSettings->value], true)
                && ! $actorIsOwner) {
                return false;
            }

            // Nobody grants a permission they do not hold themselves.
            if (! $actorIsOwner && ! $actor->hasPermission($key)) {
                return false;
            }
        }

        return true;
    }

    private function guard(User $user, Membership $membership): Response
    {
        $actor = $this->current->membership();

        if ($actor === null || $actor->user_id !== $user->id) {
            return Response::deny();
        }

        if ($actor->id === $membership->id) {
            return Response::deny(__('errors.OWNER_PROTECTED')); // never self
        }

        if ($membership->isOwner()) {
            return Response::deny(__('errors.OWNER_PROTECTED'));
        }

        // Touching another team.manager is owner-only.
        if ($membership->hasPermission(Permission::TeamManage->value) && ! $actor->isOwner()) {
            return Response::deny(__('errors.OWNER_PROTECTED'));
        }

        if (! Gate::allows(Permission::TeamManage->value)) {
            return Response::deny();
        }

        if (! $this->owns($membership)) {
            return Response::denyAsNotFound(); // another shop's row: 404
        }

        return Response::allow();
    }
}
