<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Business and System Error Messages
    |--------------------------------------------------------------------------
    |
    | Stable error codes (docs/02-COPY-GUIDE section 4) thrown through
    | BusinessRuleException and the central error renderer (S05). Keys are
    | the stable codes; values are safe, user-facing Persian messages.
    |
    | Structure (populated by the sections that introduce each code):
    |
    |   'SESSION_EXPIRED' => '...',
    |   'PERMISSION_DENIED' => '...',
    |   'RATE_LIMITED' => '... :seconds ...',
    |   'NETWORK_OFFLINE' => '...',
    |   'NETWORK_TIMEOUT' => '...',
    |   'SERVER_ERROR' => '... :error_id ...',
    |   'CONFLICT' => '...',
    |   'UPLOAD_TOO_LARGE' => '... :max ...',
    |   'UPLOAD_TYPE' => '...',
    |   'INVOICE_ALREADY_PAID' => '...',
    |   'INVOICE_EXPIRED' => '...',
    |   'CUSTOMER_PHONE_EXISTS' => '... :name ...',
    |   'CUSTOMER_DO_NOT_CONTACT' => '...',
    |   'CONTACT_DAILY_LIMIT' => '... :limit ...',
    |   'CONTACT_TOO_SOON' => '... :days ...',
    |   'SHOP_BLOCKED' => '...',
    |   'LINK_UNAVAILABLE' => '...',
    |
    */

];
