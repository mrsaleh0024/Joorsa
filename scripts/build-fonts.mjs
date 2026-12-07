// Subset the self-hosted Vazirmatn FD webfonts for Joorsa (S02).
//
// Reads the three weights the product uses (400 body, 500 labels and
// buttons, 700 headings) from the `vazirmatn` npm package (Farsi-Digits
// variant — Persian digits by default) and subsets them to the character
// set actually needed by the Persian UI (docs/01-DESIGN-SYSTEM section 3):
//
//   - Basic Latin (letters, ASCII digits, punctuation)
//   - The whole Arabic block (Persian/Arabic letters, Persian and
//     Arabic-Indic digits, ٬ ٫ ٪, ZWNJ neighbors, ؟ ، ؛)
//   - Bidirectional marks (U+200C–U+200F), « », – — …
//
// Layout features (init/medi/fina/rlig/calt/ccmp/locl/mark/mkmk/kern) are
// preserved by the harfbuzz subsetting engine, so Persian shaping and the
// FD digit substitution keep working.
//
// Budget: each weight must stay under BUDGET_BYTES. If subsetting fails
// or a subset comes out larger than the budget, the full font is shipped
// instead and a warning is printed (docs S02 section 3.2).

import { readFile, writeFile, mkdir } from 'node:fs/promises';
import path from 'node:path';
import subsetFont from 'subset-font';

const ROOT = new URL('..', import.meta.url).pathname;
const SOURCE_DIR = path.join(ROOT, 'node_modules/vazirmatn/misc/Farsi-Digits/fonts/webfonts');
const OUT_DIR = path.join(ROOT, 'resources/fonts');

const WEIGHTS = [
    { weight: 400, file: 'Vazirmatn-FD-Regular.woff2' },
    { weight: 500, file: 'Vazirmatn-FD-Medium.woff2' },
    { weight: 700, file: 'Vazirmatn-FD-Bold.woff2' },
];

const BUDGET_BYTES = 50 * 1024;

function buildCharset() {
    const points = [];

    const addRange = (start, end) => {
        for (let code = start; code <= end; code += 1) {
            points.push(code);
        }
    };

    addRange(0x0020, 0x007e); // Basic Latin
    addRange(0x0600, 0x06ff); // Arabic block: Persian letters, ۰-۹ / ٠-٩, ، ؛ ؟ ٪ ٫ ٬
    addRange(0x200c, 0x200f); // ZWNJ, ZWNJ-ish, LRM, RLM

    for (const code of [0x00ab, 0x00bb, 0x2013, 0x2014, 0x2026]) {
        points.push(code); // « » – — …
    }

    return String.fromCodePoint(...points);
}

const charset = buildCharset();

await mkdir(OUT_DIR, { recursive: true });

let usedFallback = false;

for (const { weight, file } of WEIGHTS) {
    const sourcePath = path.join(SOURCE_DIR, file);
    const outPath = path.join(OUT_DIR, `vazirmatn-fd-${weight}.woff2`);
    const original = await readFile(sourcePath);

    let output = null;

    try {
        output = await subsetFont(original, charset, { targetFormat: 'woff2' });
    } catch (error) {
        usedFallback = true;
        console.warn(`! subsetting failed for weight ${weight}: ${error.message}`);
        console.warn(`  shipping the full font instead (${original.length} bytes)`);
    }

    if (output !== null && output.length > BUDGET_BYTES) {
        usedFallback = true;
        console.warn(`! subset for weight ${weight} is ${output.length} bytes (over ${BUDGET_BYTES} budget)`);
        console.warn(`  shipping the full font instead (${original.length} bytes)`);
        output = null;
    }

    const bytes = output ?? original;

    await writeFile(outPath, bytes);

    const percent = Math.round((bytes.length / original.length) * 100);

    console.log(
        `vazirmatn-fd-${weight}.woff2  ${(bytes.length / 1024).toFixed(1)}KB`
        + `  (from ${(original.length / 1024).toFixed(1)}KB, ${percent}%)`
        + (output === null ? '  [FULL FONT FALLBACK]' : ''),
    );
}

if (usedFallback) {
    console.warn('! at least one weight shipped unsubset — check the subsetting pipeline');
}
