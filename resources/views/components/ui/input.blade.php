@props([
    'type' => 'text',
    'name' => null,
    'value' => null,
    'id' => null,
    'identifier' => false,
])

@php
    $id = $id ?? ($name !== null && $name !== ''
        ? str_replace(['[', ']'], '-', $name)
        : 'f-'.uniqid());

    $value = old($name, $value);

    $classes = 'h-12 w-full rounded-field border border-field bg-surface px-3.5 text-control text-ink'
        .' placeholder:text-ink-2 transition duration-120'
        .' hover:border-ink-2'
        .' disabled:border-line disabled:bg-subtle disabled:text-ink-disabled';
@endphp

<input
    type="{{ $type }}"
    id="{{ $id }}"
    @if($name) name="{{ $name }}" @endif
    @if($value !== null && $value !== '') value="{{ $value }}" @endif
    aria-describedby="{{ $id }}-hint {{ $id }}-error"
    class="{{ $classes }}"
    @if($identifier) autocapitalize="off" autocorrect="off" spellcheck="false" @endif
    {{ $attributes }}
/>
