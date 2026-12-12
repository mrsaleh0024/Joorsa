// catalog-list (S10 4.4) — the offset "more" button: fetches the
// next page as an HTML fragment and appends the rows. The
// fragment closes with a marker carrying the next page number.

import { t } from '../lib/i18n.js';

export default (Alpine) => Alpine.data('catalogList', () => ({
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
            const list = this.$el.querySelector('[data-product-list]');

            const holder = document.createElement('div');
            holder.innerHTML = html;

            for (const row of holder.querySelectorAll('[data-product-row]')) {
                list.append(row);
            }

            const marker = holder.querySelector('[data-next-page]');

            if (marker === undefined || marker === null) {
                button.closest('[data-more-wrap]')?.remove(); // last page
            } else {
                const next = marker.dataset.nextPage;

                const urlObj = new URL(url, window.location.origin);
                urlObj.searchParams.set('page', String(next));
                button.dataset.url = urlObj.pathname + urlObj.search;

                const pageUrl = new URL(window.location.href);
                pageUrl.searchParams.set('page', String(next));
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
