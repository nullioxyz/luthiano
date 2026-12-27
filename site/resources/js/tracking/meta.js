/** Facebook: cada evento vai pelo Pixel e pelo servidor com o mesmo id, para ser contado uma vez só. */
import { allows, trackingConfig } from './consent.js';

let loaded = false;

function eventId() {
  if (window.crypto?.randomUUID) return window.crypto.randomUUID();

  // crypto.randomUUID só existe em HTTPS; o servidor exige um UUID.
  return 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, () => Math.floor(Math.random() * 16).toString(16));
}

function cookie(name) {
  const found = document.cookie.split('; ').find((part) => part.startsWith(`${name}=`));
  return found ? decodeURIComponent(found.slice(name.length + 1)) : null;
}

function loadPixel(id) {
  if (loaded) return;
  loaded = true;

  if (!window.fbq) {
    const fbq = function fbq() {
      if (fbq.callMethod) fbq.callMethod.apply(fbq, arguments);
      else fbq.queue.push(arguments);
    };
    Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [] });
    window.fbq = fbq;
    window._fbq = window._fbq || fbq;
  }
  window.fbq('init', id);

  const script = document.createElement('script');
  script.async = true;
  script.src = 'https://connect.facebook.net/en_US/fbevents.js';
  document.head.appendChild(script);
}

/** Guarda o clique no anúncio (fbclid), que liga o contato à campanha. */
function keepClickId() {
  const fbclid = new URL(window.location.href).searchParams.get('fbclid');
  if (!fbclid || cookie('_fbc')) return;

  const secure = window.location.protocol === 'https:' ? '; Secure' : '';
  document.cookie = `_fbc=${encodeURIComponent(`fb.1.${Date.now()}.${fbclid}`)}; Max-Age=7776000; path=/; SameSite=Lax${secure}`;
}

export function clearMetaCookies() {
  ['_fbp', '_fbc'].forEach((name) => {
    document.cookie = `${name}=; Max-Age=0; path=/; SameSite=Lax`;
    document.cookie = `${name}=; Max-Age=0; path=/; domain=${window.location.hostname}; SameSite=Lax`;
  });
}

export function sendMetaEvent(name, data = {}) {
  if (!allows('marketing')) return;

  const { metaPixelId, metaEventsUrl } = trackingConfig();
  const id = eventId();
  keepClickId();

  if (metaPixelId) {
    loadPixel(metaPixelId);
    window.fbq('track', name, data, { eventID: id });
  }

  if (metaEventsUrl) {
    fetch(metaEventsUrl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
      },
      body: JSON.stringify({
        event_name: name,
        event_id: id,
        event_source_url: window.location.href,
        marketing_consent: true,
        fbp: cookie('_fbp'),
        fbc: cookie('_fbc'),
        custom_data: data,
      }),
      keepalive: true,
    }).catch(() => {});
  }
}
