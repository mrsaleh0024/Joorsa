<?php

declare(strict_types=1);

namespace App\Modules\Support\Money;

use App\Modules\Support\Persian\Normalizer;

/**
 * Toman amounts are plain integers end to end (MASTER section 5.5);
 * this helper formats them for display and parses user input.
 */
final class Money
{
    /** Hard ceiling for any amount in the product. */
    public const int MAX = 999_999_999_999;

    private const THOUSANDS_SEPARATOR = "\u{066C}"; // ٬

    private const DECIMAL_SEPARATOR = "\u{066B}"; // ٫

    /**
     * «۱۲۰٬۰۰۰ تومان» — grouped with Persian digits plus the unit
     * from lang/fa/ui.php.
     */
    public static function format(int $amount): string
    {
        return self::group($amount).' '.__('ui.toman');
    }

    /**
     * Compact display for dashboards: below one million the plain
     * format, then «۸٫۴ میلیون تومان», then «۱٫۲ میلیارد تومان» —
     * one decimal, a trailing ٫۰ dropped, and rounding promotes the
     * unit at the boundary (999,950,000 ⇒ «۱ میلیارد تومان»).
     */
    public static function compact(int $amount): string
    {
        if ($amount < 1_000_000) {
            return self::format($amount);
        }

        // 999,950,000 still rounds up to 1,000.0 millions, so it is
        // promoted to «۱ میلیارد تومان» instead of showing ۱۰۰۰ میلیون.
        if ($amount < 999_950_000) {
            return self::decimal(round($amount / 1_000_000, 1))
                .' '.__('ui.million').' '.__('ui.toman');
        }

        return self::decimal(round($amount / 1_000_000_000, 1))
            .' '.__('ui.billion').' '.__('ui.toman');
    }

    /**
     * Parse user input to an integer amount or null: Persian and
     * Latin digits, the separators ٬ , ، are dropped; anything with a
     * decimal point, a minus sign or leftover letters is rejected.
     */
    public static function parse(?string $value): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $digits = str_replace(
            [self::THOUSANDS_SEPARATOR, self::DECIMAL_SEPARATOR, ',', '،', ' '],
            '',
            Normalizer::digitsToLatin(trim($value)),
        );

        if ($digits === '' || ! ctype_digit($digits)) {
            return null;
        }

        $amount = (int) $digits;

        return ($amount > self::MAX) ? null : $amount;
    }

    /**
     * Group the integer with ٬ and turn the digits Persian.
     */
    private static function group(int $amount): string
    {
        return Normalizer::faNumber(number_format($amount, 0, '.', ','));
    }

    /**
     * One decimal at most, a trailing ٫۰ dropped, Persian digits.
     */
    private static function decimal(float $value): string
    {
        $text = number_format($value, 1, '.', '');

        if (str_ends_with($text, '.0')) {
            $text = substr($text, 0, -2);
        }

        return Normalizer::faNumber($text);
    }
}
