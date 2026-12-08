@php
    /*
     | The app navigation column (S04 section 4.5 refresh), shared
     | by the desktop sidebar and the mobile drawer: brand, the
     | shop switcher, every visible nav item (tabs + more) and the
     | logout form pinned to the bottom.
     |
     | Expects: $tabs, $nav (from NavigationBuilder in the layout).
     */
@endphp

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
