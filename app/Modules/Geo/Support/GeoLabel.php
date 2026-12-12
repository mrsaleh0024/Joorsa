<?php

declare(strict_types=1);

namespace App\Modules\Geo\Support;

use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Province;

/**
 * «ری، تهران» — the one-line geo label for customers and invoices
 * (S06 4.5). Equal names collapse («تهران، تهران» ⇒ «تهران»),
 * deactivated rows still label (their ids remain valid), unknown
 * ids yield null.
 */
final class GeoLabel
{
    public static function format(?int $provinceId, ?int $cityId): ?string
    {
        if ($provinceId === null && $cityId === null) {
            return null;
        }

        $province = $provinceId !== null
            ? Province::query()->find($provinceId)
            : null;

        $city = $cityId !== null
            ? City::query()->find($cityId)
            : null;

        if ($province === null && $city === null) {
            return null;
        }

        $cityName = $city?->name;
        $provinceName = $province?->name;

        if ($cityName !== null && $provinceName !== null && $cityName === $provinceName) {
            return $cityName;
        }

        // No multibyte trim here: PHP's trim works byte-wise and
        // would eat the first letter of a name whose first byte
        // collides with the separator's.
        $parts = array_filter([$cityName, $provinceName], static fn (?string $part): bool => $part !== null && $part !== '');

        return $parts === [] ? null : implode('، ', $parts);
    }
}
