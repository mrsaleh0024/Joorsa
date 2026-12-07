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
use Illuminate\Support\Facades\DB;
use Symfony\Component\Finder\Finder;

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/** Ledger tables are exempt: written through their recorders, never scoped or FK-bound (S05 14.1). */
$ledgerTables = ['domain_events', 'audit_logs'];

$modelClasses = collect(iterator_to_array(Finder::create()
    ->in(__DIR__.'/../../app/Modules')
    ->path('/Models$/')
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

test('the test database is migrated', function (): void {
    expect(DB::select('select 1'))->toBeArray();
});

test('every table with a shop_id has a BelongsToShop model', function () use ($ledgerTables, $tableOf): void {
    $tablesWithShopId = collect(DB::select(
        "select table_name from information_schema.columns
         where table_schema = 'public' and column_name = 'shop_id'",
    ))->pluck('table_name')->all();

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

    expect(true)->toBeTrue();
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

    expect(true)->toBeTrue();
});

test('every model with a uid column uses HasUid', function () use ($tableOf): void {
    $tablesWithUid = collect(DB::select(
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

    expect(true)->toBeTrue();
});
