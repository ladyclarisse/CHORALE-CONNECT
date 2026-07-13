/**
 * sw.js — Service Worker de ChoraleConnect
 *
 * Stratégie :
 *  - App shell (CSS, JS, polices, icônes) : cache-first → l'appli s'installe
 *    et reste rapide même en Wi-Fi local sans accès internet.
 *  - Pages dynamiques (PHP) : network-first avec repli sur le cache si
 *    le serveur local est temporairement injoignable, puis page hors-ligne.
 *  - Fichiers uploadés (partitions/audios) : cache-first après premier accès,
 *    pour pouvoir les consulter même en cas de coupure réseau ponctuelle.
 */

const CACHE_VERSION = 'choraleconnect-v2';
const APP_SHELL = [
  'assets/css/tailwind.css',
  'assets/css/style.css',
  'assets/vendor/fontawesome/all.min.css',
  'assets/js/app.js',
  'assets/js/player.js',
  'offline/offline.html',
  'manifest.json',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_VERSION).then((cache) => cache.addAll(APP_SHELL)).catch(() => {})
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

function isStaticAsset(url) {
  return /\.(css|js|woff2?|ttf|svg|png|jpg|jpeg|webp|ico)$/.test(url.pathname);
}
function isUpload(url) {
  return url.pathname.includes('/uploads/');
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return; // ne gère que le même hôte (réseau local)

  // App shell : cache-first
  if (isStaticAsset(url)) {
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req).then((res) => {
        const clone = res.clone();
        caches.open(CACHE_VERSION).then((c) => c.put(req, clone));
        return res;
      }).catch(() => cached))
    );
    return;
  }

  // Fichiers uploadés (partitions/audios) : cache-first après premier accès
  if (isUpload(url)) {
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req).then((res) => {
        const clone = res.clone();
        caches.open(CACHE_VERSION).then((c) => c.put(req, clone));
        return res;
      }))
    );
    return;
  }

  // Pages dynamiques PHP : network-first, repli cache, puis page hors-ligne
  event.respondWith(
    fetch(req)
      .then((res) => {
        const clone = res.clone();
        caches.open(CACHE_VERSION).then((c) => c.put(req, clone));
        return res;
      })
      .catch(() =>
        caches.match(req).then((cached) => cached || caches.match('offline/offline.html'))
      )
  );
});
