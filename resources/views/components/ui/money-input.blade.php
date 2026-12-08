@props([
    'name' => null,
    'value' => null,
    'id' => null,
])

@php
    $id = $id ?? ($name !== null && $name !== ''
        ? str_replace(['[', ']'], '-', $name)
        : 'f-'.uniqid());

    $value = old($name, $value);

    $classes = 'h-12 w-full rounded-field border border-field bg-surface px-3.5 pe-16 text-control text-ink'
        .' placeholder:text-ink-2 transition duration-120'
        .' hover:border-ink-2'
        .' disabled:border-line disabled:bg-subtle disabled:text-ink-disabled';
@endphp

{{--
    Live grouping with the Persian thousands separator (U+066C) and
    Persian digits; the hidden twin keeps the raw integer amount in
    tomans (max 12 digits) as the submitted value.
--}}
<div data-control x-data="moneyInput" class="relative">
    <input
        type="text"
        id="{{ $id }}"
        inputmode="numeric"
        autocomplete="off"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        class="{{ $classes }}"
        x-on:input="sync"
        {{ $attributes }}
    />

    <span class="pointer-events-none absolute inset-y-0 end-0 flex items-center pe-3.5 text-small text-ink-2" aria-hidden="true">{{ __('ui.money.unit') }}</span>

    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-amount />
</div>
