@props([
    'id',
    'label',
    'icon' => null,
    'selected' => false,
])

@php
    /*
     | One tab (S03 3.4): a real button (role=tab) plus its panel.
     | Used inside <x-ui.tabs> and <x-ui.segmented>. Server-rendered
     | aria-selected/hidden match the initial state; ui-tabs.js takes
     | over after Alpine boots (roving tabindex, arrows, Home/End).
     */
@endphp

<section class="ui-tab" role="presentation">
    <button
        type="button"
        role="tab"
        id="{{ $id }}-tab"
        aria-controls="{{ $id }}"
        data-tab="{{ $id }}"
        @if($selected) data-initial @endif
        aria-selected="{{ $selected ? 'true' : 'false' }}"
        tabindex="{{ $selected ? 0 : -1 }}"
        class="ui-tab__btn"
        x-on:click="select('{{ $id }}')"
        x-bind:aria-selected="isSelected('{{ $id }}')"
        x-bind:tabindex="tabIndexFor('{{ $id }}')"
        x-bind:class="tabClass('{{ $id }}')"
    >
        @if($icon)<x-icon :name="$icon" size="20" class="shrink-0" />@endif
        <span>{{ $label }}</span>
    </button>

    <div
        role="tabpanel"
        id="{{ $id }}"
        aria-labelledby="{{ $id }}-tab"
        class="ui-tab__panel"
        @unless($selected) hidden @endunless
        x-bind:hidden="isHidden('{{ $id }}')"
    >
        {{ $slot }}
    </div>
</section>
