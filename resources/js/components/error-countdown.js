// Countdown for the 429 error page (S04 section 4.6): counts down
// data-seconds, then reveals the retry button (disabled until zero).

import { toPersianDigits } from '../lib/persian.js';
import { t } from '../lib/i18n.js';

export default (Alpine) => Alpine.data('errorCountdown', () => ({
    seconds: 0,

    init() {
        this.seconds = Math.max(1, Number(this.$el.dataset.seconds) || 30);
        this.render();

        const retry = this.$el.querySelector('[data-countdown-retry]');

        const timer = window.setInterval(() => {
            this.seconds -= 1;

            if (this.seconds <= 0) {
                window.clearInterval(timer);
                this.$el.querySelector('[data-countdown-text]')?.replaceChildren();
                retry?.removeAttribute('disabled');

                return;
            }

            this.render();
        }, 1000);
    },

    render() {
        const text = this.$el.querySelector('[data-countdown-text]');

        if (text !== null) {
            text.textContent = t('errors.RATE_LIMITED', { seconds: toPersianDigits(this.seconds) });
        }
    },
}));
