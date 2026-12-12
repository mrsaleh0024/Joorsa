// Phone input (ui.phone-input, S02). The visible field keeps what the
// user types; the hidden twin always carries the canonical
// 09xxxxxxxxx value (normalizePhone). On blur the visible value is
// normalized too.
import { normalizePhone } from '../lib/persian.js';

export default (Alpine) => Alpine.data('phoneInput', () => ({
    input: null,
    hidden: null,

    init() {
        this.input = this.$el.querySelector('[data-phone-input]');
        this.hidden = this.$el.querySelector('input[type="hidden"]');

        if (this.input === null || this.hidden === null) {
            return;
        }

        this.sync();

        // Server-rendered (old) values normalize once on load.
        if (this.hidden.value !== '') {
            this.input.value = this.hidden.value;
        }
    },

    sync() {
        if (this.input === null || this.hidden === null) {
            return;
        }

        // normalizePhone returns null for anything that is not a
        // valid mobile number (S05 contract) — the hidden field only
        // ever carries a canonical number or nothing.
        this.hidden.value = normalizePhone(this.input.value) ?? '';
    },

    commit() {
        if (this.input === null) {
            return;
        }

        const normalized = normalizePhone(this.input.value);

        if (normalized !== null) {
            this.input.value = normalized;
        }

        this.sync();
    },
}));
