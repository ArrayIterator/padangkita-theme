import tailwindcss from '@tailwindcss/vite';
import { defineConfig } from 'vite';

export default defineConfig({
  plugins: [tailwindcss()],
  server: {
    host: 'localhost',
    port: 5173,
    strictPort: true,
    cors: {
      origin: [
        /^https?:\/\/(?:localhost|127\.0\.0\.1)(?::\d+)?$/,
        /^https?:\/\/(?:[a-z0-9-]+\.)*[a-z0-9-]+\.(?:test|local)(?::\d+)?$/,
        /^https?:\/\/(www\.)?padangkita\.com$/
      ],
    },
    hmr: {
      host: 'localhost',
    },
  },
  build: {
    outDir: 'dist',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: {
        main: 'src/ts/main.ts',
        admin: 'src/ts/admin.ts',
        'customizer-preview': 'src/ts/customizer-preview.ts',
        app: 'src/css/app.css',
      },
    },
  },
});
