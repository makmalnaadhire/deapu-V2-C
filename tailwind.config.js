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
            fontFamily: {
                sans: ['Geist', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                canvas: 'var(--color-canvas)',
                paper: 'var(--color-paper)',
                'surface-alt': 'var(--color-surface-alt)',
                ink: 'var(--color-ink)',
                'ink-soft': 'var(--color-ink-soft)',
                'mid-gray': 'var(--color-mid-gray)',
                hairline: 'var(--color-hairline)',
                control: 'var(--color-control-border)',
                pass: {
                    DEFAULT: 'var(--color-pass)',
                    bg: 'var(--color-pass-bg)',
                },
                warning: {
                    DEFAULT: 'var(--color-warning)',
                    bg: 'var(--color-warning-bg)',
                },
                fail: {
                    DEFAULT: 'var(--color-fail)',
                    bg: 'var(--color-fail-bg)',
                },
            },
            borderRadius: {
                card: '10px',
                control: '6px',
            },
        },
    },

    plugins: [forms],
};