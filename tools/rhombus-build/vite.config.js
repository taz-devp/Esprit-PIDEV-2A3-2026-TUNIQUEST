import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

// Output goes straight into the PHP project: assets/rhombus/admin.css + admin.js (+ Inter font files).
// IIFE format = plain <script src> (no type="module"), compatible with the CSP "default-src 'self'".
export default defineConfig({
  base: './',
  plugins: [tailwindcss()],
  build: {
    outDir: '../../assets/rhombus',
    emptyOutDir: false,
    cssCodeSplit: false,
    rollupOptions: {
      input: 'src/admin.js',
      output: {
        format: 'iife',
        entryFileNames: 'admin.js',
        assetFileNames: (info) => (info.names?.[0]?.endsWith('.css') ? 'admin.css' : '[name][extname]'),
      },
    },
  },
});
