<?php

declare(strict_types=1);

namespace App\Modules\Support\Enums;

/**
 * The audit vocabulary (S05 section 9): sensitive actions that must
 * leave a trail. Every admin.* action except admin.login carries a
 * mandatory reason.
 */
enum AuditAction: string
{
    case AuthLogin = 'auth.login';
    case AuthLogout = 'auth.logout';
    case AuthPasswordChanged = 'auth.password_changed';
    case AuthPasswordResetWithCode = 'auth.password_reset_with_code';
    case AuthRecoveryCodesRegenerated = 'auth.recovery_codes_regenerated';
    case TeamMemberRoleChanged = 'team.member_role_changed';
    case TeamMemberSuspended = 'team.member_suspended';
    case TeamMemberReactivated = 'team.member_reactivated';
    case TeamMemberRemoved = 'team.member_removed';
    case ShopSettingsChanged = 'shop.settings_changed';
    case ShopContactPolicyChanged = 'shop.contact_policy_changed';
    case CustomersExported = 'customers.exported';
    case CustomersImported = 'customers.imported';
    case CustomersDeleted = 'customers.deleted';
    case AdminLogin = 'admin.login';
    case AdminShopBlocked = 'admin.shop_blocked';
    case AdminShopUnblocked = 'admin.shop_unblocked';
    case AdminShopEdited = 'admin.shop_edited';
    case AdminShopVerified = 'admin.shop_verified';
    case AdminShopArchived = 'admin.shop_archived';
    case AdminShopPurged = 'admin.shop_purged';
    case AdminSupportAccess = 'admin.support_access';
    case AdminUserBlocked = 'admin.user_blocked';
    case AdminUserUnblocked = 'admin.user_unblocked';
    case AdminTempPasswordIssued = 'admin.temp_password_issued';
    case AdminAiSettingsChanged = 'admin.ai_settings_changed';
    case AdminFlagChanged = 'admin.flag_changed';

    /**
     * Support/admin interventions must state why they happened
     * (S05 4.3): every admin.* action except the login itself.
     */
    public function requiresReason(): bool
    {
        return $this->value !== 'admin.login'
            && str_starts_with($this->value, 'admin.');
    }
}
