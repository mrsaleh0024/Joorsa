import Alpine from '@alpinejs/csp';
import { installInvokerFallback, installLightDismissFallback } from './lib/invokers.js';
import { installViewportHelper } from './lib/viewport.js';
import createLoader from './components/index.js';

// Platform fallbacks (command/commandfor, closedby) must be in place
// before any interaction can happen (S03).
installInvokerFallback();
installLightDismissFallback();

// Keyboard inset (--kb-inset / .kb-open) for the app shell (S04).
installViewportHelper();

// Components load by name (S04 section 4.1): only the chunks a page
// actually references are fetched, then Alpine boots. CSP build — no
// inline expressions anywhere.
const loader = createLoader(Alpine);

window.joorsa = window.joorsa ?? {};
window.joorsa.mount = (element) => loader.mount(element);

const boot = async () => {
    await loader.scan(document.documentElement);

    Alpine.start();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
