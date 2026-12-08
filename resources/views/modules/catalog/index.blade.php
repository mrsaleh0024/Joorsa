@php
    /*
     | The catalog list (S10 6): search, the single-choice category
     | chips (all / top 8 categories / uncategorized / inactive),
     | the merge banner with its review button, the count, the
     | rows and the "more" button (offset pagination). The
     | category sheet renames; the duplicates sheet reviews.
     |
     | $products, $total, $categories, $filters, $duplicateCount,
     | $page, $hasMore.
     */
@endphp

@extends('layouts.app')

@section('title', __('catalog.title'))

@section('app_body')
    <div class="mx-auto max-w-3xl space-y-4" x-data="catalogList">
        <form method="GET" action="{{ route('app.catalog.index') }}" class="flex-1" role="search">
            @if($filters['category'] !== '')
                <input type="hidden" name="category" value="{{ $filters['category'] }}" />
            @endif

            <label for="catalog-q" class="sr-only">{{ __('catalog.search.placeholder') }}</label>
            <x-ui.input name="q" identifier id="catalog-q" type="search" :value="$filters['search']" :placeholder="__('catalog.search.placeholder')" />
        </form>

        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
            <x-ui.chip :href="route('app.catalog.index', $filters['search'] !== '' ? ['q' => $filters['search']] : [])" :selected="$filters['category'] === ''">
                {{ __('catalog.filter.all') }}
            </x-ui.chip>

            @foreach($categories as $category)
                @php($params = array_filter(['q' => $filters['search'], 'category' => $category['name']]))
                <x-ui.chip :href="route('app.catalog.index', $params)" :selected="$filters['category'] === $category['name']">
                    {{ $category['name'] }}
                </x-ui.chip>
            @endforeach

            @php($noneParams = array_filter(['q' => $filters['search'], 'category' => '__none']))
            <x-ui.chip :href="route('app.catalog.index', $noneParams)" :selected="$filters['category'] === '__none'">
                {{ __('catalog.filter.none') }}
            </x-ui.chip>

            @php($inactiveParams = array_filter(['q' => $filters['search'], 'category' => '__inactive']))
            <x-ui.chip :href="route('app.catalog.index', $inactiveParams)" :selected="$filters['category'] === '__inactive'">
                {{ __('catalog.filter.inactive') }}
            </x-ui.chip>
        </div>

        @if($duplicateCount > 0)
            <div class="flex items-center justify-between gap-3 rounded-card border border-warning bg-warning-soft p-3">
                <p class="flex items-center gap-2 text-small text-ink">
                    <x-icon name="copy" size="18" class="shrink-0 text-warning-ink" />
                    {{ __('catalog.dup.banner', ['n' => fa_number($duplicateCount)]) }}
                </p>
                <x-ui.button variant="secondary" :href="route('app.catalog.duplicates')" class="!min-h-10 !px-3 !text-small">
                    {{ __('catalog.dup.review') }}
                </x-ui.button>
            </div>
        @endif

        <p class="text-small text-ink-2">{{ __('catalog.count', ['n' => fa_number($total)]) }}</p>

        <div class="space-y-3" data-product-list>
            @include('modules.catalog.partials.rows', ['products' => $products])
        </div>

        @if(count($products) === 0)
            <x-ui.empty-state
                illustration="package"
                :title="$filters['search'] !== '' || $filters['category'] !== '' ? __('catalog.empty.filtered') : __('catalog.empty.title')"
                :body="$filters['search'] !== '' || $filters['category'] !== '' ? '' : __('catalog.empty.body')"
            >
                <x-slot:action>
                    <x-ui.button :href="route('app.catalog.create')" icon="plus">{{ __('catalog.empty.cta') }}</x-ui.button>
                </x-slot:action>
            </x-ui.empty-state>
        @endif

        @if($hasMore)
            <div class="flex justify-center" data-more-wrap>
                <x-ui.button
                    variant="secondary"
                    icon="chevron-down"
                    type="button"
                    data-more
                    data-url="{{ route('app.catalog.index', array_filter(['q' => $filters['search'], 'category' => $filters['category'], 'fragment' => 1, 'page' => $page + 1])) }}"
                >
                    {{ __('ui.action.more') }}
                </x-ui.button>
            </div>
        @endif
    </div>
@endsection

@section('action_bar')
    <x-ui.button :href="route('app.catalog.create')" icon="plus" class="w-full">
        {{ __('catalog.create.title') }}
    </x-ui.button>
@endsection
