// Bundle size report (S04 section 10).
//
// Reads public/build/manifest.json and reports gzipped sizes:
//
//   - app.css (the one stylesheet)
//   - JS core: the app entry chunk (Alpine + platform fallbacks +
//     viewport helper + the lazy loader) — the only JS every page
//     downloads before interaction
//   - the budgeted lazy chunks (ui-select, ui-calendar, ui-uploader)
//   - the worst public page scenario: core + ui-select + ui-uploader
//     + their static dependency chunks (http/i18n/persian)
//
// Exits 1 on any budget violation — a breach is never silent.
//
// Budgets (gz): css ≤ 20KB · core ≤ 30+8+3 = 41KB · ui-select ≤ 6KB
// · ui-calendar ≤ 6KB · ui-uploader ≤ 5KB · worst page target ≤ 45KB
// (MASTER section 11; over target is reported, S13 must optimize).

import { readFile } from 'node:fs/promises';
import { gzipSync } from 'node:zlib';

const KB = 1024;

const BUDGETS = {
    css: 20 * KB,
    core: 41 * KB,
    'ui-select': 6 * KB,
    'ui-calendar': 6 * KB,
    'ui-uploader': 5 * KB,
};

const manifest = JSON.parse(await readFile('public/build/manifest.json', 'utf8'));

const bySrc = new Map();
const byFile = new Map();

for (const [src, entry] of Object.entries(manifest)) {
    if (typeof entry !== 'object' || entry.file === undefined) {
        continue;
    }

    bySrc.set(src, entry);
    byFile.set(entry.file, { ...entry, src });
}

async function gzSize(file) {
    return gzipSync(await readFile(`public/build/${file}`)).length;
}

function chunkName(file) {
    const match = file.match(/assets\/([A-Za-z0-9-]+)-[A-Za-z0-9_-]+\.js$/);

    return match === null ? null : match[1];
}

/** Static dependency closure of a manifest entry (its `imports`). */
function staticDeps(entry, seen = new Set()) {
    for (const src of entry.imports ?? []) {
        const dep = bySrc.get(src);

        if (dep !== undefined && !seen.has(dep.file)) {
            seen.add(dep.file);
            staticDeps(dep, seen);
        }
    }

    return seen;
}

let failures = 0;
const rows = [];

function report(label, size, budget) {
    const ok = size <= budget;

    if (!ok) {
        failures += 1;
    }

    rows.push(`${ok ? 'ok  ' : 'FAIL'} ${label.padEnd(30)} ${(size / KB).toFixed(2).padStart(7)} KB / ${(budget / KB).toFixed(0)} KB`);
}

// ---- CSS -----------------------------------------------------------------
const cssEntry = bySrc.get('resources/css/app.css');

if (cssEntry === undefined) {
    console.error('! app.css not found in the build manifest — run npm run build first');
    process.exit(1);
}

report('app.css', await gzSize(cssEntry.file), BUDGETS.css);

// ---- JS core (the app entry + its static deps) ----------------------------
const appEntry = bySrc.get('resources/js/app.js');

if (appEntry === undefined) {
    console.error('! app entry not found in the build manifest — run npm run build first');
    process.exit(1);
}

let core = await gzSize(appEntry.file);

for (const file of staticDeps(appEntry)) {
    core += await gzSize(file);
}

report('JS core (app entry)', core, BUDGETS.core);

// ---- Budgeted lazy chunks -------------------------------------------------
const chunkFiles = {};

for (const file of byFile.keys()) {
    const name = chunkName(file);

    if (name !== null && name in BUDGETS) {
        chunkFiles[name] = file;
    }
}

for (const [name, file] of Object.entries(chunkFiles)) {
    report(`chunk ${name}`, await gzSize(file), BUDGETS[name]);
}

// ---- Worst public page: core + select + uploader + their deps -------------
let worst = core;

for (const name of ['ui-select', 'ui-uploader']) {
    const file = chunkFiles[name];
    const entry = file !== undefined ? byFile.get(file) : undefined;

    if (entry === undefined) {
        continue;
    }

    worst += await gzSize(entry.file);

    for (const dep of staticDeps(entry)) {
        worst += await gzSize(dep);
    }
}

console.log('\nBundle size report (gzip)\n==========================\n');
console.log(rows.join('\n'));
console.log(`\ninfo worst public page (core + select + uploader + deps): ${(worst / KB).toFixed(2)} KB gz — MASTER target ≤ 45 KB`);

if (failures > 0) {
    console.error(`\n${failures} budget(s) exceeded`);

    process.exit(1);
}
