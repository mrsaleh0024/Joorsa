// ui-confirm (S03) — promise-based confirm on one shared native dialog.
//
// window.joorsa.confirm({ title, body, confirmLabel, tone, cancelLabel })
//   → Promise<boolean>  (true only when the confirm button was pressed)
//
// Every exit path resolves correctly: confirm button, cancel button, Esc
// (native cancel event) and light dismiss (closedby="any") all end in a
// close event whose returnValue carries the choice; an untouched
// returnValue ('') means no explicit choice ⇒ false, and it is reset
// after each read so it never leaks into the next call.
//
// Declarative usage on forms and submit buttons: data-confirm-title,
// data-confirm-body, data-confirm-label, data-confirm-tone. Submit is
// intercepted (capture phase, stopPropagation so ui-form never sees
// the first pass), the dialog opens, and only a confirmed answer
// continues with requestSubmit().
//
// uiDialogGuard: x-data on a <x-ui.dialog> that contains a form —
// blocks closing (cancel event) while the form is dirty and asks
// «تغییراتتون ذخیره نشده. خارج بشید؟» with «ماندن» / «خروج».

import { t } from '../lib/i18n.js';

const HOST_ID = 'joorsa-confirm';

const BASE_BUTTON = 'inline-flex h-12 items-center justify-center gap-2 rounded-button px-5 text-control font-medium'
    +' transition duration-120 ease-out active:scale-[.98]';

const TONE_CLASSES = {
    primary: 'bg-action text-on-dark hover:bg-action-hover active:bg-action-pressed',
    danger: 'bg-danger text-on-dark hover:bg-danger/90 active:bg-danger/80',
};

function host() {
    const dialog = document.getElementById(HOST_ID);

    if (dialog === null) {
        return null;
    }

    return {
        dialog,
        title: dialog.querySelector('[data-confirm-title]'),
        body: dialog.querySelector('[data-confirm-body]'),
        confirm: dialog.querySelector('[data-confirm-button]'),
        cancel: dialog.querySelector('[data-cancel-button]'),
    };
}

function confirm(options = {}) {
    const ui = host();

    if (ui === null || typeof ui.dialog.showModal !== 'function') {
        // No host on the page: fail closed (never run a destructive
        // action because the UI was not wired up).
        window.console?.warn('[joorsa] confirm host is missing.');

        return Promise.resolve(false);
    }

    const tone = options.tone === 'danger' ? 'danger' : 'primary';

    ui.title.textContent = String(options.title ?? '');
    ui.body.textContent = String(options.body ?? '');
    ui.body.hidden = ui.body.textContent === '';

    ui.confirm.textContent = String(options.confirmLabel ?? t('ui.action.confirm'));
    ui.confirm.className = `${BASE_BUTTON} ${TONE_CLASSES[tone]}`;

    ui.cancel.textContent = String(options.cancelLabel ?? t('ui.action.cancel'));

    return new Promise((resolve) => {
        ui.dialog.addEventListener('close', () => {
            const result = ui.dialog.returnValue === 'confirm';

            ui.dialog.returnValue = '';
            resolve(result);
        }, { once: true });

        ui.dialog.showModal();
    });
}

// ---------------------------------------------------------------------
// Declarative confirm on <form> / <button type="submit">
// ---------------------------------------------------------------------

const confirmedForms = new WeakSet();

function onDocumentSubmit(event) {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || confirmedForms.has(form)) {
        return;
    }

    const source = form.hasAttribute('data-confirm-title')
        ? form
        : (event.submitter instanceof HTMLElement && event.submitter.hasAttribute('data-confirm-title') ? event.submitter : null);

    if (source === null) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    confirm({
        title: source.dataset.confirmTitle,
        body: source.dataset.confirmBody,
        confirmLabel: source.dataset.confirmLabel,
        tone: source.dataset.confirmTone,
    }).then((approved) => {
        if (! approved) {
            return;
        }

        confirmedForms.add(form);

        try {
            form.requestSubmit(event.submitter instanceof HTMLElement ? event.submitter : undefined);
        } finally {
            confirmedForms.delete(form);
        }
    });
}

// ---------------------------------------------------------------------
// Dirty-form dialog guard (closedby="none" + cancel interception)
//
// Esc and light dismiss are already off (closedby="none"); the close
// invokers inside the dialog are rerouted through requestClose(),
// whose cancel event is cancelable — so the guard can block closing
// while the form is dirty and ask «ماندن» / «خروج». Engines without
// requestClose get a direct click handler with the same behavior.
// ---------------------------------------------------------------------

function serializeForm(form) {
    const pairs = [];

    for (const [key, value] of new FormData(form).entries()) {
        pairs.push(`${key}=${value}`);
    }

    return pairs.join('&');
}

function uiDialogGuard() {
    return {
        dialog: null,
        form: null,
        snapshot: '',
        leaving: false,

        init() {
            this.dialog = this.$el;
            this.form = this.dialog.querySelector('form');

            if (this.form !== null) {
                this.snapshot = serializeForm(this.form);
            }

            const nativeRequestClose = typeof this.dialog.requestClose === 'function';

            for (const button of this.dialog.querySelectorAll('button[command="close"]')) {
                if (nativeRequestClose) {
                    button.setAttribute('command', 'request-close');
                } else {
                    button.removeAttribute('command');
                    button.removeAttribute('commandfor');
                    button.addEventListener('click', () => this.requestLeave());
                }
            }

            this.dialog.addEventListener('cancel', (event) => this.onCancel(event));

            // A closed dialog re-arms: whatever closed it became the
            // new baseline (the form method=dialog "save" path).
            this.dialog.addEventListener('close', () => {
                if (this.form !== null) {
                    this.snapshot = serializeForm(this.form);
                }
            });
        },

        async requestLeave() {
            if (this.isDirty()) {
                const leave = await this.askToLeave();

                if (! leave) {
                    return;
                }
            }

            this.dialog.close();
        },

        isDirty() {
            return this.form !== null && serializeForm(this.form) !== this.snapshot;
        },

        async askToLeave() {
            const leave = await window.joorsa.confirm({
                title: t('ui.confirm.unsaved_title'),
                body: t('ui.confirm.unsaved_body'),
                confirmLabel: t('ui.action.leave'),
                cancelLabel: t('ui.action.stay'),
                tone: 'danger',
            });

            if (leave) {
                this.leaving = true;
            }

            return leave;
        },

        async onCancel(event) {
            if (this.leaving) {
                this.leaving = false;

                return;
            }

            if (! this.isDirty()) {
                return;
            }

            // Non-cancelable cancel (browser Esc semantics) cannot be
            // blocked; only requestClose() gives us a veto.
            if (event.cancelable) {
                event.preventDefault();
            }

            const leave = await this.askToLeave();

            if (leave && this.dialog.open) {
                this.leaving = true;
                this.dialog.close();
            }
        },
    };
}

export default (Alpine) => {
    window.joorsa = window.joorsa ?? {};
    window.joorsa.confirm = confirm;

    document.addEventListener('submit', onDocumentSubmit, { capture: true });

    Alpine.data('uiDialogGuard', uiDialogGuard);
};
