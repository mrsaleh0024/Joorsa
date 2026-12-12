// Dev-only demo wiring for the local /_ui/feedback style guide
// (never used in any product page). Triggers toasts and confirms so
// the S03 components can be exercised by hand; all texts come from
// the i18n dictionary.

import { t } from '../lib/i18n.js';

export default (Alpine) => Alpine.data('uiDemo', () => ({
    undoEvent: 'demo:customer-restore',

    init() {
        window.addEventListener('joorsa:toast-action', (event) => {
            if (event.detail?.event === this.undoEvent) {
                window.joorsa.toast({ type: 'info', message: t('ui.toast.customer_restored') });
            }
        });
    },

    toastSuccess() {
        window.joorsa.toast({ type: 'success', message: t('ui.toast.saved') });
    },

    toastInfo() {
        window.joorsa.toast({ type: 'info', message: t('ui.toast.link_copied') });
    },

    toastWarning() {
        window.joorsa.toast({ type: 'warning', message: t('ui.toast.offer_expiring') });
    },

    toastDanger() {
        window.joorsa.toast({ type: 'danger', message: t('ui.toast.not_saved') });
    },

    toastUndo() {
        window.joorsa.toast({
            type: 'success',
            message: t('ui.toast.customer_deleted'),
            action: { label: t('ui.toast.undo'), event: this.undoEvent },
        });
    },

    confirmDanger() {
        return window.joorsa.confirm({
            title: t('ui.confirm.delete_invoice_title'),
            body: t('ui.confirm.delete_invoice_body'),
            confirmLabel: t('ui.action.delete'),
            tone: 'danger',
        }).then((approved) => this.report(approved));
    },

    confirmPrimary() {
        return window.joorsa.confirm({
            title: t('ui.confirm.send_title'),
            body: t('ui.confirm.send_body'),
            confirmLabel: t('ui.action.send'),
            tone: 'primary',
        }).then((approved) => this.report(approved));
    },

    report(approved) {
        window.joorsa.toast({
            type: approved ? 'success' : 'info',
            message: approved ? t('ui.action.confirm') : t('ui.action.cancel'),
        });
    },
}));
