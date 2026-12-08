@php
    /*
     | The customers list (S09 6): search box + filter sheet, the
     | single-choice status chips, the count, the rows (presenter-
     | masked phones), the keyset "more" button and the primary
     | action. All links are GET forms so chips, search and geo
     | filters compose in the query string.
     |
     | $q, $filters, $total, $customers, $truncated, $searchMode,
     | $nextCursor.
     */
    $statuses = ['all', 'dnc', 'consent', 'suspect', 'archived'];
    $base = ['status' => $filters['status']];
    if (! empty($filters['tags'])) { $base['tags'] = $filters['tags']; }
    if (! empty($filters['province_id'])) { $base['province_id'] = $filters['province_id']; }
    if (! empty($filters['city_id'])) { $base['city_id'] = $filters['city_id']; }
@endphp

@extends('layouts.app')

@section('title', __('customers.title'))

@section('app_body')
    <div class="mx-auto max-w-3xl space-y-4" x-data="customerList">
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('app.customers.index') }}" class="flex-1" role="search">
                @foreach(['status', 'tags[]', 'province_id', 'city_id'] as $carry)
                    @if($carry === 'tags[]')
                        @foreach(($filters['tags'] ?? []) as $tag)
                            <input type="hidden" name="tags[]" value="{{ $tag }}" />
                        @endforeach
                    @else
                        @if(($filters[$carry === 'tags[]' ? 'tags' : $carry] ?? null) && $carry !== 'status')
                            <input type="hidden" name="{{ $carry }}" value="{{ $filters[$carry] }}" />
                        @endif
                    @endif
                @endforeach
                <input type="hidden" name="status" value="{{ $filters['status'] }}" />

                <label for="customer-q" class="sr-only">{{ __('customers.search.label') }}</label>
                <x-ui.input name="q" identifier id="customer-q" :value="$q" type="search" :placeholder="__('customers.search.placeholder')" />
            </form>

            <x-ui.button variant="secondary" icon="settings" type="button" command="show-modal" commandfor="customer-filter-sheet" aria-label="{{ __('customers.filter.title') }}" />
        </div>

        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1" data-chip-scroll>
            @foreach($statuses as $status)
                @php($params = array_merge($base, ['status' => $status]))
                <x-ui.chip :href="route('app.customers.index', $params)" :selected="$filters['status'] === $status" :icon="$status === 'all' ? null : ($status === 'dnc' ? 'ban' : ($status === 'consent' ? 'check' : ($status === 'suspect' ? 'circle-alert' : 'inbox')))">
                    {{ __('customers.filter.'.$status) }}
                </x-ui.chip>
            @endforeach
        </div>

        <p class="text-small text-ink-2">{{ __('customers.count', ['n' => fa_number($total)]) }}</p>

        @if($searchMode && mb_strlen($q) < 2)
            <x-ui.alert tone="info">{{ __('customers.search.min') }}</x-ui.alert>
        @endif

        @if($truncated)
            <x-ui.alert tone="warning">{{ __('customers.search.too_many') }}</x-ui.alert>
        @endif

        <div class="space-y-3" data-customer-list>
            @include('modules.customers.partials.rows', ['customers' => $customers])
        </div>

        @if(count($customers) === 0)
            <x-ui.empty-state
                illustration="inbox"
                :title="$q !== '' || $filters['status'] !== 'all' || ! empty($filters['tags']) ? __('customers.empty.filtered') : __('customers.empty.title')"
                :body="$q !== '' || $filters['status'] !== 'all' || ! empty($filters['tags']) ? '' : __('customers.empty.body')"
            >
                <x-slot:action>
                    @can('customers.edit')
                        <x-ui.button :href="route('app.customers.create')" icon="plus">{{ __('customers.empty.cta') }}</x-ui.button>
                    @endcan
                </x-slot:action>
            </x-ui.empty-state>
        @endif

        <div
            data-load="customerUndo"
            data-restore-url="{{ route('app.customers.restore', '__UID__') }}"
            data-token="{{ csrf_token() }}"
            hidden
        ></div>

        @if(! $searchMode && $nextCursor !== null)
            <div class="flex justify-center" data-more-wrap>
                <x-ui.button
                    variant="secondary"
                    icon="chevron-down"
                    type="button"
                    data-more
                    data-url="{{ route('app.customers.index', array_merge($base, ['cursor' => $nextCursor, 'fragment' => 1])) }}"
                >
                    {{ __('ui.action.more') }}
                </x-ui.button>
            </div>
        @endif
    </div>

    <x-ui.dialog id="customer-filter-sheet" :title="__('customers.filter.title')" variant="sheet">
        <div class="space-y-6">
            <fieldset>
                <legend class="mb-2 text-small font-medium text-ink">{{ __('customers.filter.tags') }}</legend>
                <x-ui.chip-group name="tags[]" :values="$filters['tags'] ?? []">
                    @php($popular = app(App\Modules\Customers\Queries\PopularTagsQuery::class)->top($currentShop?->id ?? 0))
                    @forelse($popular as $item)
                        <x-ui.chip name="tags[]" :value="$item['tag']" :checked="in_array($item['tag'], $filters['tags'] ?? [])">
                            {{ $item['tag'] }}
                        </x-ui.chip>
                    @empty
                        <p class="text-small text-ink-2">{{ __('customers.tags.hint') }}</p>
                    @endforelse
                </x-ui.chip-group>
            </fieldset>

            <x-geo.province-city province-value="{{ $filters['province_id'] ?? '' }}" city-value="{{ $filters['city_id'] ?? '' }}" />

            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('app.customers.index') }}" class="text-small text-action underline-offset-4 hover:underline">{{ __('tenancy.contact.reset') }}</a>
                <x-ui.button type="submit" icon="check">{{ __('customers.filter.title') }}</x-ui.button>
            </div>
        </div>
    </x-ui.dialog>
@endsection

@section('action_bar')
    @can('customers.edit')
        <x-ui.button :href="route('app.customers.create')" icon="plus" class="w-full">
            {{ __('customers.create.title') }}
        </x-ui.button>
    @endcan
@endsection
