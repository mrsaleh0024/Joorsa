<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

/**
 * The status of a seller account (S07 3.1, registry key
 * user.status). A blocked account can never log in; blocking is an
 * admin action with a mandatory audited reason.
 */
enum UserStatus: string
{
    case Active = 'active';
    case Blocked = 'blocked';
}
