/** Medição própria, que alimenta as telas Início e Visitas do painel. */
import { allows, trackingConfig } from './consent.js';

const VISITOR_KEY = 'visitor_key';
const SESSION_KEY = 'session_key';

const randomKey = () => window.crypto?.randomUUID?.() ?? `${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;

function keyFrom(storage, name) {
  try {
    const key = window[storage].getItem(name) ?? randomKey();
    window[storage].setItem(name, key);
    return key;
  } catch {
    return randomKey();
  }
}

/** Ao recusar, some também o que foi criado quando a medição estava aceita. */
export function forgetVisitor() {
  try {
    window.localStorage.removeItem(VISITOR_KEY);
    window.sessionStorage.removeItem(SESSION_KEY);
  } catch { /* nada guardado */ }
}

function send(body) {
  const json = JSON.stringify({ ...body, occurred_at: new Date().toISOString() });
  const { collectUrl } = trackingConfig();

  if (navigator.sendBeacon?.(collectUrl, new Blob([json], { type: 'application/json' }))) return;

  fetch(collectUrl, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: json, keepalive: true }).catch(() => {});
}

export function sendInternalEvent(name, page, payload = {}) {
  if (!allows('analytics')) return;

  send({
    event_name: name,
    page_key: page.key,
    page_path: page.path.slice(0, 255),
    page_location: page.url.slice(0, 500),
    page_title: page.title,
    locale: 'pt',
    session_key: keyFrom('sessionStorage', SESSION_KEY),
    visitor_id: keyFrom('localStorage', VISITOR_KEY),
    referrer: document.referrer.slice(0, 500) || null,
    payload: { ...payload, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || null },
    consent_preferences: { analytics: true, marketing: allows('marketing') },
  });
}

/** Só a escolha, sem nada que identifique a pessoa. */
export const sendConsentChoice = (consent) => send({ event_name: 'consent_preferences_updated', consent_preferences: consent });
