@props([
    'name' => null,
    'value' => null,
    'id' => null,
    'autocomplete' => 'current-password',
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

    $showLabel = __('ui.password.show');
    $hideLabel = __('ui.password.hide');
@endphp

<div class="relative" x-data="passwordInput">
    <input
        type="password"
        id="{{ $id }}"
        @if($name) name="{{ $name }}" @endif
        @if($value !== null && $value !== '') value="{{ $value }}" @endif
        autocomplete="{{ $autocomplete }}"
        aria-describedby="{{ $id }}-hint {{ $id }}-error"
        class="{{ $classes }} pe-12"
        x-bind:type="visible ? 'text' : 'password'"
        {{ $attributes }}
    />

    <button
        type="button"
        class="absolute inset-y-0 end-0 flex h-12 w-12 items-center justify-center rounded-field text-ink-2 transition duration-120 hover:text-action"
        x-bind:aria-pressed="visible"
        x-bind:aria-label="visible ? '{{ $hideLabel }}' : '{{ $showLabel }}'"
        x-on:click="toggle"
    >
        <x-icon name="eye" size="20" x-show="!visible" />
        <x-icon name="eye-off" size="20" x-show="visible" />
    </button>
</div>
