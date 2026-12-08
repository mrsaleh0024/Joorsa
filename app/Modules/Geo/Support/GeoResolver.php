<?php

declare(strict_types=1);

namespace App\Modules\Geo\Support;

use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Province;
use App\Modules\Support\Persian\Normalizer;

/**
 * Exact-match lookup for imports (S06 4.5, used by S21): names
 * normalize before matching (Arabic yeh/kaf, digits, spacing) but
 * there is deliberately no fuzzy search, and an ambiguous name —
 * two cities with the same name under different counties — returns
 * null instead of a guess.
 */
final class GeoResolver
{
    public function findProvince(string $name): ?Province
    {
        return Province::query()
            ->where('normalized_name', Normalizer::normalizeText($name))
            ->first();
    }

    public function findCity(int $provinceId, string $name): ?City
    {
        $matches = City::query()
            ->where('province_id', $provinceId)
            ->where('normalized_name', Normalizer::normalizeText($name))
            ->get();

        if ($matches->count() !== 1) {
            return null; // unknown or ambiguous
        }

        return $matches->first();
    }
}
