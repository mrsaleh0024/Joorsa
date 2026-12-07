// On-demand component registry (S04 section 4.1).
//
// Files are loaded BY NAME instead of eagerly:
//
//   - every `resources/js/components/*.js` file default-exports a
//     registrar: (Alpine) => { ... } (usually Alpine.data(...))
//   - name rule: file `ui-select.js` ⇒ Alpine name `uiSelect`
//     (kebab→camel)
//   - before Alpine.start() the page's [x-data] and [data-load]
//     attributes are scanned; for every name whose file exists the
//     chunk is imported (Promise.all) and its registrar runs
//   - [data-load] covers elements that have no x-data of their own
//     but whose module self-binds (toast host, confirm host, tooltip
//     host)
//   - joorsa.mount(el) repeats the same scan for a subtree and then
//     calls Alpine.initTree(el) (content injected later, e.g. a sheet
//     filled by fetch)
//   - a failed chunk load (offline) never breaks the page: no toast,
//     the control simply stays inert and behaves like plain HTML;
//     a `joorsa:network` event is dispatched instead

export default function createLoader(Alpine) {
    const modules = import.meta.glob('./*.js');

    const pending = new Map(); // file → Promise<module>
    const installed = new Set(); // modules already handed to Alpine

    function fileFor(name) {
        return `./${name.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`).replace(/^-/, '')}.js`;
    }

    function importModule(file) {
        if (!pending.has(file)) {
            const load = modules[file];

            if (load === undefined) {
                // Unknown name: not our file (could be an Alpine
                // expression); nothing to do.
                pending.set(file, Promise.resolve(null));

                return pending.get(file);
            }

            pending.set(file, load().catch((error) => {
                // Network failure while fetching the chunk: signal,
                // drop the cached rejection so a later mount can retry.
                pending.delete(file);
                window.dispatchEvent(new CustomEvent('joorsa:network', { detail: { status: 'chunk-failed' } }));
                window.console?.warn('[joorsa] component chunk failed to load:', file, error);

                return null;
            }));
        }

        return pending.get(file);
    }

    function namesIn(root) {
        const names = new Set();

        const collect = (element) => {
            for (const attribute of ['x-data', 'data-load']) {
                const value = element.getAttribute(attribute);

                if (value === null || value === '') {
                    continue;
                }

                const match = value.trim().match(/^[a-zA-Z_$][\w$]*/);

                if (match !== null) {
                    names.add(match[0]);
                }
            }
        };

        if (root instanceof Element) {
            collect(root);
        }

        for (const element of root.querySelectorAll('[x-data], [data-load]')) {
            collect(element);
        }

        return names;
    }

    async function install(names) {
        const files = [...names].map(fileFor);

        await Promise.all(files.map((file) => importModule(file)));

        for (const file of files) {
            // The module may be null (missing or failed); registrar
            // modules register every name they own.
            const module = pending.has(file) ? await pending.get(file) : null;

            if (module !== null && module !== undefined && typeof module.default === 'function' && !installed.has(module)) {
                installed.add(module);
                module.default(Alpine);
            }
        }
    }

    return {
        /** Scan a subtree, load + register every referenced component. */
        scan(root) {
            return install(namesIn(root));
        },

        /**
         * Mount injected content: load its components and initialize
         * the Alpine tree for the subtree.
         */
        async mount(element) {
            await this.scan(element);
            Alpine.initTree(element);
        },
    };
}
