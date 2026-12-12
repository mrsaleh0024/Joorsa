@props([
    'name' => null,
    'value' => '1',
    'id' => null,
    'checked' => false,
])

@php
    $id = $id ?? ($name !== null && $name !== ''
        ? str_replace(['[', ']'], '-', $name)
        : 'f-'.uniqid());
@endphp

<label for="{{ $id }}" class="flex min-h-12 cursor-pointer items-center gap-3 py-1 text-body text-ink">
    <input
        type="checkbox"
        role="switch"
        id="{{ $id }}"
        @if($name) name="{{ $name }}" @endif
        value="{{ $value }}"
        @checked($checked)
        class="ui-switch shrink-0"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        {{ $attributes }}
    />
    <span>{{ $slot }}</span>
</label>
