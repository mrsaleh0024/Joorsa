// Verification of lib/jalali.js against S04 section 11 acceptance
// criteria. Run: node scripts/verify-jalali.mjs (dev only).
import { toJalali, toGregorian, isLeap, monthLength, jalaliWeekday, todayTehran } from '../resources/js/lib/jalali.js';

let failures = 0;

function check(name, actual, expected) {
    const ok = JSON.stringify(actual) === JSON.stringify(expected);

    if (!ok) {
        failures += 1;
        console.error(`FAIL ${name}: got ${JSON.stringify(actual)}, want ${JSON.stringify(expected)}`);
    } else {
        console.log(`ok   ${name}`);
    }
}

// Spec acceptance pairs (Gregorian <-> Jalali).
check('2026-03-21 -> 1405/01/01', toJalali(2026, 3, 21), { jy: 1405, jm: 1, jd: 1 });
check('2025-03-20 -> 1403/12/30 (leap)', toJalali(2025, 3, 20), { jy: 1403, jm: 12, jd: 30 });
check('2026-12-07 -> 1405/09/16', toJalali(2026, 12, 7), { jy: 1405, jm: 9, jd: 16 });
check('2029-03-20 -> 1408/01/01', toJalali(2029, 3, 20), { jy: 1408, jm: 1, jd: 1 });

// Inverse conversions.
check('1405/01/01 -> 2026-03-21', toGregorian(1405, 1, 1), { y: 2026, m: 3, d: 21 });
check('1403/12/30 -> 2025-03-20', toGregorian(1403, 12, 30), { y: 2025, m: 3, d: 20 });
check('1405/09/16 -> 2026-12-07', toGregorian(1405, 9, 16), { y: 2026, m: 12, d: 7 });
check('1408/01/01 -> 2029-03-20', toGregorian(1408, 1, 1), { y: 2029, m: 3, d: 20 });

// Leap years: 1403 and 1408 leap, 1404 and 1405 common.
check('1403 leap', isLeap(1403), true);
check('1408 leap', isLeap(1408), true);
check('1404 common', isLeap(1404), false);
check('1405 common', isLeap(1405), false);

// Month lengths.
check('Esfand 1403 = 30', monthLength(1403, 12), 30);
check('Esfand 1404 = 29', monthLength(1404, 12), 29);
check('Mehr 1405 = 30', monthLength(1405, 7), 30);

// Week starts Saturday: 1405/01/01 is a Saturday (index 0).
check('1405/01/01 weekday = Saturday', jalaliWeekday(1405, 1, 1), 0);
check('1405/09/16 weekday = Monday', jalaliWeekday(1405, 9, 16), 2);

// Round-trip every day of 1400..1410 (a 33-year window around now is
// overkill; a decade catches cycle boundaries).
let roundTripFailures = 0;

for (let jy = 1300; jy <= 1499; jy += 1) {
    for (let jm = 1; jm <= 12; jm += 1) {
        for (let jd = 1; jd <= monthLength(jy, jm); jd += 1) {
            const g = toGregorian(jy, jm, jd);
            const back = toJalali(g.y, g.m, g.d);

            if (back.jy !== jy || back.jm !== jm || back.jd !== jd) {
                roundTripFailures += 1;
                console.error(`FAIL round-trip ${jy}/${jm}/${jd} -> ${g.y}-${g.m}-${g.d} -> ${back.jy}/${back.jm}/${back.jd}`);
            }
        }
    }
}

if (roundTripFailures === 0) {
    console.log('ok   round-trip 1300..1499 (every single day)');
} else {
    failures += roundTripFailures;
}

// Today in Tehran must be a valid date (smoke).
const today = todayTehran();
console.log(`info todayTehran = ${today.y}-${today.m}-${today.d}`);

process.exit(failures === 0 ? 0 : 1);
