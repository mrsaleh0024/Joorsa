// Optimize the raw brand assets into production-ready files (S02).
//
// Input:  the untouched logo package in resources/brand/ (large PNGs,
//         ~240KB — docs/00-MASTER section 15).
// Output:
//   - resources/images/brand/*.webp + brand.json — optimized, versioned
//     through Vite (hashed URLs, served via Vite::asset()); used by the
//     <x-brand.logo> component. Budgets: horizontal logos (color and
//     dark) at widths 240 and 360 must stay under 15KB each; the symbol
//     at 96 and 192 under 6KB each.
//   - public/favicon.ico, favicon-32.png, favicon-48.png,
//     apple-touch-icon.png, icons/icon-192.png, icons/icon-512.png —
//     copied/re-encoded from the package (PWA icons stay maskable-safe
//     since the source symbols sit inside the safe area).
//
// If a WebP target cannot meet its byte budget even at minimum quality,
// the script fails the build: a silently-over-budget logo is worse than
// a loud error (docs S02 section 3.3).

import { mkdir, writeFile, readFile, copyFile } from 'node:fs/promises';
import path from 'node:path';
import sharp from 'sharp';

const ROOT = new URL('..', import.meta.url).pathname;
const SRC = path.join(ROOT, 'resources/brand');
const OUT_VITE = path.join(ROOT, 'resources/images/brand');
const OUT_PUBLIC = path.join(ROOT, 'public');

const WEBP_JOBS = [
    // [source, output stem, width, budget bytes]
    { src: '01-logo-horizontal-color-transparent.png', out: 'logo-horizontal-color-240', width: 240, budget: 15 * 1024 },
    { src: '01-logo-horizontal-color-transparent.png', out: 'logo-horizontal-color-360', width: 360, budget: 15 * 1024 },
    { src: '07-logo-dark-ui-transparent-white-type.png', out: 'logo-horizontal-dark-240', width: 240, budget: 15 * 1024 },
    { src: '07-logo-dark-ui-transparent-white-type.png', out: 'logo-horizontal-dark-360', width: 360, budget: 15 * 1024 },
    { src: '04-symbol-transparent.png', out: 'symbol-96', width: 96, budget: 6 * 1024 },
    { src: '04-symbol-transparent.png', out: 'symbol-192', width: 192, budget: 6 * 1024 },
];

const COPY_JOBS = [
    // [source, destination (relative to project root)]
    { src: '17-favicon.ico', dest: 'public/favicon.ico' },
    { src: '16-favicon-32.png', dest: 'public/favicon-32.png' },
    { src: '15-favicon-48.png', dest: 'public/favicon-48.png' },
    { src: '14-apple-touch-icon-180.png', dest: 'public/apple-touch-icon.png' },
    { src: '13-pwa-icon-192.png', dest: 'public/icons/icon-192.png' },
    { src: '12-pwa-icon-512.png', dest: 'public/icons/icon-512.png' },
];

await mkdir(OUT_VITE, { recursive: true });
await mkdir(path.join(OUT_PUBLIC, 'icons'), { recursive: true });

let failed = false;
const manifest = {};

// From visually-best to most-compressed; the first setting that fits the
// byte budget wins. The symbol artwork is flat-color, so the "drawing"
// preset compresses it far better than the default photo tuning.
const QUALITY_LADDER = [
    { quality: 90, alphaQuality: 100 },
    { quality: 82, alphaQuality: 100 },
    { quality: 74, alphaQuality: 100 },
    { quality: 66, alphaQuality: 90 },
    { quality: 58, alphaQuality: 90 },
    { quality: 50, alphaQuality: 80 },
    { quality: 44, alphaQuality: 80, smartSubsample: true, preset: 'drawing' },
    { quality: 38, alphaQuality: 70, smartSubsample: true, preset: 'drawing' },
];

for (const job of WEBP_JOBS) {
    let best = null;

    const buffer = await readFile(path.join(SRC, job.src));
    // Trim fully-transparent padding so the visible logo uses the whole
    // canvas (the raw files ship with generous margins).
    const trimmed = await sharp(buffer).trim().toBuffer();

    for (const settings of QUALITY_LADDER) {
        const encoded = await sharp(trimmed)
            .resize({ width: job.width, withoutEnlargement: true })
            .webp({ effort: 6, ...settings })
            .toBuffer();

        if (best === null || encoded.length < best.length) {
            best = encoded;
        }

        if (encoded.length <= job.budget) {
            best = encoded;
            break;
        }
    }

    if (best.length > job.budget) {
        failed = true;
        console.error(`! ${job.out}.webp is ${(best.length / 1024).toFixed(1)}KB (budget ${(job.budget / 1024).toFixed(0)}KB)`);
        continue;
    }

    const outPath = path.join(OUT_VITE, `${job.out}.webp`);
    await writeFile(outPath, best);

    const meta = await sharp(best).metadata();

    manifest[`${job.out}.webp`] = { width: meta.width, height: meta.height };

    console.log(`${job.out}.webp  ${(best.length / 1024).toFixed(1)}KB  ${meta.width}x${meta.height}`);
}

for (const job of COPY_JOBS) {
    await copyFile(path.join(SRC, job.src), path.join(ROOT, job.dest));
    console.log(`${job.dest}  (copied from ${job.src})`);
}

// Dimensions for <x-brand.logo> (explicit width/height prevent CLS).
await writeFile(path.join(OUT_VITE, 'brand.json'), `${JSON.stringify(manifest, null, 4)}\n`);

if (failed) {
    console.error('! one or more brand images exceeded their budget — failing the build');
    process.exit(1);
}
