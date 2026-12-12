// customer-undo (S09 4.6) — the archive toast's "برگرد" action:
// listens for joorsa:toast-action events whose payload names
// customer.restore:<uid> and POSTs the restore route. Mounted via
// data-load from the customers pages.

export default (Alpine) => {
    const listener = (event) => {
        const name = event.detail?.event;

        if (typeof name !== 'string' || ! name.startsWith('customer.restore:')) {
            return;
        }

        const uid = name.slice('customer.restore:'.length);
        const holder = document.querySelector('[data-restore-url]');

        if (holder === null) {
            return;
        }

        const url = holder.dataset.restoreUrl.replace('__UID__', encodeURIComponent(uid));

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = holder.dataset.token ?? '';
        form.append(token);

        document.body.append(form);
        form.submit();
    };

    window.addEventListener('joorsa:toast-action', listener);
};
