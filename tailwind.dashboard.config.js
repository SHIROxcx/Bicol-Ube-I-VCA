// The replica dashboard and sign-in page: the same settings the prototype gave the Tailwind CDN.
// No forms plugin, so inputs look exactly like the prototype's.
/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/dashboard.blade.php', './resources/views/auth/login.blade.php', './resources/js/dashboard.js'],
    theme: {
        extend: {
            fontFamily: { sans: ['Inter', 'sans-serif'] },
            colors: {
                ube: {
                    50: '#faf5ff',
                    100: '#f3e8ff',
                    200: '#e9d5ff',
                    500: '#8e44ad',
                    600: '#6c3483',
                    700: '#5b2c6f',
                    800: '#4a235a',
                    900: '#351742',
                },
            },
        },
    },
    plugins: [],
};
