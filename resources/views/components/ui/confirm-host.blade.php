@php
    /*
     | Single global confirm dialog (S03 3.1). Rendered once per layout
     | (<x-ui.confirm-host />); window.joorsa.confirm() drives it. The
     | footer is a <form method="dialog"> so the clicked button's value
     | lands in dialog.returnValue natively — '' (no choice) resolves to
     | false and is reset after every read.
     |
     | The destructive button is first in the row so it never slides
     | under the pointer that opened the dialog; the safe button
     | (انصراف) takes the initial focus.
     |
     | No x-data here: ui-confirm.js binds itself by id.
     */
@endphp

<dialog
    id="joorsa-confirm"
    class="ui-dialog ui-dialog--auto"
    aria-labelledby="joorsa-confirm-title"
    closedby="any"
    data-load="uiDialogGuard"
>
    <div class="ui-dialog__frame" style="--ui-dialog-size: 30rem">
        <div class="ui-dialog__handle" aria-hidden="true"></div>

        <div class="ui-dialog__header">
            <h1 id="joorsa-confirm-title" class="text-title font-bold text-primary" data-confirm-title></h1>
        </div>

        <div class="ui-dialog__body">
            <p class="text-body text-ink-2" data-confirm-body></p>
        </div>

        <form method="dialog" class="ui-dialog__footer">
            <button type="submit" value="confirm" data-confirm-button></button>
            <button type="submit" value="cancel" data-cancel-button autofocus
                class="inline-flex h-12 items-center justify-center gap-2 rounded-button border border-field bg-surface px-5 text-control font-medium text-ink transition duration-120 ease-out hover:bg-subtle active:scale-[.98]"
            ></button>
        </form>
    </div>
</dialog>
