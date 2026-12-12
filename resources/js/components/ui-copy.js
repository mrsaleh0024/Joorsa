// Copy button (S03 3.4) — clipboard with a transparent fallback.
//
// navigator.clipboard on secure contexts; otherwise a hidden readonly
// textarea (16px so iOS does not zoom) + select() + execCommand for
// insecure or legacy environments. Feedback: the button icon swaps to
// a check for 1.5s (data-copied) and a toast reports the outcome —
// «کپی شد» or the transparent «کپی نشد؛ متن رو دستی انتخاب کنید».

import { t } from '../lib/i18n.js';

const FEEDBACK_MS = 1500;

async function writeClipboard(value) {
    if (navigator.clipboard !== undefined && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(value);

            return true;
        } catch {
            // Permission denied or document not focused — fall through.
        }
    }

    const area = document.createElement('textarea');

    area.value = value;
    area.setAttribute('readonly', '');
    area.style.position = 'fixed';
    area.style.top = '-1000px';
    area.style.opacity = '0';
    area.style.fontSize = '16px';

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

export default (Alpine) => Alpine.data('uiCopy', () => ({
    copied: false,
    timer: 0,

    async copy() {
        const value = this.$el.dataset.value ?? '';

        const ok = await writeClipboard(value);

        window.clearTimeout(this.timer);
        this.copied = ok;
        this.timer = window.setTimeout(() => {
            this.copied = false;
        }, FEEDBACK_MS);

        window.joorsa?.toast?.({
            type: ok ? 'success' : 'danger',
            message: ok ? t('ui.copy.done') : t('ui.copy.failed'),
        });
    },
}));
