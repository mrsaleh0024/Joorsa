@props([
    'variant' => 'line',
    'width' => null,
    'height' => null,
])

@php
    /*
     | Skeleton loader (S03 3.4, docs/01 section 6): shaped like the
     | content it replaces, --bg-subtle, no heavy shimmer — only a
     | gentle opacity pulse (0.6 ↔ 1), static under
     | prefers-reduced-motion. Each skeleton is aria-hidden; the
     | surrounding loading container carries aria-busy="true".
     |
     | variant: line | circle | row | card
     */

    $style = collect(array_filter([
        $width !== null ? "inline-size: {$width};" : null,
        $height !== null ? "block-size: {$height};" : null,
    ]))->implode(' ');
@endphp

@if($variant === 'circle')
    <div class="ui-skeleton rounded-pill aspect-square" @if($style) style="{{ $style }}" @endif aria-hidden="true"></div>
@elseif($variant === 'row')
    <div class="flex items-center gap-3" aria-hidden="true">
        <div class="ui-skeleton rounded-pill shrink-0" style="inline-size: 3rem; block-size: 3rem;"></div>
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <div class="ui-skeleton h-4 rounded-pill"></div>
            <div class="ui-skeleton h-4 w-3/5 rounded-pill"></div>
        </div>
    </div>
@elseif($variant === 'card')
    <div class="rounded-card border border-line bg-surface p-4" aria-hidden="true">
        <div class="ui-skeleton h-5 w-1/2 rounded-pill"></div>
        <div class="mt-4 space-y-3">
            <div class="ui-skeleton h-4 rounded-pill"></div>
            <div class="ui-skeleton h-4 w-11/12 rounded-pill"></div>
            <div class="ui-skeleton h-4 w-4/5 rounded-pill"></div>
        </div>
    </div>
@else
    <div class="ui-skeleton h-4 rounded-pill" @if($style) style="{{ $style }}" @endif aria-hidden="true"></div>
@endif
