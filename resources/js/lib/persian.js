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
 * starting with 9 gets the leading 0. Returns null when the result is
 * not a valid mobile number — identical to the server Phone::normalize
 * (S05 4.8).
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

    return /^09\d{9}$/.test(digits) ? digits : null;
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
 * Normalize free Persian text for search — the client twin of the
 * server Normalizer::normalizeText (S05 4.8); both pipelines must
 * stay behaviour-identical. NFC first, Arabic yeh/kaf to Persian,
 * diacritics and tatweel stripped, invisible direction marks
 * removed, ZWNJ to space, Persian/Arabic digits to Latin, whitespace
 * collapsed and trimmed, lower-cased.
 */
export function normalizeText(input) {
    return String(input)
        .normalize('NFC')
        .replace(/[يى]/g, 'ی')
        .replace(/ك/g, 'ک')
        .replace(/[\u064B-\u0652\u0640]/g, '')
        .replace(/[\u200D\u200E\u200F\u202A-\u202E\uFEFF]/g, '')
        .replace(/\u200c/g, ' ')
        .replace(/[۰-۹]/g, (digit) => String(PERSIAN_DIGITS.indexOf(digit)))
        .replace(/[٠-٩]/g, (digit) => String(ARABIC_DIGITS.indexOf(digit)))
        .replace(/\s+/g, ' ')
        .trim()
        .toLowerCase();
}

/**
 * Latin digits to Persian digits for display; a comma between
 * digits becomes the thousands separator ٬ and a dot between digits
 * the decimal separator ٫ — the client twin of Normalizer::faNumber.
 */
export function faNumber(input) {
    let text = String(input);

    text = text.replace(/(?<=\d),(?=\d)/g, '\u066C');
    text = text.replace(/(?<=\d)\.(?=\d)/g, '\u066B');

    return toPersianDigits(text);
}
