import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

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
                brand: {
                    50: '#edf5f6',
                    100: '#d9e9eb',
                    200: '#b7d4d8',
                    300: '#8ab6bd',
                    400: '#5a929c',
                    500: '#2f6f7a',
                    600: '#1f5b66',
                    700: '#124b56',
                    800: '#0e3e47',
                    900: '#0b3239',
                    950: '#08262c',
                },
                ink: {
                    50: '#f6f8f8',
                    100: '#ecefef',
                    200: '#d9e3e1',
                    300: '#b8c7c6',
                    400: '#8ea3a5',
                    500: '#5f7075',
                    600: '#46585d',
                    700: '#2f3f43',
                    800: '#223236',
                    900: '#172326',
                },
                surface: '#ffffff',
                canvas: '#f6f8f7',
                success: '#2f7d66',
                warning: '#b7791f',
                danger: '#b45454',
                info: '#4c7d8a',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                card: '0 1px 2px 0 rgba(23, 35, 38, 0.04)',
            },
            borderRadius: {
                xl: '0.875rem',
            },
        },
    },

    plugins: [forms],
};
