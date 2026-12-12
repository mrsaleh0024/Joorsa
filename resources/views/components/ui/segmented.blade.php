@props([
    'hash' => null,
])

@php
    /*
     | Segmented control (S03 3.4) — the tabs pattern for four or
     | fewer options. Same <x-ui.tab> children, compact pill styling;
     | selection = surface background + weight, never color alone.
     */
@endphp

<div class="ui-segmented" role="tablist" x-data='uiTabs({ hash: @json($hash) })' {{ $attributes }}>
    {{ $slot }}
</div>
