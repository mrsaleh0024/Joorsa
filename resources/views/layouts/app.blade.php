@php
    /*
     | App shell (S04 section 4.5). Sections:
     |   title      — document title
     |   back       — URL of the back target (omit to hide the button)
     |   actions    — up to three icon buttons in the top bar
     |   app_body   — the page content (max-width 1120)
     |   action_bar — one full-width primary action (optional)
     |
     | Blade cannot nest a section inside a same-named section, so the
     | page body fills `app_body` instead of `content`.
     */
    $nav = \App\Modules\Support\Navigation\NavigationBuilder::for('app');
    $tabs = $nav['tab'];
    $primary = $nav['primary'][0] ?? null;
@endphp

@extends('layouts.base')

@section('content')
    <div class="app-shell">
        <header class="app-shell__topbar">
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

        @if(count($tabs) > 0 || $primary !== null || count($nav['more']) > 0)
            <aside class="app-shell__sidebar hidden lg:flex">
                <div class="px-2 pb-4">
                    <x-brand.logo variant="horizontal" />
                </div>

                @include('modules.tenancy.partials.shop_switcher')

                <nav class="flex flex-col gap-1" aria-label="{{ config('app.name') }}">
                    @foreach([$tabs, $nav['more']] as $group)
                        @foreach($group as $item)
                            <a
                                href="{{ $item['url'] }}"
                                class="app-sidebar__item"
                                @if(request()->routeIs($item['active'])) aria-current="page" @endif
                            >
                                <x-icon :name="$item['icon']" size="20" class="shrink-0" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    @endforeach
                </nav>

                @foreach($nav['more-footer'] as $item)
                    @if($item['method'] === 'post')
                        <form method="post" action="{{ $item['url'] }}" class="mt-auto px-1">
                            @csrf
                            <button type="submit" class="app-sidebar__item w-full text-start text-danger hover:bg-danger-soft" data-confirm-title="{{ __('ui.confirm.logout_title') }}" data-confirm-body="{{ __('ui.confirm.logout_body') }}" data-confirm-tone="danger">
                                <x-icon :name="$item['icon']" size="20" class="shrink-0" />
                                <span>{{ $item['label'] }}</span>
                            </button>
                        </form>
                    @endif
                @endforeach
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

    {{-- Mobile tab bar: [tab, tab, ＋, tab, بیشتر] --}}
    @if(count($tabs) > 0 || $primary !== null || count($nav['more']) > 0)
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

            @foreach(array_slice($tabs, 2, 1) as $item)
                <a href="{{ $item['url'] }}" class="app-tab" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                    <x-icon :name="$item['icon']" size="22" />
                    <span class="app-tab__label">{{ $item['label'] }}</span>
                </a>
            @endforeach

            @if(count($nav['more']) > 0 || count($nav['more-footer']) > 0)
                <button type="button" class="app-tab" command="show-modal" commandfor="app-more-sheet" aria-haspopup="dialog">
                    <x-icon name="menu" size="22" />
                    <span class="app-tab__label">{{ __('ui.layout.more') }}</span>
                </button>
            @endif
        </nav>
    @endif
@endsection

@section('modals')
    @if(count($nav['more']) > 0 || count($nav['more-footer']) > 0)
        <x-ui.dialog id="app-more-sheet" :title="__('ui.layout.more')" variant="sheet">
            @include('modules.tenancy.partials.shop_switcher')

            <nav class="flex flex-col gap-1" aria-label="{{ __('ui.layout.more') }}">
                @foreach($nav['more'] as $item)
                    <a href="{{ $item['url'] }}" class="ui-menu-item" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" size="20" class="shrink-0" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <x-slot:footer>
                @foreach($nav['more-footer'] as $item)
                    @if($item['method'] === 'post')
                        <form method="post" action="{{ $item['url'] }}">
                            @csrf
                            <button type="submit" class="ui-btn ui-btn--danger w-full">{{ $item['label'] }}</button>
                        </form>
                    @else
                        <a href="{{ $item['url'] }}" class="ui-btn ui-btn--secondary w-full">{{ $item['label'] }}</a>
                    @endif
                @endforeach
            </x-slot:footer>
        </x-ui.dialog>
    @endif
@endsection
