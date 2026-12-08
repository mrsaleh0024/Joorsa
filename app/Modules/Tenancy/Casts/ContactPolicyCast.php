<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Casts;

use App\Modules\Tenancy\DTOs\ContactPolicySettings;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Shops.contact_policy ⇄ ContactPolicySettings (S08 3.1): the JSON
 * column is read into the immutable DTO and written back from it.
 */
/**
 * @implements CastsAttributes<?ContactPolicySettings, ?string>
 */
final class ContactPolicyCast implements CastsAttributes
{
    /**
     * @param  array<string, mixed>|string|null  $value
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?ContactPolicySettings
    {
        if ($value === null) {
            return null;
        }

        $decoded = is_string($value)
            ? (json_decode($value, true) ?: [])
            : (array) $value;

        return ContactPolicySettings::fromArray($decoded);
    }

    /**
     * Returns the JSON string for the column — an array here would
     * be merged into the model's attributes as raw columns.
     *
     * @param  ContactPolicySettings|array<string, mixed>|null  $value
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        $settings = $value instanceof ContactPolicySettings
            ? $value
            : ContactPolicySettings::fromArray((array) $value);

        if (
            $settings->dailyCap < 1 || $settings->dailyCap > 200
            || $settings->minGapDays < 0 || $settings->minGapDays > 90
            || $settings->hoursStart < 0 || $settings->hoursStart > 23
            || $settings->hoursEnd < 1 || $settings->hoursEnd > 24
            || $settings->hoursStart >= $settings->hoursEnd
        ) {
            throw new InvalidArgumentException('The contact policy ranges or hours are invalid.');
        }

        return json_encode($settings->toArray(), JSON_THROW_ON_ERROR) ?: null;
    }
}
