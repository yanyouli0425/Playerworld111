module.exports = {
  content: ['./index.html', './src/**/*.{vue,js,ts,jsx,tsx}'],
  corePlugins: {
    preflight: false,
  },
  theme: {
    extend: {},
    screens:{
      sm: '640px',
      md: '768px',
      lg: '1024px',
      xl: '1280px',
      '2xl': '1540px',
      '3xl': '1700px', // 你要的超大屏断点
      '4xl': '2030px', // 你要的超大屏断点
      '5xl': '2430px', // 你要的超大屏断点
    }
  },
  plugins: [
    function ({ addUtilities }) {
      addUtilities({
        '.flex-center': {
          'display': 'flex',
          'align-items': 'center',
          'justify-content': 'center',
        },
        '.flex-col': {
          'display': 'flex',
          'flex-direction': 'column',
        },
        '.border': {
          'border-width': '1px',
          'border-style': 'solid',
        },
        '.border-t': {
          'border-top-width': '1px',
          'border-top-style': 'solid',
        },
        '.border-b': {
          'border-bottom-width': '1px',
          'border-bottom-style': 'solid',
        },
        '.h-stretch': {
          'height': 'stretch',
        },
      })
    }
  ],
}
