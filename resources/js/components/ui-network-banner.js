// Network banner (S04 section 4.8) — the #ui-network-banner element
// rendered by <x-ui.network-banner />. Listens to `joorsa:network`
// (lib/http.js, the chunk loader) and the online/offline events:
// offline shows «اینترنت قطع است» (role=status); reconnect confirms
// for two seconds and hides. Toasts are never used for connectivity.

import { t } from '../lib/i18n.js';

const CONFIRM_MS = 2000;

export default () => {
    const banner = document.getElementById('ui-network-banner');

    if (banner === null) {
        return;
    }

    const text = banner.querySelector('[data-banner-text]');
    let confirmTimer = 0;

    const show = (online) => {
        window.clearTimeout(confirmTimer);

        banner.hidden = false;
        banner.dataset.state = online ? 'online' : 'offline';

        if (text !== null) {
            text.textContent = t(online ? 'ui.layout.online_again' : 'ui.layout.offline');
        }

        if (online) {
            confirmTimer = window.setTimeout(() => {
                banner.hidden = true;
            }, CONFIRM_MS);
        }
    };

    window.addEventListener('joorsa:network', (event) => {
        const status = event.detail?.status;

        if (status === 'offline') {
            show(false);
        } else if (status === 'chunk-failed') {
            // A failed chunk usually means the connection died; only
            // raise the banner when the browser agrees it is offline.
            if (navigator.onLine === false) {
                show(false);
            }
        } else if (status === 'online') {
            show(true);
        }
    });

    window.addEventListener('offline', () => show(false));
    window.addEventListener('online', () => show(true));
};
