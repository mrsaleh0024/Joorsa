<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
 * Acceptance rule of S01: environment variables are only read inside
 * config/ (and bootstrap/app.php for proxy settings) — application
 * code must use config values instead.
 */
it('only reads environment variables inside config files', function () {
    $appPath = dirname(__DIR__, 2).'/app';

    $offenders = [];

    foreach (Finder::create()->in($appPath)->files()->name('*.php') as $file) {
        if (preg_match('/\benv\s*\(/', $file->getContents()) === 1) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});
