import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            // sitio.*: todas las páginas nuevas; panel.js: además, /panel y /escribir. app.*: panel Vue
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/sitio.css', 'resources/js/sitio.js', 'resources/js/panel.js'],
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
