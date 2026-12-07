@props([
    'value',
    'label' => null,
])

@php
    /*
     | Copy button (S03 3.4, docs/01 section 6): an icon button that
     | copies `value` through navigator.clipboard with a textarea +
     | execCommand fallback for insecure or old contexts. Feedback:
     | the icon swaps to a check for 1.5s plus a toast — «کپی شد» on
     | success, a transparent failure toast otherwise. ui-copy.js owns
     | the behavior; this markup carries both icons and toggles them
     | via [data-copied].
     */

    $copyLabel = $label ?? __('ui.action.copy');

    $classes = 'ui-copy inline-flex h-12 w-12 items-center justify-center rounded-button text-action'
        .' transition duration-120 ease-out active:scale-[.98]'
        .' hover:bg-action-subtle active:text-action-pressed disabled:pointer-events-none disabled:text-ink-disabled';
@endphp

<button
    type="button"
    class="{{ $classes }}"
    aria-label="{{ $copyLabel }}"
    data-tooltip="{{ $copyLabel }}"
    data-value="{{ $value }}"
    x-data="uiCopy"
    x-on:click="copy"
    x-bind:data-copied="copied"
    {{ $attributes }}
>
    <x-icon name="copy" size="20" class="ui-copy__idle" />
    <x-icon name="check" size="20" class="ui-copy__done" />
</button>
