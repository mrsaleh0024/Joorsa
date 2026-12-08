@props([
    'tone' => 'info',
    'title' => null,
])

@php
    $icons = [
        'success' => 'circle-check',
        'warning' => 'triangle-alert',
        'danger' => 'circle-alert',
        'info' => 'info',
        'neutral' => 'info',
    ];

    $tones = [
        'success' => 'border-success-line bg-success-soft',
        'warning' => 'border-warning-line bg-warning-soft',
        'danger' => 'border-danger-line bg-danger-soft',
        'info' => 'border-info-line bg-info-soft',
        'neutral' => 'border-neutral-line bg-neutral-soft',
    ];

    $titleColors = [
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
        'info' => 'text-info',
        'neutral' => 'text-neutral',
    ];

    $icon = $icons[$tone] ?? 'info';
    $classes = $tones[$tone] ?? $tones['info'];
    $titleColor = $titleColors[$tone] ?? 'text-info';
@endphp

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" class="flex items-start gap-3 rounded-card border p-4 {{ $classes }}">
    <x-icon :name="$icon" size="20" class="{{ $titleColor }} mt-0.5 shrink-0" />

    <div class="min-w-0 flex-1">
        @if($title)
            <p class="text-body font-bold {{ $titleColor }}">{{ $title }}</p>
        @endif

        <div class="text-body text-ink">{{ $slot }}</div>

        @isset($action)
            <div class="mt-3 flex flex-wrap gap-3">
                {{ $action }}
            </div>
        @endisset
    </div>
</div>
