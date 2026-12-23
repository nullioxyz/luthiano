<!DOCTYPE html>
<html lang="pt-BR">

@php
    $siteName = config('app.name');
    $isAdminPath = request()->is('gestao') || request()->is('gestao/*');

    $metaTitle = data_get($page, 'props.meta_title')
        ?? data_get($page, 'props.site.meta_title')
        ?? $siteName;

    $metaDescription = strip_tags(
        data_get($page, 'props.meta_description')
            ?? data_get($page, 'props.site.meta_description')
            ?? $siteName
    );

    $titleWithBrand = $metaTitle === $siteName ? $siteName : $metaTitle . ' | ' . $siteName;
    $canonicalUrl = url()->current();

    // Item da media-library ou foto fixa, que já traz os endereços prontos.
    $metaImage = data_get($page, 'props.meta_image');
    $metaImageUrl = match (true) {
        ! $metaImage => null,
        isset($metaImage['sources']) => url($metaImage['sources'][800]),
        default => route('file.index', ['uuid' => $metaImage['uuid'], 'size' => 'md', 'format' => 'jpg']),
    };

    $robotsContent = $isAdminPath ? 'noindex,nofollow' : 'index,follow';

    $analyticsEnabledForRuntime = app()->environment('production') || filter_var(env('ANALYTICS_ENABLE_LOCAL', false), FILTER_VALIDATE_BOOL);
    $analyticsCollectUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('analytics.collect', now()->addHours(12), [], absolute: false);
    $metaEventsUrl = route('meta.events', absolute: false);
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ $titleWithBrand }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robotsContent }}">

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $titleWithBrand }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    @if($metaImageUrl)
        <meta property="og:image" content="{{ $metaImageUrl }}">
    @endif
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="website">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $titleWithBrand }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    @if($metaImageUrl)
        <meta name="twitter:image" content="{{ $metaImageUrl }}">
    @endif

    <link rel="canonical" href="{{ $canonicalUrl }}">
    @php
        $gaMeasurementId = filter_var(config('services.google_analytics.enabled'), FILTER_VALIDATE_BOOL)
            ? config('services.google_analytics.measurement_id')
            : null;
        $facebookPixelId = config('services.facebook.pixel_id');
        $facebookPixelEnabled = filter_var(config('services.facebook.pixel_enabled'), FILTER_VALIDATE_BOOL);
        $metaCapiEnabled = filter_var(config('services.facebook.capi_enabled'), FILTER_VALIDATE_BOOL);
    @endphp
    @if($analyticsEnabledForRuntime && !$isAdminPath)
        <link rel="dns-prefetch" href="//www.googletagmanager.com">
        <link rel="dns-prefetch" href="//connect.facebook.net">
        <script>
            const internalAnalyticsEndpoint = @js($analyticsCollectUrl);
            const gaMeasurementId = @js($gaMeasurementId);
            const facebookPixelId = @js($facebookPixelId);
            const facebookPixelEnabled = @js($facebookPixelEnabled);
            const metaCapiEnabled = @js($metaCapiEnabled);
            const metaEventsEndpoint = @js($metaEventsUrl);
            const consentStorageKey = 'luthiano_cookie_consent_v1';
            const visitorStorageKey = 'luthiano_visitor_key';
            const sessionStorageKey = 'luthiano_session_key';

            let hasGaLoaded = false;
            let hasMetaLoaded = false;

            function readConsent() {
                try {
                    const raw = window.localStorage.getItem(consentStorageKey);
                    if (!raw) return null;
                    const parsed = JSON.parse(raw);
                    if (typeof parsed !== 'object' || parsed === null) return null;
                    return {
                        necessary: true,
                        analytics: Boolean(parsed.analytics),
                        marketing: Boolean(parsed.marketing),
                        updated_at: parsed.updated_at || null,
                    };
                } catch (_) {
                    return null;
                }
            }

            function saveConsent(preferences) {
                const payload = {
                    necessary: true,
                    analytics: Boolean(preferences.analytics),
                    marketing: Boolean(preferences.marketing),
                    updated_at: new Date().toISOString(),
                };

                try {
                    window.localStorage.setItem(consentStorageKey, JSON.stringify(payload));
                } catch (_) {}

                return payload;
            }

            function sanitizeEventName(name) {
                return String(name || '')
                    .toLowerCase()
                    .replace(/[^a-z0-9_]/g, '_')
                    .replace(/_+/g, '_')
                    .replace(/^_+|_+$/g, '')
                    .slice(0, 40);
            }

            function buildPageContext(url) {
                const parsed = new URL(url, window.location.origin);
                const segments = parsed.pathname.split('/').filter(Boolean);

                let pageKey = 'home';
                if (segments[0] === 'acervo') {
                    pageKey = segments[1] ? 'product_detail' : 'catalog';
                } else if (segments.length > 0) {
                    pageKey = segments
                        .slice(0, 2)
                        .join('_')
                        .replace(/[^a-zA-Z0-9]/g, '_')
                        .toLowerCase();
                }

                return {
                    page_key: pageKey || 'unknown',
                    locale: 'pt',
                    page_path: parsed.pathname + parsed.search + parsed.hash,
                    page_location: parsed.href,
                    page_title: document.title,
                };
            }

            function getOrCreateVisitorKey() {
                try {
                    const existing = window.localStorage.getItem(visitorStorageKey);
                    if (existing) return existing;
                    const random = window.crypto?.randomUUID
                        ? window.crypto.randomUUID()
                        : `${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;
                    window.localStorage.setItem(visitorStorageKey, random);
                    return random;
                } catch (_) {
                    return `${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;
                }
            }

            function getOrCreateSessionKey() {
                try {
                    const existing = window.sessionStorage.getItem(sessionStorageKey);
                    if (existing) return existing;
                    const random = window.crypto?.randomUUID
                        ? window.crypto.randomUUID()
                        : `${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;
                    window.sessionStorage.setItem(sessionStorageKey, random);
                    return random;
                } catch (_) {
                    return `${Date.now()}_${Math.random().toString(36).slice(2, 12)}`;
                }
            }

            const visitorKey = getOrCreateVisitorKey();
            const sessionKey = getOrCreateSessionKey();
            let consentState = readConsent();

            function sendInternalAnalytics(eventName, context = {}, payload = {}) {
                if (!internalAnalyticsEndpoint) return;

                const body = {
                    event_name: sanitizeEventName(eventName),
                    page_key: context.page_key ?? null,
                    page_path: context.page_path ?? window.location.pathname,
                    page_location: context.page_location ?? window.location.href,
                    page_title: context.page_title ?? document.title,
                    locale: context.locale ?? null,
                    session_key: sessionKey,
                    visitor_id: visitorKey,
                    source: 'site',
                    referrer: document.referrer || null,
                    payload: {
                        ...payload,
                        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || null,
                    },
                    consent_preferences: {
                        necessary: true,
                        analytics: Boolean(consentState?.analytics),
                        marketing: Boolean(consentState?.marketing),
                    },
                    occurred_at: new Date().toISOString(),
                };

                if (!body.event_name) return;

                const encodedBody = JSON.stringify(body);
                const blob = new Blob([encodedBody], { type: 'application/json' });

                if (navigator.sendBeacon) {
                    navigator.sendBeacon(internalAnalyticsEndpoint, blob);
                    return;
                }

                fetch(internalAnalyticsEndpoint, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: encodedBody,
                    keepalive: true,
                }).catch(() => {});
            }

            function canTrackAnalytics() {
                return Boolean(consentState?.analytics);
            }

            function canTrackMarketing() {
                return Boolean(consentState?.marketing);
            }

            function canTrackMetaPixel() {
                return canTrackMarketing() && facebookPixelEnabled && Boolean(facebookPixelId);
            }

            function canTrackMetaCapi() {
                return canTrackMarketing() && metaCapiEnabled && Boolean(metaEventsEndpoint);
            }

            function createMetaEventId() {
                if (window.crypto?.randomUUID) {
                    return window.crypto.randomUUID();
                }

                const bytes = new Uint8Array(16);
                if (window.crypto?.getRandomValues) {
                    window.crypto.getRandomValues(bytes);
                } else {
                    for (let index = 0; index < bytes.length; index += 1) {
                        bytes[index] = Math.floor(Math.random() * 256);
                    }
                }
                bytes[6] = (bytes[6] & 0x0f) | 0x40;
                bytes[8] = (bytes[8] & 0x3f) | 0x80;
                const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

                return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
            }

            function readCookie(name) {
                const prefix = `${name}=`;
                const cookie = document.cookie
                    .split(';')
                    .map((part) => part.trim())
                    .find((part) => part.startsWith(prefix));

                return cookie ? decodeURIComponent(cookie.slice(prefix.length)) : null;
            }

            function clearMetaCookies() {
                ['_fbp', '_fbc'].forEach((name) => {
                    document.cookie = `${name}=; Max-Age=0; path=/; SameSite=Lax`;
                    document.cookie = `${name}=; Max-Age=0; path=/; domain=${window.location.hostname}; SameSite=Lax`;
                });
            }

            function ensureMetaClickCookie() {
                if (!canTrackMarketing() || readCookie('_fbc')) return;

                const fbclid = new URL(window.location.href).searchParams.get('fbclid');
                if (!fbclid) return;

                const fbc = `fb.1.${Date.now()}.${fbclid}`;
                const secure = window.location.protocol === 'https:' ? '; Secure' : '';
                document.cookie = `_fbc=${encodeURIComponent(fbc)}; Max-Age=7776000; path=/; SameSite=Lax${secure}`;
            }

            function sendMetaServerEvent(eventName, eventId, customData = {}) {
                if (!canTrackMetaCapi()) return;

                const encodedBody = JSON.stringify({
                    event_name: eventName,
                    event_id: eventId,
                    event_source_url: window.location.href,
                    marketing_consent: true,
                    fbp: readCookie('_fbp'),
                    fbc: readCookie('_fbc'),
                    custom_data: customData,
                });

                fetch(metaEventsEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: encodedBody,
                    keepalive: true,
                }).catch(() => {});
            }

            function trackMetaEvent(eventName, customData = {}, options = {}) {
                if (!canTrackMarketing()) return null;

                const eventId = options.eventId || createMetaEventId();
                const standard = options.standard !== false;
                const sendServer = options.sendServer !== false;

                if (canTrackMetaPixel()) {
                    ensureMetaLoaded();
                    fbq(standard ? 'track' : 'trackCustom', eventName, customData, { eventID: eventId });
                }

                if (sendServer) {
                    sendMetaServerEvent(eventName, eventId, customData);
                }

                return eventId;
            }

            window.createMetaEventId = createMetaEventId;
            window.getMetaTrackingContext = function () {
                return {
                    event_source_url: window.location.href,
                    marketing_consent: canTrackMarketing(),
                    fbp: readCookie('_fbp'),
                    fbc: readCookie('_fbc'),
                };
            };

            function ensureGaLoaded() {
                if (hasGaLoaded || !gaMeasurementId) return;

                window.dataLayer = window.dataLayer || [];
                window.gtag = window.gtag || function gtag() {
                    window.dataLayer.push(arguments);
                };

                gtag('js', new Date());
                gtag('config', gaMeasurementId, { send_page_view: false });

                const script = document.createElement('script');
                script.async = true;
                script.src = `https://www.googletagmanager.com/gtag/js?id=${gaMeasurementId}`;
                document.head.appendChild(script);
                hasGaLoaded = true;
            }

            function ensureMetaLoaded() {
                if (hasMetaLoaded || !canTrackMetaPixel()) return;

                !function(f){
                    if (f.fbq) return;
                    const n = f.fbq = function() {
                        n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments);
                    };
                    if (!f._fbq) f._fbq = n;
                    n.push = n;
                    n.loaded = true;
                    n.version = '2.0';
                    n.queue = [];
                }(window);

                fbq('init', facebookPixelId);

                const script = document.createElement('script');
                script.async = true;
                script.src = 'https://connect.facebook.net/en_US/fbevents.js';
                document.head.appendChild(script);
                hasMetaLoaded = true;
            }

            function applyConsent() {
                if (canTrackAnalytics()) {
                    ensureGaLoaded();
                }

                if (canTrackMetaPixel()) {
                    ensureMetaLoaded();
                }

                if (canTrackMarketing()) {
                    ensureMetaClickCookie();
                }

                if (!canTrackMarketing()) {
                    clearMetaCookies();
                }
            }

            function trackGaPageView(context) {
                if (!canTrackAnalytics()) return;
                if (typeof window.gtag !== 'function') return;
                gtag('event', 'page_view', {
                    page_location: context.page_location,
                    page_path: context.page_path,
                    page_title: context.page_title,
                });
            }

            function trackMetaPageView(context) {
                trackMetaEvent('PageView', {
                    page_key: context.page_key,
                    locale: context.locale,
                });
            }

            window.trackAnalyticsEvent = function (eventName, params) {
                const safeEventName = sanitizeEventName(eventName);
                if (!safeEventName) return;

                const payload = params || {};
                const context = buildPageContext(window.location.href);

                if (canTrackAnalytics() && typeof window.gtag === 'function') {
                    gtag('event', safeEventName, payload);
                }

                if (canTrackAnalytics()) {
                    sendInternalAnalytics(safeEventName, context, payload);
                }
            };

            window.trackLeadConversion = function (params, eventId) {
                const payload = params || {};
                const context = buildPageContext(window.location.href);

                if (canTrackAnalytics() && typeof window.gtag === 'function') {
                    gtag('event', 'generate_lead', payload);
                }

                trackMetaEvent('Lead', payload, { eventId });

                if (canTrackAnalytics()) {
                    sendInternalAnalytics('generate_lead', context, payload);
                }
            };

            function trackPage(url) {
                const context = buildPageContext(url);

                trackGaPageView(context);
                trackMetaPageView(context);

                if (context.page_key === 'product_detail') {
                    trackMetaEvent('ViewContent', {
                        content_ids: [new URL(url, window.location.origin).pathname.split('/').pop()],
                        content_type: 'product',
                        content_name: context.page_title,
                        content_category: context.page_key,
                    });
                }
                if (canTrackAnalytics()) {
                    window.trackAnalyticsEvent('site_page_view', context);
                    window.trackAnalyticsEvent('page_' + context.page_key, context);
                }
            }

            function getCookieBannerElements() {
                return {
                    root: document.getElementById('cookie-consent-root'),
                    banner: document.getElementById('cookie-consent-banner'),
                    customizePanel: document.getElementById('cookie-consent-customize'),
                    openCustomizeBtn: document.getElementById('cookie-open-customize'),
                    acceptAllBtn: document.getElementById('cookie-accept-all'),
                    rejectOptionalBtn: document.getElementById('cookie-reject-optional'),
                    saveBtn: document.getElementById('cookie-save-preferences'),
                    manageBtn: document.getElementById('cookie-manage-preferences'),
                    analyticsCheckbox: document.getElementById('cookie-opt-analytics'),
                    marketingCheckbox: document.getElementById('cookie-opt-marketing'),
                };
            }

            function setConsentUI(consent) {
                const { analyticsCheckbox, marketingCheckbox } = getCookieBannerElements();
                if (!analyticsCheckbox || !marketingCheckbox) return;

                analyticsCheckbox.checked = Boolean(consent.analytics);
                marketingCheckbox.checked = Boolean(consent.marketing);
            }

            function hideConsentBanner() {
                const { root } = getCookieBannerElements();
                if (root) {
                    root.style.display = 'none';
                }
            }

            function applyAndPersistConsent(nextConsent) {
                consentState = saveConsent(nextConsent);
                applyConsent();
                hideConsentBanner();

                sendInternalAnalytics(
                    'consent_preferences_updated',
                    buildPageContext(window.location.href),
                    {
                        analytics: Boolean(consentState?.analytics),
                        marketing: Boolean(consentState?.marketing),
                    }
                );

                if (canTrackAnalytics() || canTrackMarketing()) {
                    trackPage(window.location.href);
                    lastTrackedUrl = window.location.href;
                }
            }

            function initCookieConsent() {
                const elements = getCookieBannerElements();
                if (!elements.root) return;

                elements.manageBtn?.addEventListener('click', function () {
                    setConsentUI(consentState || { analytics: false, marketing: false });
                    elements.root.style.display = 'block';
                    elements.customizePanel?.classList.add('is-visible');
                });

                elements.openCustomizeBtn?.addEventListener('click', function () {
                    const isVisible = elements.customizePanel?.classList.contains('is-visible');
                    if (elements.customizePanel) {
                        elements.customizePanel.classList.toggle('is-visible', !isVisible);
                    }
                });

                elements.acceptAllBtn?.addEventListener('click', function () {
                    applyAndPersistConsent({ analytics: true, marketing: true });
                });

                elements.rejectOptionalBtn?.addEventListener('click', function () {
                    applyAndPersistConsent({ analytics: false, marketing: false });
                });

                elements.saveBtn?.addEventListener('click', function () {
                    applyAndPersistConsent({
                        analytics: Boolean(elements.analyticsCheckbox?.checked),
                        marketing: Boolean(elements.marketingCheckbox?.checked),
                    });
                });

                if (consentState) {
                    setConsentUI(consentState);
                    applyConsent();
                    hideConsentBanner();
                    return;
                }

                elements.root.style.display = 'block';
                setConsentUI({ analytics: false, marketing: false });
            }

            let lastTrackedUrl = window.location.href;

            function bootAnalytics() {
                initCookieConsent();

                if (canTrackAnalytics() || canTrackMarketing()) {
                    trackPage(lastTrackedUrl);
                }

                document.addEventListener('inertia:navigate', function (event) {
                    const nextUrl = event?.detail?.page?.url
                        ? new URL(event.detail.page.url, window.location.origin).href
                        : window.location.href;

                    if (nextUrl === lastTrackedUrl) return;

                    lastTrackedUrl = nextUrl;
                    if (canTrackAnalytics() || canTrackMarketing()) {
                        trackPage(nextUrl);
                    }
                });
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bootAnalytics, { once: true });
            } else {
                bootAnalytics();
            }
        </script>
    @endif

    <!-- Scripts -->
    @routes
    @viteReactRefresh
    @vite(['resources/js/app.jsx'])

    <style>
        body.site { background: #0E0B09; }

        #cookie-consent-root {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 600;
            display: none;
            padding: 16px;
        }

        #cookie-consent-banner {
            max-width: 860px;
            margin: 0 auto;
            background: rgba(28, 23, 17, 0.98);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(236, 225, 210, 0.24);
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(0, 0, 0, 0.6);
            padding: 18px;
            font-family: 'Inter', system-ui, sans-serif;
            color: #ECE1D2;
        }

        .cookie-consent-title {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
            font-family: inherit;
            letter-spacing: 0.01em;
        }

        .cookie-consent-text {
            margin: 10px 0 0;
            font-size: 0.82rem;
            line-height: 1.6;
            color: #BFB4A6;
        }

        .cookie-consent-actions {
            margin-top: 14px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        #cookie-consent-banner .cookie-btn {
            border: 1px solid rgba(236, 225, 210, 0.24);
            background: transparent;
            color: #ECE1D2;
            min-height: 44px;
            border-radius: 999px;
            padding: 9px 13px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        #cookie-consent-banner .cookie-btn:hover {
            border-color: #C8783C;
            background: transparent;
        }

        #cookie-consent-banner .cookie-btn:focus-visible {
            outline: none;
            box-shadow: 0 0 0 3px rgba(224, 154, 92, 0.6);
        }

        #cookie-consent-banner .cookie-btn-primary {
            background: #C8783C;
            color: #140E08;
            border-color: #C8783C;
        }

        #cookie-consent-banner .cookie-btn-primary:hover {
            background: #E09A5C;
            border-color: #E09A5C;
        }

        #cookie-consent-customize {
            display: none;
            margin-top: 12px;
            border-top: 1px solid rgba(236, 225, 210, 0.12);
            padding-top: 12px;
        }

        #cookie-consent-customize.is-visible {
            display: block;
        }

        .cookie-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 10px;
            font-size: 0.8rem;
            color: #BFB4A6;
        }

        .cookie-option input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #C8783C;
        }

        @media (max-width: 640px) {
            #cookie-consent-root {
                padding: 10px;
            }

            #cookie-consent-banner {
                padding: 12px;
            }

            #cookie-consent-banner .cookie-btn {
                flex: 1 1 calc(50% - 8px);
                text-align: center;
            }
        }
    </style>
</head>

<body class="{{ $isAdminPath ? 'admin antialiased' : 'site' }}">
    @if($analyticsEnabledForRuntime && !$isAdminPath)
        <div id="cookie-consent-root" role="dialog" aria-live="polite" aria-label="{{ __('site.cookie_consent_aria') }}">
            <div id="cookie-consent-banner">
                <p class="cookie-consent-title">{{ __('site.cookie_consent_title') }}</p>
                <p class="cookie-consent-text">
                    {{ __('site.cookie_consent_description') }}
                </p>

                <div class="cookie-consent-actions">
                    <button id="cookie-accept-all" type="button" class="cookie-btn cookie-btn-primary">{{ __('site.cookie_consent_accept') }}</button>
                    <button id="cookie-reject-optional" type="button" class="cookie-btn">{{ __('site.cookie_consent_reject') }}</button>
                    <button id="cookie-open-customize" type="button" class="cookie-btn">{{ __('site.cookie_consent_customize') }}</button>
                </div>

                <div id="cookie-consent-customize">
                    <label class="cookie-option">
                        <span>{{ __('site.cookie_consent_analytics') }}</span>
                        <input id="cookie-opt-analytics" type="checkbox">
                    </label>
                    <label class="cookie-option">
                        <span>{{ __('site.cookie_consent_marketing') }}</span>
                        <input id="cookie-opt-marketing" type="checkbox">
                    </label>
                    <div class="cookie-consent-actions">
                        <button id="cookie-save-preferences" type="button" class="cookie-btn cookie-btn-primary">{{ __('site.cookie_consent_save') }}</button>
                    </div>
                </div>
            </div>
        </div>
        {{-- Acionado pelo link do rodapé (Components/Site/Footer) --}}
        <button id="cookie-manage-preferences" type="button" hidden>{{ __('site.cookie_consent_manage') }}</button>
    @endif
    @inertia
</body>

</html>
