// Toast host (S03 3.3) — window.joorsa.toast() on one shared
// popover=manual container rendered by <x-ui.toast-host />.
//
//   joorsa.toast({ type, message, action?, duration? })
//     type ∈ success | info | warning | danger
//
//   - at most three toasts at once (the oldest leaves first)
//   - 4s auto-dismiss; danger toasts stay until closed manually
//   - the timer pauses on hover/focus and resumes with the remaining
//     time
//   - action: { label, event } renders a text button that dispatches
//     the joorsa:toast-action event (Undo pattern)
//   - the container is aria-live=polite; danger toasts carry
//     role=alert for an immediate announcement
//   - the server flash (session('toast')) replays on load
//
// Toasts never carry important errors alone (docs/01 section 8) and
// joorsa:network is left for the S04 banner.

import { t } from '../lib/i18n.js';

const HOST_ID = 'joorsa-toasts';
const MAX_TOASTS = 3;
const DEFAULT_DURATION = 4000;
const EXIT_MS = 180;

const TYPES = ['success', 'info', 'warning', 'danger'];

let host = null;

function findHost() {
    if (host === null) {
        host = document.getElementById(HOST_ID);
    }

    return host;
}

function typeOf(toast) {
    return TYPES.includes(toast.type) ? toast.type : 'info';
}

function makeToast(toast) {
    const type = typeOf(toast);

    const element = document.createElement('div');
    element.className = `ui-toast ui-toast--${type}`;

    if (type === 'danger') {
        element.setAttribute('role', 'alert');
    }

    const icon = document.createElement('span');
    icon.className = `ui-toast__icon ui-toast__icon--${type}`;
    icon.setAttribute('aria-hidden', 'true');
    element.appendChild(icon);

    const message = document.createElement('p');
    message.className = 'ui-toast__message';
    message.textContent = String(toast.message ?? '');
    element.appendChild(message);

    const action = toast.action ?? null;

    if (action !== null && typeof action.label === 'string' && action.label !== '') {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ui-toast__action';
        button.textContent = action.label;
        button.addEventListener('click', () => {
            window.dispatchEvent(new CustomEvent('joorsa:toast-action', {
                detail: { event: action.event ?? null },
            }));

            removeToast(element);
        });
        element.appendChild(button);
    }

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'ui-toast__close';
    close.setAttribute('aria-label', t('ui.action.close'));
    close.addEventListener('click', () => removeToast(element));

    const closeIcon = document.createElement('span');
    closeIcon.className = 'ui-toast__x';
    closeIcon.setAttribute('aria-hidden', 'true');
    close.appendChild(closeIcon);

    element.appendChild(close);

    return element;
}

function armTimer(element, duration) {
    element._remaining = duration;
    element._startedAt = Date.now();

    element._timer = window.setTimeout(() => removeToast(element), duration);
}

function pauseTimer(element) {
    if (element._timer === undefined) {
        return;
    }

    window.clearTimeout(element._timer);
    element._timer = undefined;
    element._remaining -= Date.now() - element._startedAt;
}

function resumeTimer(element) {
    if (element._timer !== undefined || ! (element._remaining > 0)) {
        return;
    }

    element._startedAt = Date.now();
    element._timer = window.setTimeout(() => removeToast(element), element._remaining);
}

function removeToast(element) {
    if (element._timer !== undefined) {
        window.clearTimeout(element._timer);
    }

    element.classList.add('ui-toast--leaving');

    window.setTimeout(() => {
        element.remove();

        const container = findHost();

        if (container !== null && container.childElementCount === 0 && container.matches(':popover-open')) {
            container.hidePopover();
        }
    }, EXIT_MS);
}

function addToast(toast) {
    const container = findHost();

    if (container === null || typeof container.showPopover !== 'function') {
        return;
    }

    if (! container.matches(':popover-open')) {
        container.showPopover();
    }

    while (container.childElementCount >= MAX_TOASTS) {
        container.firstElementChild?.remove();
    }

    const element = makeToast(toast);

    element.addEventListener('pointerenter', () => pauseTimer(element));
    element.addEventListener('pointerleave', () => resumeTimer(element));
    element.addEventListener('focusin', () => pauseTimer(element));
    element.addEventListener('focusout', () => resumeTimer(element));

    container.appendChild(element);

    const duration = toast.duration ?? (typeOf(toast) === 'danger' ? 0 : DEFAULT_DURATION);

    if (duration > 0) {
        armTimer(element, duration);
    }
}

function replayFlash() {
    const container = findHost();

    if (container === null) {
        return;
    }

    let flash = [];

    try {
        flash = JSON.parse(container.dataset.flash ?? '[]');
    } catch {
        flash = [];
    }

    for (const toast of Array.isArray(flash) ? flash : []) {
        if (toast !== null && typeof toast === 'object') {
            addToast(toast);
        }
    }
}

export default () => {
    window.joorsa = window.joorsa ?? {};
    window.joorsa.toast = (options = {}) => addToast(options ?? {});

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', replayFlash, { once: true });
    } else {
        replayFlash();
    }
};
