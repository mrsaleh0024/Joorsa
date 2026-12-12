{{--
    Standalone error shell (S04 section 4.6): a full document of its
    own — it must render with the database, Redis AND sessions down,
    so it never extends layouts/base (no csrf meta, no hosts, no
    session reads). No stack traces, no file paths, no user data.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">

    <title>@yield('title', config('app.name'))</title>

    <x-head.icons />
    <x-head.fonts />
    <x-head.i18n />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
    <div class="mx-auto flex min-h-dvh w-full max-w-[30rem] flex-col justify-center px-4 py-10">
        <div class="flex justify-center pb-8">
            <x-brand.logo variant="horizontal" />
        </div>

        @yield('error_content')
    </div>
</body>
</html>
