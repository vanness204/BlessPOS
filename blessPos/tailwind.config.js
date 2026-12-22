import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

const blessTeal = {
    50: '#effcf6',
    100: '#d8f6e8',
    200: '#b4ebd2',
    300: '#85dbb7',
    400: '#4cc49c',
    500: '#24ab89',
    600: '#0d9488',
    700: '#0f766e',
    800: '#115e59',
    900: '#134e4a',
    950: '#042f2e',
};

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            colors: {
                indigo: blessTeal,
                purple: blessTeal,
                violet: blessTeal,
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
