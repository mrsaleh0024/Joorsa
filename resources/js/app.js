import Alpine from '@alpinejs/csp';
import { installInvokerFallback, installLightDismissFallback } from './lib/invokers.js';
import registerComponents from './components';

// Platform fallbacks (command/commandfor, closedby) must be in place
// before any interaction can happen (S03).
installInvokerFallback();
installLightDismissFallback();

// Register every Alpine component defined in resources/js/components,
// then boot Alpine. Logic lives in Alpine.data() registrations only
// (CSP build — no inline expressions in markup).
registerComponents(Alpine);

Alpine.start();
