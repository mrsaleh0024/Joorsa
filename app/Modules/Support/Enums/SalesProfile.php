<?php

declare(strict_types=1);

namespace App\Modules\Support\Enums;

/**
 * What a shop sells (S07 3.4, registry key shop.sales_profile) —
 * captured at registration (S07) and refined on the shop profile
 * (S08). Lives in Support on purpose: both modules consume it and
 * neither may depend on the other.
 */
enum SalesProfile: string
{
    case Consumable = 'consumable';
    case Apparel = 'apparel';
    case Durable = 'durable';
    case Other = 'other';
}
