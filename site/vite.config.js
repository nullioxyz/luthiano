import path from 'node:path';
import { defineConfig, loadEnv } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig(({ mode }) => {
  // O mesmo SITE_THEME que o Laravel lê em config/site.php.
  const theme = `resources/themes/${loadEnv(mode, process.cwd(), 'SITE_').SITE_THEME || 'luthiano'}`;

  return {
    plugins: [
      laravel({
        input: ['resources/css/app.css', `${theme}/theme.css`, 'resources/js/app.jsx'],
        refresh: true,
      }),
      react(),
    ],
    resolve: { alias: { '@theme': path.resolve(theme) } },
    build: {
      chunkSizeWarningLimit: 1500,
      rollupOptions: {
        output: {
          manualChunks(id) {
            if (!id.includes('node_modules')) return undefined;
            // Baixada só na hora de reduzir um vídeo (helpers/compressVideo.js).
            if (id.includes('/mediabunny/')) return 'video';
            // Só o painel usa estes; separados, o site público não os baixa.
            if (/@hello-pangea|sweetalert2|@headlessui|@heroicons|redux/.test(id)) return 'vendor-painel';

            return 'vendor';
          },
        },
      },
    },
  };
});
