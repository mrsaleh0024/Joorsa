<?php

declare(strict_types=1);

namespace App\Modules\Support\Time;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Local-time helpers around the display timezone (MASTER section
 * 5.6): Iran has had no DST since 1401, but the code must rely on
 * the tz database, never on a fixed offset.
 */
final class LocalTime
{
    public static function timezone(): \DateTimeZone
    {
        return new \DateTimeZone((string) config('joorsa.display_timezone'));
    }

    /**
     * The hour of the given instant as seen on the shop's clock —
     * used by the contact window (hours [9, 21]).
     */
    public static function localHour(CarbonInterface $date): int
    {
        return (int) CarbonImmutable::instance($date)
            ->setTimezone(self::timezone())
            ->hour;
    }

    /**
     * 00:00 of the local calendar day containing the given instant,
     * expressed back in UTC (storage is always UTC).
     */
    public static function startOfLocalDay(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)
            ->setTimezone(self::timezone())
            ->startOfDay()
            ->setTimezone('UTC');
    }

    /**
     * 23:59:59.999999 of the local calendar day, in UTC.
     */
    public static function endOfLocalDay(CarbonInterface $date): CarbonImmutable
    {
        return CarbonImmutable::instance($date)
            ->setTimezone(self::timezone())
            ->endOfDay()
            ->setTimezone('UTC');
    }
}
