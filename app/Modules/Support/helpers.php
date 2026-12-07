<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Support module helpers (S03)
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
