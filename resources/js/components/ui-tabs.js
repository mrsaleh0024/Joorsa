// ui-tabs (S03 3.4) — tablist behavior shared by x-ui.tabs and
// x-ui.segmented.
//
// Server-rendered state is already correct; this enhances it with the
// roving tabindex, direction-aware arrow keys (RTL: ← moves forward),
// Home/End, an optional #hash-id sync and a joorsa:tab-change event.
//
// CSP build: markup only reads properties and calls bare methods.

export default (Alpine) => Alpine.data('uiTabs', (options = {}) => ({
    hash: options.hash ?? null,
    active: null,
    ids: [],

    init() {
        const buttons = [...this.$el.querySelectorAll('[data-tab]')];

        this.ids = buttons.map((button) => button.dataset.tab);

        const initial = buttons.find((button) => button.hasAttribute('data-initial'));

        this.active = initial?.dataset.tab ?? this.ids[0] ?? null;

        if (this.hash !== null && this.hash !== '') {
            const fragment = window.location.hash.slice(1);
            const prefix = `${this.hash}-`;

            if (fragment.startsWith(prefix) && this.ids.includes(fragment.slice(prefix.length))) {
                this.active = fragment.slice(prefix.length);
            }
        }

        this.$el.addEventListener('keydown', (event) => this.onKeydown(event));
    },

    isSelected(id) {
        return this.active === id;
    },

    isHidden(id) {
        return this.active !== id;
    },

    tabIndexFor(id) {
        return this.active === id ? 0 : -1;
    },

    tabClass(id) {
        return this.active === id ? 'ui-tab__btn--on' : '';
    },

    select(id) {
        this.active = id;

        if (this.hash !== null && this.hash !== '') {
            window.history.replaceState(null, '', `#${this.hash}-${id}`);
        }

        this.$el.dispatchEvent(new CustomEvent('joorsa:tab-change', { detail: { id }, bubbles: true }));
    },

    move(step) {
        const index = Math.max(0, this.ids.indexOf(this.active));
        const next = this.ids[(index + step + this.ids.length) % this.ids.length];

        this.select(next);
        this.focus(next);
    },

    focus(id) {
        this.$el.querySelector(`[data-tab="${CSS.escape(id)}"]`)?.focus({ preventScroll: true });
    },

    onKeydown(event) {
        const rtl = getComputedStyle(this.$el).direction === 'rtl';

        const forward = rtl ? 'ArrowLeft' : 'ArrowRight';
        const backward = rtl ? 'ArrowRight' : 'ArrowLeft';

        if (event.key === forward) {
            this.move(1);
        } else if (event.key === backward) {
            this.move(-1);
        } else if (event.key === 'Home') {
            this.select(this.ids[0]);
            this.focus(this.ids[0]);
        } else if (event.key === 'End') {
            this.select(this.ids[this.ids.length - 1]);
            this.focus(this.ids[this.ids.length - 1]);
        } else {
            return;
        }

        event.preventDefault();
    },
}));
