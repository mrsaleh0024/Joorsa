import Alpine from '@alpinejs/csp';
import registerComponents from './components';

// Register every Alpine component defined in resources/js/components,
// then boot Alpine. Logic lives in Alpine.data() registrations only
// (CSP build — no inline expressions in markup).
registerComponents(Alpine);

Alpine.start();
