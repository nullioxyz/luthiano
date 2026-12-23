import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
  content: ['./resources/views/**/*.blade.php', './resources/js/**/*.jsx', './resources/themes/**/*.jsx'],
  plugins: [forms],
};
