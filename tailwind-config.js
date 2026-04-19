tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        primary: '#d4a853',
        'primary-container': '#f4d794',
        secondary: '#00e3fd',
        surface: '#050507',
        'surface-container-low': '#0f1217',
        'surface-container-high': '#14171f',
        'surface-container-highest': '#1b1f29',
        outline: '#4b4f5f',
        'outline-variant': '#2f3344',
        on_surface: '#f4f4f5',
        'text-main': '#f4f4f5',
        'text-muted': '#9ca3af',
        'text-secondary': '#00e3fd',
        'bg-glow': '#d4a853',
        gold: '#d4a853',
        'gold-light': '#f4d794',
        'gold-dark': '#b8923f',
      },
      borderRadius: {
        DEFAULT: '16px',
        lg: '24px',
        xl: '32px',
        full: '9999px',
      },
      boxShadow: {
        glow: '0 0 30px rgba(212, 168, 83, 0.25)',
        gold: '0 0 40px rgba(212, 168, 83, 0.25)',
      },
      fontFamily: {
        headline: ['Cairo', 'sans-serif'],
        body: ['Tajawal', 'sans-serif'],
      },
    },
  },
};
