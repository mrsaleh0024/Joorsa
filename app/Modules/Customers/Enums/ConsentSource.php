<?php

declare(strict_types=1);

namespace App\Modules\Customers\Enums;

/**
 * How a consent row came to be (S09 3.3, registry key
 * consent.source): the public invoice form, the seller's switch,
 * bulk import, or the customer opting out themselves.
 */
enum ConsentSource: string
{
    case PublicForm = 'public_form';
    case Seller = 'seller';
    case Import = 'import';
    case OptOut = 'opt_out';
}
