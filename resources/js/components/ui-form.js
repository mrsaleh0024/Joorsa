// ui-form (S02) — validation timing, scroll-to-error and submit states.
//
// Implements docs/01-DESIGN-SYSTEM section 7 and docs S02 section 4:
//
//   - novalidate; browser bubbles never show
//   - rules come from data-rules attributes, messages from the i18n
//     dictionary (lang/fa/validation.php client block)
//   - validation only after interaction: on blur and on submit; typing
//     clears the field's own error when it becomes valid; never on load
//     (server-rendered $errors are applied once, with scrolling)
//   - the submit button stays enabled until a VALID submit; then it
//     goes loading+disabled (no double submits), reset on pageshow
//   - on failure: collect invalid fields in DOM order, reveal closed
//     containers, scroll to the first field (block:center, smooth
//     unless reduced-motion), focus it without scrolling again, flash
//     its border for 1.5s, show the error summary for 3+ errors and
//     render non-field errors as an alert above the form
//   - ajax mode submits through lib/http.js and maps every failure
//     kind to the behavior table (419 continue / 429 countdown /
//     offline+timeout retry / 5xx error id / conflict)
//
// CSP build: markup only reads properties and calls bare methods.

import { http, HttpError } from '../lib/http.js';
import { keyboardInset } from '../lib/viewport.js';
import { isIrMobile, toLatinDigits, toPersianDigits } from '../lib/persian.js';
import { t } from '../lib/i18n.js';

const FLASH_MS = 1500;

export default (Alpine) => Alpine.data('uiForm', () => ({
    form: null,
    ajax: false,
    scrollOffset: 88,
    warnUnsaved: false,
    dirty: false,
    submitting: false,
    submitted: false,
    countdownTimer: null,

    init() {
        this.form = this.$el;

        this.ajax = this.form.dataset.ajax === 'true';
        this.scrollOffset = Number(this.form.dataset.scrollOffset || 88);
        this.warnUnsaved = 'warnUnsaved' in this.form.dataset;

        this.form.addEventListener('submit', (event) => this.onSubmit(event));
        this.form.addEventListener('focusout', (event) => this.onBlur(event));
        this.form.addEventListener('input', (event) => this.onInput(event));

        window.addEventListener('pageshow', () => this.onPageShow());
        window.addEventListener('beforeunload', (event) => this.onBeforeUnload(event));

        this.applyServerErrors();
    },

    // ------------------------------------------------------------------
    // Field helpers
    // ------------------------------------------------------------------

    fieldElements() {
        return [...this.form.querySelectorAll('[data-rules]')];
    },

    fieldValue(el) {
        if (el.type === 'checkbox' || el.type === 'radio') {
            return el.checked ? el.value : '';
        }

        // phone/money controls keep the canonical value in a hidden twin
        const control = el.closest('[data-control]');
        const hidden = control?.querySelector('input[type="hidden"]');

        return hidden !== null && hidden !== undefined ? hidden.value : el.value;
    },

    rulesFor(el) {
        return (el.dataset.rules || '').split('|').filter((rule) => rule !== '');
    },

    labelFor(el) {
        if (el.dataset.label) {
            return el.dataset.label;
        }

        const field = el.closest('[data-field]');
        const text = field?.querySelector('[data-label-text]');

        if (text !== null && text !== undefined) {
            return text.textContent.trim();
        }

        return el.name || '';
    },

    message(rule, params) {
        return t(`validation.client.${rule}`, params);
    },

    // ------------------------------------------------------------------
    // Rules (mirror of the server set, docs S02 section 4)
    // ------------------------------------------------------------------

    validateField(el) {
        const value = this.fieldValue(el);

        for (const rule of this.rulesFor(el)) {
            const [name, param] = rule.split(':');
            const error = this.checkRule(el, name, param, value);

            if (error !== null) {
                return error;
            }
        }

        return null;
    },

    checkRule(el, name, param, value) {
        const label = { attribute: this.labelFor(el) };
        const latin = toLatinDigits(value).trim();

        switch (name) {
            case 'required':
                return value.trim() === '' ? this.message('required', label) : null;

            case 'phone':
                return value.trim() !== '' && ! isIrMobile(value) ? this.message('phone') : null;

            case 'min':
                return value.trim() !== '' && value.length < Number(param)
                    ? this.message('min', { ...label, min: toPersianDigits(param) })
                    : null;

            case 'max':
                return value.trim() !== '' && value.length > Number(param)
                    ? this.message('max', { ...label, max: toPersianDigits(param) })
                    : null;

            case 'numeric':
                return value.trim() !== '' && ! /^\d+(\.\d+)?$/.test(latin.replace(/,/g, '').replace(/٬/g, ''))
                    ? this.message('numeric', label)
                    : null;

            case 'integer':
                return value.trim() !== '' && ! /^\d+$/.test(latin.replace(/٬/g, ''))
                    ? this.message('integer', label)
                    : null;

            case 'postal_code':
                return value.trim() !== '' && ! /^\d{10}$/.test(latin)
                    ? this.message('postal_code')
                    : null;

            case 'match': {
                const other = this.form.querySelector(param);

                return other !== null && value !== other.value ? this.message('match', label) : null;
            }

            case 'gt':
                return value.trim() !== '' && ! (Number(latin.replace(/٬/g, '')) > Number(param))
                    ? this.message('gt', label)
                    : null;

            default:
                return null;
        }
    },

    // ------------------------------------------------------------------
    // Error display
    // ------------------------------------------------------------------

    showFieldError(el, message) {
        const field = el.closest('[data-field]');

        if (field !== null) {
            field.setAttribute('data-invalid', 'true');

            const error = field.querySelector('[data-error]');
            const text = field.querySelector('[data-error-text]');

            if (error !== null) {
                error.hidden = false;
            }

            if (text !== null) {
                text.textContent = message;
            }
        }

        el.setAttribute('aria-invalid', 'true');
    },

    clearFieldError(el) {
        const field = el.closest('[data-field]');

        if (field !== null) {
            field.removeAttribute('data-invalid');

            const error = field.querySelector('[data-error]');

            if (error !== null) {
                error.hidden = true;
            }
        }

        el.removeAttribute('aria-invalid');
    },

    // ------------------------------------------------------------------
    // Interaction timing
    // ------------------------------------------------------------------

    onBlur(event) {
        const el = event.target;

        if (el.matches === undefined || ! el.matches('[data-rules]')) {
            return;
        }

        const error = this.validateField(el);

        if (error !== null) {
            this.showFieldError(el, error);
        } else {
            this.clearFieldError(el);
        }
    },

    onInput(event) {
        this.dirty = true;

        const el = event.target.matches?.('[data-rules]') === true
            ? event.target
            : event.target.closest?.('[data-rules]');

        if (el === undefined || el === null) {
            return;
        }

        if (this.validateField(el) === null) {
            this.clearFieldError(el);
        }
    },

    // ------------------------------------------------------------------
    // Submit flow
    // ------------------------------------------------------------------

    onSubmit(event) {
        if (this.submitted) {
            return;
        }

        event.preventDefault();

        this.clearFormError();

        const invalid = this.validateAll();

        if (invalid.length > 0) {
            this.runErrorAlgorithm(invalid);

            return;
        }

        this.markSubmitting();

        if (this.ajax) {
            this.submitAjax();
        } else {
            this.submitNative();
        }
    },

    validateAll() {
        const invalid = [];

        for (const el of this.fieldElements()) {
            const error = this.validateField(el);

            if (error !== null) {
                this.showFieldError(el, error);
                invalid.push(el);
            } else {
                this.clearFieldError(el);
            }
        }

        return invalid;
    },

    markSubmitting() {
        this.submitting = true;
        this.form.setAttribute('data-submitting', 'true');

        const button = this.form.querySelector('button[type="submit"]');

        if (button !== null) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        }
    },

    clearSubmitting() {
        this.submitting = false;
        this.form.removeAttribute('data-submitting');

        const button = this.form.querySelector('button[type="submit"]');

        if (button !== null) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    },

    submitNative() {
        this.submitted = true;
        this.form.submit();
    },

    async submitAjax() {
        try {
            const body = new FormData(this.form);
            const url = this.form.action || window.location.href;

            // Forms carrying files go through http.upload so the
            // uploader can render progress (joorsa:upload-progress,
            // S04 section 4.4).
            const hasFiles = [...body.values()].some((entry) => entry instanceof File);

            const result = hasFiles
                ? await http.upload(url, {
                    form: body,
                    onProgress: (percent) => {
                        this.form.dispatchEvent(new CustomEvent('joorsa:upload-progress', {
                            detail: { percent },
                            bubbles: true,
                        }));
                    },
                })
                : await http.post(url, { form: body });

            this.onAjaxSuccess(result);
        } catch (error) {
            this.onAjaxError(error);
        }
    },

    onAjaxSuccess(result) {
        this.submitted = true;
        this.dirty = false;

        this.form.dispatchEvent(new CustomEvent('joorsa:form:success', { detail: { result }, bubbles: true }));

        if (typeof result?.redirect === 'string' && result.redirect !== '') {
            window.location.assign(result.redirect);
        }
    },

    onAjaxError(error) {
        this.clearSubmitting();

        if (! (error instanceof HttpError)) {
            this.showFormError(t('errors.SERVER_ERROR', {}));

            return;
        }

        if (error.kind === 'validation') {
            const invalid = [];

            for (const [name, messages] of Object.entries(error.fields)) {
                const el = this.form.querySelector(`[name="${CSS.escape(name)}"]`);

                if (el === null) {
                    continue;
                }

                this.showFieldError(el, Array.isArray(messages) ? messages[0] : String(messages));
                invalid.push(el);
            }

            if (invalid.length > 0) {
                this.runErrorAlgorithm(invalid);
            } else {
                this.showFormError(error.message);
            }

            return;
        }

        switch (error.kind) {
            case 'session':
                this.showFormError(error.message, [{ label: t('ui.form.continue'), action: 'resubmit' }]);
                break;

            case 'rate_limited':
                this.showRateLimited(error);
                break;

            case 'offline':
            case 'timeout':
                this.showFormError(error.message, [{ label: t('ui.form.retry'), action: 'resubmit' }]);
                break;

            case 'conflict':
                this.showFormError(error.message, [{ label: t('ui.form.retry'), action: 'reload' }]);
                break;

            default:
                this.showFormError(error.message);
        }
    },

    onPageShow() {
        // bfcache restore: undo the submitting look
        this.clearSubmitting();
        this.submitted = false;
    },

    onBeforeUnload(event) {
        if (this.warnUnsaved && this.dirty && ! this.submitted && ! this.submitting) {
            event.preventDefault();
            event.returnValue = '';
        }
    },

    // ------------------------------------------------------------------
    // The 7-step failure algorithm (docs/01 section 7)
    // ------------------------------------------------------------------

    runErrorAlgorithm(invalidElements) {
        // 1) DOM order is guaranteed by querySelectorAll collection order.
        // 2) Reveal closed containers and let custom controls listen.
        for (const el of invalidElements) {
            this.revealContainers(el);
            el.dispatchEvent(new CustomEvent('joorsa:form-reveal', { bubbles: true }));
        }

        const first = invalidElements[0];

        if (first !== undefined) {
            // 3) scroll to the first invalid field
            const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Sticky-chrome offset + the open keyboard height, so the
            // focused field clears both (S04 lib/viewport.js).
            first.style.scrollMarginTop = `${this.scrollOffset + keyboardInset()}px`;
            first.scrollIntoView({ block: 'center', behavior: reduced ? 'auto' : 'smooth' });

            // 4) focus without scrolling again (custom controls focus
            //    their trigger button instead)
            this.focusTargetFor(first)?.focus({ preventScroll: true });

            // 5) flash the border for 1.5s
            const field = first.closest('[data-field]') ?? first;

            field.classList.add('ui-flash');
            window.setTimeout(() => field.classList.remove('ui-flash'), FLASH_MS);
        }

        // 6) summary for 3+ errors
        this.renderSummary(invalidElements);
    },

    revealContainers(el) {
        let parent = el.parentElement;

        while (parent !== null && parent !== document.body) {
            if (parent.tagName === 'DETAILS' && ! parent.open) {
                parent.open = true;
            }

            parent = parent.parentElement;
        }
    },

    focusTargetFor(el) {
        const control = el.closest('[data-control]');
        const delegate = control?.querySelector('[data-focus-target]');

        return delegate ?? el;
    },

    renderSummary(elements) {
        const summary = this.form.querySelector('[data-error-summary]');

        if (summary === null) {
            return;
        }

        if (elements.length < 3) {
            summary.hidden = true;

            return;
        }

        const title = summary.querySelector('[data-summary-title]');
        const list = summary.querySelector('[data-summary-list]');

        if (title !== null) {
            title.textContent = t('ui.form.error_summary', { count: toPersianDigits(elements.length) });
        }

        if (list !== null) {
            list.replaceChildren();

            for (const el of elements) {
                const item = document.createElement('li');
                const link = document.createElement('a');

                link.href = `#${el.id}`;
                link.textContent = this.labelFor(el);
                link.className = 'text-danger underline underline-offset-4';
                link.addEventListener('click', (event) => {
                    event.preventDefault();

                    this.focusTargetFor(el)?.focus({ preventScroll: false });
                    el.scrollIntoView({ block: 'center', behavior: 'auto' });
                });

                item.appendChild(link);
                list.appendChild(item);
            }
        }

        summary.hidden = false;
    },

    // ------------------------------------------------------------------
    // Non-field errors (alert above the form)
    // ------------------------------------------------------------------

    showFormError(message, actions = []) {
        const container = this.form.querySelector('[data-form-alert]');

        if (container === null) {
            return;
        }

        container.replaceChildren();

        const alert = document.createElement('div');
        alert.className = 'flex items-start gap-3 rounded-card border border-danger-line bg-danger-soft p-4';
        alert.setAttribute('role', 'alert');

        const text = document.createElement('p');
        text.className = 'min-w-0 flex-1 text-body text-ink';
        text.textContent = message;
        alert.appendChild(text);

        if (actions.length > 0) {
            const wrap = document.createElement('div');
            wrap.className = 'flex flex-col gap-2';

            for (const { label, action } of actions) {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'h-12 rounded-button bg-danger px-5 text-control font-medium text-on-dark'
                    +' transition duration-120 ease-out active:scale-[.98]';
                button.textContent = label;
                button.addEventListener('click', () => this.onFormErrorAction(action));
                wrap.appendChild(button);
            }

            alert.appendChild(wrap);
        }

        container.appendChild(alert);
        container.hidden = false;
        container.scrollIntoView({ block: 'center', behavior: 'auto' });
    },

    showRateLimited(error) {
        let seconds = Math.max(1, Math.min(Number(error.retryAfter) || 30, 600));

        const render = () => {
            this.showFormError(t('errors.RATE_LIMITED', { seconds: toPersianDigits(seconds) }));
        };

        render();

        window.clearInterval(this.countdownTimer);

        this.countdownTimer = window.setInterval(() => {
            seconds -= 1;

            if (seconds <= 0) {
                window.clearInterval(this.countdownTimer);
                this.clearFormError();

                return;
            }

            render();
        }, 1000);
    },

    onFormErrorAction(action) {
        if (action === 'resubmit') {
            this.clearFormError();
            this.onSubmit({ preventDefault: () => {}, target: this.form });
        } else if (action === 'reload') {
            window.location.reload();
        }
    },

    clearFormError() {
        window.clearInterval(this.countdownTimer);

        const container = this.form.querySelector('[data-form-alert]');

        if (container !== null) {
            container.hidden = true;
            container.replaceChildren();
        }
    },

    // ------------------------------------------------------------------
    // Server-rendered $errors (applied once on load, with scrolling)
    // ------------------------------------------------------------------

    applyServerErrors() {
        let errors = {};

        try {
            errors = JSON.parse(this.form.dataset.serverErrors || '{}');
        } catch {
            errors = {};
        }

        const entries = Object.entries(errors);

        if (entries.length === 0) {
            return;
        }

        const invalid = [];

        for (const [name, messages] of entries) {
            const el = this.form.querySelector(`[name="${CSS.escape(name)}"]`);

            if (el === null) {
                // Non-field errors (the _form contract of the central
                // renderer, S05 4.5) surface as the alert above the
                // form instead of being dropped.
                if (name === '_form') {
                    this.showFormError(Array.isArray(messages) ? messages[0] : String(messages));
                }

                continue;
            }

            this.showFieldError(el, Array.isArray(messages) ? messages[0] : String(messages));
            invalid.push(el);
        }

        if (invalid.length > 0) {
            this.runErrorAlgorithm(invalid);
        }
    },
}));
