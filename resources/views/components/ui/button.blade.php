@props([
    'variant' => 'primary',
    'type' => 'button',
    'icon' => null,
    'iconEnd' => null,
    'href' => null,
    'loading' => false,
])

@php
    $base = 'inline-flex h-12 items-center justify-center gap-2 rounded-button px-5 text-control font-medium'
        .' transition duration-120 ease-out active:scale-[.98]'
        .' disabled:pointer-events-none disabled:active:scale-100';

    $variants = [
        'primary' => 'bg-action text-on-dark hover:bg-action-hover active:bg-action-pressed'
            .' disabled:bg-subtle disabled:text-ink-disabled',
        'secondary' => 'border border-field bg-surface text-ink hover:bg-subtle'
            .' active:bg-action-subtle active:text-action'
            .' disabled:border-line disabled:bg-surface disabled:text-ink-disabled',
        'ghost' => 'text-action hover:bg-action-subtle active:text-action-pressed'
            .' disabled:text-ink-disabled',
        'danger' => 'bg-danger text-on-dark hover:bg-danger/90 active:bg-danger/80'
            .' disabled:bg-subtle disabled:text-ink-disabled',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if($href)
    <a href="{{ $href }}" class="{{ $classes }}" {{ $attributes }}>
        @if($icon)<x-icon :name="$icon" size="20" />@endif
        <span data-label>{{ $slot }}</span>
        @if($iconEnd)<x-icon :name="$iconEnd" size="20" />@endif
    </a>
@else
    <button
        type="{{ $type }}"
        @if($loading) data-loading aria-busy="true" disabled @endif
        class="{{ $classes }}"
        {{ $attributes }}
    >
        @if($icon)<x-icon :name="$icon" size="20" />@endif
        <span data-spinner class="hidden" aria-hidden="true"><x-icon name="loader-circle" size="20" class="animate-spin" /></span>
        <span data-label>{{ $slot }}</span>
        @if($iconEnd)<x-icon :name="$iconEnd" size="20" />@endif
    </button>
@endif
