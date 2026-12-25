// Inventory Lite App Service Worker — Scoped strictly to /Inventory-Lite-SaaS/app/
// Landing page (/) is intentionally excluded and NOT treated as a PWA.
const CACHE_NAME = 'inventory-lite-app-v2';
const STATIC_ASSETS = [
  '/Inventory-Lite-SaaS/assets/css/app.css',
  '/Inventory-Lite-SaaS/assets/js/app.js',
  '/Inventory-Lite-SaaS/assets/favicon.svg',
  '/Inventory-Lite-SaaS/assets/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  // Only handle same-origin /app/* pages and static assets
  const isAsset = url.pathname.includes('/assets/');
  const isAppPage = url.pathname.includes('/app/');
  if (url.origin !== self.location.origin || (!isAsset && !isAppPage)) {
    return;
  }

  if (isAsset) {
    // Cache-first for static assets
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req).then((res) => {
        if (res.ok) {
          const clone = res.clone();
          caches.open(CACHE_NAME).then((c) => c.put(req, clone));
        }
        return res;
      }))
    );
    return;
  }

  // Network-first for dynamic app pages with clean offline fallback
  event.respondWith(
    fetch(req).catch(() =>
      new Response(
        '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — Inventory Lite</title><style>body{font-family:system-ui,sans-serif;background:#fafafa;color:#18181b;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:1rem;text-align:center}.box{max-width:360px;background:#fff;border:1px solid #e4e4e7;border-radius:10px;padding:2rem}button{margin-top:1rem;background:#18181b;color:#fff;border:0;padding:.6rem 1.2rem;border-radius:6px;font-weight:600;cursor:pointer}</style></head><body><div class="box"><h2>You are offline</h2><p style="color:#52525b;font-size:14px">Reconnect to the internet or local server to continue billing and syncing records.</p><button onclick="location.reload()">Try Again</button></div></body></html>',
        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
      )
    )
  );
});
