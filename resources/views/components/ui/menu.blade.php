@props([
    'id',
    'icon' => 'ellipsis',
    'label' => null,
    'variant' => 'auto',
])

@php
    /*
     | Popover menu (S03 3.2). The trigger is a ui.icon-button using the
     | native Invoker Commands API (command="toggle-popover"); the list
     | is a popover=auto element — light dismiss and Esc are native.
     | ui-menu.js positions it below the trigger (start-aligned, flips
     | up, clamped to the viewport) and wires the arrow-key navigation.
     |
     | variant=auto turns the menu into a bottom sheet on mobile when
     | it holds more than six items.
     */

    if (! in_array($variant, ['auto', 'menu', 'sheet'], true)) {
        $variant = 'auto';
    }

    $menuLabel = $label ?? __('ui.action.more');
@endphp

<div x-data="uiMenu" class="inline-block">
    <x-ui.icon-button
        :icon="$icon"
        :label="$menuLabel"
        command="toggle-popover"
        :commandfor="$id"
        aria-haspopup="true"
        x-bind:aria-expanded="open"
    />

    <div
        id="{{ $id }}"
        popover
        data-menu-variant="{{ $variant }}"
        data-sheet-when-crowded="{{ $variant === 'auto' ? 'true' : 'false' }}"
        class="ui-menu"
        @if($variant === 'sheet') data-force-sheet @endif
    >
        {{-- Sheet scrim: visible only in sheet mode; click closes --}}
        <div class="ui-menu__scrim" data-menu-backdrop aria-hidden="true"></div>

        <div class="ui-menu__card" role="group" aria-label="{{ $menuLabel }}">
            {{ $slot }}
        </div>
    </div>
</div>
