// Invoker Commands API and dialog light-dismiss fallbacks (S03 3.1).
//
// Modern browsers run command/commandfor and closedby natively; these
// two installers are progressive enhancement for engines without
// them. Both no-op instantly when the platform already supports the
// feature, so they cost one feature check on supporting browsers.

/**
 * command/commandfor fallback: delegated click handling for
 * button[command] -> #commandfor target, ≈20 lines by contract.
 */
export function installInvokerFallback() {
    if ('commandForElement' in HTMLButtonElement.prototype) {
        return;
    }

    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('button[command]') : null;
        const target = button === null ? null : document.getElementById(button.getAttribute('commandfor') ?? '');

        if (button === null || target === null) {
            return;
        }

        const command = button.getAttribute('command');

        try {
            if (command === 'show-modal') target.showModal();
            else if (command === 'close') target.close();
            else if (command === 'show-popover') target.showPopover();
            else if (command === 'hide-popover') target.hidePopover();
            else if (command === 'toggle-popover') target.togglePopover();
        } catch {
            // Disconnected or unrendered target — nothing sensible to do.
        }
    });
}

/**
 * closedby="any" fallback: light-dismiss for modal dialogs decided by
 * the pointer position, never by event.target (the backdrop reports
 * the dialog itself as target, and so does dialog padding).
 */
export function installLightDismissFallback() {
    if (typeof HTMLDialogElement === 'undefined' || 'closedBy' in HTMLDialogElement.prototype) {
        return;
    }

    document.addEventListener('click', (event) => {
        const dialog = event.target instanceof Element ? event.target.closest('dialog[open]') : null;

        if (dialog === null || ! dialog.matches(':modal') || dialog.getAttribute('closedby') !== 'any') {
            return;
        }

        // Keyboard-synthesized clicks carry 0,0 — never treat those as
        // an outside click.
        if (event.clientX === 0 && event.clientY === 0) {
            return;
        }

        const rect = dialog.getBoundingClientRect();

        const outside = event.clientX < rect.left || event.clientX > rect.right
            || event.clientY < rect.top || event.clientY > rect.bottom;

        if (outside) {
            dialog.close();
        }
    });
}
