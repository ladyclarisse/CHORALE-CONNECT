/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./**/*.php",
    "!./node_modules/**",
  ],
  safelist: [
    { pattern: /./ },
  ],
  theme: {
    extend: {
      boxShadow: {
        soft: '0 10px 30px rgba(15, 23, 42, 0.08)',
        glow: '0 18px 50px rgba(15, 23, 42, 0.12)',
      },
      keyframes: {
        'cc-fade-in-up': {
          '0%': { opacity: '0', transform: 'translateY(10px)' },
          '100%': { opacity: '1', transform: 'translateY(0)' },
        },
        'cc-pulse-soft': {
          '0%, 100%': { transform: 'scale(1)' },
          '50%': { transform: 'scale(1.02)' },
        },
      },
      animation: {
        'cc-fade-in-up': 'cc-fade-in-up .35s ease-out both',
        'cc-pulse-soft': 'cc-pulse-soft 3s ease-in-out infinite',
      },
      colors: {
        brand: {
          900: '#1E3A8A',
          800: '#1D4ED8',
          700: '#2563EB',
          600: '#3B82F6',
          500: '#60A5FA',
          400: '#93C5FD',
          300: '#BFDBFE',
          200: '#DBEAFE',
          100: '#EFF6FF',
          50: '#F8FAFC',
        },
        navy: {
          900: '#0F172A',
          800: '#111827',
          700: '#1E293B',
          600: '#334155',
          500: '#475569',
          400: '#64748B',
          300: '#94A3B8',
          200: '#CBD5E1',
          100: '#E2E8F0',
          50: '#F8FAFC',
        },
        copper: {
          900: '#78350F',
          800: '#92400E',
          700: '#B45309',
          600: '#F59E0B',
          500: '#FBBF24',
          400: '#FACC15',
          300: '#FDE68A',
          200: '#FEF3C7',
          100: '#FFFBEB',
          50: '#FFFBEB',
        },
        sand: {
          900: '#0F172A',
          800: '#111827',
          700: '#1E293B',
          600: '#334155',
          500: '#E5E7EB',
          400: '#EEF2F7',
          300: '#F3F4F6',
          200: '#F8FAFC',
          100: '#F8FAFC',
          50: '#FFFFFF',
        },
      },
      fontFamily: {
        display: ['Inter', 'system-ui', 'sans-serif'],
        sans: ['Inter', 'system-ui', 'sans-serif'],
      },
    }
  },
  plugins: [],
}
