<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Enums;

/**
 * Shop lifecycle (S08 3.1, registry key shop.status). blocked shows
 * its reason to the seller; archived is terminal and silent.
 */
enum ShopStatus: string
{
    case Active = 'active';
    case Blocked = 'blocked';
    case Archived = 'archived';
}
