@props([
    'action' => null,
    'method' => 'POST',
    'ajax' => false,
    'scrollOffset' => 88,
    'warnUnsaved' => true,
])

@php
    $method = strtoupper($method);
    $serverErrors = $errors->any() ? $errors->toArray() : [];
@endphp

<form
    novalidate
    @if($action) action="{{ $action }}" @endif
    method="{{ $method === 'GET' ? 'GET' : 'POST' }}"
    x-data="uiForm"
    data-ajax="{{ $ajax ? 'true' : 'false' }}"
    data-scroll-offset="{{ (int) $scrollOffset }}"
    @if($warnUnsaved) data-warn-unsaved @endif
    data-server-errors='{{ json_encode($serverErrors, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}'
    {{ $attributes }}
>
    @csrf

    @if($method !== 'GET' && $method !== 'POST')
        @method($method)
    @endif

    {{--
        Non-field (business rule) errors land here as a ui.alert with a
        follow-up action; populated by ui-form.js.
    --}}
    <div data-form-alert hidden class="mb-6"></div>

    <x-ui.error-summary />

    @isset($alert)
        <div class="mb-6">
            {{ $alert }}
        </div>
    @endisset

    <div class="space-y-6">
        {{ $slot }}
    </div>
</form>
