<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * Membership lifecycle (S08 3.2, registry key membership.status).
 * A suspended member keeps their row but loses every request.
 */
enum MembershipStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
