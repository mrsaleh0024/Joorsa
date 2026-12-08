@props([
    'name' => null,
    'value' => null,
    'id' => null,
    'checked' => false,
])

@php
    $id = $id ?? 'f-'.uniqid();
@endphp

<label for="{{ $id }}" class="flex min-h-12 cursor-pointer items-center gap-3 py-1 text-body text-ink">
    <input
        type="radio"
        id="{{ $id }}"
        @if($name) name="{{ $name }}" @endif
        @if($value !== null) value="{{ $value }}" @endif
        @checked($checked)
        class="ui-radio shrink-0"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        {{ $attributes }}
    />
    <span>{{ $slot }}</span>
</label>
