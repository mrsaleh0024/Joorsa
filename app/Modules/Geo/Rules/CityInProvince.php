<?php

declare(strict_types=1);

namespace App\Modules\Geo\Rules;

use App\Modules\Geo\Models\City;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The chosen city exists, belongs to the same province and is
 * active (S06 4.5). The one exception: keepCityId — on an edit form
 * the previously saved city may have been deactivated since, and
 * it stays valid until the province changes.
 */
final class CityInProvince implements ValidationRule
{
    public function __construct(
        private readonly int $provinceId,
        private readonly ?int $keepCityId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || (int) $value < 1) {
            $fail(__('validation.city_in_province'));

            return;
        }

        $cityId = (int) $value;

        // An edit form keeps its original city even if it has since
        // been deactivated in the reference data.
        if ($this->keepCityId !== null && $cityId === $this->keepCityId) {
            return;
        }

        $city = City::query()->find($cityId);

        if ($city === null || $city->province_id !== $this->provinceId || ! $city->is_active) {
            $fail(__('validation.city_in_province'));
        }
    }
}
