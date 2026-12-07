@props([
    'icon' => null,
    'href' => null,
    'danger' => false,
])

@php
    $base = 'flex min-h-12 w-full items-center gap-3 px-4 text-body transition duration-120 ease-out';

    $tone = $danger
        ? 'text-danger hover:bg-danger-soft active:scale-[.98]'
        : 'text-ink hover:bg-subtle active:bg-action-subtle active:text-action';
@endphp

@if($href)
    <a href="{{ $href }}" data-menu-item class="{{ $base }} {{ $tone }}" {{ $attributes }}>
        @if($icon)<x-icon :name="$icon" size="20" class="shrink-0" />@endif
        <span class="py-2">{{ $slot }}</span>
    </a>
@else
    <button type="button" data-menu-item class="{{ $base }} {{ $tone }}" {{ $attributes }}>
        @if($icon)<x-icon :name="$icon" size="20" class="shrink-0" />@endif
        <span class="py-2">{{ $slot }}</span>
    </button>
@endif
