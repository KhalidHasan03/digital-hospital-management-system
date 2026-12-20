import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                brand: {
                    50: '#f0fdfa',
                    100: '#ccfbf1',
                    200: '#99f6e4',
                    300: '#5eead4',
                    400: '#2dd4bf',
                    500: '#14b8a6',
                    600: '#0d9488',
                    700: '#0f766e',
                    800: '#115e59',
                    900: '#134e4a',
                    950: '#042f2e',
                },
                ink: {
                    50: '#f8fafc',
                    100: '#f1f5f9',
                    200: '#e2e8f0',
                    300: '#cbd5e1',
                    400: '#94a3b8',
                    500: '#64748b',
                    600: '#475569',
                    700: '#334155',
                    800: '#1e293b',
                    900: '#0f172a',
                },
                surface: {
                    DEFAULT: '#ffffff',
                    muted: '#f8fafc',
                },
                canvas: {
                    DEFAULT: '#f3f5f7',
                    subtle: '#f8fafc',
                },
                success: {
                    DEFAULT: '#15803d',
                    soft: '#ecfdf5',
                    ring: '#bbf7d0',
                },
                warning: {
                    DEFAULT: '#b45309',
                    soft: '#fffbeb',
                    ring: '#fde68a',
                },
                danger: {
                    DEFAULT: '#be123c',
                    soft: '#fff1f2',
                    ring: '#fecdd3',
                },
                info: {
                    DEFAULT: '#0369a1',
                    soft: '#f0f9ff',
                    ring: '#bae6fd',
                },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                card: '0 1px 2px 0 rgba(15, 23, 42, 0.04), 0 1px 3px 0 rgba(15, 23, 42, 0.02)',
                overlay: '0 10px 30px -12px rgba(15, 23, 42, 0.18)',
            },
            borderRadius: {
                xl: '0.75rem',
            },
            zIndex: {
                topbar: '30',
                sidebar: '40',
                overlay: '45',
                modal: '50',
                popover: '60',
            },
        },
    },

    plugins: [forms],
};
