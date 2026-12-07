// Auto-growing textarea (ui.textarea, S02). resize is disabled; the
// element grows with its content up to data-max-rows. The character
// counter only appears when the field has a maxlength.
export default (Alpine) => Alpine.data('textareaGrow', () => ({
    input: null,
    counter: null,

    init() {
        this.input = this.$el.querySelector('textarea');
        this.counter = this.$el.querySelector('[data-counter]');

        if (this.input === null) {
            return;
        }

        this.input.addEventListener('input', () => this.updateCounter());

        this.grow();
        this.updateCounter();
    },

    grow() {
        if (this.input === null) {
            return;
        }

        const maxRows = Number(this.$el.dataset.maxRows || 8);

        const style = window.getComputedStyle(this.input);

        const lineHeight = Number.parseFloat(style.lineHeight) || 24;
        const paddingY = Number.parseFloat(style.paddingTop) + Number.parseFloat(style.paddingBottom);
        const borderWidth = Number.parseFloat(style.borderTopWidth) + Number.parseFloat(style.borderBottomWidth);

        this.input.style.height = 'auto';

        const max = maxRows * lineHeight + paddingY + borderWidth;

        this.input.style.height = `${Math.min(this.input.scrollHeight, max)}px`;
        this.input.style.overflowY = this.input.scrollHeight > max ? 'auto' : 'hidden';

        this.updateCounter();
    },

    updateCounter() {
        if (this.counter === null || this.input === null) {
            return;
        }

        const maxLength = this.input.maxLength;

        if (maxLength < 0) {
            this.counter.hidden = true;

            return;
        }

        const template = this.counter.dataset.template || ':used / :max';

        const toPersian = (value) => String(value).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)]);

        this.counter.textContent = template
            .replaceAll(':used', toPersian(this.input.value.length))
            .replaceAll(':max', toPersian(maxLength));

        this.counter.hidden = false;
    },
}));
