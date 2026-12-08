<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Enums;

/**
 * How a product row came to be (S10 3.5, registry key
 * product.source): typed by hand, learned from an invoice line,
 * bulk import, or the AI text tool (S30).
 */
enum ProductSource: string
{
    case Manual = 'manual';
    case Invoice = 'invoice';
    case Import = 'import';
    case Ai = 'ai';
}
