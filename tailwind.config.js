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
                ivory: '#f8f8f0',
                // Brand green. Text on cream/white: 700+ (AA). White text on 700+ (AA).
                forest: {
                    50: '#eef4ef',
                    100: '#d9e7dc',
                    200: '#b3cfb9',
                    300: '#84b08f',
                    500: '#2f7a4c',
                    600: '#226540',
                    700: '#1a5535',
                    800: '#15432b',
                    900: '#10321f',
                    950: '#0a2014',
                },
                // Warm cream backgrounds and hairlines.
                cream: {
                    50: '#fbf9f4',
                    100: '#f6f3ec',
                    200: '#ede7da',
                    300: '#ddd4c2',
                },
                // Accent from the terracotta leaf print on the labels. Text use: 600+ only.
                clay: {
                    50: '#fbefe6',
                    100: '#f5dcc8',
                    400: '#d98552',
                    500: '#c46a35',
                    600: '#a34b22',
                    700: '#86391a',
                },
                ink: {
                    DEFAULT: '#1f2a24',
                    muted: '#4f5b54',
                },
            },
            fontFamily: {
                playfair: ['"Playfair Display"', ...defaultTheme.fontFamily.serif],
                poppins: ['Poppins', ...defaultTheme.fontFamily.sans],
            },
            fontSize: {
                eyebrow: ['0.75rem', { lineHeight: '1rem', letterSpacing: '0.18em', fontWeight: '600' }],
                display: ['clamp(2.375rem, 4.5vw + 1rem, 4.25rem)', { lineHeight: '1.05', letterSpacing: '-0.015em' }],
                h1: ['clamp(2rem, 2.5vw + 1.25rem, 3rem)', { lineHeight: '1.1', letterSpacing: '-0.01em' }],
                h2: ['clamp(1.625rem, 1.5vw + 1.125rem, 2.25rem)', { lineHeight: '1.15' }],
                h3: ['1.25rem', { lineHeight: '1.35' }],
            },
            spacing: {
                section: 'clamp(3.5rem, 6vw, 6rem)',
                tap: '2.75rem',
            },
            maxWidth: {
                page: '78rem',
            },
            borderRadius: {
                card: '0.75rem',
            },
            boxShadow: {
                lift: '0 1px 2px rgb(16 50 31 / 0.06), 0 8px 24px -12px rgb(16 50 31 / 0.18)',
            },
            transitionTimingFunction: {
                calm: 'cubic-bezier(0.22, 1, 0.36, 1)',
            },
        },
    },
    plugins: [forms],
};
