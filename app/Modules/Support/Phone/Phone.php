<?php

declare(strict_types=1);

namespace App\Modules\Support\Phone;

use App\Modules\Support\Persian\Normalizer;
use Illuminate\Support\Facades\Hash;

/**
 * Iranian mobile number pipeline (S05 section 4.8): normalize input,
 * validate, mask for display and hash for lookups.
 *
 * The hash key (PHONE_HASH_KEY) is the only secret involved; it must
 * never rotate after launch, otherwise shared-identity lookups break.
 */
final class Phone
{
    /**
     * Canonicalize any accepted input shape to 09xxxxxxxxx, or null
     * when the input cannot be a mobile number. Accepts Persian and
     * Arabic digits, +98/0098/98 prefixes, a bare 10-digit number
     * starting with 9, and spaces/dashes/dots/parentheses as
     * separators.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', Normalizer::digitsToLatin($value)) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0098')) {
            $digits = substr($digits, 4);
        } elseif (str_starts_with($digits, '98') && strlen($digits) > 10) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && $digits[0] === '9') {
            $digits = '0'.$digits;
        }

        if (! self::isValidDigits($digits)) {
            return null;
        }

        return $digits;
    }

    /**
     * A canonical Iranian mobile number: 09 followed by 9 digits.
     */
    public static function isValid(?string $value): bool
    {
        return self::normalize($value) !== null;
    }

    /**
     * 64-char hex HMAC-SHA256 of the canonical number with
     * PHONE_HASH_KEY — two equivalent inputs always produce the same
     * hash (identity of the same person across shops).
     */
    public static function hash(string $normalized): string
    {
        return hash_hmac('sha256', $normalized, (string) config('joorsa.phone_hash_key'));
    }

    /**
     * Display mask: first four digits, three bullets, last four digits,
     * all in Persian digits (۰۹۱۲•••۶۷۸۹). Never shown without the
     * customers.view_phone permission.
     */
    public static function mask(string $normalized): string
    {
        return Normalizer::faNumber(substr($normalized, 0, 4))
            .'•••'
            .Normalizer::faNumber(substr($normalized, -4));
    }

    private static function isValidDigits(string $digits): bool
    {
        return preg_match('/^09\d{9}$/', $digits) === 1;
    }
}
