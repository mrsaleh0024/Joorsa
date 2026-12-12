<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Architecture Tests — Tenancy (S05 section 11)
|--------------------------------------------------------------------------
|
| The database schema and the model layer must agree: every table
| carrying a shop_id (except the two append-only ledgers, which
| deliberately have no FK and no scoping) must be reached through a
| model using BelongsToShop, and every model with a uid column must
| use HasUid. Runs against the migrated test database.
|
*/

use App\Modules\Support\Tenancy\Concerns\BelongsToShop;
use App\Modules\Support\Tenancy\Concerns\HasUid;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Finder\Finder;

/*
 | The app boots LAZILY, on the first test — booting at file scope
 | prints nothing but flips PHPUnit's output bookkeeping for every
 | following test in the same process, marking all of them risky
 | ("test code removed output"). Resolved through the booted app,
 | never through the facades (the Feature tests flush the container
 | between tests).
 */
$tenancyArchApp = static function () {
    static $db = null;

    if ($db === null) {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();
        $kernel->call('migrate', ['--force' => true], new BufferedOutput);
        $db = $app->make('db');

        // PHPUnit flags a test that leaves swapped error handlers
        // behind (risky: "did not restore error handlers") — the
        // console bootstrap installs its own.
        restore_error_handler();
        restore_exception_handler();
    }

    return $db;
};

/** Ledger tables are exempt: written through their recorders, never scoped or FK-bound (S05 14.1). */
$ledgerTables = ['domain_events', 'audit_logs'];

$modelClasses = collect(iterator_to_array(Finder::create()
    ->in(__DIR__.'/../../app/Modules')
    ->path('/Models/')
    ->files()
    ->name('*.php')
    ->sortByName()))
    ->map(static fn (SplFileInfo $file): string => 'App\\Modules\\'.str_replace(
        ['/', '.php'],
        ['\\', ''],
        $file->getRelativePathname(),
    ))
    ->filter(static fn (string $class): bool => class_exists($class))
    ->values();

$tableOf = static function () use ($modelClasses): array {
    $tables = [];

    foreach ($modelClasses as $class) {
        $model = new $class;

        $tables[$model->getTable()] = $class;
    }

    return $tables;
};

test('the test database is migrated', function () use ($tenancyArchApp): void {
    $db = $tenancyArchApp();
    expect($db->select('select 1'))->toBeArray();
});

test('every table with a shop_id has a BelongsToShop model', function () use ($tenancyArchApp, $ledgerTables, $tableOf): void {
    $db = $tenancyArchApp();
    $tablesWithShopId = collect($db->select(
        "select table_name from information_schema.columns
         where table_schema = 'public' and column_name = 'shop_id'",
    ))->pluck('table_name')->all();

    expect($tablesWithShopId)->toBeArray();

    $expected = array_diff($tablesWithShopId, $ledgerTables);

    foreach ($expected as $table) {
        $class = $tableOf()[$table] ?? null;

        expect($class)->not->toBeNull("No model found for table {$table}.");

        expect(in_array(
            BelongsToShop::class,
            class_uses_recursive((string) $class),
            true,
        ))->toBeTrue("Model {$class} has a shop_id column but does not use BelongsToShop.");
    }

});

test('the ledgers stay exempt from the shop scope', function () use ($ledgerTables, $tableOf): void {
    foreach ($ledgerTables as $table) {
        $class = $tableOf()[$table] ?? null;

        if ($class === null) {
            continue;
        }

        expect(in_array(
            BelongsToShop::class,
            class_uses_recursive($class),
            true,
        ))->toBeFalse("Ledger {$class} must not use BelongsToShop (S05 14.1).");
    }

});

test('every model with a uid column uses HasUid', function () use ($tenancyArchApp, $tableOf): void {
    $db = $tenancyArchApp();
    $tablesWithUid = collect($db->select(
        "select table_name from information_schema.columns
         where table_schema = 'public' and column_name = 'uid'",
    ))->pluck('table_name')->all();

    foreach ($tablesWithUid as $table) {
        $class = $tableOf()[$table] ?? null;

        expect($class)->not->toBeNull("No model found for table {$table}.");

        expect(in_array(
            HasUid::class,
            class_uses_recursive((string) $class),
            true,
        ))->toBeTrue("Model {$class} has a uid column but does not use HasUid.");
    }

});
