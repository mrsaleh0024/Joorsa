<?php

declare(strict_types=1);
use App\Modules\Support\Jalali\Jalali;
use App\Modules\Support\Money\Money;
use App\Modules\Support\Persian\Normalizer;
use Carbon\CarbonInterface;

/*
|--------------------------------------------------------------------------
| Support module helpers (S03, S05)
|--------------------------------------------------------------------------
|
| Loaded once by SupportServiceProvider::register(). Kept as plain
| functions so Blade views can call them without a facade import.
|
*/

if (! function_exists('toast')) {
    /**
     * Flash a toast for the next rendered page (S03 3.3).
     *
     * The payload is replayed by <x-ui.toast-host /> from
     * session('toast') after the redirect lands.
     *
     * @param  array{label: string, event: string}|null  $action
     */
    function toast(string $type, string $message, ?array $action = null): void
    {
        $payload = ['type' => $type, 'message' => $message];

        if ($action !== null) {
            $payload['action'] = $action;
        }

        session()->flash('toast', $payload);
    }
}

if (! function_exists('fa_number')) {
    /**
     * Latin digits to Persian digits for display; a comma between
     * digits becomes ٬ and a dot between digits ٫ (S05 4.8).
     */
    function fa_number(int|float|string $value): string
    {
        return Normalizer::faNumber($value);
    }
}

if (! function_exists('jdate')) {
    /**
     * «۱۶ آذر ۱۴۰۵» — the given instant rendered in the display
     * timezone on the Jalali calendar.
     */
    function jdate(?CarbonInterface $date = null, string $format = 'j F Y'): string
    {
        return Jalali::date($date, $format);
    }
}

if (! function_exists('jdatetime')) {
    /**
     * «۱۶ آذر ۱۴۰۵، ۱۴:۳۰» — date plus clock time.
     */
    function jdatetime(?CarbonInterface $date = null, string $format = 'j F Y، H:i'): string
    {
        return Jalali::datetime($date, $format);
    }
}

if (! function_exists('jrelative')) {
    /**
     * «۲ ساعت پیش» / «دیروز ۱۴:۳۰» — relative rendering per the
     * thresholds of S05 section 4.8.
     */
    function jrelative(
        ?CarbonInterface $date,
        ?CarbonInterface $now = null,
    ): string {
        return Jalali::relative($date, $now);
    }
}

if (! function_exists('money')) {
    /**
     * «۱۲۰٬۰۰۰ تومان» — full toman display.
     */
    function money(int $amount): string
    {
        return Money::format($amount);
    }
}

if (! function_exists('money_compact')) {
    /**
     * «۸٫۴ میلیون تومان» — compact toman display for dashboards.
     */
    function money_compact(int $amount): string
    {
        return Money::compact($amount);
    }
}
