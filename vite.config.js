import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { local } from 'laravel-vite-plugin/fonts';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],

            // Optimized brand images (scripts/build-brand.mjs output) are
            // emitted as hashed assets so Vite::asset() can resolve them.
            assets: ['resources/images/brand/*'],

            // Self-hosted Vazirmatn FD (Persian digits). The plugin emits
            // hashed @font-face rules; only weights 400 and 700 are
            // preloaded (docs/01-DESIGN-SYSTEM section 3). No font is
            // ever fetched from an external origin (N2).
            fonts: [
                local('Vazirmatn', {
                    src: 'resources/fonts/vazirmatn-fd-*.woff2',
                    preload: [{ weight: 400 }, { weight: 700 }],
                    fallbacks: ['system-ui', 'Segoe UI', 'Tahoma', 'sans-serif'],
                    optimizedFallbacks: false,
                }),
            ],

            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
