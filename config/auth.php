<?php

declare(strict_types=1);

use App\Modules\Identity\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    | The guard for seller sessions (S07 3.3). The super admin guard
    | arrives with S19; everything here is the web session guard over
    | the Identity user model.
    |
    */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],

    // Password reset never uses the Laravel broker: recovery is the
    // one-time codes table (S07 3.2) and password_reset_tokens does
    // not exist. The broker entry stays dormant for framework
    // plumbing only.
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
