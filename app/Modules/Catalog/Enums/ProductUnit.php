<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

/**
 * The product units (S10 3.5, registry key product.unit): countable
 * only in v1 — quantities on invoices are integers. Weight and
 * volume are deliberately out until the pilot proves otherwise.
 */
enum ProductUnit: string
{
    case Piece = 'piece';
    case Pack = 'pack';
    case Box = 'box';
    case Pair = 'pair';
    case Set = 'set';
}
