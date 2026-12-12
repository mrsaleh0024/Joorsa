@props([
    'tone' => 'neutral',
    'icon' => null,
])

@php
    /*
     | Status badge (S03 3.4, docs/01 section 8): system colors only —
     | never brand colors for state. Status tones (success/warning/
     | danger/info) MUST carry an icon: state is never color alone (N8).
     | `growth` is reserved for positive value figures.
     */

    $statusTones = ['success', 'warning', 'danger', 'info'];

    if (in_array($tone, $statusTones, true) && ($icon === null || $icon === '')) {
        throw new InvalidArgumentException("ui.badge: tone [{$tone}] expresses state, so it requires an icon (N8 — never color alone).");
    }

    if (! in_array($tone, ['success', 'warning', 'danger', 'info', 'neutral', 'action', 'growth'], true)) {
        $tone = 'neutral';
    }

    $tones = [
        'success' => 'border-success-line bg-success-soft text-success',
        'warning' => 'border-warning-line bg-warning-soft text-warning',
        'danger' => 'border-danger-line bg-danger-soft text-danger',
        'info' => 'border-info-line bg-info-soft text-info',
        'neutral' => 'border-neutral-line bg-neutral-soft text-neutral',
        'action' => 'border-action/20 bg-action-subtle text-action',
        'growth' => 'border-growth/20 bg-growth-subtle text-growth',
    ];
@endphp

<span class="inline-flex items-center gap-1 rounded-pill border px-2.5 py-0.5 text-caption font-medium {{ $tones[$tone] }} {{ $attributes->merge(['class' => '']) }}">
    @if($icon)<x-icon :name="$icon" size="16" class="shrink-0" />@endif
    {{ $slot }}
</span>
