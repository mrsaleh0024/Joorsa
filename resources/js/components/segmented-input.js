// segmented-input (S07) — turns a ui.segmented control into a form
// input: the selected tab id rides into a hidden input through the
// joorsa:tab-change event, so the S03 tabs pattern stays untouched
// and the server sees a plain field.

export default (Alpine) => Alpine.data('segmentedInput', (initial) => ({
    value: initial,

    init() {
        this.value = initial;

        this.$el.addEventListener('joorsa:tab-change', (event) => {
            this.value = event.detail.id;
            this.$el.querySelector('[data-segmented-value]').value = this.value;
            this.$el.querySelector('[data-segmented-value]')
                ?.dispatchEvent(new Event('input', { bubbles: true }));
        });
    },
}));
