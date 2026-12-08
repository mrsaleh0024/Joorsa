<?php

declare(strict_types=1);

namespace App\Modules\Geo\Queries;

use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Province;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Services\Settings;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The read side of the geo data (S06 4.3): everything active, in
 * stored Persian order, from a Redis cache whose key carries the
 * dataset version — a new geo.dataset_version from geo:import
 * invalidates the previous generation implicitly.
 *
 * The q filter runs in PHP on the normalized names (starts-with
 * before contains); hint (the county) is only filled for names
 * duplicated within the same province.
 */
final class GeoQueries
{
    private const CACHE_PREFIX = 'geo:v';

    private const TTL_DAYS = 30;

    /**
     * @return array<int, array{id: int, name: string}>
     */
    public function provinces(): array
    {
        return $this->remember('provinces', function (): array {
            return Province::query()
                ->active()
                ->get(['id', 'name'])
                ->map(fn (Province $province): array => ['id' => $province->id, 'name' => $province->name])
                ->all();
        });
    }

    /**
     * @param  array{id: int, name: string}  $province
     * @return array<int, array{id: int, name: string, hint: ?string}>
     */
    public function cities(int $provinceId, ?string $q = null): array
    {
        /** @var array<int, array{id: int, name: string, normalized: string, county: ?string}> $cities */
        $cities = $this->remember("cities:{$provinceId}", function () use ($provinceId): array {
            return City::query()
                ->where('province_id', $provinceId)
                ->active()
                ->get(['id', 'name', 'normalized_name', 'county'])
                ->map(fn (City $city): array => [
                    'id' => $city->id,
                    'name' => $city->name,
                    'normalized' => $city->normalized_name,
                    'county' => $city->county,
                ])
                ->all();
        });

        $duplicated = $this->duplicatedNames($cities);

        $items = array_map(
            function (array $city) use ($duplicated): array {
                return [
                    'id' => $city['id'],
                    'name' => $city['name'],
                    'hint' => isset($duplicated[$city['normalized']])
                        ? __('geo.city.duplicate_hint', ['county' => $city['county']])
                        : null,
                ];
            },
            $cities,
        );

        if ($q === null || trim($q) === '') {
            return $items;
        }

        // Server-side search (S06 4.3): normalize, cap, then rank
        // starts-with before contains.
        $needle = mb_substr(Normalizer::normalizeText(mb_substr(trim($q), 0, 40)), 0, 40);

        $starts = [];
        $contains = [];

        foreach ($items as $index => $item) {
            $haystack = $cities[$index]['normalized'];

            if (str_starts_with($haystack, $needle)) {
                $starts[] = $item;
            } elseif (str_contains($haystack, $needle)) {
                $contains[] = $item;
            }
        }

        return [...$starts, ...$contains];
    }

    /**
     * The cache key prefix generation (S06 4.3).
     */
    public function version(): string
    {
        return app(Settings::class)->getString('geo.dataset_version') ?? '0';
    }

    /**
     * @template T
     * @param  callable(): T  $loader
     * @return T
     */
    private function remember(string $key, callable $loader): mixed
    {
        $cacheKey = self::CACHE_PREFIX.$this->version().':'.$key;

        try {
            $cached = Cache::get($cacheKey);

            if ($cached !== null) {
                return $cached;
            }

            $value = $loader();

            Cache::put($cacheKey, $value, now()->addDays(self::TTL_DAYS));

            return $value;
        } catch (Throwable) {
            return $loader(); // Redis down: read the database, stay correct
        }
    }

    /**
     * Normalized names appearing more than once in the province.
     *
     * @param  array<int, array{id: int, name: string, normalized: string, county: ?string}>  $cities
     * @return array<string, true>
     */
    private function duplicatedNames(array $cities): array
    {
        $counts = [];

        foreach ($cities as $city) {
            $counts[$city['normalized']] = ($counts[$city['normalized']] ?? 0) + 1;
        }

        return array_fill_keys(
            array_keys(array_filter($counts, static fn (int $count): bool => $count > 1)),
            true,
        );
    }
}
