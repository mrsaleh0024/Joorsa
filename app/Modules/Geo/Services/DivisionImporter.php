<?php

declare(strict_types=1);

namespace App\Modules\Geo\Services;

use App\Modules\Geo\DTOs\ImportCity;
use App\Modules\Geo\DTOs\ImportProvince;
use App\Modules\Geo\Exceptions\GeoImportException;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Province;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\Settings;
use Collator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Importer for the Iran divisions CSV (S06 4.1) — the only writer of
 * the geo tables.
 *
 * Everything runs inside one transaction; every validation failure
 * rolls the whole run back. The import is idempotent and never
 * deletes: provinces match by source_code (fallback normalized
 * name), cities by source_code (fallback province + normalized name
 * + county); rows missing from the file are deactivated,
 * reappearing rows re-activate with their old ids. On success the
 * content hash becomes geo.dataset_version, which version-bombs the
 * read caches.
 */
final class DivisionImporter
{
    /** Expected header columns; extra ones are ignored (S06 3.3). */
    private const HEADERS = ['province_code', 'province_name', 'city_code', 'city_name', 'county'];

    /** The S04 select contract caps a city list at 300 entries. */
    private const MAX_CITIES_PER_PROVINCE = 300;

    /**
     * @param  array{expect_provinces?: int|null, min_cities?: int|null}  $limits
     * @return array<string, mixed>
     */
    public function import(string $path, bool $dryRun = false, array $limits = []): array
    {
        $rows = $this->readRows($path);
        $provinces = $this->structure($rows);

        $this->validate($provinces, $limits);
        $this->orderPersian($provinces);
        $this->assignSlugs($provinces);

        return $this->apply($provinces, $dryRun, $this->contentHash($provinces));
    }

    // ------------------------------------------------------------------
    // Parsing
    // ------------------------------------------------------------------

    /**
     * @return array<int, list<string>>
     */
    private function readRows(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw GeoImportException::unreadable($path);
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw GeoImportException::unreadable($path);
        }

        try {
            $rows = [];

            while (($raw = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $values = array_map(
                    static fn ($value): string => is_string($value) ? trim($value) : '',
                    $raw,
                );

                if (array_filter($values, static fn (string $value): bool => $value !== '') === []) {
                    continue; // blank line
                }

                $rows[] = $values;
            }
        } finally {
            fclose($handle);
        }

        if ($rows === []) {
            throw GeoImportException::validation(['فایل خالی است.']);
        }

        return $rows;
    }

    /**
     * Map the header, validate required names and group rows into
     * provinces (S06 3.3/4.1.2).
     *
     * @param  array<int, list<string>>  $rows
     * @return array<int, ImportProvince>
     */
    private function structure(array $rows): array
    {
        $header = array_shift($rows);

        $map = [];

        foreach ($header as $index => $column) {
            $map[mb_strtolower(trim($column))] = $index;
        }

        $missing = array_diff(self::HEADERS, array_keys($map));

        if ($missing !== []) {
            throw GeoImportException::validation([
                sprintf('سرستون الزامی وجود ندارد: %s.', implode(', ', $missing)),
            ]);
        }

        $problems = [];

        /** @var array<int, ImportProvince> $provinces */
        $provinces = [];

        $byKey = [];    // province key (source or normalized) => index
        $byName = [];   // normalized name => index
        $bySource = []; // source code => index

        foreach ($rows as $line => $row) {
            $pick = static fn (string $column): string => trim($row[$map[$column]] ?? '');

            $provinceSource = $pick('province_code');
            $provinceName = Normalizer::clean($pick('province_name'));
            $citySource = $pick('city_code');
            $cityName = Normalizer::clean($pick('city_name'));
            $county = Normalizer::clean($pick('county'));

            $lineNo = $line + 2; // the header is line 1

            if ($provinceName === '') {
                $problems[] = "خط {$lineNo}: نام استان خالی است.";

                continue;
            }

            if ($cityName === '') {
                $problems[] = "خط {$lineNo}: نام شهر خالی است.";

                continue;
            }

            $provinceNormalized = Normalizer::normalizeText($provinceName);
            $provinceKey = $provinceSource !== '' ? "s:{$provinceSource}" : "n:{$provinceNormalized}";

            // The same province may appear with a source code on some
            // rows and without it on others; group by normalized name
            // so it counts once and adopts the code.
            $index = $byKey[$provinceKey] ?? $byName[$provinceNormalized] ?? null;

            if ($provinceSource !== '' && $index === null && array_key_exists($provinceSource, $bySource)) {
                $problems[] = "خط {$lineNo}: شناسه استان «{$provinceSource}» تکراری است.";

                continue;
            }

            if ($index === null) {
                $index = count($provinces);

                $provinces[] = new ImportProvince(
                    key: $provinceKey,
                    sourceCode: $provinceSource !== '' ? $provinceSource : null,
                    name: $provinceName,
                    normalized: $provinceNormalized,
                );

                $byKey[$provinceKey] = $index;
                $byName[$provinceNormalized] = $index;

                if ($provinceSource !== '') {
                    $bySource[$provinceSource] = $index;
                }
            } elseif ($provinces[$index]->sourceCode === null && $provinceSource !== '') {
                $province = $provinces[$index];
                $province->sourceCode = $provinceSource;
                $province->key = "s:{$provinceSource}";
                $byKey[$province->key] = $index;
                $bySource[$provinceSource] = $index;
            }

            $cityKey = $citySource !== ''
                ? "s:{$citySource}"
                : 'c:'.$this->cityNameKey($cityName, $county);

            foreach ($provinces[$index]->cities as $existing) {
                if ($existing->key === $cityKey) {
                    $problems[] = "خط {$lineNo}: شهر «{$cityName}» در این استان تکراری است (کلید یکسان).";

                    continue 2;
                }
            }

            $provinces[$index]->cities[] = new ImportCity(
                key: $cityKey,
                sourceCode: $citySource !== '' ? $citySource : null,
                name: $cityName,
                normalized: Normalizer::normalizeText($cityName),
                county: $county !== '' ? $county : null,
            );
        }

        if ($problems !== []) {
            throw GeoImportException::validation($problems);
        }

        return $provinces;
    }

    private function cityNameKey(string $name, string $county): string
    {
        return Normalizer::normalizeText($name).'|'.Normalizer::normalizeText($county);
    }

    // ------------------------------------------------------------------
    // Validation
    // ------------------------------------------------------------------

    /**
     * @param  array<int, ImportProvince>  $provinces
     * @param  array{expect_provinces?: int|null, min_cities?: int|null}  $limits
     */
    private function validate(array $provinces, array $limits): void
    {
        $problems = [];

        $cityCount = array_sum(array_map(static fn (ImportProvince $province): int => count($province->cities), $provinces));

        $expected = $limits['expect_provinces'] ?? null;

        if ($expected !== null && count($provinces) !== $expected) {
            $problems[] = sprintf('تعداد استان %d است، نه %d.', count($provinces), $expected);
        }

        $minCities = $limits['min_cities'] ?? null;

        if ($minCities !== null && $cityCount < $minCities) {
            $problems[] = sprintf('تعداد شهرها %d است؛ حداقل %d لازم است.', $cityCount, $minCities);
        }

        foreach ($provinces as $province) {
            if ($province->cities === []) {
                $problems[] = sprintf('استان «%s» هیچ شهری ندارد.', $province->name);

                continue;
            }

            if (count($province->cities) > self::MAX_CITIES_PER_PROVINCE) {
                $problems[] = sprintf(
                    'استان «%s» بیش از %d شهر دارد (%d).',
                    $province->name,
                    self::MAX_CITIES_PER_PROVINCE,
                    count($province->cities),
                );
            }
        }

        if ($problems !== []) {
            throw GeoImportException::validation($problems);
        }
    }

    // ------------------------------------------------------------------
    // Ordering and slugs
    // ------------------------------------------------------------------

    /**
     * Persian alphabetical order (S06 4.2) via the fa_IR Collator,
     * stored in sort_order; «آ…» sorts before «ا…», «پ» after «ب».
     *
     * @param  array<int, ImportProvince>  $provinces
     */
    private function orderPersian(array &$provinces): void
    {
        $collator = new Collator('fa_IR');

        usort($provinces, static fn (ImportProvince $a, ImportProvince $b): int => $collator->compare($a->name, $b->name));

        foreach ($provinces as $index => $province) {
            $province->sortOrder = $index;

            usort(
                $province->cities,
                static fn (ImportCity $a, ImportCity $b): int => $collator->compare($a->name, $b->name),
            );

            foreach ($province->cities as $cityIndex => $city) {
                $city->sortOrder = $cityIndex;
            }
        }
    }

    /**
     * slug = normalized name with spaces as dashes; a duplicate
     * inside the same province appends the county slug, then -2,
     * -3 … (S06 4.1.5).
     *
     * @param  array<int, ImportProvince>  $provinces
     */
    private function assignSlugs(array &$provinces): void
    {
        foreach ($provinces as $province) {
            $province->slug = $this->slug($province->normalized);

            $used = [$province->slug];

            foreach ($province->cities as $city) {
                $slug = $this->slug($city->normalized);

                if (in_array($slug, $used, true) && $city->county !== null) {
                    $slug .= '-'.$this->slug(Normalizer::normalizeText($city->county));
                }

                $base = $slug;
                $suffix = 1;

                while (in_array($slug, $used, true)) {
                    $slug = $base.'-'.(++$suffix);
                }

                $used[] = $slug;
                $city->slug = $slug;
            }
        }
    }

    private function slug(string $normalized): string
    {
        $slug = trim((string) preg_replace('/\s+/u', '-', $normalized), '-');

        return $slug === '' ? 'x' : $slug;
    }

    // ------------------------------------------------------------------
    // Upsert
    // ------------------------------------------------------------------

    /**
     * @param  array<int, ImportProvince>  $provinces
     * @return array<string, mixed>
     */
    private function apply(array $provinces, bool $dryRun, string $contentHash): array
    {
        /** @var array<string, mixed> $counters */
        $counters = [
            'provinces' => count($provinces),
            'cities' => 0,
            'provinces_created' => 0, 'provinces_updated' => 0,
            'provinces_deactivated' => 0, 'provinces_activated' => 0,
            'cities_created' => 0, 'cities_updated' => 0,
            'cities_deactivated' => 0, 'cities_activated' => 0,
            'dataset_version' => substr($contentHash, 0, 12),
            'sample' => false,
        ];

        DB::beginTransaction();

        try {
            $existingProvinces = Province::query()->get()
                ->mapWithKeys(static fn (Province $province): array => [$province->id => $province]);

            $bySource = Province::query()->whereNotNull('source_code')->get()
                ->mapWithKeys(static fn (Province $province): array => [(string) $province->source_code => $province]);

            // The name fallback sees EVERY row — a province saved
            // with a different source_code scheme (the sample, or
            // a future source switch) still matches by name; the
            // source-code match above simply wins when both exist.
            $byNormalized = Province::query()->get()
                ->mapWithKeys(static fn (Province $province): array => [$province->normalized_name => $province]);

            $seenProvinceIds = [];

            foreach ($provinces as $import) {
                // Source code first; a miss falls back to the name —
                // switching schemes (sample -> real file) must
                // update rows, never duplicate them.
                $model = ($import->sourceCode !== null ? ($bySource[$import->sourceCode] ?? null) : null)
                    ?? ($byNormalized[$import->normalized] ?? null);

                $wasActive = $model !== null && $model->is_active;

                if ($model === null) {
                    $model = new Province;
                    $counters['provinces_created']++;
                } else {
                    $counters['provinces_updated']++;
                }

                $model->fill([
                    'name' => $import->name,
                    'normalized_name' => $import->normalized,
                    'slug' => $import->slug,
                    'source_code' => $import->sourceCode,
                    'sort_order' => $import->sortOrder,
                    'is_active' => true,
                ]);
                $model->save();

                if (! $wasActive && ! $model->wasRecentlyCreated) {
                    $counters['provinces_activated']++;
                }

                $seenProvinceIds[] = $model->id;

                $counters['cities'] += $this->applyCities($model, $import->cities, $counters);
            }

            // Rows missing from the file are deactivated, never
            // deleted (S06 4.1.4).
            foreach ($existingProvinces as $province) {
                if ($province->is_active && ! in_array($province->id, $seenProvinceIds, true)) {
                    $province->is_active = false;
                    $province->save();
                    $counters['provinces_deactivated']++;
                }
            }

            $this->bumpVersion((string) $counters['dataset_version'], $dryRun);

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();

                Log::info('geo.imported', [
                    'dataset_version' => $counters['dataset_version'],
                    'provinces' => $counters['provinces'],
                    'cities' => $counters['cities'],
                    'created' => $counters['provinces_created'] + $counters['cities_created'],
                    'updated' => $counters['provinces_updated'] + $counters['cities_updated'],
                    'deactivated' => $counters['provinces_deactivated'] + $counters['cities_deactivated'],
                ]);
            }
        } catch (\Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        return $counters;
    }

    /**
     * @param  array<int, ImportCity>  $cities
     * @param  array<string, mixed>  $counters
     */
    private function applyCities(Province $province, array $cities, array &$counters): int
    {
        $existing = City::query()->where('province_id', $province->id)->get()
            ->mapWithKeys(static fn (City $city): array => [$city->id => $city]);

        $bySource = City::query()
            ->where('province_id', $province->id)
            ->whereNotNull('source_code')
            ->get()
            ->mapWithKeys(static fn (City $city): array => [(string) $city->source_code => $city]);

        // Same rule as provinces: the name+county fallback covers
        // every row of this province; a source-code match wins.
        $byName = City::query()
            ->where('province_id', $province->id)
            ->get()
            ->mapWithKeys(
                static fn (City $city): array => [$city->normalized_name.'|'.($city->county ?? '') => $city],
            );

        // Last resort for the slug: a stored row with the SAME
        // slug (same normalized name) but a corrected county — the
        // sample's «ری» carried the wrong county, the real file
        // fixes it, and this match keeps the row instead of
        // colliding on (province_id, slug).
        $bySlug = City::query()
            ->where('province_id', $province->id)
            ->get()
            ->mapWithKeys(static fn (City $city): array => [$city->slug => $city]);

        $seenIds = [];

        foreach ($cities as $city) {
            // Same fallback order as provinces: source code, then
            // name + county, then the slug.
            $model = ($city->sourceCode !== null ? ($bySource[$city->sourceCode] ?? null) : null)
                ?? ($byName[$city->normalized.'|'.($city->county ?? '')] ?? null)
                ?? ($bySlug[$city->slug] ?? null);

            $wasActive = $model !== null && $model->is_active;

            if ($model === null) {
                $model = new City;
                $counters['cities_created']++;
            } else {
                $counters['cities_updated']++;
            }

            $model->fill([
                'province_id' => $province->id,
                'name' => $city->name,
                'normalized_name' => $city->normalized,
                'slug' => $city->slug,
                'county' => $city->county,
                'source_code' => $city->sourceCode,
                'sort_order' => $city->sortOrder,
                'is_active' => true,
            ]);
            $model->save();

            if (! $wasActive && ! $model->wasRecentlyCreated) {
                $counters['cities_activated']++;
            }

            $seenIds[] = $model->id;
        }

        foreach ($existing as $city) {
            if ($city->is_active && ! in_array($city->id, $seenIds, true)) {
                $city->is_active = false;
                $city->save();
                $counters['cities_deactivated']++;
            }
        }

        return count($cities);
    }

    private function bumpVersion(string $version, bool $dryRun): void
    {
        if ($dryRun) {
            return; // nothing changes, the cache stays valid
        }

        $settings = app(Settings::class);

        if ($settings->getString('geo.dataset_version') !== $version) {
            $settings->set('geo.dataset_version', $version, false, 'geo:import');
        }
    }

    /**
     * Content hash over the normalized rows (S06 4.1.6): re-running
     * on the same file keeps the version, so the caches stay warm.
     *
     * @param  array<int, ImportProvince>  $provinces
     */
    private function contentHash(array $provinces): string
    {
        $canonical = '';

        foreach ($provinces as $province) {
            $canonical .= 'P|'.($province->sourceCode ?? '').'|'.$province->normalized."\n";

            foreach ($province->cities as $city) {
                $canonical .= 'C|'.($city->sourceCode ?? '').'|'.$city->normalized.'|'.($city->county ?? '')."\n";
            }
        }

        return hash('sha256', $canonical);
    }
}
