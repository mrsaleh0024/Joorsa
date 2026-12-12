@php
    /*
     | Admin shell (S04 section 4.5): top bar + sidebar (mobile: a
     | sheet behind the menu button), the «پنل مدیریت» badge and
     | noindex. Navigation comes from NavigationBuilder::for('admin')
     | (empty until S19). Sections:
     |   title      — document title
     |   actions    — top-bar icon buttons (optional)
     |   admin_body — the page content
     */
    $nav = \App\Modules\Support\Navigation\NavigationBuilder::for('admin');
    $hasNav = count($nav['tab']) > 0 || count($nav['more']) > 0 || count($nav['more-footer']) > 0;
@endphp

@extends('layouts.base')

@section('content')
    <div class="app-shell">
        <header class="app-shell__topbar">
            <button
                type="button"
                class="flex h-12 w-12 items-center justify-center rounded-button text-action hover:bg-action-subtle lg:hidden"
                command="show-modal"
                commandfor="admin-menu-sheet"
                aria-label="{{ __('ui.layout.menu') }}"
                @unless($hasNav) hidden @endunless
            >
                <x-icon name="menu" size="22" />
            </button>

            <h1 class="app-shell__title">@yield('title', config('app.name'))</h1>

            <span class="ms-2 hidden rounded-pill border border-neutral-line bg-neutral-soft px-2.5 py-1 text-caption font-bold text-neutral sm:inline-flex">
                {{ __('ui.layout.admin_badge') }}
            </span>

            <div class="app-shell__actions">
                @yield('actions')
            </div>
        </header>

        <aside class="app-shell__sidebar hidden lg:flex">
            <div class="px-2 pb-4">
                <x-brand.logo variant="horizontal" />
            </div>

            <span class="mb-4 inline-flex w-fit rounded-pill border border-neutral-line bg-neutral-soft px-2.5 py-1 text-caption font-bold text-neutral">
                {{ __('ui.layout.admin_badge') }}
            </span>

            <nav class="flex flex-col gap-1" aria-label="{{ __('ui.layout.admin_badge') }}">
                @foreach([$nav['tab'], $nav['more']] as $group)
                    @foreach($group as $item)
                        <a href="{{ $item['url'] }}" class="app-sidebar__item" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" size="20" class="shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>
        </aside>

        <div class="app-shell__body">
            @yield('admin_body')
        </div>
    </div>
@endsection

@section('modals')
    @if($hasNav)
        <x-ui.dialog id="admin-menu-sheet" :title="__('ui.layout.admin_badge')" variant="sheet">
            <nav class="flex flex-col gap-1" aria-label="{{ __('ui.layout.admin_badge') }}">
                @foreach([$nav['tab'], $nav['more']] as $group)
                    @foreach($group as $item)
                        <a href="{{ $item['url'] }}" class="ui-menu-item" @if(request()->routeIs($item['active'])) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" size="20" class="shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                @endforeach
            </nav>
        </x-ui.dialog>
    @endif
@endsection
