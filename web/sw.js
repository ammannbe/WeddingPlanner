/* Service-Worker der Hochzeitsseite: Offline-Lesen der bereits besuchten Gästeseiten und Web-Push.
 * Die Version kommt aus dem Registrierungs-Link (/sw.js?v=...) und ändert sich mit CSS, JS und diesem Skript. */
const VERSION = new URL(self.location.href).searchParams.get('v') || 'dev';
const STATIC_CACHE = `static-${VERSION}`;
const PAGE_CACHE = 'pages';
const PRECACHE = [
  `/assets/styles.css?v=${VERSION}`,
  `/assets/app.js?v=${VERSION}`,
  '/assets/fonts/allura-latin-400-normal.woff2',
  '/assets/fonts/cormorant-garamond-latin-400-normal.woff2',
  '/assets/fonts/cormorant-garamond-latin-500-normal.woff2',
  '/assets/fonts/cormorant-garamond-latin-600-normal.woff2',
  '/assets/fonts/inter-latin-400-normal.woff2',
  '/assets/fonts/inter-latin-600-normal.woff2',
  '/assets/fonts/inter-latin-700-normal.woff2',
  '/assets/watercolor-left.svg',
  '/assets/watercolor-right.svg',
  '/favicon.svg',
  '/web-app-manifest-192x192.png',
  '/offline',
];
/* Diese Pfade gehen immer direkt ans Netz: Brautpaar-Bereich, An- und Abmeldung, Downloads. */
const NETWORK_ONLY = [/^\/brautpaar/, /^\/login/, /^\/logout/, /^\/einladung\//, /^\/push\//, /^\/menu\.pdf/, /^\/bank-qr\.svg/, /^\/sw\.js/];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    for (const key of await caches.keys()) {
      if (key.startsWith('static-') && key !== STATIC_CACHE) await caches.delete(key);
    }
    await self.clients.claim();
  })());
});

const isNetworkOnly = (url) => NETWORK_ONLY.some((pattern) => pattern.test(url.pathname));

self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  if (request.method !== 'GET') {
    // Wer sich an- oder abmeldet, darf keine Seiten des vorherigen Nutzers offline sehen.
    if (/^\/(login|logout)$/.test(url.pathname)) event.waitUntil(caches.delete(PAGE_CACHE));
    return;
  }
  if (isNetworkOnly(url)) {
    if (request.mode === 'navigate' && /^\/(einladung\/|brautpaar$)/.test(url.pathname)) event.waitUntil(caches.delete(PAGE_CACHE));
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(networkFirst(request, event));
    return;
  }

  if (/^\/(assets\/|favicon|apple-touch-icon|web-app-manifest|site\.webmanifest)/.test(url.pathname)) {
    event.respondWith(cacheFirst(request));
  }
});

async function cacheFirst(request) {
  const cached = await caches.match(request, { ignoreSearch: false }) || await caches.match(request, { ignoreSearch: true });
  if (cached) return cached;
  const response = await fetch(request);
  if (response.ok) (await caches.open(STATIC_CACHE)).put(request, response.clone());
  return response;
}

async function networkFirst(request, event) {
  try {
    const response = await fetchWithTimeout(request, 6000);
    // Nur echte Seiten (kein Redirect, keine Fehler) merken; Weiterleitungen auf die Startseite bei Abmeldung nicht.
    if (response.ok && response.type === 'basic' && !response.redirected) {
      const copy = response.clone();
      event.waitUntil(caches.open(PAGE_CACHE).then((cache) => cache.put(request, copy)));
    }
    return response;
  } catch (_) {
    const cached = await caches.match(request, { cacheName: PAGE_CACHE });
    if (cached) return cached;
    return (await caches.match('/offline')) || new Response('Offline', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
  }
}

function fetchWithTimeout(request, ms) {
  return new Promise((resolve, reject) => {
    const timer = setTimeout(() => reject(new Error('timeout')), ms);
    fetch(request).then((response) => { clearTimeout(timer); resolve(response); }, (error) => { clearTimeout(timer); reject(error); });
  });
}

self.addEventListener('message', (event) => {
  if (event.data === 'clear-pages') event.waitUntil(caches.delete(PAGE_CACHE));
});

/* Web-Push: Nachricht anzeigen und beim Antippen die passende Seite öffnen. */
self.addEventListener('push', (event) => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (_) { data = { body: event.data ? event.data.text() : '' }; }
  const title = data.title || 'Hochzeit';
  event.waitUntil(self.registration.showNotification(title, {
    body: data.body || '',
    icon: '/web-app-manifest-192x192.png',
    badge: '/favicon-96x96.png',
    tag: data.tag || undefined,
    data: { url: data.url || '/' },
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = new URL(event.notification.data?.url || '/', self.location.origin).href;
  event.waitUntil((async () => {
    const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const client of windows) {
      if ('focus' in client) {
        await client.focus();
        if ('navigate' in client) { try { await client.navigate(target); } catch (_) { /* andere Herkunft */ } }
        return;
      }
    }
    await self.clients.openWindow(target);
  })());
});
