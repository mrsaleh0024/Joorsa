@php
    /*
     | Toast host (S03 3.3). Rendered once per layout via
     | <x-ui.toast-host />. The container is a popover=manual element
     | pinned under the safe area; ui-toast.js drives it through
     | window.joorsa.toast() and replays the server flash.
     |
     | Server flash: session('toast') holds either one payload
     | (['type' => …, 'message' => …]) or a list of them — with() and
     | the toast() helper both land here — normalized to a JSON list
     | in data-flash and shown on load.
     |
     | No x-data: ui-toast.js binds itself by id.
     */

    $flash = session('toast');
    $toasts = [];

    if (is_array($flash)) {
        $toasts = array_is_list($flash) ? $flash : [$flash];
    }
@endphp

<div
    id="joorsa-toasts"
    popover="manual"
    class="ui-toasts"
    aria-live="polite"
    data-load="uiToast"
    data-flash='@json($toasts)'
></div>
