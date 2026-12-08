// recovery-codes (S07 4.3) — the one-time display page actions:
// copy all eight codes, draw them on a canvas and download a PNG
// (no network request anywhere), and the "saved them" button that
// confirms first when neither action was used.

import { t } from '../lib/i18n.js';

async function writeClipboard(value) {
    if (navigator.clipboard !== undefined && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(value);

            return true;
        } catch {
            // fall through to the legacy path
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

export default (Alpine) => Alpine.data('recoveryCodes', (codes, doneUrl) => ({
    codes,
    doneUrl,
    copied: false,
    savedImage: false,

    async copyAll() {
        const ok = await writeClipboard(this.codes.join('\n'));

        if (ok) {
            this.copied = true;
            window.joorsa.toast({ type: 'success', message: t('auth.codes.copied') });
        } else {
            window.joorsa.toast({ type: 'info', message: t('ui.copy.failed') });
        }
    },

    saveImage() {
        const width = 720;
        const padding = 48;
        const rowHeight = 56;
        const height = padding * 2 + 96 + this.codes.length * rowHeight;

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const ctx = canvas.getContext('2d');

        if (ctx === null) {
            return;
        }

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);

        ctx.direction = 'rtl';
        ctx.fillStyle = '#101828';
        ctx.font = '600 28px system-ui, sans-serif';
        ctx.fillText(t('auth.codes.title'), width - padding, padding + 28);

        ctx.fillStyle = '#475467';
        ctx.font = '16px system-ui, sans-serif';
        ctx.fillText(t('auth.codes.body'), width - padding, padding + 60);

        ctx.font = '20px ui-monospace, "Courier New", monospace';
        ctx.fillStyle = '#101828';
        ctx.direction = 'ltr';

        this.codes.forEach((code, index) => {
            const y = padding + 96 + index * rowHeight;
            ctx.fillText(code, padding, y + 20);
        });

        const link = document.createElement('a');

        link.download = 'joorsa-recovery-codes.png';
        link.href = canvas.toDataURL('image/png');
        link.click();

        this.savedImage = true;
        window.joorsa.toast({ type: 'success', message: t('auth.codes.image_saved') });
    },

    async saved() {
        if (! this.copied && ! this.savedImage) {
            const approved = await window.joorsa.confirm({
                title: t('auth.codes.skip_title'),
                body: t('auth.codes.skip_body'),
                confirmLabel: t('auth.codes.skip_confirm'),
                cancelLabel: t('auth.codes.skip_cancel'),
                tone: 'danger',
            });

            if (! approved) {
                return;
            }
        }

        window.location.assign(this.doneUrl);
    },
}));
