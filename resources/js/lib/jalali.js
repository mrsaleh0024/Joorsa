// Jalali (Solar Hijri) calendar math (S04 section 4.3) — dependency
// free, integer only, exact for Jalali years 1300–1499 (the acceptance
// range of S04 section 11).
//
// The algorithm follows the well-known break-points method: a set of
// known leap-year breaks narrows the 33-year cycle arithmetic so no
// floating point is ever involved.

function div(numerator, denominator) {
    return ~~(numerator / denominator);
}

function mod(numerator, denominator) {
    return numerator - ~~(numerator / denominator) * denominator;
}

// Breaking points of the Jalali calendar (1799..2256 Gregorian).
const BREAKS = [
    -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060,
    2097, 2192, 2262, 2324, 2394, 2456, 3178,
];

/**
 * Leap-year metadata for a Jalali year.
 */
function jalCal(jy) {
    if (jy < BREAKS[0] || jy >= BREAKS[BREAKS.length - 1]) {
        throw new RangeError(`Jalali year ${jy} is outside the supported range.`);
    }

    let leapJ = -14;
    let jp = BREAKS[0];
    let jump = 0;

    for (let index = 1; index < BREAKS.length; index += 1) {
        const jm = BREAKS[index];

        jump = jm - jp;

        if (jy < jm) {
            break;
        }

        leapJ += div(jump, 33) * 8 + div(mod(jump, 33), 4);
        jp = jm;
    }

    let n = jy - jp;

    leapJ += div(n, 33) * 8 + div(mod(n, 33) + 3, 4);

    if (mod(jump, 33) === 4 && jump - n === 4) {
        leapJ += 1;
    }

    const leapG = div(jy + 621, 4) - div(jy + 621, 100) + div(jy + 621, 400) - 150;
    const march = 20 + leapJ - leapG;

    if (jump - n < 6) {
        n = n - jump + div(jump + 4, 33) * 33;
    }

    let leap = mod(mod(n + 1, 33) - 1, 4);

    if (leap === -1) {
        leap = 4;
    }

    return { leap, gy: jy + 621, march };
}

/** Gregorian date -> Julian Day Number. */
function g2d(gy, gm, gd) {
    let d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4)
        + div(153 * mod(gm + 9, 12) + 2, 5)
        + gd
        - 34840408;

    d = d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;

    return d;
}

/** Julian Day Number -> Gregorian date. */
function d2g(jdn) {
    let j = 4 * jdn + 139361631;
    j += div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;

    const i = div(mod(j, 1461), 4) * 5 + 308;
    const gd = div(mod(i, 153), 5) + 1;
    const gm = mod(div(i, 153), 12) + 1;
    const gy = div(j, 1461) - 100100 + div(8 - gm, 6);

    return { gy, gm, gd };
}

/** Jalali date -> Julian Day Number. */
function j2d(jy, jm, jd) {
    const r = jalCal(jy);

    return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1;
}

/** Julian Day Number -> Jalali date. */
function d2j(jdn) {
    const gy = d2g(jdn).gy;
    let jy = gy - 621;
    const r = jalCal(jy);
    const jdn1f = g2d(gy, 3, r.march);

    let k = jdn - jdn1f;

    if (k >= 0) {
        if (k <= 185) {
            return { jy, jm: 1 + div(k, 31), jd: mod(k, 31) + 1 };
        }

        k -= 186;
    } else {
        jy -= 1;
        k += 179;

        if (r.leap === 1) {
            k += 1;
        }
    }

    return { jy, jm: 7 + div(k, 30), jd: mod(k, 30) + 1 };
}

/** Is the given Jalali year a leap year (Esfand has 30 days)? */
export function isLeap(jy) {
    return jalCal(jy).leap === 0;
}

/** Number of days in a Jalali month. */
export function monthLength(jy, jm) {
    if (jm <= 6) {
        return 31;
    }

    if (jm <= 11) {
        return 30;
    }

    return isLeap(jy) ? 30 : 29;
}

/** Gregorian {y, m, d} -> Jalali {jy, jm, jd} (1-based months). */
export function toJalali(y, m, d) {
    return d2j(g2d(y, m, d));
}

/** Jalali {jy, jm, jd} -> Gregorian {y, m, d} (1-based months). */
export function toGregorian(jy, jm, jd) {
    const g = d2g(j2d(jy, jm, jd));

    return { y: g.gy, m: g.gm, d: g.gd };
}

/** Jalali day-of-week index: 0 = Saturday … 6 = Friday. */
export function jalaliWeekday(jy, jm, jd) {
    const { y, m, d } = toGregorian(jy, jm, jd);

    return (new Date(Date.UTC(y, m - 1, d)).getUTCDay() + 1) % 7;
}

/**
 * Today in the Asia/Tehran timezone as {y, m, d} (Gregorian) — never
 * UTC, so "امروز" matches what the user sees near midnight.
 */
export function todayTehran() {
    const formatted = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Tehran',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).format(new Date());

    const [y, m, d] = formatted.split('-').map(Number);

    return { y, m, d };
}
