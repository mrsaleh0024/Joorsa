<?php

declare(strict_types=1);

namespace App\Modules\Support\Jalali;

use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Time\LocalTime;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Morilog\Jalali\CalendarUtils;
use Morilog\Jalali\Jalalian;

/**
 * Jalali rendering for user-facing dates (S05 section 4.8).
 *
 * Input is always UTC; output is always the display timezone with
 * Persian digits and month names, on top of morilog/jalali.
 */
final class Jalali
{
    /**
     * Format an instant in the display timezone with the Jalali
     * calendar, Persian digits throughout (jdate — «۱۶ آذر ۱۴۰۵»).
     */
    public static function date(?CarbonInterface $date, string $format = 'j F Y'): string
    {
        if ($date === null) {
            return '';
        }

        $local = CarbonImmutable::instance($date)->setTimezone(LocalTime::timezone());

        // morilog/jalali expects the mutable Carbon flavor.
        $mutable = Carbon::instance($local);

        return Normalizer::faNumber(Jalalian::fromCarbon($mutable)->format($format));
    }

    /**
     * Date plus time — «۱۶ آذر ۱۴۰۵، ۱۴:۳۰».
     */
    public static function datetime(?CarbonInterface $date, string $format = 'j F Y، H:i'): string
    {
        return self::date($date, $format);
    }

    /**
     * Relative rendering (jrelative) with the exact thresholds of
     * S05 section 4.8: just now, minutes, hours (below 12h), today
     * and yesterday with clock time, then calendar days up to a
     * week, then the full date.
     */
    public static function relative(?CarbonInterface $date, ?CarbonInterface $now = null): string
    {
        if ($date === null) {
            return '';
        }

        $date = CarbonImmutable::instance($date)->setTimezone('UTC');
        $now = CarbonImmutable::instance($now ?? CarbonImmutable::now('UTC'))->setTimezone('UTC');

        $seconds = $now->diffInSeconds($date, true); // absolute float

        $clock = Normalizer::faNumber($date->setTimezone(LocalTime::timezone())->format('H:i'));

        if ($seconds < 60) {
            return __('ui.time.just_now');
        }

        $future = $date->isAfter($now);

        if ($seconds < 3_600) {
            $minutes = (int) floor($seconds / 60);

            return $future
                ? __('ui.time.minutes_later', ['n' => Normalizer::faNumber($minutes)])
                : __('ui.time.minutes_ago', ['n' => Normalizer::faNumber($minutes)]);
        }

        if ($seconds < 12 * 3_600) {
            $hours = (int) floor($seconds / 3_600);

            return $future
                ? __('ui.time.hours_later', ['n' => Normalizer::faNumber($hours)])
                : __('ui.time.hours_ago', ['n' => Normalizer::faNumber($hours)]);
        }

        if (self::isSameLocalDay($date, $now)) {
            return __('ui.time.today_at', ['time' => $clock]);
        }

        if ($future && self::isNextLocalDay($date, $now)) {
            return __('ui.time.tomorrow_at', ['time' => $clock]);
        }

        if (! $future && self::isPreviousLocalDay($date, $now)) {
            return __('ui.time.yesterday_at', ['time' => $clock]);
        }

        $days = self::localDayDiff($date, $now);

        if ($days >= 1 && $days <= 7) {
            return $future
                ? __('ui.time.days_later', ['n' => Normalizer::faNumber($days)])
                : __('ui.time.days_ago', ['n' => Normalizer::faNumber($days)]);
        }

        return self::date($date);
    }

    /**
     * Midnight of the Jalali date in Tehran, expressed in UTC —
     * input gate for the client date picker.
     */
    public static function fromJalali(int $year, int $month, int $day): CarbonImmutable
    {
        [$year, $month, $day] = CalendarUtils::toGregorian($year, $month, $day);

        return CarbonImmutable::create(
            $year,
            $month,
            $day,
            0,
            0,
            0,
            LocalTime::timezone(),
        )->setTimezone('UTC');
    }

    private static function isSameLocalDay(CarbonInterface $a, CarbonInterface $b): bool
    {
        return LocalTime::startOfLocalDay($a)->equalTo(LocalTime::startOfLocalDay($b));
    }

    private static function isPreviousLocalDay(CarbonInterface $a, CarbonInterface $b): bool
    {
        return LocalTime::startOfLocalDay($a)->equalTo(LocalTime::startOfLocalDay($b)->subDay());
    }

    private static function isNextLocalDay(CarbonInterface $a, CarbonInterface $b): bool
    {
        return LocalTime::startOfLocalDay($a)->equalTo(LocalTime::startOfLocalDay($b)->addDay());
    }

    private static function localDayDiff(CarbonInterface $a, CarbonInterface $b): int
    {
        return (int) round(
            LocalTime::startOfLocalDay($a)->diffInDays(LocalTime::startOfLocalDay($b), true),
        );
    }
}
