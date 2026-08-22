/**
 * Q-Vallo service worker.
 *
 * Kept intentionally small — we don't try to cache API responses or DB-backed
 * pages, because those must stay live. We only cache the static app shell so
 * the "installed" PWA opens instantly and continues to render the shell if
 * the network briefly disappears. Full functionality still requires the app
 * server to be reachable, of course.
 */

const CACHE_VERSION = 'qvallo-shell-v1';
const APP_SHELL = [
  './',
  './login.php',
  './assets/css/style.css',
  './assets/js/app.js',
  './assets/img/q-vallo.png',
  './manifest.json'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_VERSION).then((cache) => cache.addAll(APP_SHELL).catch(() => null))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_VERSION).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);

  // Never cache dynamic PHP requests except the static shell endpoints above.
  const isShell = APP_SHELL.some((p) => url.pathname.endsWith(p.replace('./', '/')));

  if (isShell) {
    // Cache-first for static assets so app opens instantly.
    event.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE_VERSION).then((c) => c.put(req, copy));
        return res;
      }).catch(() => hit))
    );
    return;
  }

  // Network-first for everything else (dashboard, APIs, scan pages).
  event.respondWith(
    fetch(req).catch(() => caches.match(req))
  );
});
