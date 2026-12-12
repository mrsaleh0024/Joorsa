@php
    /*
     | App shell (S04 section 4.5). Sections:
     |   title      — document title
     |   back       — URL of the back target (omit to hide the button)
     |   actions    — up to three icon buttons in the top bar
     |   app_body   — the page content (max-width 1120)
     |   action_bar — one full-width primary action (optional)
     |
     | Navigation surfaces:
     |   desktop (lg+) — the sticky sidebar on the right; scrolls
     |   never, its own column
     |   mobile        — the bottom tab bar for the main tabs plus
     |   the hamburger in the top bar opening the drawer from the
     |   right (blurred backdrop, soft shadow)
     |
     | Blade cannot nest a section inside a same-named section, so the
     | page body fills `app_body` instead of `content`.
     */
    $nav = \App\Modules\Support\Navigation\NavigationBuilder::for('app');
    $tabs = $nav['tab'];
    $primary = $nav['primary'][0] ?? null;
    $hasNav = count($tabs) > 0 || $primary !== null || count($nav['more']) > 0;
@endphp

@extends('layouts.base')

@section('content')
    <div class="app-shell">
        <header class="app-shell__topbar">
            @if($hasNav)
                <button
                    type="button"
                    class="flex h-12 w-12 items-center justify-center rounded-button text-ink-2 transition duration-120 hover:bg-subtle active:bg-action-subtle lg:hidden"
                    command="show-modal"
                    commandfor="app-nav-drawer"
                    aria-haspopup="dialog"
                    aria-label="{{ __('ui.layout.menu') }}"
                >
                    <x-icon name="menu" size="22" />
                </button>
            @endif

            @hasSection('back')
                <a href="@yield('back')" class="flex h-12 w-12 items-center justify-center rounded-button text-action hover:bg-action-subtle" aria-label="{{ __('ui.layout.back') }}" data-back-link>
                    <x-icon name="arrow-right" size="20" />
                </a>
            @endif

            <h1 class="app-shell__title">@yield('title', config('app.name'))</h1>

            @if($primary)
                <div class="hidden lg:block">
                    <x-ui.button :href="$primary['url']" :icon="$primary['icon']">{{ $primary['label'] }}</x-ui.button>
                </div>
            @endif

            <div class="app-shell__actions">
                @yield('actions')
            </div>
        </header>

        @if($hasNav)
            <aside class="app-shell__sidebar hidden lg:flex">
                @include('layouts.partials.app_nav')
            </aside>
        @endif

        <div class="app-shell__body @hasSection('action_bar') has-action-bar @endif">
            @yield('app_body')

            @hasSection('action_bar')
                <div class="app-action-bar">
                    @yield('action_bar')
                </div>
            @endif
        </div>
    </div>

    {{-- Mobile tab bar: [tab, tab, ＋, tab] — everything else lives
         in the hamburger drawer. --}}
    @if($hasNav)
        <nav class="app-shell__tabbar lg:hidden" aria-label="{{ config('app.name') }}">
            @foreach(array_slice($tabs, 0, 2) as $item)
                <a href="{{ $item['url'] }}" class="app-tab" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" size="22" />
                    <span class="app-tab__label">{{ $item['label'] }}</span>
                </a>
            @endforeach

            @if($primary !== null)
                <a href="{{ $primary['url'] }}" class="app-tabbar__primary" aria-label="{{ $primary['label'] }}">
                    <x-icon :name="$primary['icon']" size="26" />
                </a>
            @endif

            @foreach(array_slice($tabs, 2, 2) as $item)
                <a href="{{ $item['url'] }}" class="app-tab" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" size="22" />
                    <span class="app-tab__label">{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>
    @endif
@endsection

@section('modals')
    @if($hasNav)
        {{-- The mobile navigation drawer: opens from the right
             (hamburger), blurred backdrop, soft shadow. --}}
        <x-ui.dialog id="app-nav-drawer" :title="config('app.name')" variant="drawer">
            @include('layouts.partials.app_nav')
        </x-ui.dialog>
    @endif
@endsection
