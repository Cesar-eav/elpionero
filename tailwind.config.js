import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './resources/js/**/*.vue',
        './resources/css/**/*.css',
    ],

    theme: {
        extend: {
            // Colores de la revista impresa. `rojo` y `sol` no alcanzan contraste como texto sobre fondo claro:
            // ahí va `rojo-texto`. Sobre tinta (negro) sí se pueden usar los dos.
            colors: {
                tinta: '#111111',
                papel: '#faf7f2',
                pliego: '#f0eae0',
                filete: '#d9d1c4',
                gris: '#5c564e',
                rojo: { DEFAULT: '#fc5648', texto: '#c0301e' },
                sol: '#eba81d',
                verde: '#11733f',
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                gotica: ['"Germania One"', 'Georgia', 'serif'],
                lectura: ['"Newsreader Variable"', 'Georgia', '"Times New Roman"', 'serif'],
                rotulo: ['"Montserrat Variable"', ...defaultTheme.fontFamily.sans],
            },
            maxWidth: {
                sitio: '78rem',
                columna: '42.5rem',
            },
        },
    },

    plugins: [forms, typography],
};
