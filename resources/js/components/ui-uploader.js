// ui-uploader (S04 section 4.4) — single-image client-side pipeline.
//
//   1. type check by MAGIC BYTES (JPEG FFD8FF, PNG 89504E47, WebP
//      RIFF….WEBP) — never file.type alone  => UPLOAD_TYPE
//   2. raw input cap 20MB (memory guard)    => UPLOAD_TOO_LARGE
//   3. decode with createImageBitmap(file,
//      { imageOrientation: 'from-image' }) so EXIF rotation applies;
//      Image+canvas fallback; failure      => uploader.decode_failed
//   4. downscale to ≤ max-side (default 1600px) on the longest side,
//      transparent PNG flattens onto white, re-encoded as JPEG at
//      `quality` (default 0.82)
//   5. while the result exceeds max-kb: retry at 0.7, 0.6, then
//      1280px                                => UPLOAD_TOO_LARGE
//
// The final blob lands in the very same <input type=file> through
// DataTransfer, so both a plain submit and ui-form ajax carry it.
// Upload progress arrives as joorsa:upload-progress on the form
// (ui-form uses http.upload for forms with files) and renders as
// «در حال ارسال… ٪۴۰». Errors are inline (type/size/decode/network
// each with their own message + matching retry); a network failure
// keeps the image for a straight resubmit. Client checks are a
// convenience — the server re-validates everything (S05/S08).

import { t } from '../lib/i18n.js';
import { toPersianDigits } from '../lib/persian.js';

const RAW_MAX_BYTES = 20 * 1024 * 1024;

const STATE = {
    idle: 'idle',
    processing: 'processing',
    ready: 'ready',
    uploading: 'uploading',
    error: 'error',
};

function formatSize(bytes) {
    const kb = bytes / 1024;

    const text = kb >= 1024
        ? `${(kb / 1024).toFixed(1)} مگابایت`
        : `${Math.round(kb)} کیلوبایت`;

    return toPersianDigits(text);
}

/** Detect the real type from the leading bytes. */
async function sniffType(file) {
    const head = new Uint8Array(await file.slice(0, 16).arrayBuffer());

    const isJpeg = head[0] === 0xFF && head[1] === 0xD8 && head[2] === 0xFF;
    const isPng = head[0] === 0x89 && head[1] === 0x50 && head[2] === 0x4E && head[3] === 0x47;
    const isWebp = head[0] === 0x52 && head[1] === 0x49 && head[2] === 0x46 && head[3] === 0x46
        && head[8] === 0x57 && head[9] === 0x45 && head[10] === 0x42 && head[11] === 0x50;

    if (isJpeg) {
        return 'image/jpeg';
    }

    if (isPng) {
        return 'image/png';
    }

    if (isWebp) {
        return 'image/webp';
    }

    return null;
}

async function decode(file) {
    if (typeof createImageBitmap === 'function') {
        try {
            return await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch {
            // fall through to the <img> path
        }
    }

    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();

        image.addEventListener('load', () => {
            URL.revokeObjectURL(url);
            resolve(image);
        });

        image.addEventListener('error', () => {
            URL.revokeObjectURL(url);
            reject(new Error('decode failed'));
        });

        image.src = url;
    });
}

function toBlob(canvas, quality) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob === null) {
                reject(new Error('encode failed'));
            } else {
                resolve(blob);
            }
        }, 'image/jpeg', quality);
    });
}

export default (Alpine) => Alpine.data('uiUploader', () => ({
    state: STATE.idle,
    errorKind: null,
    percent: 0,
    fileName: '',
    fileMeta: '',
    previewUrl: '',
    elements: {},

    init() {
        const root = this.$el;

        this.elements = {
            root,
            input: root.querySelector('[data-uploader-input]'),
            cta: root.querySelector('[data-uploader-cta]'),
            replace: root.querySelector('[data-uploader-replace]'),
            remove: root.querySelector('[data-uploader-remove]'),
            processing: root.querySelector('[data-uploader-processing]'),
            preview: root.querySelector('[data-uploader-preview]'),
            image: root.querySelector('[data-uploader-image]'),
            name: root.querySelector('[data-uploader-name]'),
            meta: root.querySelector('[data-uploader-meta]'),
            error: root.querySelector('[data-uploader-error]'),
            errorText: root.querySelector('[data-uploader-error-text]'),
            retry: root.querySelector('[data-uploader-retry]'),
            progress: root.querySelector('[data-uploader-progress]'),
        };

        if (this.elements.input === null) {
            return;
        }

        this.maxKb = Number(root.dataset.maxKb) || 6144;
        this.maxSide = Number(root.dataset.maxSide) || 1600;
        this.quality = Number(root.dataset.quality) || 0.82;

        this.elements.cta?.addEventListener('click', () => this.pick());
        this.elements.replace?.addEventListener('click', () => this.pick());
        this.elements.remove?.addEventListener('click', () => this.reset());
        this.elements.retry?.addEventListener('click', () => this.retry());

        this.elements.input.addEventListener('change', () => this.onFileChosen());

        const form = root.closest('form');

        form?.addEventListener('joorsa:upload-progress', (event) => {
            this.percent = event.detail?.percent ?? 0;

            if (this.state === STATE.ready) {
                this.state = STATE.uploading;
            }

            this.render();
        });

        form?.addEventListener('joorsa:form:success', () => this.reset());
    },

    pick() {
        this.elements.input.click();
    },

    reset() {
        if (this.previewUrl !== '') {
            URL.revokeObjectURL(this.previewUrl);
        }

        this.previewUrl = '';
        this.fileName = '';
        this.fileMeta = '';
        this.percent = 0;
        this.errorKind = null;
        this.state = STATE.idle;

        this.elements.input.value = '';
        this.render();
    },

    fail(kind, message) {
        this.errorKind = kind;
        this.errorText = message;
        this.state = STATE.error;
        this.render();
    },

    retry() {
        if (this.errorKind === 'network') {
            // Resend the whole form; the prepared image is still in
            // the file input.
            const form = this.elements.root.closest('form');

            this.state = STATE.ready;
            this.render();

            form?.requestSubmit();

            return;
        }

        // decode/type/size: pick another picture
        this.pick();
    },

    // -----------------------------------------------------------------
    // Pipeline
    // -----------------------------------------------------------------

    async onFileChosen() {
        const file = this.elements.input.files?.[0];

        if (file === undefined) {
            return;
        }

        this.state = STATE.processing;
        this.errorKind = null;
        this.render();

        try {
            const type = await sniffType(file);

            if (type === null) {
                this.fail('type', t('errors.UPLOAD_TYPE'));

                return;
            }

            if (file.size > RAW_MAX_BYTES) {
                this.fail('size', t('errors.UPLOAD_TOO_LARGE', { max: formatSize(this.maxKb * 1024) }));

                return;
            }

            const bitmap = await decode(file);
            const blob = await this.encode(bitmap);
            const finalName = `${this.elements.input.name || 'photo'}.jpg`;

            this.commit(blob, finalName);
        } catch (error) {
            if (error?.message === 'too-large') {
                this.fail('size', t('errors.UPLOAD_TOO_LARGE', { max: formatSize(this.maxKb * 1024) }));
            } else {
                this.fail('decode', t('ui.uploader.decode_failed'));
            }
        }
    },

    async encode(bitmap) {
        const attempts = [
            { side: this.maxSide, quality: this.quality },
            { side: this.maxSide, quality: 0.7 },
            { side: this.maxSide, quality: 0.6 },
            { side: 1280, quality: 0.6 },
        ];

        let lastBlob = null;

        for (const attempt of attempts) {
            const scale = Math.min(1, attempt.side / Math.max(bitmap.width, bitmap.height));
            const width = Math.max(1, Math.round(bitmap.width * scale));
            const height = Math.max(1, Math.round(bitmap.height * scale));

            const canvas = document.createElement('canvas');

            canvas.width = width;
            canvas.height = height;

            const context = canvas.getContext('2d');

            // Transparent PNGs flatten onto white (JPEG has no alpha).
            context.fillStyle = '#FFFFFF';
            context.fillRect(0, 0, width, height);
            context.drawImage(bitmap, 0, 0, width, height);

            // eslint-disable-next-line no-await-in-loop
            const blob = await toBlob(canvas, attempt.quality);

            lastBlob = blob;

            if (blob.size <= this.maxKb * 1024) {
                return blob;
            }
        }

        if (lastBlob !== null && lastBlob.size > this.maxKb * 1024) {
            throw new Error('too-large');
        }

        return lastBlob;
    },

    commit(blob, name) {
        if (this.previewUrl !== '') {
            URL.revokeObjectURL(this.previewUrl);
        }

        const transfer = new DataTransfer();

        transfer.items.add(new File([blob], name, { type: 'image/jpeg' }));
        this.elements.input.files = transfer.files;

        this.fileName = name;
        this.fileMeta = t('ui.uploader.final_size', { size: formatSize(blob.size) });
        this.previewUrl = URL.createObjectURL(blob);
        this.percent = 0;
        this.state = STATE.ready;
        this.render();
    },

    // -----------------------------------------------------------------
    // Rendering
    // -----------------------------------------------------------------

    render() {
        const { elements } = this;

        elements.processing.hidden = this.state !== STATE.processing;
        elements.preview.hidden = this.state !== STATE.ready && this.state !== STATE.uploading;
        elements.error.hidden = this.state !== STATE.error;
        elements.progress.hidden = this.state !== STATE.uploading;

        if (this.state === STATE.ready || this.state === STATE.uploading) {
            elements.image.src = this.previewUrl;
            elements.image.alt = this.fileName;
            elements.name.textContent = this.fileName.length > 24 ? `${this.fileName.slice(0, 20)}…` : this.fileName;
            elements.meta.textContent = this.fileMeta;
        }

        if (this.state === STATE.uploading) {
            elements.progress.textContent = t('ui.uploader.uploading', {
                percent: toPersianDigits(this.percent),
            });
        }

        if (this.state === STATE.error) {
            elements.errorText.textContent = this.errorText ?? '';
        }
    },
}));
