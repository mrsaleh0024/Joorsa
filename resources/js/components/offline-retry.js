// Offline page behavior (S04 section 4.6): «تلاش دوباره» reloads;
// when the browser fires `online` the page reloads by itself.

export default () => {
    document.querySelectorAll('[data-offline-retry]').forEach((button) => {
        button.addEventListener('click', () => window.location.reload());
    });

    window.addEventListener('online', () => window.location.reload());
};
