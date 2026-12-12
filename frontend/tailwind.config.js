/** @type {import('tailwindcss').Config} */
// Loaded from src/index.css via `@config` (Tailwind v4).
export default {
  content: ['./index.html', './src/**/*.{js,jsx}'],
  theme: {
    extend: {
      colors: {
        risk: {
          low: '#16a34a', // hijau
          medium: '#f59e0b', // kuning/oranye
          high: '#dc2626', // merah
        },
      },
    },
  },
}
