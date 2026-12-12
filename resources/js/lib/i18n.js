// Client-side dictionary (S02). All user-facing JS text comes from the
// <script type="application/json" id="i18n"> block rendered by
// <x-head.i18n> — a subset of lang/fa. No string is hard-coded in JS.

let dictionary = null;

function load() {
    if (dictionary !== null) {
        return;
    }

    const element = document.getElementById('i18n');

    dictionary = {};

    if (element !== null) {
        try {
            dictionary = JSON.parse(element.textContent) || {};
        } catch {
            dictionary = {};
        }
    }
}

/**
 * Translate a dotted key with optional :param replacements.
 * Unknown keys return the key itself (visible in local, harmless in
 * production and easy to grep for).
 */
export function t(key, params = {}) {
    load();

    let value = key.split('.').reduce(
        (node, part) => (node !== null && typeof node === 'object' ? node[part] : undefined),
        dictionary,
    );

    if (Array.isArray(value)) {
        return value;
    }

    if (typeof value !== 'string') {
        return key;
    }

    for (const [name, replacement] of Object.entries(params)) {
        value = value.replaceAll(`:${name}`, String(replacement));
    }

    return value;
}
