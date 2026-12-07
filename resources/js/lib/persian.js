// Persian text utilities shared by every client component (S02).
// Pure functions — no DOM, no Alpine dependency.

const PERSIAN_DIGITS = '۰۱۲۳۴۵۶۷۸۹';
const ARABIC_DIGITS = '٠١٢٣٤٥٦٧٨٩';

const NON_LATIN_DIGITS = new Map();

for (let index = 0; index < 10; index += 1) {
    NON_LATIN_DIGITS.set(PERSIAN_DIGITS.charCodeAt(index), String(index));
    NON_LATIN_DIGITS.set(ARABIC_DIGITS.charCodeAt(index), String(index));
}

/**
 * Convert Persian/Arabic digits to Latin digits; everything else passes
 * through untouched. Storage and submission always keep Latin digits.
 */
export function toLatinDigits(input) {
    let output = '';

    for (const character of String(input)) {
        output += NON_LATIN_DIGITS.get(character.codePointAt(0)) ?? character;
    }

    return output;
}

/**
 * Convert Latin digits to Persian digits for display.
 */
export function toPersianDigits(input) {
    return String(input).replace(/[0-9]/g, (digit) => PERSIAN_DIGITS[Number(digit)]);
}

/**
 * Canonicalize an Iranian mobile number to 09xxxxxxxxx where possible:
 * Persian/Arabic digits become Latin, spaces/dashes/parentheses drop,
 * and leading +98 / 0098 / 98 prefixes become 0. A bare 10-digit number
 * starting with 9 gets the leading 0. The result may still be invalid —
 * validate with isIrMobile.
 */
export function normalizePhone(input) {
    let digits = toLatinDigits(input).replace(/\D/g, '');

    if (digits.startsWith('0098')) {
        digits = digits.slice(4);
    } else if (digits.startsWith('98') && digits.length > 10) {
        digits = digits.slice(2);
    }

    if (/^9\d{9}$/.test(digits)) {
        digits = `0${digits}`;
    }

    return digits;
}

/**
 * A valid Iranian mobile number: 09 followed by 9 digits.
 */
export function isIrMobile(input) {
    return /^09\d{9}$/.test(normalizePhone(input));
}

/**
 * Group an integer with the Persian thousands separator U+066C (٬).
 */
export function formatMoney(amount) {
    const digits = toLatinDigits(amount).replace(/\D/g, '');

    if (digits === '') {
        return '';
    }

    const grouped = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '٬');

    return toPersianDigits(grouped);
}

/**
 * Normalize free Persian text for search: Arabic yeh/kaf become Persian,
 * Persian/Arabic digits become Latin, ZWNJ-joined compounds collapse to
 * single spaces, and whitespace is trimmed.
 */
export function normalizeText(input) {
    return String(input)
        .replace(/ي/g, 'ی')
        .replace(/ك/g, 'ک')
        .replace(/\u200c/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/\s/g, ' ')
        .replace(/[۰-۹]/g, (digit) => String(PERSIAN_DIGITS.indexOf(digit)))
        .replace(/[٠-٩]/g, (digit) => String(ARABIC_DIGITS.indexOf(digit)));
}
