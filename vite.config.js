import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css'],
      refresh: true,
      // Self-hosted at build time (no font CDN at runtime). ESN visual identity: Lato for text, Oswald for
      // headings (the manual's approved replacement for Kelson Sans, whose licence for redistribution is unclear).
      fonts: [
        bunny('Lato', {
          weights: [400, 700, 900],
          styles: ['normal', 'italic'],
          subsets: ['latin', 'latin-ext'],
        }),
        bunny('Oswald', {
          weights: [500, 600, 700],
          subsets: ['latin', 'latin-ext'],
        }),
      ],
    }),
    tailwindcss(),
  ],
  server: {
    watch: {
      ignored: ['**/storage/framework/views/**'],
    },
  },
});
