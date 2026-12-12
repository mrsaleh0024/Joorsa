<?php

declare(strict_types=1);

/*
 | Composer post-autoload-dump script: morilog/jalali ships a global
 | jdate($str) helper whose signature and semantics collide with the
 | Joorsa jdate() contract (S05 section 4.8 — always Persian digits,
 | display timezone, format defaults). The package guards its
 | definition with function_exists, so stubbing its helpers file
 | after every dump lets our app/Modules/Support/helpers.php own the
 | name. CalendarUtils/Jalalian (the real API) are untouched.
 */

$path = __DIR__.'/../vendor/morilog/jalali/src/helpers.php';

if (is_file($path) && is_writable($path)) {
    file_put_contents($path, "<?php\n\n// Stubbed by Joorsa: our own jdate() (S05) owns the global name.\n");

    echo "Stubbed morilog/jalali global jdate() helper.\n";
}
