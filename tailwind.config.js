/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.{js,ts,jsx,tsx}",
    "./src/**/*.{js,ts,jsx,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        honk: {
          blue: '#008fff',
          sky: '#00a0ff',
          yellow: '#ffe400',
          white: '#ffffff',
          carbon: '#111111',
          black: '#000000',
          slate: '#363636',
          green: '#3fcc6b',
        },
      },
      fontFamily: {
        sans: ['Plus Jakarta Sans', 'Inter', 'system-ui', 'sans-serif'],
        display: ['Plus Jakarta Sans', 'system-ui', 'sans-serif'],
      },
      borderRadius: {
        'button': '6px',
        'panel': '10px',
      },
      boxShadow: {
        'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.06)',
        'elevated': '0 10px 30px -5px rgba(0, 0, 0, 0.08)',
      },
    },
  },
  plugins: [],
}
