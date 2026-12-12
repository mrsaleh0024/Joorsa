<?php

declare(strict_types=1);

namespace App\Modules\Geo\Rules;

use App\Modules\Geo\Models\Province;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The chosen province exists and is active (S06 4.5) — replaces the
 * bare exists:provinces,id so deactivated provinces are refused
 * with the Persian message under validation.active_province.
 */
final class ActiveProvince implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value) || (int) $value < 1) {
            $fail(__('validation.active_province'));

            return;
        }

        $exists = Province::query()
            ->where('id', (int) $value)
            ->where('is_active', true)
            ->exists();

        if (! $exists) {
            $fail(__('validation.active_province'));
        }
    }
}
