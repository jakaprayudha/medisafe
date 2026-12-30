/*
 * Service worker aplikasi mobile Medisafe (scope /mobile/).
 * - Halaman: jaringan dulu, cadangan dari cache bila offline (data pasien tidak pernah di-cache).
 * - Aset statis (css/js/ikon/font): cache dulu, diperbarui di latar.
 * - auth.php dan semua endpoint data: selalu jaringan, tidak di-cache.
 * Naikkan VERSI saat file kerangka berubah agar cache lama dibuang.
 */
const VERSI = 'ms-mobile-v6';
const KERANGKA = ['./', 'reset', 'home', 'absensi', 'akun', 'assets/mobile.css?v=6', 'assets/mobile.js?v=6', 'manifest.json',
  'icons/icon-192.png', 'icons/icon-512.png', 'icons/maskable-512.png', 'icons/apple-180.png'];

const OFFLINE_HTML = '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
  + '<title>Offline</title><body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#f5f8fb;color:#1f2a37;text-align:center;padding:24px">'
  + '<div><h2 style="margin:0 0 8px">Tidak ada koneksi</h2><p style="color:#6b7684;margin:0 0 18px">Periksa jaringan internet Anda, lalu coba lagi.</p>'
  + '<button onclick="location.reload()" style="border:0;border-radius:12px;background:#0f9b8e;color:#fff;font-weight:700;padding:14px 22px;font-size:15px">Coba lagi</button></div></body></html>';

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSI).then((c) => Promise.all(KERANGKA.map((u) => c.add(u).catch(() => null)))).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k.startsWith('ms-mobile-') && k !== VERSI).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  const lingkup = new URL(self.registration.scope);
  const statisLuar = url.origin === 'https://fonts.googleapis.com' || url.origin === 'https://fonts.gstatic.com';
  if (url.origin !== self.location.origin && !statisLuar) return;
  if (url.origin === self.location.origin && !url.pathname.startsWith(lingkup.pathname)) return; // di luar /mobile/: biarkan
  if (url.pathname.endsWith('/auth.php')) return; // sesi & login: selalu jaringan

  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).then((res) => {
      if (res.ok) { const salin = res.clone(); caches.open(VERSI).then((c) => c.put(req, salin)); }
      return res;
    }).catch(() => caches.match(req, { ignoreSearch: true })
      .then((r) => r || new Response(OFFLINE_HTML, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))));
    return;
  }

  e.respondWith(caches.match(req).then((tersimpan) => {
    const segar = fetch(req).then((res) => {
      if (res.ok || res.type === 'opaque') { const salin = res.clone(); caches.open(VERSI).then((c) => c.put(req, salin)); }
      return res;
    }).catch(() => tersimpan);
    return tersimpan || segar;
  }));
});
