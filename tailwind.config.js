/** Token warna dan bentuk antarmuka Lost & Found Kampus */
module.exports = {
  content: ['./resources/views/**/*.blade.php', './app/Support/*.php'],
  safelist: [{ pattern: /^(tone|dot)-(green|sand|clay|ink|gray)$/ }],
  theme: {
    extend: {
      fontFamily: { sans: ['Figtree', 'system-ui', 'sans-serif'] },
      colors: {
        ink: '#0F172A',
        mist: '#F1F3F5',
        line: '#E5E7EB',
        soft: '#5B6472',
        faint: '#9AA2B1',
        green: { DEFAULT: '#3A5A40', deep: '#24402D', tint: '#E4ECE5' },
        sand: { DEFAULT: '#D4A373', tint: '#F8EDE1', deep: '#7A4E22' },
        clay: { DEFAULT: '#B5533C', tint: '#F8E7E2', deep: '#8F3D29' },
        blush: '#D6B5B1',
      },
      borderRadius: { '4xl': '2rem' },
      boxShadow: { float: '0 12px 32px -8px rgb(15 23 42 / .18)', card: '0 1px 2px rgb(15 23 42 / .04), 0 8px 24px -12px rgb(15 23 42 / .10)' },
    },
  },
};
