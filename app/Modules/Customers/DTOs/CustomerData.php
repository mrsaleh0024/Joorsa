<?php

declare(strict_types=1);

namespace App\Modules\Customers\DTOs;

/**
 * Customer field input (S09 4.10) with the "not sent ≠ null"
 * contract: only the keys present in the array are applied — an
 * absent field leaves the stored value untouched, an explicit null
 * clears it. The write paths (Create/Update) and every later
 * module's FindOrCreateCustomer call share this DTO.
 */
final class CustomerData
{
    /**
     * The writable fields, with their target columns.
     */
    private const FIELDS = [
        'phone', 'name', 'recipient_phone', 'province_id', 'city_id',
        'address', 'postal_code', 'instagram_id', 'telegram_id',
        'bale_id', 'eitaa_id', 'tags', 'note', 'source_label',
        'marketing_consent',
    ];

    /**
     * @param  array<string, mixed>  $fields  only the present keys count
     */
    public function __construct(private readonly array $fields)
    {
        $unknown = array_diff(array_keys($fields), self::FIELDS);

        if ($unknown !== []) {
            throw new \InvalidArgumentException('Unknown customer fields: '.implode(', ', $unknown));
        }
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public static function fromArray(array $fields): self
    {
        return new self($fields);
    }

    public function has(string $field): bool
    {
        return array_key_exists($field, $this->fields);
    }

    public function get(string $field): mixed
    {
        return $this->fields[$field] ?? null;
    }

    public function phone(): ?string
    {
        return $this->fields['phone'] ?? null;
    }

    public function consentGranted(): bool
    {
        return (bool) ($this->fields['marketing_consent'] ?? false);
    }

    /**
     * The present fields as a column => value map (the raw input;
     * normalization happens in the actions).
     *
     * @return array<string, mixed>
     */
    public function present(): array
    {
        return $this->fields;
    }
}
