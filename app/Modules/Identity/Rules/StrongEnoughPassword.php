<?php

declare(strict_types=1);

namespace App\Modules\Identity\Rules;

use App\Modules\Support\Persian\Normalizer;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The one password policy (S07 4.6), shared by registration,
 * recovery and password change. Rejects, with a specific message
 * each: passwords over the bcrypt ceiling of 72 bytes, entries of
 * the common-passwords list (lowercase compare), trivially weak
 * shapes — all-same-character, simple digit runs (12345678,
 * 87654321), short repeating patterns (abababab) — the user's own
 * mobile number (or anything containing it) and the user's own
 * name. No forced composition rules: an 8+ character Persian
 * phrase like «ماهِ‌خوب‌۱۴۰۵» passes. Passwords are never logged and
 * paste is always allowed.
 */
final class StrongEnoughPassword implements ValidationRule
{
    public function __construct(
        private readonly string $phone = '',
        private readonly string $userName = '',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return; // required/min rules cover emptiness
        }

        if (strlen($value) > (int) config('joorsa.auth.password_max_bytes')) {
            $fail(__('validation.password.too_long'));

            return;
        }

        $lower = mb_strtolower($value);

        if (in_array($lower, self::commonPasswords(), true)) {
            $fail(__('validation.password.common'));

            return;
        }

        if ($this->isShortRepeat($lower)) {
            $fail(__('validation.password.common'));

            return;
        }

        if ($this->containsPhone($value)) {
            $fail(__('validation.password.contains_phone'));

            return;
        }

        if ($this->isUserName($value)) {
            $fail(__('validation.password.common'));

            return;
        }
    }

    /**
     * @return array<int, string>
     */
    private static function commonPasswords(): array
    {
        static $list = null;

        if ($list === null) {
            $path = resource_path('data/common-passwords.txt');

            $list = is_file($path)
                ? array_map('trim', file($path) ?: [])
                : [];

            $list = array_values(array_filter($list, static fn (string $entry): bool => $entry !== ''));
        }

        return $list;
    }

    /**
     * All-same-character, simple digit runs (12345678, 87654321)
     * and short repeating patterns (abababab): any block of ≤ 4
     * characters tiled to the full length.
     */
    private function isShortRepeat(string $value): bool
    {
        $length = mb_strlen($value);

        if ($length < 8) {
            return false; // the min-length rule already rejects these
        }

        for ($period = 1; $period <= 4; $period++) {
            $block = mb_substr($value, 0, $period);

            if ($block === '') {
                continue;
            }

            $tiled = mb_substr(str_repeat($block, (int) ceil($length / $period)), 0, $length);

            if ($tiled === $value) {
                return true;
            }
        }

        // A run of consecutive digits ascending or descending
        // (12345678, 87654321, 23456789 …) — not necessarily tiled.
        if (preg_match('/^\d+$/', $value) === 1) {
            $ascending = $descending = true;

            $digits = str_split($value);

            for ($index = 1, $count = count($digits); $index < $count; $index++) {
                $delta = ((int) $digits[$index] - (int) $digits[$index - 1] + 10) % 10;
                $ascending = $ascending && $delta === 1;
                $descending = $descending && $delta === 9;
            }

            if ($ascending || $descending) {
                return true;
            }
        }

        return false;
    }

    /**
     * The user's own mobile number, or a password containing it —
     * including without the leading zero.
     */
    private function containsPhone(string $value): bool
    {
        if ($this->phone === '' || strlen($this->phone) !== 11) {
            return false;
        }

        $variants = [$this->phone, substr($this->phone, 1)];

        $normalized = Normalizer::digitsToLatin($value);

        foreach ($variants as $variant) {
            if ($variant !== '' && str_contains($normalized, $variant)) {
                return true;
            }
        }

        return false;
    }

    private function isUserName(string $value): bool
    {
        if ($this->userName === '') {
            return false;
        }

        return Normalizer::normalizeText($value) === Normalizer::normalizeText($this->userName);
    }
}
