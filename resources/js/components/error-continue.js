// «ادامه» on the 419 error page (S04 section 4.6): fetches a fresh
// CSRF token (GET /csrf-token regenerates the session token) and
// returns to the previous page so the form can be re-submitted.

export default () => {
    document.querySelectorAll('[data-error-continue]').forEach((button) => {
        button.addEventListener('click', () => {
            button.setAttribute('disabled', '');

            fetch('/csrf-token', { headers: { Accept: 'application/json' } })
                .catch(() => {})
                .finally(() => window.history.back());
        });
    });
};
