@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'required' => false,
    'id' => null,
    'name' => null,
])

@php
    // Deterministic id from the field name (inputs inside compute the
    // same id) so label, hint, error and the control stay wired.
    $id = $id ?? ($name !== null && $name !== ''
        ? str_replace(['[', ']'], '-', $name)
        : 'f-'.uniqid());
@endphp

<div data-field @if($error !== null && $error !== '') data-invalid @endif {{ $attributes }}>
    @if($label)
        <label for="{{ $id }}" class="mb-1.5 block text-small font-medium text-ink">
            <span data-label-text>{{ $label }}</span>
            @if($required)
                <span class="text-danger" aria-hidden="true">*</span>
                <span class="sr-only">{{ __('ui.required') }}</span>
            @endif
        </label>
    @endif

    @if($hint)
        <p id="{{ $id }}-hint" class="mb-1.5 text-caption text-ink-2">{{ $hint }}</p>
    @endif

    {{ $slot }}

    <p id="{{ $id }}-error" data-error @if(! $error) hidden @endif class="mt-1.5 flex items-start gap-1.5 text-small text-danger">
        <x-icon name="circle-alert" size="16" class="mt-0.5 shrink-0" />
        <span data-error-text>{{ $error }}</span>
    </p>
</div>
