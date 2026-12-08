<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Actions;

use App\Modules\Support\Actions\InTransaction;
use App\Modules\Support\DTOs\Actor;
use App\Modules\Support\Enums\AuditAction;
use App\Modules\Support\Enums\EventType;
use App\Modules\Support\Services\AuditLogger;
use App\Modules\Support\Services\EventRecorder;
use App\Modules\Tenancy\CurrentShopContext;
use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\MembershipStatus;
use App\Modules\Tenancy\Enums\Permission;
use App\Modules\Tenancy\Models\Membership;
use App\Modules\Tenancy\Support\PermissionDependencies;
use App\Modules\Tenancy\Support\RolePresets;

/**
 * Team member management (S08 4.10): change role/permissions,
 * suspend, reactivate, remove — every path audits with before/
 * after meta (roles and field names only) and takes effect on the
 * member's next request because the middleware reads the database
 * fresh every time.
 */
final class ManageMember
{
    /** @use InTransaction<null> */
    use InTransaction;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly EventRecorder $events,
    ) {}

    /**
     * @param  array<int, string>|null  $permissions
     */
    public function changeRole(Membership $member, MembershipRole $role, ?array $permissions): void
    {
        $this->inTransaction(function () use ($member, $role, $permissions): null {
            $before = $member->role->value;

            $resolved = $role === MembershipRole::Custom
                ? PermissionDependencies::complete($permissions ?? [])
                : array_map(
                    static fn (Permission $p): string => $p->value,
                    RolePresets::permissions($role) ?? [],
                );

            $member->role = $role;
            $member->permissions = $resolved;
            $member->save();

            $this->audit->log(
                AuditAction::TeamMemberRoleChanged,
                $this->actor(),
                $member->shop_id,
                $member,
                null,
                ['role_before' => $before, 'role_after' => $role->value],
            );

            return null;
        });
    }

    public function suspend(Membership $member): void
    {
        $this->setStatus($member, MembershipStatus::Suspended, AuditAction::TeamMemberSuspended);
    }

    public function reactivate(Membership $member): void
    {
        $this->setStatus($member, MembershipStatus::Active, AuditAction::TeamMemberReactivated);
    }

    public function remove(Membership $member): void
    {
        $this->inTransaction(function () use ($member): null {
            $role = $member->role->value;

            $this->events->record(
                EventType::MemberRemoved,
                $member,
                ['membership_id' => $member->id, 'role' => $role],
                $this->actor(),
                $member->shop_id,
            );

            $member->delete();

            $this->audit->log(
                AuditAction::TeamMemberRemoved,
                $this->actor(),
                $member->shop_id,
                null,
                null,
                ['role' => $role],
            );

            return null;
        });
    }

    private function setStatus(Membership $member, MembershipStatus $status, AuditAction $action): void
    {
        $this->inTransaction(function () use ($member, $status, $action): null {
            $member->status = $status;
            $member->save();

            $this->audit->log(
                $action,
                $this->actor(),
                $member->shop_id,
                $member,
                null,
                ['status' => $status->value],
            );

            return null;
        });
    }

    private function actor(): Actor
    {
        $membership = app(CurrentShopContext::class)->requireMembership();

        return Actor::membership($membership->id, '');
    }
}
