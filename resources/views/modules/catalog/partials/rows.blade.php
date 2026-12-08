@php
    /*
     | The catalog rows fragment (S10 6): rendered standalone for
     | the ?fragment=1 "more" fetch and inside the list page.
     */
@endphp

@foreach($products as $product)
    <a
        href="{{ route('app.catalog.edit', $product->uid) }}"
        class="block rounded-card border border-line bg-surface p-4 transition duration-120 hover:bg-subtle"
        data-product-row="{{ $product->uid }}"
    >
        <div class="flex items-start justify-between gap-3">
            <p class="min-w-0 flex-1 truncate text-body font-medium text-ink">{{ $product->name }}</p>
            <p class="shrink-0 text-body font-medium text-ink">{{ money($product->price) }}</p>
        </div>

        <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-small text-ink-2">
            <span>{{ __('catalog.unit.'.$product->unit) }}</span>

            @if($product->category)
                <span aria-hidden="true">·</span>
                <span>{{ $product->category }}</span>
            @endif

            <span aria-hidden="true">·</span>
            <span>{{ $product->last_used_at !== null ? __('catalog.last_used', ['time' => jrelative($product->last_used_at)]) : __('catalog.never_used') }}</span>

            @unless($product->is_active)
                <x-ui.badge tone="neutral">{{ __('catalog.filter.inactive') }}</x-ui.badge>
            @endunless
        </div>
    </a>
@endforeach

@if(isset($hasMore) && $hasMore && isset($page))
    <div data-next-page="{{ $page + 1 }}" hidden></div>
@endif
