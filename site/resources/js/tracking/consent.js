/** Escolha de cookies. Guardada só neste navegador. */
const KEY = 'cookie_consent_v1';
const OPEN_EVENT = 'cookie-preferences:open';

// Vale quando o navegador bloqueia o localStorage.
let memory = null;

/** O Blade só define window.trackingConfig nas páginas públicas com a medição ligada. */
export const trackingConfig = () => globalThis.window?.trackingConfig ?? null;
export const trackingEnabled = () => trackingConfig() !== null;

export function readConsent() {
  try {
    return JSON.parse(window.localStorage.getItem(KEY)) ?? memory;
  } catch {
    return memory;
  }
}

export function saveConsent({ analytics, marketing }) {
  memory = { analytics: Boolean(analytics), marketing: Boolean(marketing) };
  try {
    window.localStorage.setItem(KEY, JSON.stringify(memory));
  } catch { /* fica em memória */ }

  return memory;
}

export const allows = (kind) => trackingEnabled() && Boolean(readConsent()?.[kind]);

export const openCookiePreferences = () => window.dispatchEvent(new Event(OPEN_EVENT));

export function onOpenCookiePreferences(callback) {
  window.addEventListener(OPEN_EVENT, callback);
  return () => window.removeEventListener(OPEN_EVENT, callback);
}
