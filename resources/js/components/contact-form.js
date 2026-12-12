// contact-form (S08 4.7) — the reset-to-defaults button of the
// contact policy tab: fills the four inputs with the config
// defaults (rendered into data-defaults) so the user reviews and
// saves them like any other change.

export default (Alpine) => Alpine.data('contactForm', (defaults) => ({
    resetDefaults() {
        const form = this.$el.closest('form');

        const fields = {
            daily_cap: defaults.daily_cap,
            min_gap_days: defaults.min_gap_days,
            hours_start: defaults.hours_start,
            hours_end: defaults.hours_end,
        };

        for (const [name, value] of Object.entries(fields)) {
            const input = form?.querySelector(`[name="${name}"]`);

            if (input !== undefined && input !== null) {
                input.value = String(value);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        }
    },
}));
