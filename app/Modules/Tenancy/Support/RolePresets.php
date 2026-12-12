<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Enums\MembershipRole;
use App\Modules\Tenancy\Enums\Permission;

/**
 * The role presets (S08 4.2): the permission set copied into the
 * membership's permissions column at assignment time. owner never
 * carries keys — Gate::before grants everything.
 */
final class RolePresets
{
    /**
     * @return array<int, Permission>|null
     */
    public static function permissions(MembershipRole $role): ?array
    {
        return match ($role) {
            MembershipRole::Owner => null, // Gate gives everything
            MembershipRole::Manager => array_values(array_filter(
                Permission::cases(),
                static fn (Permission $permission): bool => $permission !== Permission::TeamManage
                    && $permission !== Permission::ShopSettings,
            )),
            MembershipRole::Sales => [
                Permission::InvoicesView,
                Permission::InvoicesCreate,
                Permission::InvoicesSend,
                Permission::CustomersView,
                Permission::CustomersViewPhone,
                Permission::CustomersEdit,
                Permission::LeadsManage,
                Permission::OpportunitiesView,
                Permission::OpportunitiesHandle,
                Permission::OutreachUse,
                Permission::CatalogManage,
            ],
            MembershipRole::Packer => [
                Permission::InvoicesView,
                Permission::OrdersShip,
                Permission::CustomersView,
            ],
            MembershipRole::Viewer => [
                Permission::InvoicesView,
                Permission::CustomersView,
                Permission::OpportunitiesView,
                Permission::InsightsView,
            ],
            MembershipRole::Custom => null, // chosen by the owner
        };
    }
}
