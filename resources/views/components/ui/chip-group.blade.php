@props([
    'name' => null,
    'mode' => 'multi',
    'values' => [],
])

@php
    /*
     | Chip group (S03 3.4): horizontal filter/selection row.
     |
     | mode=multi  → any number of chips selected; hidden inputs are
     |               named name[] so forms receive every value
     | mode=single → one chip at most; hidden input carries one value
     |
     | Chips inside use the button flavor of ui.chip (toggle/has/
     | chipClass from this component's Alpine scope). Changes bubble
     | as joorsa:chips-change with the selected values.
     |
     | values: initially selected values (array).
     */

    if ($mode !== 'single' && $mode !== 'multi') {
        $mode = 'multi';
    }
@endphp

<div
    x-data='uiChips({ mode: "{{ $mode }}", name: @json((string) $name), values: @json($values) })'
    class="ui-chip-group"
    {{ $attributes }}
>
    {{ $slot }}

    <template x-for="value in selected" :key="value">
        <input type="hidden" :name="inputName" :value="value">
    </template>
</div>
