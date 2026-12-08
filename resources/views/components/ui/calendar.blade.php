@props([
    'name' => null,
    'id' => null,
    'value' => null, // Gregorian YYYY-MM-DD
    'min' => null, // Gregorian YYYY-MM-DD
    'max' => null, // Gregorian YYYY-MM-DD
    'placeholder' => null,
    'shortcuts' => null, // "today,tomorrow,plus7"
    'clearable' => false,
])

@php
    if (($name === null || $name === '') && ($id === null || $id === '')) {
        throw new InvalidArgumentException('ui.calendar requires a name.');
    }

    $id = $id ?? str_replace(['[', ']'], '-', $name);
    $value = old($name, $value);

    foreach (['value', 'min', 'max'] as $bound) {
        if ($$bound !== null && $$bound !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $$bound)) {
            throw new InvalidArgumentException("ui.calendar {$bound} must be a Gregorian YYYY-MM-DD date; got '{$$bound}'.");
        }
    }

    $placeholder = $placeholder ?? __('ui.calendar.placeholder');

    $triggerClasses = 'flex h-12 w-full items-center gap-2 rounded-field border border-field bg-surface px-3.5 text-control text-ink'
        .' transition duration-120 text-start hover:border-ink-2';
@endphp

<div
    data-control
    x-data="uiCalendar"
    data-placeholder="{{ $placeholder }}"
    @if($min) data-min="{{ $min }}" @endif
    @if($max) data-max="{{ $max }}" @endif
    @if($shortcuts) data-shortcuts="{{ $shortcuts }}" @endif
>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-calendar-value {{ $attributes }} />

    <div class="relative">
        <button
            type="button"
            data-calendar-trigger
            data-focus-target
            class="{{ $triggerClasses }}"
            aria-haspopup="dialog"
            aria-expanded="false"
        >
            <x-icon name="calendar" size="20" class="shrink-0 text-ink-2" />
            <span data-calendar-label class="min-w-0 flex-1 truncate{{ $value === null || $value === '' ? ' text-ink-2' : '' }}">{{ $placeholder }}</span>
        </button>

        @if($clearable)
            <button
                type="button"
                data-calendar-clear
                hidden
                class="absolute inset-inline-end-3 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-button text-ink-2 hover:bg-subtle hover:text-ink"
                aria-label="{{ __('ui.calendar.clear') }}"
            >
                <x-icon name="x" size="16" />
            </button>
        @endif
    </div>

    {{-- One popover surface: anchored on desktop, bottom sheet on mobile --}}
    <div popover data-calendar-popover class="ui-calendar">
        <div class="ui-calendar__scrim" data-calendar-scrim></div>

        <div class="ui-calendar__card">
            <div class="flex items-center justify-between gap-2 p-3">
                {{-- Prev/next point toward earlier/later months; in RTL
                     "previous" sits on the right with a right-pointing
                     chevron. --}}
                <button
                    type="button"
                    data-calendar-prev
                    class="flex h-10 w-10 items-center justify-center rounded-button text-ink hover:bg-subtle"
                    aria-label="{{ __('ui.calendar.prev_month') }}"
                >
                    <x-icon name="chevron-right" size="20" />
                </button>

                <button
                    type="button"
                    data-calendar-title
                    class="min-h-10 rounded-button px-3 text-body font-bold text-primary hover:bg-subtle"
                    aria-label="{{ __('ui.calendar.choose_month') }}"
                ></button>

                <button
                    type="button"
                    data-calendar-next
                    class="flex h-10 w-10 items-center justify-center rounded-button text-ink hover:bg-subtle"
                    aria-label="{{ __('ui.calendar.next_month') }}"
                >
                    <x-icon name="chevron-left" size="20" />
                </button>
            </div>

            <div data-calendar-body class="px-3 pb-3"></div>

            @if($shortcuts)
                <div data-calendar-shortcuts class="flex flex-wrap gap-2 border-t border-line px-3 py-3"></div>
            @endif
        </div>
    </div>
</div>
