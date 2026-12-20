/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./*.php",
    "./include/**/*.php"
  ],
  theme: {
    extend: {
      fontFamily: {
        sans: ['Inter', 'sans-serif'],
        serif: ['Playfair Display', 'serif'],
        mono: ['DM Mono', 'monospace'],
      },
      colors: {
        navy: {
          50: '#eef0f7',
          100: '#d5d9ec',
          800: '#1e2336',
          900: '#0B1F3A',
          950: '#071526',
        },
        crimson: {
          50: '#fff0f1',
          200: '#fecdd3',
          400: '#f2616d',
          500: '#e12b38',
          600: '#C8102E',
          700: '#a31a23',
        },
        brand: {
          50: '#eff6ff',
          100: '#dbeafe',
          500: '#3b82f6',
          600: '#2563eb',
          900: '#1e3a8a',
          blue: '#0B1F3A',
        },
      },
      maxWidth: {
        '8xl': '1400px',
      },
      boxShadow: {
        card: '0 2px 12px rgba(11, 31, 58, 0.06)',
        'card-hover': '0 10px 28px rgba(11, 31, 58, 0.12)',
      },
    },
  },
  plugins: [],
};
