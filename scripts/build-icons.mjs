// Sync the selected Lucide icons into the repo (S02).
//
// The canonical list lives in resources/icons/icons.list.json (one icon
// name per entry, sorted). This script copies each SVG from the pinned
// lucide-static package into resources/icons/ and removes stale SVG
// files that are no longer listed.
//
// If a listed name does not exist in the installed lucide-static
// version, the build FAILS and prints the missing names together with
// the closest available names — icon renames must be a conscious
// decision, never a silent drop (docs S02 section 3.4).

import { readFile, writeFile, readdir, rm } from 'node:fs/promises';
import path from 'node:path';

const ROOT = new URL('..', import.meta.url).pathname;
const LIST_PATH = path.join(ROOT, 'resources/icons/icons.list.json');
const SOURCE_DIR = path.join(ROOT, 'node_modules/lucide-static/icons');
const OUT_DIR = path.join(ROOT, 'resources/icons');

function levenshtein(a, b) {
    const matrix = Array.from({ length: a.length + 1 }, (_, i) => [i, ...Array(b.length).fill(0)]);

    for (let j = 0; j <= b.length; j += 1) {
        matrix[0][j] = j;
    }

    for (let i = 1; i <= a.length; i += 1) {
        for (let j = 1; j <= b.length; j += 1) {
            matrix[i][j] = Math.min(
                matrix[i - 1][j] + 1,
                matrix[i][j - 1] + 1,
                matrix[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1),
            );
        }
    }

    return matrix[a.length][b.length];
}

const wanted = JSON.parse(await readFile(LIST_PATH, 'utf8'));

if (!Array.isArray(wanted) || wanted.some((name) => typeof name !== 'string')) {
    console.error('! resources/icons/icons.list.json must be a JSON array of icon names');
    process.exit(1);
}

const available = new Set((await readdir(SOURCE_DIR)).map((file) => file.replace(/\.svg$/, '')));

const missing = wanted.filter((name) => !available.has(name));

if (missing.length > 0) {
    console.error('! missing icons in the installed lucide-static version:');

    for (const name of missing) {
        const suggestions = [...available]
            .map((candidate) => ({ candidate, distance: levenshtein(name, candidate) }))
            .sort((a, b) => a.distance - b.distance)
            .slice(0, 3)
            .map(({ candidate, distance }) => `${candidate} (distance ${distance})`);

        console.error(`  ${name} — closest: ${suggestions.join(', ')}`);
    }

    console.error('! fix resources/icons/icons.list.json (or upgrade lucide-static) and re-run');
    process.exit(1);
}

for (const name of wanted) {
    const source = path.join(SOURCE_DIR, `${name}.svg`);
    await writeFile(path.join(OUT_DIR, `${name}.svg`), await readFile(source));
}

// Remove SVGs that fell out of the list (keep icons.list.json itself).
const keep = new Set(wanted.map((name) => `${name}.svg`));

for (const file of await readdir(OUT_DIR)) {
    if (file.endsWith('.svg') && !keep.has(file)) {
        await rm(path.join(OUT_DIR, file));
        console.log(`- removed ${file} (not in icons.list.json)`);
    }
}

console.log(`synced ${wanted.length} icons from lucide-static`);
