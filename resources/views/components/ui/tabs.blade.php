@props([
    'hash' => null,
])

@php
    /*
     | Tabs (S03 3.4). Children are <x-ui.tab> components; CSS orders
     | all tab buttons into one row (the sections use display:contents
     | and carry role=presentation). Selection shows as an underline
     | AND font weight — never color alone.
     |
     | hash: optional "#name" sync — selecting a tab rewrites the URL
     | fragment to #hash-id and a matching fragment wins on load.
     */
@endphp

<div class="ui-tabs" role="tablist" x-data='uiTabs({ hash: @json($hash) })' {{ $attributes }}>
    {{ $slot }}
</div>
