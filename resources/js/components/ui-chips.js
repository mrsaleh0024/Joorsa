// Chip group + removable chip (S03 3.4).
//
// uiChips — Alpine scope of <x-ui.chip-group>:
//   toggle(value) / has(value) / chipClass(value) drive the button
//   chips; selection state lands in hidden inputs (name[] for multi,
//   name for single) so plain form posts carry it, and every change
//   bubbles as joorsa:chips-change.
//
// uiChip — a removable chip dispatches joorsa:chip-remove with its
// value; removal itself is the consumer's concern.

export default (Alpine) => {
    Alpine.data('uiChips', (options = {}) => ({
        mode: options.mode === 'single' ? 'single' : 'multi',
        inputName: '',
        selected: [...(Array.isArray(options.values) ? options.values : [])],

        init() {
            const name = typeof options.name === 'string' ? options.name : '';

            // multi submits name[]=… for every value; single just name.
            this.inputName = name === '' ? '' : (this.mode === 'multi' ? `${name}[]` : name);
            this.$el.dispatchEvent(new CustomEvent('joorsa:chips-change', {
                detail: { selected: [...this.selected] },
                bubbles: true,
            }));
        },

        has(value) {
            return this.selected.includes(value);
        },

        chipClass(value) {
            return this.has(value) ? 'ui-chip--on' : '';
        },

        toggle(value) {
            if (this.mode === 'single') {
                this.selected = this.has(value) ? [] : [value];
            } else {
                this.selected = this.has(value)
                    ? this.selected.filter((item) => item !== value)
                    : [...this.selected, value];
            }

            this.$el.dispatchEvent(new CustomEvent('joorsa:chips-change', {
                detail: { selected: [...this.selected] },
                bubbles: true,
            }));
        },
    }));

    Alpine.data('uiChip', () => ({
        remove() {
            this.$el.dispatchEvent(new CustomEvent('joorsa:chip-remove', {
                detail: { value: this.$el.dataset.value ?? null },
                bubbles: true,
            }));
        },
    }));
};
