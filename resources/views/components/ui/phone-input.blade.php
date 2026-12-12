@props([
    'name' => null,
    'value' => null,
    'id' => null,
    'autocomplete' => 'tel',
])

@php
    $id = $id ?? ($name !== null && $name !== ''
        ? str_replace(['[', ']'], '-', $name)
        : 'f-'.uniqid());

    $value = old($name, $value);

    $classes = 'h-12 w-full rounded-field border border-field bg-surface px-3.5 text-control text-ink'
        .' placeholder:text-ink-2 transition duration-120 text-start'
        .' hover:border-ink-2'
        .' disabled:border-line disabled:bg-subtle disabled:text-ink-disabled';
@endphp

{{--
    The visible input never carries the field name: the hidden twin is
    updated live with the normalized 09xxxxxxxxx value (lib/persian
    normalizePhone) so the submitted value is always canonical.
--}}
<div data-control x-data="phoneInput">
    <input
        type="text"
        id="{{ $id }}"
        data-phone-input
        dir="ltr"
        inputmode="tel"
        autocomplete="{{ $autocomplete }}"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        class="{{ $classes }}"
        x-on:input="sync"
        x-on:blur="commit"
        {{ $attributes }}
    />

    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-normalized />
</div>
