@props([
    'name' => null,
    'id' => null,
    'compact' => false, // icon-only trigger for tight forms
    'maxKb' => null,
    'maxSide' => null,
    'quality' => null,
])

@php
    if ($name === null || $name === '') {
        throw new InvalidArgumentException('ui.uploader requires a name.');
    }

    $id = $id ?? str_replace(['[', ']'], '-', $name);

    // Client-side defaults come from config('joorsa.upload') (S04
    // section 4.4 rule 8); the server always re-validates.
    $maxKb = (int) ($maxKb ?? config('joorsa.upload.max_kb'));
    $maxSide = (int) ($maxSide ?? 1600);
    $quality = (float) ($quality ?? 0.82);
@endphp

<div
    data-control
    x-data="uiUploader"
    data-max-kb="{{ $maxKb }}"
    data-max-side="{{ $maxSide }}"
    data-quality="{{ $quality }}"
>
    <input
        type="file"
        name="{{ $name }}"
        id="{{ $id }}"
        accept="image/jpeg,image/png,image/webp"
        hidden
        data-uploader-input
        {{ $attributes }}
    />

    <button
        type="button"
        data-uploader-cta
        @class([
            'inline-flex items-center justify-center gap-2 rounded-button text-control font-medium text-action transition duration-120 ease-out hover:bg-action-subtle active:scale-[.98]',
            'h-12 px-5' => ! $compact,
            'h-12 w-12' => $compact,
        ])
        @if($compact) aria-label="{{ __('ui.uploader.choose') }}" data-tooltip="{{ __('ui.uploader.choose') }}" @endif
    >
        <x-icon name="camera" size="20" />
        @unless($compact)<span>{{ __('ui.uploader.choose') }}</span>@endunless
    </button>

    {{-- Processing state: «در حال آماده‌سازی عکس…» --}}
    <p data-uploader-processing hidden class="mt-3 flex items-center gap-2 text-small text-ink-2" role="status">
        <x-icon name="loader-circle" size="16" class="animate-spin" />
        {{ __('ui.uploader.processing') }}
    </p>

    {{-- Preview card --}}
    <div data-uploader-preview hidden class="mt-3 flex items-center gap-3 rounded-card border border-line bg-surface p-3">
        <img data-uploader-image class="h-[4.5rem] w-[4.5rem] shrink-0 rounded-field object-cover" alt="" />
        <div class="min-w-0 flex-1">
            <p data-uploader-name class="truncate text-body font-medium text-ink"></p>
            <p data-uploader-meta class="text-caption text-ink-2"></p>
        </div>
        <button type="button" data-uploader-replace class="flex h-11 w-11 items-center justify-center rounded-button text-action hover:bg-action-subtle" aria-label="{{ __('ui.uploader.replace') }}" data-tooltip="{{ __('ui.uploader.replace') }}">
            <x-icon name="refresh-cw" size="18" />
        </button>
        <button type="button" data-uploader-remove class="flex h-11 w-11 items-center justify-center rounded-button text-danger hover:bg-danger-soft" aria-label="{{ __('ui.uploader.remove') }}" data-tooltip="{{ __('ui.uploader.remove') }}">
            <x-icon name="x" size="18" />
        </button>
    </div>

    {{-- Upload progress bar --}}
    <p data-uploader-progress hidden class="mt-3 text-small text-ink-2" role="status"></p>

    {{-- Inline error + retry --}}
    <div data-uploader-error hidden class="mt-3 flex flex-wrap items-center gap-2" role="alert">
        <p class="flex items-center gap-1.5 text-small text-danger">
            <x-icon name="circle-alert" size="16" class="shrink-0" />
            <span data-uploader-error-text></span>
        </p>
        <button type="button" data-uploader-retry class="rounded-button border border-field px-3 py-2 text-small font-medium text-action hover:bg-subtle">
            {{ __('ui.form.retry') }}
        </button>
    </div>
</div>
