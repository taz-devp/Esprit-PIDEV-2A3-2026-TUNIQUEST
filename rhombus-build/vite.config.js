import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import { resolve } from 'node:path';

const root = import.meta.dirname;

// Sortie : public/assets/back/admin.css + admin.js (noms fixes, faciles à lier depuis PHP)
export default defineConfig({
  base: './',
  plugins: [tailwindcss()],
  build: {
    outDir: resolve(root, '../public/assets/back'),
    emptyOutDir: false, // on garde public/assets/back/images
    cssCodeSplit: false,
    rollupOptions: {
      input: resolve(root, 'src/js/admin.js'),
      output: {
        format: 'iife',
        entryFileNames: 'admin.js',
        assetFileNames: 'admin[extname]',
      },
    },
  },
});
