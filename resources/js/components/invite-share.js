// invite-share (S08 4.8) — the link page actions: copy the ready
// message (name, shop, link) and Web Share where the browser has
// it. Falls back to the same clipboard path as copy buttons.

import { t } from '../lib/i18n.js';

async function writeClipboard(value) {
    if (navigator.clipboard !== undefined && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(value);

            return true;
        } catch {
            // fall through
        }
    }

    const area = document.createElement('textarea');

    area.value = value;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-1000px';

    document.body.appendChild(area);
    area.select();
    area.setSelectionRange(0, value.length);

    let copied = false;

    try {
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    }

    area.remove();

    return copied;
}

export default (Alpine) => Alpine.data('inviteShare', (link, message) => ({
    async copyMessage() {
        const ok = await writeClipboard(message);

        window.joorsa.toast({
            type: ok ? 'success' : 'info',
            message: ok ? t('ui.copy.done') : t('ui.copy.failed'),
        });
    },

    async share() {
        if (navigator.share !== undefined) {
            try {
                await navigator.share({ text: message });

                return;
            } catch {
                // cancelled or unsupported — fall back to copy
            }
        }

        await this.copyMessage();
    },
}));
