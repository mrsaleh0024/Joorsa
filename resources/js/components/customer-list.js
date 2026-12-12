// customer-list (S09 4.5) — the keyset "more" button: fetches the
// next cursor page as an HTML fragment and appends the rows. No
// automatic infinite scroll; a failed fetch leaves the previous
// rows intact and lets the user retry. The fragment closes with a
// marker element carrying the next cursor (or nothing at the end).

import { t } from '../lib/i18n.js';

export default (Alpine) => Alpine.data('customerList', () => ({
    loading: false,

    async loadMore(event) {
        const button = event.currentTarget;
        const url = button.dataset.url;

        if (url === undefined || this.loading) {
            return;
        }

        this.loading = true;
        button.setAttribute('data-loading', '');

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (! response.ok) {
                throw new Error(String(response.status));
            }

            const html = await response.text();
            const list = this.$el.querySelector('[data-customer-list]');

            const holder = document.createElement('div');
            holder.innerHTML = html;

            for (const row of holder.querySelectorAll('[data-customer-row]')) {
                list.append(row);
            }

            const marker = holder.querySelector('[data-next-cursor]');

            if (marker === undefined || marker === null) {
                button.closest('[data-more-wrap]')?.remove(); // last page
            } else {
                const next = marker.dataset.nextCursor;

                // Rebuild the fragment URL with the new cursor.
                const urlObj = new URL(url, window.location.origin);
                urlObj.searchParams.set('cursor', String(next));
                button.dataset.url = urlObj.pathname + urlObj.search;

                // And the shareable page URL.
                const pageUrl = new URL(window.location.href);
                pageUrl.searchParams.set('cursor', String(next));
                window.history.replaceState(null, '', pageUrl.search);
            }
        } catch (error) {
            window.joorsa.toast({
                type: 'info',
                message: t('ui.list.load_failed'),
            });
        } finally {
            this.loading = false;
            button.removeAttribute('data-loading');
        }
    },
}));
