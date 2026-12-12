@props([
    'id',
    'title',
    'variant' => 'auto',
    'dismissible' => true,
    'size' => 480,
])

@php
    /*
     | Native <dialog> (S03 docs/01 section 6). Opened declaratively with
     | command="show-modal" commandfor="<id>" on a button, or via
     | el.showModal(). No role="dialog", no aria-modal, no focus trap,
     | no manual Esc — the browser provides all of it.
     |
     | variant:
     |   auto   — bottom sheet below md, centered modal from md up
     |   sheet  — always a bottom sheet
     |   modal  — always a centered modal
     |   drawer — full-height panel from the inline-start edge
     |            (the right in RTL) with a blurred backdrop
     |
     | dismissible=false keeps closedby="none" (no light dismiss) — for
     | flows that must resolve explicitly. Esc still works (native).
     */

    if (! in_array($variant, ['auto', 'sheet', 'modal', 'drawer'], true)) {
        $variant = 'auto';
    }

    $classes = 'ui-dialog'
        .' ui-dialog--'.($variant === 'auto' ? 'auto' : $variant)
        .($dismissible ? '' : ' ui-dialog--blocking');
@endphp

<dialog
    id="{{ $id }}"
    class="{{ $classes }}"
    aria-labelledby="{{ $id }}-title"
    @if($dismissible) closedby="any" @else closedby="none" @endif
    @if(! in_array($variant, ['modal', 'drawer'])) data-sheet-max-height @endif
    {{ $attributes }}
>
    <div class="ui-dialog__frame" style="--ui-dialog-size: {{ (int) $size }}px">
        @if(! in_array($variant, ['modal', 'drawer']))
            {{-- Decorative drag handle (mobile sheet look) --}}
            <div class="ui-dialog__handle" aria-hidden="true"></div>
        @endif

        <div class="ui-dialog__header">
            <h1 id="{{ $id }}-title" class="text-title font-bold text-primary">{{ $title }}</h1>

            @if($dismissible)
                <x-ui.icon-button
                    icon="x"
                    :label="__('ui.dialog.close')"
                    class="ui-dialog__close"
                    command="close"
                    :commandfor="$id"
                />
            @endif
        </div>

        <div class="ui-dialog__body">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="ui-dialog__footer">
                {{ $footer }}
            </div>
        @endisset
    </div>
</dialog>
