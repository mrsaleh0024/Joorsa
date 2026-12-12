{{--
    Offline page (S04 section 4.6): served with Cache-Control:
    public, max-age=86400 and WITHOUT session/CSRF (registered outside
    the web group). S20 will precache it.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ __('errors.pages.offline.title') }}</title>

    <x-head.icons />
    <x-head.fonts />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
    <div class="mx-auto flex min-h-dvh w-full max-w-[30rem] flex-col justify-center px-4 py-10" data-load="offlineRetry">
        <div class="flex flex-col items-center px-4 py-10 text-center">
            <div class="h-24 w-24 text-ink-2" aria-hidden="true">
                @include('components.ui.illustrations.alert')
            </div>

            <h1 class="mt-5 text-title font-bold text-primary">{{ __('errors.pages.offline.title') }}</h1>

            <p class="mt-2 max-w-sm text-body text-ink-2">{{ __('errors.pages.offline.body') }}</p>

            <div class="mt-6">
                <x-ui.button data-offline-retry>{{ __('ui.form.retry') }}</x-ui.button>
            </div>
        </div>
    </div>
</body>
</html>
