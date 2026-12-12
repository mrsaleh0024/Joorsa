{{--
    The single shared tooltip popover (S04). ui-tooltip.js fills it from
    [data-tooltip] (filled by ui.icon-button) and only ever shows it on
    pointer-fine devices; on touch it never appears. `title` is banned
    everywhere. data-load makes the lazy loader pull ui-tooltip.js
    exactly when a page renders this host.
--}}
<div
    id="ui-tooltip"
    popover="manual"
    class="ui-tooltip"
    role="tooltip"
    data-load="uiTooltip"
></div>
