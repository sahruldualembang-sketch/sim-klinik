import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                canvas: '#e9ecf4',
                shell: '#f7f8fc',
                surface: '#ffffff',
                ink: '#14172b',
                muted: '#8b90a7',
                faint: '#a7abbe',
                line: '#eceef5',
                primary: {
                    50: '#eef0ff',
                    100: '#e0e3ff',
                    200: '#c7cbff',
                    300: '#a5a9ff',
                    400: '#8580fa',
                    500: '#6a5cf0',
                    600: '#4f46e5',
                    700: '#4338ca',
                    800: '#3730a3',
                    900: '#312e81',
                },
                navy: '#161a2e',
                success: '#22c55e',
                danger: '#ef4444',
                warning: '#f59e0b',
                info: '#3b82f6',
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
            borderRadius: {
                card: '22px',
                shell: '30px',
            },
            boxShadow: {
                card: '0 1px 2px rgba(20, 23, 43, 0.04)',
                float: '0 18px 50px -18px rgba(20, 23, 43, 0.28)',
                primary: '0 12px 24px -10px rgba(79, 70, 229, 0.55)',
            },
            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },
        },
    },
    plugins: [forms({ strategy: 'class' })],
};