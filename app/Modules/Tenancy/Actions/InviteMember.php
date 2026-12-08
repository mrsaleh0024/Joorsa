<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\ErrorCode;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Exceptions\BusinessRuleException;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Support\Tenancy\ShopContext;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Invitation;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\PermissionDependencies;
use App\Modules\Tenancy\Support\RolePresets;

/**
 * Invite a teammate (S08 4.8): guards of 4.3 apply (only permissions
 * the inviter holds; team.manage/shop.settings are owner-only; no
 * owner assignments). A phone that is already an active/suspended
 * member fails with TEAM_ALREADY_MEMBER; an open invitation for the
 * same phone is revoked so the new link replaces it. The raw
 * 32-byte base64url token exists only in the return value — the
 * row stores its SHA-256.
 */
final class InviteMember
{
    /** @use InTransaction<array{invitation_id: int, token: string}> */
    use InTransaction;

    public function __construct(
        private readonly ShopContext $context,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @param  array<int, string>|null  $permissions  required for custom
     * @return array{invitation_id: int, token: string}
     */
    public function __invoke(string $invitedName, string $phone, MembershipRole $role, ?array $permissions): array
    {
        $actor = app(CurrentShopContext::class)->requireMembership();
        $shopId = app(CurrentShopContext::class)->requireShop()->id;

        $this->assertCanInvite($actor, $role, $permissions ?? []);

        return $this->inTransaction(function () use ($invitedName, $phone, $role, $permissions, $actor, $shopId): array {
            $alreadyMember = $this->context->bypass(
                'lookup: member check',
                fn () => Membership::query()
                    ->where('shop_id', $shopId)
                    ->where('user_id', User::query()->where('phone', $phone)->value('id'))
                    ->whereIn('status', [MembershipStatus::Active->value, MembershipStatus::Suspended->value])
                    ->exists(),
            );

            if ($alreadyMember) {
                throw new BusinessRuleException(ErrorCode::TeamAlreadyMember, field: 'phone');
            }

            // Revoke a previous open invitation for the same phone.
            $this->context->bypass(
                'update: revoke open invitation',
                fn () => Invitation::query()
                    ->where('shop_id', $shopId)
                    ->where('phone', $phone)
                    ->whereNull('accepted_at')
                    ->whereNull('revoked_at')
                    ->update(['revoked_at' => now()]),
            );

            $token = rtrim(str_replace(['+', '/'], ['-', '_'], base64_encode(random_bytes(32))), '=');

            $invitation = new Invitation([
                'shop_id' => $shopId,
                'invited_name' => Normalizer::clean($invitedName),
                'phone' => $phone,
                'role' => $role->value,
                'permissions' => $role === MembershipRole::Custom
                    ? PermissionDependencies::complete($permissions ?? [])
                    : (RolePresets::permissions($role) === null
                        ? []
                        : array_map(static fn (Permission $p): string => $p->value, RolePresets::permissions($role))),
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours((int) config('joorsa.team.invitation_ttl_hours', 72)),
                'created_by_membership_id' => $actor->id,
            ]);
            $invitation->save();

            $this->events->record(
                EventType::MemberInvited,
                $invitation,
                ['invitation_id' => $invitation->id, 'role' => $role->value],
                Actor::membership($actor->id, ''),
                $shopId,
            );

            return ['invitation_id' => $invitation->id, 'token' => $token];
        });
    }

    /**
     * The delegation guards (4.3) — the policy repeats them, the
     * action fails closed on its own.
     *
     * @param  array<int, string>  $permissions
     */
    private function assertCanInvite(Membership $actor, MembershipRole $role, array $permissions): void
    {
        if (! $actor->hasPermission(Permission::TeamManage->value)) {
            throw new BusinessRuleException(ErrorCode::PermissionDenied);
        }

        if ($role === MembershipRole::Owner) {
            throw new BusinessRuleException(ErrorCode::OwnerProtected);
        }

        if ($role === MembershipRole::Custom && $permissions === []) {
            throw new BusinessRuleException(ErrorCode::ValidationFailed, field: 'permissions');
        }

        if ($actor->isOwner()) {
            return;
        }

        // A non-owner inviter may only give what they hold, and
        // never team.manage / shop.settings.
        $grantable = array_map(static fn (Permission $p): string => $p->value, Permission::cases());

        foreach ($permissions as $key) {
            if (! in_array($key, $grantable, true)) {
                throw new BusinessRuleException(ErrorCode::ValidationFailed, field: 'permissions');
            }

            if (in_array($key, [Permission::TeamManage->value, Permission::ShopSettings->value], true)) {
                throw new BusinessRuleException(ErrorCode::OwnerProtected);
            }

            if (! $actor->hasPermission($key)) {
                throw new BusinessRuleException(ErrorCode::OwnerProtected);
            }
        }

        // A preset role may also carry keys the inviter lacks.
        if ($role !== MembershipRole::Custom) {
            $preset = RolePresets::permissions($role) ?? [];

            foreach ($preset as $key) {
                if (! $actor->hasPermission($key->value)) {
                    throw new BusinessRuleException(ErrorCode::OwnerProtected);
                }
            }
        }
    }
}
