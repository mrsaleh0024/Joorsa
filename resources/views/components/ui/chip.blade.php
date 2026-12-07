@props([
    'value' => null,
    'icon' => null,
    'href' => null,
    'name' => null,
    'type' => 'checkbox',
    'checked' => false,
    'selected' => false,
    'removable' => false,
    'removeLabel' => null,
])

@php
    /*
     | Chip (S03 3.4, docs/01 section 6). Three semantic flavors:
     |
     |   href given            → real link
     |   name given            → real checkbox/radio (visually hidden
     |                           inside the pill; CSS drives selection)
     |   inside a chip-group   → button wired to the group's uiChips
     |                           scope (toggle/has/chipClass)
     |   removable             → button dispatching joorsa:chip-remove
     |
     | Selected state is always action-subtle background + check icon
     | + weight — never color alone (N8). Touch target 48px.
     */

    if ($removable && ($removeLabel === null || $removeLabel === '')) {
        throw new InvalidArgumentException('ui.chip: removable chips need a removeLabel for the aria-label (N6).');
    }
@endphp

@if($href)
    <a href="{{ $href }}" class="ui-chip" @if($selected) data-selected aria-current="true" @endif {{ $attributes }}>
        @if($icon)<x-icon :name="$icon" size="16" class="shrink-0" />@endif
        {{ $slot }}
    </a>
@elseif($name !== null)
    <label class="inline-flex">
        <input
            type="{{ $type === 'radio' ? 'radio' : 'checkbox' }}"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($checked)
            class="ui-chip-input"
        >
        <span class="ui-chip">
            <span class="ui-chip__check" aria-hidden="true"></span>
            @if($icon)<x-icon :name="$icon" size="16" class="shrink-0" />@endif
            {{ $slot }}
        </span>
    </label>
@elseif($removable)
    <button type="button" class="ui-chip" x-data="uiChip" data-value="{{ $value }}" aria-label="{{ $removeLabel }}" x-on:click="remove" {{ $attributes }}>
        {{ $slot }}
        <span class="ui-chip__x" aria-hidden="true"></span>
    </button>
@else
    <button
        type="button"
        class="ui-chip"
        data-value="{{ $value }}"
        x-on:click="toggle('{{ $value }}')"
        x-bind:aria-pressed="has('{{ $value }}')"
        x-bind:class="chipClass('{{ $value }}')"
        {{ $attributes }}
    >
        <span class="ui-chip__check" aria-hidden="true"></span>
        @if($icon)<x-icon :name="$icon" size="16" class="shrink-0" />@endif
        {{ $slot }}
    </button>
@endif
