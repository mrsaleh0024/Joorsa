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

    // HMAC key for phone hashing (64-hex Phone::hash). At least 32
    // characters in production — boot fails otherwise. Never rotate
    // after launch: hashes identify the same person across shops.
    'phone_hash_key' => env('PHONE_HASH_KEY'),

    // Named rate limiter defaults (S05 4.7); keys never contain raw
    // numbers, only hashes/ids.
    'rate_limits' => [

        // login: 5/min per (phone hash + ip) and 20/min per ip.
        'login' => [
            'per_minute' => 5,
            'ip_per_minute' => 20,
        ],

        // register: 3/hour per ip.
        'register' => [
            'per_hour' => 3,
        ],

        // password-reset: 5/15min per (phone hash + ip) and 10/hour per ip.
        'password_reset' => [
            'per_15min' => 5,
            'per_hour' => 10,
        ],

        // invitation-accept: 10/15min per ip.
        'invitation_accept' => [
            'per_15min' => 10,
        ],

        // public-view: 120/min per ip and 60/min per (ip + code).
        'public_view' => [
            'per_minute' => 120,
            'code_per_minute' => 60,
        ],

        // public-submit: 15/10min per (ip + code) and 60/hour per ip.
        'public_submit' => [
            'per_10min' => 15,
            'per_hour' => 60,
        ],

        // uploads: 20/min per user, 6/10min per (ip + code) for guests.
        'uploads' => [
            'user_per_minute' => 20,
            'guest_per_10min' => 6,
        ],

        // search: 60/min per user or ip.
        'search' => [
            'per_minute' => 60,
        ],

        // export: 5/hour per membership (S08 wires the membership id).
        'export' => [
            'per_hour' => 5,
        ],

        // admin-login: 5/15min per ip and 10/hour per ip.
        'admin_login' => [
            'per_15min' => 5,
            'per_hour' => 10,
        ],

        // healthz: 60/min per ip.
        'healthz' => [
            'per_minute' => 60,
        ],

        // csrf-token: 30/min per ip.
        'csrf_token' => [
            'per_minute' => 30,
        ],

        // static assets (offline, speculation-rules): 120/min per ip.
        'static' => [
            'per_minute' => 120,
        ],

    ],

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

    // Geo import expectations (S06 4.1.1); the sample dataset used
    // in local/CI skips both checks.
    'geo' => [

        // Iran has 31 provinces; a mismatched file is refused.
        'expect_provinces' => 31,

        // Lower bound for the total city count of the real dataset.
        'min_cities' => 1300,

    ],

    // Authentication tuning (S07 3.3).
    'auth' => [

        // Password length policy: minimum characters and the bcrypt
        // ceiling in bytes — longer input is rejected, never
        // truncated.
        'password_min' => 8,
        'password_max_bytes' => 72,

        // Recovery codes generated per user per regeneration.
        'recovery_codes' => 8,

        // Temporary passwords issued by support (IssueTemporaryPassword).
        'temp_password_length' => 12,

        // Registration honeypot: forms submitted faster than this
        // (in seconds) are bots. The ceiling is two hours.
        'honeypot_min_seconds' => 3,

        // Remember-me cookie lifetime in days (REMEMBER_DAYS).
        'remember_days' => (int) env('REMEMBER_DAYS', 30),

        // SMS phone verification toggle (S07 4.8): false with the
        // Null driver in v1; true demands a real driver in
        // production or boot fails.
        'phone_verification' => (bool) env('PHONE_VERIFICATION_ENABLED', false),

    ],

    // Contact policy defaults (MASTER doc section 4, enforced from S17).
    // Payment cards of a shop (S08 4.6): at most five, Luhn-valid.
    'payments' => [
        'max_cards' => 5,
    ],

    // Team invitations (S08 4.8): the link is one-time and lives
    // for 72 hours.
    'team' => [
        'invitation_ttl_hours' => 72,
    ],

    // Catalog (S10): list page size (offset-based, with a "more"
    // button), the suggest ceiling, the trigram thresholds and the
    // weekly duplicate-detection caps.
    'catalog' => [
        'page_size' => 40,
        'suggest_limit' => 8,
        'similarity_threshold' => 0.3,
        'duplicate_threshold' => 0.6,
        'duplicate_max_per_shop' => 20,
    ],

    // Customers (S09): list page size (keyset), the fuzzy search
    // ceiling, the tag limits and the trigram similarity threshold.
    'customers' => [
        'page_size' => 30,
        'search_limit' => 50,
        'tags_max' => 10,
        'tag_length' => 24,
        'similarity_threshold' => 0.3,
    ],

    'contact_policy' => [

        // Maximum follow-ups per shop per day (1–200).
        'daily_cap' => 30,

        // Minimum days between two contacts to the same customer (0–90).
        'min_gap_days' => 7,

        // Allowed contact window in local hours; start < end, no
        // overnight windows (S08 3.1).
        'hours_start' => 9,
        'hours_end' => 21,

    ],

];
