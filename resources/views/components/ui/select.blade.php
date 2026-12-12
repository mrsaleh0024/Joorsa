@props([
    'name' => null,
    'id' => null,
    'value' => null,
    'options' => null, // array|json: [{value, label, hint?, disabled?}]
    'source' => null, // remote options endpoint (S04 contract 3.1)
    'param' => null, // query parameter carrying the parent value
    'dependsOn' => null, // selector of the parent ui.select container
    'placeholder' => null,
    'searchable' => 'auto', // auto | true | false
    'clearable' => false,
    'selectedLabel' => null, // known label of the current value (edit pages, remote lists)
])

@php
    if (($name === null || $name === '') && ($id === null || $id === '')) {
        throw new InvalidArgumentException('ui.select requires a name.');
    }

    $id = $id ?? str_replace(['[', ']'], '-', $name);
    $value = old($name, $value);

    // Normalize the options payload (arrays from PHP, objects from a
    // remote contract shape).
    $normalized = [];

    if (is_array($options) || is_string($options)) {
        $parsed = is_string($options) ? json_decode($options, true) : $options;
        $normalized = collect(is_array($parsed) ? $parsed : [])->map(fn ($option) => [
            'value' => (string) ($option['value'] ?? $option->value ?? ''),
            'label' => (string) ($option['label'] ?? $option->label ?? ''),
            'hint' => $option['hint'] ?? null,
            'disabled' => (bool) ($option['disabled'] ?? false),
        ])->all();
    }

    // ≤ 4 options: chips/segmented are the right control (S04 4.2.2);
    // fail loudly in local so nobody ships the wrong pattern.
    if ($source === null && count($normalized) <= 4 && ! app()->isProduction()) {
        throw new InvalidArgumentException('ui.select with 4 options or fewer must be replaced by ui.chip-group / ui.segmented (S04 section 4.2).');
    }

    $placeholder = $placeholder ?? __('ui.select.placeholder');

    $config = [
        'source' => $source,
        'param' => $param,
        'depends-on' => $dependsOn,
        'searchable' => $searchable,
        'placeholder' => $placeholder,
        'selected-label' => $selectedLabel,
    ];

    $triggerClasses = 'flex h-12 w-full items-center gap-2 rounded-field border border-field bg-surface px-3.5 text-control text-ink'
        .' transition duration-120 text-start hover:border-ink-2'
        .' disabled:border-line disabled:bg-subtle disabled:text-ink-disabled';
@endphp

<div
    id="{{ $id }}-select"
    data-control
    x-data="uiSelect"
    @foreach($config as $key => $setting)
        @if($setting !== null) data-{{ str_replace('_', '-', $key) }}="{{ $setting }}" @endif
    @endforeach
    @if($normalized !== [])
        data-options='{{ json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}'
    @endif
>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-select-value {{ $attributes }} />

    <div class="relative">
        <button
            type="button"
            data-select-trigger
            data-focus-target
            class="{{ $triggerClasses }}"
            role="combobox"
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-controls="{{ $id }}-listbox"
        >
            <span data-select-label class="min-w-0 flex-1 truncate{{ $value === null || $value === '' ? ' text-ink-2' : '' }}">{{ $placeholder }}</span>
            <x-icon name="chevron-down" size="20" class="shrink-0 text-ink-2" />
        </button>

        @if($clearable)
            <button
                type="button"
                data-select-clear
                hidden
                class="absolute inset-inline-end-3 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-button text-ink-2 hover:bg-subtle hover:text-ink"
                aria-label="{{ __('ui.select.clear') }}"
            >
                <x-icon name="x" size="16" />
            </button>
        @endif
    </div>

    {{-- The single popover surface: anchored popup on desktop, styled
         as a bottom sheet on mobile (S03 pattern). One listbox, no
         duplication. --}}
    <div popover data-select-popover class="ui-select">
        <div class="ui-select__scrim" data-select-scrim></div>

        <div class="ui-select__card">
            <div class="ui-select__search-wrap">
                <x-icon name="search" size="18" class="shrink-0 text-ink-2" />
                <input
                    type="text"
                    data-select-search
                    hidden
                    class="w-full bg-transparent text-control text-ink outline-none placeholder:text-ink-2"
                    placeholder="{{ __('ui.select.search') }}"
                    autocomplete="off"
                />
                <button
                    type="button"
                    class="flex h-10 w-10 items-center justify-center rounded-button text-ink-2 hover:bg-subtle hover:text-ink md:hidden"
                    aria-label="{{ __('ui.action.close') }}"
                    data-select-close
                >
                    <x-icon name="x" size="20" />
                </button>
            </div>

            <div data-select-listbox role="listbox" id="{{ $id }}-listbox" class="ui-select__listbox" tabindex="-1"></div>

            <p data-select-empty hidden class="px-4 py-6 text-center text-small text-ink-2">{{ __('ui.select.empty') }}</p>

            <div data-select-status hidden class="ui-select__status"></div>
        </div>
    </div>

    <span hidden data-select-icon-check aria-hidden="true"><x-icon name="check" size="18" /></span>
</div>
