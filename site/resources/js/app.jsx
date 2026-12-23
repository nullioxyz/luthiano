import './bootstrap';
import '../css/app.css';

import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

import React from 'react';

// Depois de um novo deploy, o servidor passa a servir os chunks JS com hashes
// novos; uma aba que já estava aberta antes do deploy ainda referencia os
// hashes antigos. Se o navegador tentar importar um desses chunks antigos
// (ex.: ao navegar para uma página que ainda não tinha sido carregada) e ele
// não existir mais, o Vite dispara "vite:preloadError" em vez de travar a
// promise silenciosamente. Recarregamos a página para pegar o HTML/manifest
// atual e a navegação segue normalmente.
// https://vitejs.dev/guide/build.html#load-error-handling
window.addEventListener('vite:preloadError', () => {
  window.location.reload();
});

let root = null;

function InertiaAppWrapper({ App, props }) {
  return (
    <>
      <App {...props} />
    </>
  );
}

createInertiaApp({
  title: (title) => {
    const base = import.meta.env.VITE_APP_NAME || 'Luthiano';
    if (!title) return base;
    return title.includes(base) ? title : `${title} | ${base}`;
  },
  resolve: (name) => resolvePageComponent(`./Pages/${name}.jsx`, import.meta.glob('./Pages/**/*.jsx')),
  setup({ el, App, props }) {
    if (!root) {
      root = createRoot(el);
    }

    root.render(<InertiaAppWrapper App={App} props={props} />);
  },
  progress: {
    color: '#511e24',
    delay: 2500,
    showSpinner: true
  },
});
