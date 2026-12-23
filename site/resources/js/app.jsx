import { createRoot } from 'react-dom/client';
import { createInertiaApp, router } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { startTracking } from '@/tracking';
import { brand } from '@theme/theme';

// Depois de um deploy, uma aba antiga pode pedir um arquivo que não existe mais; recarregar resolve.
window.addEventListener('vite:preloadError', () => window.location.reload());

// As páginas do painel ficam em resources/js/Pages; as públicas (Site/*), no tema.
const adminPages = import.meta.glob('./Pages/**/*.jsx');
const themePages = import.meta.glob('@theme/Pages/**/*.jsx');
const page = (pages, name) => {
  const path = Object.keys(pages).find((file) => file.endsWith(`/Pages/${name}.jsx`));
  return resolvePageComponent(path ?? name, pages);
};

startTracking(router);

createInertiaApp({
  title: (title) => (!title || title.includes(brand.name) ? title || brand.name : `${title} | ${brand.name}`),
  resolve: (name) => page(name.startsWith('Site/') ? themePages : adminPages, name),
  setup: ({ el, App, props }) => createRoot(el).render(<App {...props} />),
  progress: { color: '#c8783c', delay: 2500, showSpinner: true },
});
