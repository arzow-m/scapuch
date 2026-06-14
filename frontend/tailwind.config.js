/** @type {import('tailwindcss').Config} */
export default {
    content: [
      "./index.html",
      "./src/**/*.{js,ts,jsx,tsx}",
    ],
    theme: {
      extend: {
        fontFamily: {
          serif: ['Playfair Display', 'Georgia', 'serif'],
          sans: ['Inter', 'system-ui', 'sans-serif'],
        },
        colors: {
          navy: {
            900: '#0d1b2a',
            800: '#1b2d40',
            700: '#243b55',
            600: '#2e4d6e',
          },
          gold: {
            400: '#d4a843',
            500: '#c49a2a',
            600: '#b08a1a',
          }
        },
      },
    },
    plugins: [],
  }
  