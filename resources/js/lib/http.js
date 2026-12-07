// Fetch wrapper with the unified error contract (S02, MASTER section 9).
//
// Every request carries X-CSRF-TOKEN (from the meta tag), Accept: JSON
// and X-Requested-With. Failures raise a single HttpError type:
//
//   kind ∈ validation | auth | forbidden | not_found | conflict |
//         session | rate_limited | offline | timeout | server | unknown
//
// A 419 triggers exactly one CSRF refresh (GET /csrf-token) and retry.
// Online/offline transitions fire a `joorsa:network` event on window.
//
// upload() (S04) posts FormData through XHR so upload progress can be
// observed (fetch has no progress events); it carries the same CSRF
// headers and maps failures to the same HttpError contract.

import { t } from './i18n.js';

export class HttpError extends Error {
    constructor(kind, { status = 0, code = null, message = null, fields = {}, meta = {}, errorId = null, retryAfter = null } = {}) {
        super(message ?? kind);

        this.name = 'HttpError';
        this.kind = kind;
        this.status = status;
        this.code = code;
        this.fields = fields;
        this.meta = meta;
        this.errorId = errorId;
        this.retryAfter = retryAfter;
    }
}

const DEFAULT_TIMEOUT = 15_000;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function refreshCsrfToken() {
    return fetch('/csrf-token', {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
        .then((response) => (response.ok ? response.json() : null))
        .then((body) => {
            const token = body?.token;

            if (typeof token !== 'string' || token === '') {
                return;
            }

            document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
        })
        .catch(() => {});
}

function kindForStatus(status, body) {
    const error = body?.error ?? {};

    if (status === 422) return 'validation';
    if (status === 401) return 'auth';
    if (status === 403) return 'forbidden';
    if (status === 404) return 'not_found';
    if (status === 409) return 'conflict';
    if (status === 419) return 'session';
    if (status === 429) return 'rate_limited';
    if (status >= 500) return 'server';

    return 'unknown';
}

function messageFor(kind, error, fallback) {
    // Prefer the server's own message; otherwise map the kind to the
    // stable error codes in lang/fa/errors.php.
    const codeByKind = {
        session: 'SESSION_EXPIRED',
        rate_limited: 'RATE_LIMITED',
        offline: 'NETWORK_OFFLINE',
        timeout: 'NETWORK_TIMEOUT',
        server: 'SERVER_ERROR',
        conflict: 'CONFLICT',
    };

    const code = codeByKind[kind] ?? null;

    if (code === null) {
        return error.message || fallback;
    }

    const params = {};

    if (kind === 'rate_limited' && error.retry_after) {
        params.seconds = error.retry_after;
    }

    if (kind === 'server' && error.error_id) {
        params.error_id = error.error_id;
    }

    return t(`errors.${code}`, params);
}

function toHttpError(status, body, retryAfterHeader = null) {
    const error = body?.error ?? {};
    const kind = kindForStatus(status, body);

    // The header wins for rate limits so the message counts down from
    // the value the server actually enforces.
    const retryAfter = typeof error.retry_after === 'number'
        ? error.retry_after
        : (retryAfterHeader ?? null);

    return new HttpError(kind, {
        status,
        code: typeof error.code === 'string' ? error.code : null,
        message: messageFor(kind, { ...error, retry_after: retryAfter }, 'خطا'),
        fields: error.fields && typeof error.fields === 'object' ? error.fields : {},
        // meta rides along for callers that need context (e.g. the
        // customer uid behind CUSTOMER_PHONE_EXISTS, S05 4.5).
        meta: error.meta && typeof error.meta === 'object' ? error.meta : {},
        errorId: typeof error.error_id === 'string' ? error.error_id : null,
        retryAfter,
    });
}

async function parseResponse(response) {
    const type = response.headers.get('content-type') ?? '';

    if (type.includes('application/json')) {
        try {
            return await response.json();
        } catch {
            return null;
        }
    }

    return null;
}

async function send(method, url, options, allowRetry = true) {
    if (typeof navigator !== 'undefined' && navigator.onLine === false) {
        throw new HttpError('offline', { message: messageFor('offline', {}, '') });
    }

    const controller = new AbortController();

    const timer = setTimeout(() => controller.abort(new DOMException('timeout', 'TimeoutError')), options.timeout ?? DEFAULT_TIMEOUT);

    if (options.signal) {
        options.signal.addEventListener('abort', () => controller.abort(options.signal.reason), { once: true });
    }

    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
    };

    let body;

    if (options.json !== undefined) {
        headers['Content-Type'] = 'application/json';
        body = JSON.stringify(options.json);
    } else if (options.form !== undefined) {
        body = options.form instanceof FormData ? options.form : new FormData(options.form);
    }

    try {
        const response = await fetch(url, {
            method,
            headers,
            body,
            credentials: 'same-origin',
            signal: controller.signal,
        });

        if (response.status === 419 && allowRetry) {
            await refreshCsrfToken();
            return send(method, url, options, false);
        }

        const parsed = await parseResponse(response);

        if (!response.ok) {
            const header = Number(response.headers.get('retry-after'));
            const retryAfterHeader = Number.isFinite(header) ? header : null;

            throw toHttpError(response.status, parsed, retryAfterHeader);
        }

        return parsed;
    } catch (error) {
        if (error instanceof HttpError) {
            throw error;
        }

        if (error instanceof DOMException && error.name === 'TimeoutError') {
            throw new HttpError('timeout', { message: messageFor('timeout', {}, '') });
        }

        // fetch throws TypeError on network-level failures.
        throw new HttpError('offline', { message: messageFor('offline', {}, '') });
    } finally {
        clearTimeout(timer);
    }
}

function dispatchNetwork(status) {
    window.dispatchEvent(new CustomEvent('joorsa:network', { detail: { status } }));
}

if (typeof window !== 'undefined') {
    window.addEventListener('online', () => dispatchNetwork('online'));
    window.addEventListener('offline', () => dispatchNetwork('offline'));
}

/**
 * POST FormData with upload progress (S04 section 4.4). Options:
 * { onProgress(percent 0-100), signal, timeout }. Same headers and
 * error mapping as send().
 */
function upload(url, options = {}) {
    return new Promise((resolve, reject) => {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            reject(new HttpError('offline', { message: messageFor('offline', {}, '') }));

            return;
        }

        const request = new XMLHttpRequest();
        const form = options.form instanceof FormData ? options.form : new FormData(options.form);

        request.open('POST', url);
        request.timeout = options.timeout ?? 60_000;
        request.responseType = 'json';

        for (const [header, value] of Object.entries({
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrfToken(),
        })) {
            request.setRequestHeader(header, value);
        }

        request.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable && typeof options.onProgress === 'function') {
                options.onProgress(Math.round((event.loaded / event.total) * 100));
            }
        });

        request.addEventListener('timeout', () => {
            reject(new HttpError('timeout', { message: messageFor('timeout', {}, '') }));
        });

        request.addEventListener('error', () => {
            reject(new HttpError('offline', { message: messageFor('offline', {}, '') }));
        });

        request.addEventListener('abort', () => {
            reject(new DOMException('aborted', 'AbortError'));
        });

        request.addEventListener('load', () => {
            const body = request.response ?? null;

            if (request.status >= 200 && request.status < 300) {
                resolve(body);

                return;
            }

            const header = Number(request.getResponseHeader('retry-after'));
            const retryAfterHeader = Number.isFinite(header) ? header : null;

            reject(toHttpError(request.status, body, retryAfterHeader));
        });

        if (options.signal !== undefined) {
            options.signal.addEventListener('abort', () => request.abort(), { once: true });
        }

        request.send(form);
    });
}

export const http = {
    upload: (url, options = {}) => upload(url, options),
    get: (url, options = {}) => send('GET', url, options),
    post: (url, options = {}) => send('POST', url, options),
    put: (url, options = {}) => send('PUT', url, options),
    delete: (url, options = {}) => send('DELETE', url, options),
};
