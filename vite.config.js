import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            // app.*: panel y /escribir; sitio.*: páginas públicas
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/escribir.js', 'resources/css/sitio.css', 'resources/js/sitio.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
});
