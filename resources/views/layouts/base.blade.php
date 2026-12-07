<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#14263D">

    <title>@yield('title', config('app.name'))</title>

    <x-head.icons />
    <x-head.fonts />
    <x-head.i18n />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh antialiased">
    <main id="main">
        @yield('content')
    </main>

    {{-- Global hosts (S03/S04): one toast surface, one confirm dialog, one tooltip --}}
    <x-ui.toast-host />
    <x-ui.confirm-host />
    <x-ui.tooltip-host />
</body>
</html>
