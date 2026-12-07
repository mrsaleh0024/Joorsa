// Money input (ui.money-input, S02). The visible field shows the amount
// with live Persian grouping (۱٬۲۰۰٬۰۰۰ تومان); the hidden twin carries
// the raw integer (max 12 digits) that actually gets submitted.
import { toLatinDigits, toPersianDigits, formatMoney } from '../lib/persian.js';

export default (Alpine) => Alpine.data('moneyInput', () => ({
    input: null,
    hidden: null,

    init() {
        this.input = this.$el.querySelector('input[type="text"]');
        this.hidden = this.$el.querySelector('[data-amount]');

        if (this.input === null || this.hidden === null) {
            return;
        }

        // Server-rendered (old) values format once on load.
        if (this.hidden.value !== '') {
            this.input.value = formatMoney(this.hidden.value);
        }
    },

    sync() {
        if (this.input === null || this.hidden === null) {
            return;
        }

        const digits = toLatinDigits(this.input.value).replace(/\D/g, '').slice(0, 12);

        this.hidden.value = digits;
        this.input.value = digits === '' ? '' : toPersianDigits(digits.replace(/\B(?=(\d{3})+(?!\d))/g, '٬'));
    },
}));
