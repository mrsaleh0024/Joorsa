<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\DTOs;

/**
 * The contact policy settings (S08 3.1/4.7): immutable value object
 * behind shops.contact_policy. Ranges are validated on write; the
 * transactional exception (once per 48 hours) is fixed in code and
 * deliberately not configurable. hours_start < hours_end —
 * overnight windows are not supported.
 */
final class ContactPolicySettings
{
    public function __construct(
        public readonly int $dailyCap,
        public readonly int $minGapDays,
        public readonly int $hoursStart,
        public readonly int $hoursEnd,
    ) {}

    /**
     * @param  array<string, mixed>  $value
     */
    public static function fromArray(array $value): self
    {
        return new self(
            dailyCap: (int) ($value['daily_cap'] ?? 30),
            minGapDays: (int) ($value['min_gap_days'] ?? 7),
            hoursStart: (int) ($value['hours_start'] ?? 9),
            hoursEnd: (int) ($value['hours_end'] ?? 21),
        );
    }

    /**
     * The config defaults (S08 4.7): 30 / 7 / 9 / 21.
     */
    public static function defaults(): self
    {
        return new self(
            dailyCap: (int) config('joorsa.contact_policy.daily_cap', 30),
            minGapDays: (int) config('joorsa.contact_policy.min_gap_days', 7),
            hoursStart: (int) config('joorsa.contact_policy.hours_start', 9),
            hoursEnd: (int) config('joorsa.contact_policy.hours_end', 21),
        );
    }

    /**
     * @return array{daily_cap: int, min_gap_days: int, hours_start: int, hours_end: int}
     */
    public function toArray(): array
    {
        return [
            'daily_cap' => $this->dailyCap,
            'min_gap_days' => $this->minGapDays,
            'hours_start' => $this->hoursStart,
            'hours_end' => $this->hoursEnd,
        ];
    }

    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }
}
