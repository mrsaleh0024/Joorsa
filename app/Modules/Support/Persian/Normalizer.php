<?php

declare(strict_types=1);

namespace App\Modules\Support\Persian;

use Normalizer as IntlNormalizer;

/**
 * The canonical Persian text pipeline (S05 section 4.8).
 *
 * The client twin lib/persian.js (S02) must produce the same output
 * for every input — QA-A cross-checks the vectors of the section
 * file against both implementations.
 */
final class Normalizer
{
    /** Persian digits ۰-۹. */
    private const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

    /** Arabic-Indic digits ٠-٩. */
    private const ARABIC_DIGITS = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

    /** Arabic diacritics (U+064B–U+0652) and tatweel (U+0640). */
    private const DIACRITICS_PATTERN = '/[\x{064B}-\x{0652}\x{0640}]/u';

    /** Direction marks and joiners that never carry meaning for us. */
    private const INVISIBLE_PATTERN = '/[\x{200D}\x{200E}\x{200F}\x{202A}-\x{202E}\x{FEFF}]/u';

    /** Zero-width non-joiner becomes a plain space before collapsing. */
    private const ZWNJ = "\u{200C}";

    /**
     * Persian and Arabic digits to Latin digits; everything else
     * passes through untouched.
     */
    public static function digitsToLatin(string $value): string
    {
        return str_replace(
            [...self::PERSIAN_DIGITS, ...self::ARABIC_DIGITS],
            [...array_map('strval', range(0, 9)), ...array_map('strval', range(0, 9))],
            $value,
        );
    }

    /**
     * Display-name cleanup (S06 4.1.2): NFC, Arabic yeh/kaf to
     * Persian, extra whitespace collapsed and trimmed — but unlike
     * normalizeText the ZWNJ, digits and letter case stay untouched,
     * because the result is shown to users, not searched.
     */
    public static function clean(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = IntlNormalizer::normalize($value, IntlNormalizer::FORM_C) ?? $value;

        $normalized = str_replace(
            ['ي', 'ى', 'ك'],
            ['ی', 'ی', 'ک'],
            $normalized,
        );

        return trim((string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $normalized));
    }

    /**
     * The full search canonicalization: NFC, Arabic yeh/kaf to Persian,
     * diacritics/tatweel and invisible direction marks stripped, ZWNJ
     * to space, digits to Latin, whitespace collapsed, trimmed and
     * lower-cased.
     */
    public static function normalizeText(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = IntlNormalizer::normalize($value, IntlNormalizer::FORM_C) ?? $value;

        $normalized = str_replace(
            ['ي', 'ى', 'ك'],
            ['ی', 'ی', 'ک'],
            $normalized,
        );

        $normalized = preg_replace(self::DIACRITICS_PATTERN, '', $normalized) ?? $normalized;
        $normalized = preg_replace(self::INVISIBLE_PATTERN, '', $normalized) ?? $normalized;
        $normalized = str_replace(self::ZWNJ, ' ', $normalized);
        $normalized = self::digitsToLatin($normalized);
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        return mb_strtolower(trim($normalized));
    }

    /**
     * searchText('کتاب', '', 'مَن') — join the non-empty parts with a
     * single space and canonicalize the result; used to fill the
     * search_text columns of searchable models.
     */
    public static function searchText(?string ...$parts): string
    {
        $filled = array_values(array_filter(
            array_map(static fn (?string $part): string => trim((string) $part), $parts),
            static fn (string $part): bool => $part !== '',
        ));

        return self::normalizeText(implode(' ', $filled));
    }

    /**
     * Latin digits to Persian digits for display; a comma between
     * digits becomes the thousands separator ٬ and a dot between
     * digits the decimal separator ٫ (fa_number('1,234.5') ⇒ ۱٬۲۳۴٫۵).
     */
    public static function faNumber(int|float|string $value): string
    {
        $text = (string) $value;

        $text = preg_replace('/(?<=\d),(?=\d)/u', "\u{066C}", $text) ?? $text;
        $text = preg_replace('/(?<=\d)\.(?=\d)/u', "\u{066B}", $text) ?? $text;

        return str_replace(array_map('strval', range(0, 9)), self::PERSIAN_DIGITS, $text);
    }
}
