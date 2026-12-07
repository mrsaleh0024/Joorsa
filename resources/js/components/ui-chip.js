// Removable chip (S03 3.4) — dispatches joorsa:chip-remove with its
// value; removal itself is the consumer's concern. Loaded by name
// (x-data="uiChip" on each removable chip).

export default (Alpine) => Alpine.data('uiChip', () => ({
    remove() {
        this.$el.dispatchEvent(new CustomEvent('joorsa:chip-remove', {
            detail: { value: this.$el.dataset.value ?? null },
            bubbles: true,
        }));
    },
}));
