/**
 * Medição do site: painel próprio, Google Analytics e Facebook, sempre conforme a escolha de cookies.
 * O tema não chama nada daqui além do WhatsappLink e do CookieConsent.
 */
import { readConsent, saveConsent, trackingEnabled } from './consent.js';
import { sendGoogleEvent } from './google.js';
import { forgetVisitor, sendConsentChoice, sendInternalEvent } from './internal.js';
import { clearMetaCookies, sendMetaEvent } from './meta.js';

const PAGE_KEYS = { 'Site/Home': 'home', 'Site/Catalog': 'catalog', 'Site/Product': 'product_detail', 'Site/ProductNotFound': 'not_found', 'Site/NotFound': 'not_found', 'Site/About': 'about', 'Site/Services': 'services', 'Site/Videos': 'videos', 'Site/VideoPlayer': 'video' };

let current = null;

/** Página do Inertia no formato que a medição usa. */
export function describePage({ component, props = {}, url }) {
  const { href, pathname, search, hash } = new URL(url, window.location.origin);

  return {
    key: PAGE_KEYS[component] ?? component.replace(/\W+/g, '_').toLowerCase(),
    title: props.meta_title ?? props.site?.meta_title ?? document.title,
    path: pathname + search + hash,
    url: href,
    product: props.product ?? null,
  };
}

function trackPage(page) {
  sendGoogleEvent('page_view', { page_location: page.url, page_path: page.path, page_title: page.title });
  sendInternalEvent('site_page_view', page);
  sendInternalEvent(`page_${page.key}`, page);
  sendMetaEvent('PageView', { page_key: page.key, locale: 'pt' });

  if (page.product) {
    sendMetaEvent('ViewContent', {
      content_ids: [page.product.slug],
      content_type: 'product',
      content_name: page.title,
      content_category: page.product.category?.title,
    });
  }
}

/** Liga a contagem de páginas. O Inertia avisa também na primeira abertura. */
export function startTracking(router) {
  if (!trackingEnabled()) return;

  router.on('navigate', ({ detail }) => {
    const page = describePage(detail.page);
    if (page.url === current?.url) return;

    current = page;
    trackPage(page);
  });
}

export function updateConsent(choice) {
  const before = readConsent();
  const consent = saveConsent(choice);

  sendConsentChoice(consent);
  if (!consent.analytics) forgetVisitor();
  if (!consent.marketing) clearMetaCookies();
  if (current && ((consent.analytics && !before?.analytics) || (consent.marketing && !before?.marketing))) trackPage(current);
}

/** Clique no WhatsApp, o contato que o site conta. */
export function trackLead(params = {}) {
  sendGoogleEvent('generate_lead', params);
  sendMetaEvent('Lead', params);
  if (current) sendInternalEvent('generate_lead', current, params);
}
