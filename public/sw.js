const CACHE = 'bahasakita-static-v3-display-preferences';
const CORE = [
  '/offline.html',
  '/assets/app.css',
  '/assets/display-preferences.js',
  '/assets/offline.js',
  '/assets/offline-store.js',
  '/assets/attempts.js',
  '/assets/braille.js',
  '/assets/catalog.json',
  '/assets/fonts/lexend.woff2',
  '/assets/pijar-transparent.png',
  '/assets/icon.svg',
  '/manifest.webmanifest',
];
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches
      .open(CACHE)
      .then((cache) => cache.addAll(CORE))
      .then(() => self.skipWaiting()),
  );
});
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys
            .filter((k) => k.startsWith('bahasakita-static-') && k !== CACHE)
            .map((k) => caches.delete(k)),
        ),
      )
      .then(() => self.clients.claim()),
  );
});
self.addEventListener('fetch', (event) => {
  const url = new URL(event.request.url);
  if (
    url.origin !== location.origin ||
    !['GET', 'HEAD'].includes(event.request.method)
  )
    return;
  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(() => caches.match('/offline.html')),
    );
    return;
  }
  if (
    !(
      /^\/(assets|models)\//.test(url.pathname) ||
      url.pathname === '/manifest.webmanifest' ||
      url.pathname === '/offline.html'
    )
  )
    return;
  event.respondWith(
    (async () => {
      const cache = await caches.open(CACHE);
      try {
        const response = await fetch(event.request);
        if (response.ok && event.request.method === 'GET')
          await cache.put(event.request, response.clone());
        return response;
      } catch (error) {
        const stored = await cache.match(url.pathname + url.search);
        if (stored)
          return event.request.method === 'HEAD'
            ? new Response(null, {
                status: stored.status,
                headers: stored.headers,
              })
            : stored;
        throw error;
      }
    })(),
  );
});
