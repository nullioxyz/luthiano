import assert from 'node:assert/strict';
import test, { beforeEach } from 'node:test';

const storage = () => {
  const data = new Map();
  return {
    getItem: (key) => data.get(key) ?? null,
    setItem: (key, value) => data.set(key, value),
    removeItem: (key) => data.delete(key),
    keys: () => [...data.keys()],
  };
};

let sent = [];
let navigate;
const router = { on: (_event, callback) => { navigate = (page) => callback({ detail: { page } }); } };
const home = { component: 'Site/Home', url: '/', props: { meta_title: 'Início' } };
const product = {
  component: 'Site/Product',
  url: '/acervo/fender-telecaster',
  props: { meta_title: 'Fender Telecaster', product: { slug: 'fender-telecaster', category: { title: 'Guitarras' } } },
};

globalThis.document = { cookie: '', referrer: '', title: '', querySelector: () => null };
Object.defineProperty(globalThis, 'navigator', { value: { sendBeacon: () => false } });
globalThis.fetch = (url, { body }) => { sent.push([url, JSON.parse(body)]); return Promise.resolve(); };
globalThis.window = {
  location: { origin: 'https://site.test', href: 'https://site.test/', hostname: 'site.test', protocol: 'https:' },
  localStorage: storage(),
  sessionStorage: storage(),
  crypto: globalThis.crypto,
  trackingConfig: { collectUrl: '/collect', gaMeasurementId: null, metaPixelId: null, metaEventsUrl: '/meta' },
};

const { startTracking, trackLead, updateConsent } = await import('../../resources/js/tracking/index.js');
const names = () => sent.map(([, body]) => body.event_name);

startTracking(router);
beforeEach(() => { sent = []; });

test('nothing is sent or created before the visitor chooses', () => {
  navigate(home);
  trackLead();

  assert.deepEqual(sent, []);
  assert.deepEqual(window.localStorage.keys(), []);
  assert.deepEqual(window.sessionStorage.keys(), []);
});

test('accepting counts the open page, and each page only once', () => {
  updateConsent({ analytics: true, marketing: true });
  assert.deepEqual(names(), ['consent_preferences_updated', 'site_page_view', 'page_home', 'PageView']);

  sent = [];
  navigate(product);
  navigate(product);
  assert.deepEqual(names(), ['site_page_view', 'page_product_detail', 'PageView', 'ViewContent']);
  assert.deepEqual(sent.at(-1)[1].custom_data, {
    content_ids: ['fender-telecaster'],
    content_type: 'product',
    content_name: 'Fender Telecaster',
    content_category: 'Guitarras',
  });
});

test('the WhatsApp click is a lead for the panel and for Facebook', () => {
  trackLead({ content_name: 'Fender Telecaster' });

  assert.deepEqual(names(), ['Lead', 'generate_lead']);
  assert.match(sent[0][1].event_id, /^[0-9a-f-]{36}$/);
});

test('refusing sends only the choice and forgets the visitor', () => {
  updateConsent({ analytics: false, marketing: false });

  assert.deepEqual(names(), ['consent_preferences_updated']);
  assert.deepEqual(Object.keys(sent[0][1]).sort(), ['consent_preferences', 'event_name', 'occurred_at']);
  assert.deepEqual(window.localStorage.keys(), ['cookie_consent_v1']);
  assert.deepEqual(window.sessionStorage.keys(), []);

  sent = [];
  navigate(home);
  trackLead();
  assert.deepEqual(sent, []);
});
