// Password visibility toggle (ui.password-input, S02).
// CSP build: expressions are limited to property access, negation and
// bare method calls — no logic lives in the markup.
export default (Alpine) => Alpine.data('passwordInput', () => ({
    visible: false,

    toggle() {
        this.visible = ! this.visible;
    },
}));
