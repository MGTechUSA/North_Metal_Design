import { defineConfig } from 'vite';

// Builds the front-end into the WordPress theme (no Node.js needed on the server).
export default defineConfig({
  base: './',
  publicDir: false,
  build: {
    outDir: 'theme/northmetal/assets/dist',
    emptyOutDir: true,
    manifest: true,
    target: 'es2020',
    cssCodeSplit: true,
    assetsInlineLimit: 0,
    rollupOptions: {
      input: { main: 'src/main.js' },
      output: {
        entryFileNames: 'js/[name]-[hash].js',
        chunkFileNames: 'js/[name]-[hash].js',
        assetFileNames: (info) => (/\.woff2?$/.test(info.names?.[0] || info.name || '') ? 'fonts/[name]-[hash][extname]' : 'assets/[name]-[hash][extname]'),
      },
    },
  },
  css: { preprocessorOptions: { scss: { api: 'modern-compiler' } } },
});
