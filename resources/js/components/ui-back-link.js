// Back-link upgrade (S04 section 4.5 rule 1): a top-bar back button
// renders as a plain <a href> so it works without JS; when the
// previous page was same-origin it upgrades to history.back() so the
// scroll position and form state survive.

export default () => {
    for (const link of document.querySelectorAll('[data-back-link]')) {
        link.addEventListener('click', (event) => {
            if (document.referrer === '' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            let referrerOrigin = '';

            try {
                referrerOrigin = new URL(document.referrer).origin;
            } catch {
                return;
            }

            if (referrerOrigin !== window.location.origin) {
                return;
            }

            event.preventDefault();
            window.history.back();
        });
    }
};
