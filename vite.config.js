import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // sitio.*: todas las páginas; panel.js: además, /panel y /escribir
            input: ['resources/css/sitio.css', 'resources/js/sitio.js', 'resources/js/panel.js'],
            refresh: true,
        }),
    ],
});
