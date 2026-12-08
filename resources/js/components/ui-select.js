// ui-select (S04 section 4.2) — combobox on native popover.
//
//   - the real value lives in a hidden input; the trigger shows the
//     selected label or the placeholder
//   - surfaces: desktop an anchored popover (lib/anchor.js), mobile a
//     bottom sheet (the S03 popover-as-sheet pattern — one listbox
//     element, one popover, styled per surface; Esc and light dismiss
//     are native)
//   - ≤ 4 options: use chips/segmented instead (the blade component
//     throws in local); 5–8 no search; > 8 searchable automatically
//   - ARIA: without search the trigger is the combobox
//     (aria-expanded/controls/activedescendant); with search the
//     search input becomes the combobox (aria-autocomplete=list)
//   - keyboard: ↑ ↓ Home End move, Enter selects, Esc closes (native),
//     Tab closes (focusout), type-ahead without search; focus returns
//     to the trigger after closing
//   - search: normalizeText equivalence (ی/ي، ک/ك، ارقام، نیم‌فاصله),
//     starts-with before contains, >200 matches renders the first 100
//     plus a "refine your search" note
//   - remote mode (data-source): items cache per parent value, in-flight
//     requests abort (AbortController), failures keep the previous
//     value and offer retry
//   - dependent mode (data-depends-on): until the parent is chosen the
//     trigger stays disabled with a hint; a parent change clears the
//     value, fires change and reloads the list
//   - selection dispatches joorsa:select-change {name, value, label}
//     from the container plus plain change/input on the hidden input
//     (ui-form marks the form dirty)

import { http } from '../lib/http.js';
import { normalizeText } from '../lib/persian.js';
import { t } from '../lib/i18n.js';
import { anchorPopover, presentSheet } from '../lib/anchor.js';

const MOBILE = '(max-width: 767px), (pointer: coarse)';
const SHEET_CLASS = 'ui-select--sheet';
const SEARCH_THRESHOLD = 8;
const RENDER_LIMIT = 100;
const RENDER_WARN_AT = 200;
const TYPEAHEAD_RESET = 500;

export default (Alpine) => Alpine.data('uiSelect', () => ({
    value: '',
    label: '',
    options: [],
    open: false,
    loading: false,
    loadError: false,
    disabled: false,
    searchable: false,
    activeIndex: -1,
    searchText: '',
    elements: {},

    init() {
        const root = this.$el;

        this.elements = {
            root,
            hidden: root.querySelector('[data-select-value]'),
            trigger: root.querySelector('[data-select-trigger]'),
            label: root.querySelector('[data-select-label]'),
            clear: root.querySelector('[data-select-clear]'),
            popover: root.querySelector('[data-select-popover]'),
            scrim: root.querySelector('[data-select-scrim]'),
            search: root.querySelector('[data-select-search]'),
            listbox: root.querySelector('[data-select-listbox]'),
            empty: root.querySelector('[data-select-empty]'),
            status: root.querySelector('[data-select-status]'),
            iconCheck: root.querySelector('[data-select-icon-check] > *'),
        };

        if (this.elements.trigger === null || this.elements.popover === null) {
            return;
        }

        this.cache = new Map();
        this.abort = null;
        this.parent = this.resolveParent();
        this.value = this.elements.hidden?.value ?? '';

        this.configureSearch();

        if (this.hasSource()) {
            this.configureRemote();
        } else {
            this.options = this.parseOptions(root.dataset.options);
            this.syncLabelFromOptions();
        }

        this.syncClear();

        this.wire();
    },

    // -----------------------------------------------------------------
    // Configuration
    // -----------------------------------------------------------------

    hasSource() {
        return typeof this.elements.root.dataset.source === 'string' && this.elements.root.dataset.source !== '';
    },

    parseOptions(raw) {
        let parsed = [];

        try {
            parsed = JSON.parse(raw ?? '[]');
        } catch {
            parsed = [];
        }

        return (Array.isArray(parsed) ? parsed : []).map((option) => ({
            value: String(option.value ?? ''),
            label: String(option.label ?? ''),
            hint: option.hint === null || option.hint === undefined ? null : String(option.hint),
            disabled: option.disabled === true,
        }));
    },

    configureSearch() {
        const setting = this.elements.root.dataset.searchable ?? 'auto';

        this.searchable = setting === 'true'
            || (setting !== 'false' && this.parseOptions(this.elements.root.dataset.options).length > SEARCH_THRESHOLD);

        // Remote lists decide once loaded; large remote lists always
        // keep the search box so the layout does not jump.
        if (this.hasSource() && setting === 'auto') {
            this.searchable = true;
        }
    },

    resolveParent() {
        const selector = this.elements.root.dataset.dependsOn;

        if (selector === undefined || selector === '') {
            return null;
        }

        const container = document.querySelector(selector);

        if (container === null) {
            return null;
        }

        return {
            container,
            hidden: container.querySelector('[data-select-value]'),
        };
    },

    parentName() {
        return this.parent?.hidden?.name ?? '';
    },

    parentLabel() {
        const text = this.parent?.container.closest('[data-field]')?.querySelector('[data-label-text]');

        return text?.textContent?.trim() || '';
    },

    parentValue() {
        return this.parent?.hidden?.value ?? '';
    },

    // -----------------------------------------------------------------
    // Remote options (contract S04 3.1)
    // -----------------------------------------------------------------

    configureRemote() {
        // Edit pages pass the known label so the trigger shows the
        // value immediately (S06 4.6) — the fetch below replaces it
        // with the authoritative one and keeps it on failure.
        const preset = this.elements.root.dataset.selectedLabel;

        if (this.value !== '' && preset !== undefined && preset !== '') {
            this.label = preset;
            this.elements.label.textContent = preset;
            this.elements.label.classList.remove('text-ink-2');
        }

        if (this.parent === null) {
            // Plain remote list: load lazily on first open.
            return;
        }

        if (this.value !== '' && this.parentValue() !== '') {
            // Edit page: resolve the initial label without losing the
            // value when the request fails.
            this.loadOptions(this.parentValue()).then(() => this.syncLabelFromOptions());
        }

        this.applyDependentState();

        document.addEventListener('joorsa:select-change', (event) => {
            if (event.detail?.name !== this.parentName()) {
                return;
            }

            this.onParentChanged();
        });
    },

    applyDependentState() {
        if (this.parent === null) {
            return;
        }

        const parentSet = this.parentValue() !== '';

        this.disabled = !parentSet;
        this.elements.trigger.disabled = !parentSet;

        if (!parentSet) {
            this.label = t('ui.select.dependent_hint', { parent: this.parentLabel() });
            this.elements.label.textContent = this.label;
            this.elements.label.classList.add('text-ink-2');
        } else {
            this.elements.label.classList.remove('text-ink-2');
        }
    },

    onParentChanged() {
        // The parent changed: drop the stale choice, tell the form,
        // reload for the new parent value.
        if (this.value !== '') {
            this.setValue('', '', false);
        }

        this.applyDependentState();

        if (this.parentValue() !== '') {
            this.loadOptions(this.parentValue());
        } else {
            this.options = [];
            this.cache.clear();
        }
    },

    async loadOptions(parentValue = '') {
        this.abort?.abort();
        this.abort = new AbortController();

        const cacheKey = parentValue;

        if (this.cache.has(cacheKey)) {
            this.options = this.cache.get(cacheKey);

            return;
        }

        this.loading = true;
        this.loadError = false;
        this.renderStatus();

        const source = this.elements.root.dataset.source;
        const param = this.elements.root.dataset.param ?? 'parent';

        try {
            const query = new URLSearchParams();

            if (parentValue !== '') {
                query.set(param, parentValue);
            }

            const separator = source.includes('?') ? '&' : '?';
            const body = await http.get(`${source}${separator}${query.toString()}`, { signal: this.abort.signal });

            const items = (body?.items ?? []).map((option) => ({
                value: String(option.value ?? ''),
                label: String(option.label ?? ''),
                hint: option.hint === null || option.hint === undefined ? null : String(option.hint),
                disabled: option.disabled === true,
            }));

            this.options = items.slice(0, 300);
            this.cache.set(cacheKey, this.options);

            if (this.elements.root.dataset.searchable !== 'false' && this.options.length > SEARCH_THRESHOLD) {
                this.searchable = true;
            }

            this.syncLabelFromOptions();
        } catch (error) {
            if (error?.name === 'AbortError' || error?.kind === 'offline') {
                // Swallowed: an aborted request means a newer one is
                // on its way.
            } else {
                this.loadError = true;
            }
        } finally {
            this.loading = false;
            this.renderStatus();
            this.renderOptions();
        }
    },

    // -----------------------------------------------------------------
    // Rendering
    // -----------------------------------------------------------------

    syncLabelFromOptions() {
        const match = this.options.find((option) => option.value === this.value);

        const preset = this.elements.root.dataset.selectedLabel ?? this.value;

        this.label = match ? match.label : (this.value !== '' ? preset : '');
        this.elements.label.textContent = this.label !== ''
            ? this.label
            : (this.elements.root.dataset.placeholder || t('ui.select.placeholder'));
    },

    syncClear() {
        if (this.elements.clear !== null) {
            this.elements.clear.hidden = this.value === '';
        }
    },

    visibleOptions() {
        if (!this.searchable || this.searchText === '') {
            return this.options;
        }

        const needle = normalizeText(this.searchText);

        const starts = [];
        const contains = [];

        for (const option of this.options) {
            const haystack = normalizeText(option.label);

            if (haystack.startsWith(needle)) {
                starts.push(option);
            } else if (haystack.includes(needle)) {
                contains.push(option);
            }
        }

        return [...starts, ...contains];
    },

    renderOptions() {
        const listbox = this.elements.listbox;

        if (listbox === null) {
            return;
        }

        listbox.replaceChildren();

        const options = this.visibleOptions();
        const total = this.options.length;
        const truncated = this.searchable && options.length > RENDER_WARN_AT;

        for (const option of (truncated ? options.slice(0, RENDER_LIMIT) : options)) {
            listbox.appendChild(this.optionElement(option));
        }

        if (options.length === 0 && !this.loading && !this.loadError) {
            this.elements.empty.hidden = false;
        } else {
            this.elements.empty.hidden = true;
        }

        if (truncated) {
            const note = document.createElement('p');
            note.className = 'ui-select__note';
            note.textContent = t('ui.select.too_many');
            listbox.appendChild(note);
        }

        this.activeIndex = options.findIndex((option) => option.value === this.value);
        this.syncActive();
    },

    optionElement(option) {
        const item = document.createElement('div');

        item.id = `${this.elements.listbox.id}-opt-${option.value}`;
        item.className = `ui-select__option${option.value === this.value ? ' ui-select__option--selected' : ''}`;
        item.setAttribute('role', 'option');

        if (option.value === this.value) {
            item.setAttribute('aria-selected', 'true');
        } else {
            item.setAttribute('aria-selected', 'false');
        }

        if (option.disabled) {
            item.setAttribute('aria-disabled', 'true');
            item.classList.add('ui-select__option--disabled');
        }

        if (this.elements.iconCheck !== null && option.value === this.value) {
            const icon = this.elements.iconCheck.cloneNode(true);
            icon.classList.add('ui-select__check');
            item.appendChild(icon);
        }

        const label = document.createElement('span');
        label.className = 'ui-select__option-label';
        label.textContent = option.label;
        item.appendChild(label);

        if (option.hint !== null) {
            const hint = document.createElement('span');
            hint.className = 'ui-select__option-hint';
            hint.textContent = option.hint;
            item.appendChild(hint);
        }

        item.addEventListener('click', () => {
            if (option.disabled) {
                return;
            }

            this.choose(option);
        });

        return item;
    },

    renderStatus() {
        const status = this.elements.status;

        if (status === null) {
            return;
        }

        status.replaceChildren();

        if (this.loading) {
            status.hidden = false;
            status.setAttribute('role', 'status');

            for (let index = 0; index < 5; index += 1) {
                const line = document.createElement('div');
                line.className = 'ui-skeleton ui-skeleton--line';
                line.style.inlineSize = index % 2 === 0 ? '100%' : '70%';
                status.appendChild(line);
            }

            return;
        }

        if (this.loadError) {
            status.hidden = false;

            const message = document.createElement('p');
            message.className = 'ui-select__error';
            message.textContent = t('ui.select.error');
            status.appendChild(message);

            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'ui-select__retry';
            retry.textContent = t('ui.select.retry');
            retry.addEventListener('click', () => this.loadOptions(this.parentValue()));
            status.appendChild(retry);

            return;
        }

        status.hidden = true;
    },

    // -----------------------------------------------------------------
    // Open / close
    // -----------------------------------------------------------------

    isMobile() {
        return window.matchMedia(MOBILE).matches;
    },

    async toggleSurface() {
        if (this.elements.popover.matches(':popover-open')) {
            this.elements.popover.hidePopover();

            return;
        }

        if (this.disabled || this.elements.trigger.disabled) {
            return;
        }

        if (this.hasSource() && !this.cache.has(this.parentValue()) && !this.options.length) {
            await this.loadOptions(this.parentValue());
        }

        this.renderOptions();
        this.elements.popover.showPopover();

        if (this.isMobile()) {
            presentSheet(this.elements.popover, SHEET_CLASS);
        } else {
            this.elements.popover.classList.remove(SHEET_CLASS);

            // After showPopover(): the element is :popover-open and
            // measurable (offsetWidth is 0 while display:none).
            anchorPopover(this.elements.trigger, this.elements.popover, { placement: 'bottom' });
        }
    },

    onPopoverShown() {
        this.open = true;
        this.searchText = '';
        this.elements.trigger.setAttribute('aria-expanded', 'true');

        if (this.searchable) {
            const search = this.elements.search;

            search.hidden = false;
            search.value = '';
            search.setAttribute('role', 'combobox');
            search.setAttribute('aria-autocomplete', 'list');
            search.setAttribute('aria-expanded', 'true');
            search.setAttribute('aria-controls', this.elements.listbox.id);
            search.focus();
        } else {
            this.elements.search.hidden = true;
            this.elements.trigger.focus();
        }

        this.syncActive();
    },

    onPopoverHidden() {
        this.open = false;

        this.elements.trigger.setAttribute('aria-expanded', 'false');
        this.elements.trigger.removeAttribute('aria-activedescendant');
        this.elements.search?.removeAttribute('aria-activedescendant');

        // Focus returns to the trigger (unless it moved somewhere else
        // on purpose, e.g. the retry button).
        const active = document.activeElement;

        if (active === null || active === document.body || this.elements.popover.contains(active)) {
            this.elements.trigger.focus({ preventScroll: true });
        }
    },

    // -----------------------------------------------------------------
    // Keyboard
    // -----------------------------------------------------------------

    activeOption() {
        const options = this.visibleOptions();

        return options[this.activeIndex] ?? null;
    },

    activeElement() {
        return this.elements.listbox.querySelector(`#${CSS.escape(`${this.elements.listbox.id}-opt-${this.activeOption()?.value ?? ''}`)}`) ?? null;
    },

    syncActive() {
        const id = this.activeElement()?.id ?? '';
        const describe = (element) => {
            if (id === '') {
                element.removeAttribute('aria-activedescendant');
            } else {
                element.setAttribute('aria-activedescendant', id);
            }
        };

        describe(this.elements.trigger);

        if (this.searchable) {
            describe(this.elements.search);
        }

        this.activeElement()?.scrollIntoView({ block: 'nearest' });
    },

    moveActive(step) {
        const options = this.visibleOptions();

        if (options.length === 0) {
            return;
        }

        if (this.activeIndex < 0) {
            this.activeIndex = step > 0 ? 0 : options.length - 1;
        } else {
            let next = this.activeIndex + step;

            while (next < 0) {
                next += options.length;
            }

            this.activeIndex = next % options.length;
        }

        if (options[this.activeIndex]?.disabled === true) {
            this.moveActive(step);

            return;
        }

        this.syncActive();
    },

    onKeydown(event) {
        if (!this.open) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.toggleSurface();
            }

            return;
        }

        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                this.moveActive(1);
                break;

            case 'ArrowUp':
                event.preventDefault();
                this.moveActive(-1);
                break;

            case 'Home':
                event.preventDefault();
                this.activeIndex = -1;
                this.moveActive(1);
                break;

            case 'End':
                event.preventDefault();
                this.activeIndex = -1;
                this.moveActive(-1);
                break;

            case 'Enter':
                event.preventDefault();
                if (this.activeOption() !== null) {
                    this.choose(this.activeOption());
                }
                break;

            case 'Tab':
                this.elements.popover.hidePopover();
                break;

            default:
                if (!this.searchable && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    this.typeAhead(event.key);
                }
        }
    },

    typeAhead(character) {
        window.clearTimeout(this.typeAheadTimer);

        this.typeAheadBuffer = (this.typeAheadBuffer ?? '') + character;

        const needle = normalizeText(this.typeAheadBuffer);
        const options = this.visibleOptions();
        const start = Math.max(this.activeIndex, 0);

        for (let offset = 1; offset <= options.length; offset += 1) {
            const index = (start + offset) % options.length;

            if (!options[index].disabled && normalizeText(options[index].label).startsWith(needle)) {
                this.activeIndex = index;
                this.syncActive();

                break;
            }
        }

        this.typeAheadTimer = window.setTimeout(() => {
            this.typeAheadBuffer = '';
        }, TYPEAHEAD_RESET);
    },

    // -----------------------------------------------------------------
    // Choosing
    // -----------------------------------------------------------------

    choose(option) {
        this.setValue(option.value, option.label, true);
        this.elements.popover.hidePopover();
    },

    setValue(value, label, announce) {
        this.value = value;
        this.label = label;

        if (this.elements.hidden !== null) {
            this.elements.hidden.value = value;
            this.elements.hidden.dispatchEvent(new Event('input', { bubbles: true }));
            this.elements.hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }

        this.syncLabelFromOptions();
        this.syncClear();

        if (announce) {
            this.elements.root.dispatchEvent(new CustomEvent('joorsa:select-change', {
                detail: { name: this.elements.hidden?.name ?? '', value: this.value, label: this.label },
                bubbles: true,
            }));
        }
    },

    clear() {
        this.setValue('', '', true);
        this.elements.trigger.focus({ preventScroll: true });
    },

    // -----------------------------------------------------------------
    // Wiring
    // -----------------------------------------------------------------

    wire() {
        this.elements.trigger.addEventListener('click', () => this.toggleSurface());
        this.elements.trigger.addEventListener('keydown', (event) => this.onKeydown(event));
        this.elements.search?.addEventListener('keydown', (event) => this.onKeydown(event));
        this.elements.search?.addEventListener('input', () => {
            this.searchText = this.elements.search.value;
            this.renderOptions();
        });

        this.elements.scrim?.addEventListener('click', () => this.elements.popover.hidePopover());
        this.elements.clear?.addEventListener('click', () => this.clear());

        this.elements.root.querySelector('[data-select-close]')?.addEventListener('click', () => this.elements.popover.hidePopover());

        this.elements.popover.addEventListener('toggle', () => {
            if (this.elements.popover.matches(':popover-open')) {
                this.onPopoverShown();
            } else {
                this.onPopoverHidden();
            }
        });
    },
}));
