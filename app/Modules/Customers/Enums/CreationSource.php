<?php

declare(strict_types=1);

namespace App\Modules\Customers\Enums;

/**
 * Where a customer row came from (S09 3.3, registry key
 * customer.creation_source): carried in the customer.created event
 * payload, never a column.
 */
enum CreationSource: string
{
    case Seller = 'seller';
    case PublicForm = 'public_form';
    case Lead = 'lead';
    case Import = 'import';
}
