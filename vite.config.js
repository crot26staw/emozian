import { defineConfig } from 'vite';
import pxToRem from 'postcss-pxtorem';
import { designRootSize } from './src/js/layout-units.js';
import initialContent from './wordpress/theme/emyuzian/inc/initial-content.json' with { type: 'json' };
import seo from './wordpress/theme/emyuzian/inc/seo-defaults.json' with { type: 'json' };

export default defineConfig({
  define: {
    'import.meta.env.VITE_BOOKING_URL': JSON.stringify(initialContent.booking.booking_url),
    'import.meta.env.VITE_MAX_URL': JSON.stringify(initialContent.contacts.max_url),
    'import.meta.env.VITE_TELEGRAM_URL': JSON.stringify(initialContent.contacts.telegram_url),
    'import.meta.env.VITE_WHATSAPP_URL': JSON.stringify(initialContent.contacts.whatsapp_url),
    'import.meta.env.VITE_SEO_TITLE': JSON.stringify(seo.title),
    'import.meta.env.VITE_SEO_DESCRIPTION': JSON.stringify(seo.description),
  },
  css: {
    postcss: {
      plugins: [pxToRem({ rootValue: designRootSize, propList: ['*'], unitPrecision: 6, mediaQuery: false })],
    },
  },
  server: {
    port: 3000,
    open: true,
  },
  build: {
    outDir: 'dist',
    assetsDir: 'assets',
  },
});
