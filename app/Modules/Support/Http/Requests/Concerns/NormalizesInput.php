<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Requests\Concerns;

use App\Modules\Support\Money\Money;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Phone\Phone;

/**
 * Normalize request input before validation runs (S05 section 4.8).
 *
 * Usage inside a FormRequest:
 *
 *     protected array $normalizes = [
 *         'phone' => 'phone',
 *         'postal_code' => 'digits',
 *         'price' => 'money',
 *         'name' => 'text',
 *     ];
 *
 * Each rule runs the matching server pipeline so validation sees the
 * canonical value: 'phone' ⇒ Phone::normalize, 'digits' ⇒ Persian
 * digits to Latin, 'money' ⇒ Money::parse (a failed parse keeps the
 * original so the money rule reports it), 'text' ⇒ Normalizer::
 * normalizeText.
 */
trait NormalizesInput
{
    /**
     * Field name ⇒ normalization kind. Declared per request.
     *
     * @var array<string, string>
     */
    protected array $normalizes = [];

    protected function prepareForValidation(): void
    {
        foreach ($this->normalizes as $key => $kind) {
            if (! $this->has($key)) {
                continue;
            }

            $value = $this->input($key);

            $normalized = match ($kind) {
                'phone' => Phone::normalize(is_string($value) ? $value : null),
                'digits' => is_string($value) ? Normalizer::digitsToLatin($value) : $value,
                'money' => is_string($value) ? Money::parse($value) : $value,
                'text' => is_string($value) ? Normalizer::normalizeText($value) : $value,
                default => $value,
            };

            // A failed money parse keeps the raw input so the money
            // rule can reject it with its own message.
            if ($normalized !== null) {
                $this->merge([$key => $normalized]);
            }
        }
    }
}
