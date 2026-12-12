@props([
    'name' => null,
    'value' => null,
    'id' => null,
    'rows' => 3,
    'maxRows' => 8,
])

@php
    $id = $id ?? ($name !== null && $name !== ''
        ? str_replace(['[', ']'], '-', $name)
        : 'f-'.uniqid());

    $value = old($name, $value);

    $classes = 'w-full resize-none rounded-field border border-field bg-surface px-3.5 py-2.5 text-control text-ink'
        .' placeholder:text-ink-2 transition duration-120'
        .' hover:border-ink-2'
        .' disabled:border-line disabled:bg-subtle disabled:text-ink-disabled';
@endphp

<div x-data="textareaGrow" data-max-rows="{{ (int) $maxRows }}">
    <textarea
        id="{{ $id }}"
        @if($name) name="{{ $name }}" @endif
        rows="{{ (int) $rows }}"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        class="{{ $classes }}"
        x-on:input="grow"
        {{ $attributes }}
    >@if($value !== null && $value !== ''){{ $value }}@endif</textarea>

    <p data-counter hidden class="mt-1 text-caption text-ink-2" data-template="{{ __('ui.textarea.counter') }}"></p>
</div>
