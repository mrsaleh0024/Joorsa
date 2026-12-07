// Auto-registry for Alpine components (CSP build).
//
// Every `resources/js/components/*.js` file must default-export a
// registrar function:
//
//     export default (Alpine) => Alpine.data('myComponent', () => ({ ... }));
//
// All files are imported eagerly so components are available before
// Alpine starts.
export default function registerComponents(Alpine) {
    const modules = import.meta.glob('./*.js', { eager: true });

    for (const load of Object.values(modules)) {
        load.default(Alpine);
    }
}
