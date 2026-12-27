import { allows, trackingConfig } from './consent.js';

let loaded = false;

function load(id) {
  if (loaded) return;
  loaded = true;

  window.dataLayer = window.dataLayer || [];
  window.gtag = function gtag() { window.dataLayer.push(arguments); };
  window.gtag('js', new Date());
  window.gtag('config', id, { send_page_view: false });

  const script = document.createElement('script');
  script.async = true;
  script.src = `https://www.googletagmanager.com/gtag/js?id=${id}`;
  document.head.appendChild(script);
}

export function sendGoogleEvent(name, params = {}) {
  const { gaMeasurementId } = trackingConfig() ?? {};
  if (!gaMeasurementId || !allows('analytics')) return;

  load(gaMeasurementId);
  window.gtag('event', name, params);
}
