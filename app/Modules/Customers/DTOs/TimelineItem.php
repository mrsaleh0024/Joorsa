<?php

declare(strict_types=1);

namespace App\Modules\Customers\DTOs;

use Carbon\CarbonInterface;

/**
 * One entry of the customer timeline (S09 4.9): when, an icon, a
 * localized title and an optional subtitle and link.
 */
final class TimelineItem
{
    public function __construct(
        public readonly CarbonInterface $at,
        public readonly string $icon,
        public readonly string $title,
        public readonly ?string $subtitle = null,
        public readonly ?string $href = null,
    ) {}
}
