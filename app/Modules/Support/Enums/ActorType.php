<?php

declare(strict_types=1);

namespace App\Modules\Support\Enums;

/**
 * Actor of a domain event or audit entry (S05 section 9).
 */
enum ActorType: string
{
    case Membership = 'membership';
    case Customer = 'customer';
    case Admin = 'admin';
    case System = 'system';
    case User = 'user';
}
