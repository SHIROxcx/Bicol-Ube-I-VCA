import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/overview.js', 'resources/js/map.js', 'resources/css/dashboard.css', 'resources/js/dashboard.js'],
            refresh: true,
        }),
    ],
    build: {
        // Fonts and images stay separate files, so the CSP needs no data: fonts.
        assetsInlineLimit: 0,
    },
    experimental: {
        // Relative url() paths in CSS, so fonts also load when the app lives in a WAMP subfolder.
        renderBuiltUrl: (filename, { hostType }) => (hostType === 'css' ? { relative: true } : undefined),
    },
});
