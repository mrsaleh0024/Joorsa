<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Joorsa Application Configuration
    |--------------------------------------------------------------------------
    |
    | The single place (besides the other config files) where environment
    | variables are read. Application code must use config() values and
    | must never call env() directly (MASTER doc section 14).
    |
    */

    // Timezone used to render dates to users; storage stays UTC.
    'display_timezone' => env('DISPLAY_TIMEZONE', 'Asia/Tehran'),

    // Super admin panel (S19/S31). The path must stay unguessable.
    'admin' => [

        // Secret URL segment of the admin panel.
        'path' => env('ADMIN_PATH', 'panel'),

        // Super admin username.
        'username' => env('ADMIN_USERNAME'),

        // bcrypt hash of the super admin password (php artisan joorsa:admin-hash).
        'password_hash' => env('ADMIN_PASSWORD_HASH'),

        // Optional comma-separated allowlist of client IPs.
        'allowed_ips' => env('ADMIN_ALLOWED_IPS'),

    ],

    // Days a "remember me" session stays valid.
    'remember_days' => (int) env('REMEMBER_DAYS', 30),

    // Phone verification (OTP) points; disabled until a verifier driver exists.
    'phone_verification' => [

        // Whether phone verification is enabled at all (S07+).
        'enabled' => (bool) env('PHONE_VERIFICATION_ENABLED', false),

    ],

    // Upload handling (payment proofs, shop logos).
    'upload' => [

        // Maximum accepted upload size in kilobytes.
        'max_kb' => (int) env('UPLOAD_MAX_KB', 6144),

    ],

    // Public invoice links.
    'link' => [

        // Length of the random base62 share code.
        'code_length' => 12,

    ],

    // Contact policy defaults (MASTER doc section 4, enforced from S17).
    'contact_policy' => [

        // Maximum follow-ups per shop per day.
        'daily_cap' => 30,

        // Minimum days between two contacts to the same customer.
        'min_gap_days' => 7,

        // Allowed contact window in local hours [from, to].
        'hours' => [9, 21],

    ],

];
