module.exports = {
  content: [
    "./src/**/*.{php,html,js}",
    "./public/**/*.{php,html,js}",
    "./templates/**/*.{php,html,js}",
    "./*.php"
  ],
  darkMode: 'class', // Permite alternar modo oscuro con una clase CSS
  theme: {
    extend: {
      colors: {
        'acento': '#3b82f6', // Azul-500
      },
      fontFamily: {
        sans: ['Inter', 'sans-serif'],
      }
    },
  },
  plugins: [],
}
