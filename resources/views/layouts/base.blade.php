<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14263D">
    <meta name="robots" content="@yield('robots', 'noindex, nofollow')">

    <title>@yield('title', config('app.name'))</title>

    <x-head.icons />
    <x-head.fonts />
    <x-head.i18n />

    {{-- The main content renders before the shell chrome (LCP). --}}
    <link rel="expect" href="#main" blocking="render">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh antialiased">
    {{-- First focusable element: skip link (keyboard users) --}}
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:start-2 focus:z-50 focus:rounded-button focus:bg-primary focus:px-4 focus:py-3 focus:text-control focus:font-medium focus:text-on-dark">
        {{ __('ui.layout.skip') }}
    </a>

    <main id="main" tabindex="-1" class="focus:outline-none">
        @yield('content')
    </main>

    {{-- Global hosts (S03/S04): one toast surface, one confirm dialog, one tooltip, connectivity banner --}}
    <x-ui.network-banner />
    <x-ui.toast-host />
    <x-ui.confirm-host />
    <x-ui.tooltip-host />

    @yield('modals')
</body>
</html>
