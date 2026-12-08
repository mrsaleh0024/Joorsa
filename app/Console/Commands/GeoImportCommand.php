<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Geo\Exceptions\GeoImportException;
use App\Modules\Geo\Services\DivisionImporter;
use Illuminate\Console\Command;

/**
 * geo:import (S06 4.1) — the only writer of the geo tables. Default
 * file is database/data/geo/iran-divisions.csv; in local/testing a
 * missing file falls back to sample.csv, in production it fails.
 */
final class GeoImportCommand extends Command
{
    protected $signature = 'geo:import
        {--path= : CSV file to import (defaults to iran-divisions.csv, sample.csv in local/testing)}
        {--dry-run : report only, change nothing}
        {--expect-provinces= : expected province count (default: config joorsa.geo.expect_provinces)}';

    protected $description = 'Import the Iran provinces/cities reference data (transactional, idempotent, never deletes)';

    public function handle(DivisionImporter $importer): int
    {
        $dataDir = database_path('data/geo');

        $path = (string) ($this->option('path') !== null && $this->option('path') !== ''
            ? $this->option('path')
            : $dataDir.'/iran-divisions.csv');

        $isSample = false;

        if (! is_file($path)) {
            if (! in_array($this->getLaravel()->environment(), ['local', 'testing'], true)) {
                $this->error('فایل داده جغرافیایی پیدا نشد: '.$path);
                $this->error('S06 در production قابل‌استقرار نیست تا وقتی iran-divisions.csv و SOURCE.md تأمین شود (بخش ۳.۳ سند S06).');

                return self::FAILURE;
            }

            $path = $dataDir.'/sample.csv';
            $isSample = true;

            if (! is_file($path)) {
                $this->error('فایل داده نمونه هم پیدا نشد: '.$path);

                return self::FAILURE;
            }
        }

        $limits = [
            'expect_provinces' => $this->option('expect-provinces') !== null
                ? (int) $this->option('expect-provinces')
                : ($isSample ? null : (int) config('joorsa.geo.expect_provinces')),
            'min_cities' => $isSample ? null : (int) config('joorsa.geo.min_cities'),
        ];

        $this->info(($isSample ? 'داده نمونه (sample.csv) — ' : '').'در حال ورود داده: '.$path);

        try {
            $counters = $importer->import($path, (bool) $this->option('dry-run'), $limits);
        } catch (GeoImportException $exception) {
            $this->error($exception->getMessage());
            $this->error('هیچ تغییری در دیتابیس اعمال نشد.');

            return self::FAILURE;
        }

        $this->renderCounters($counters, (bool) $this->option('dry-run'));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, int|string|bool>  $counters
     */
    private function renderCounters(array $counters, bool $dryRun): void
    {
        $read = fa_number((int) $counters['provinces']).' استان و '
            .fa_number((int) $counters['cities']).' شهر خوانده شد؛ '
            .fa_number((int) $counters['provinces_created'] + (int) $counters['cities_created']).' جدید، '
            .fa_number((int) $counters['provinces_updated'] + (int) $counters['cities_updated']).' به‌روزرسانی، '
            .fa_number((int) $counters['provinces_deactivated'] + (int) $counters['cities_deactivated']).' غیرفعال.';

        $this->info(($dryRun ? '[dry-run] ' : '').$read);

        if (! $dryRun) {
            $this->line('dataset_version: '.(string) $counters['dataset_version']);
        }
    }
}
