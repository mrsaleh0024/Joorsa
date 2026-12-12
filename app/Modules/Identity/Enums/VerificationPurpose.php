<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

/**
 * Why a phone number is being verified (S07 4.8). The challenge
 * flow is identical; the purpose only shapes copy and telemetry.
 */
enum VerificationPurpose: string
{
    case Register = 'register';
    case PasswordReset = 'password_reset';
    case PhoneChange = 'phone_change';
}
