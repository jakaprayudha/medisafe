/*
 * Service worker aplikasi mobile Medisafe (scope /mobile/).
 * - Halaman: jaringan dulu, cadangan dari cache bila offline (data pasien tidak pernah di-cache).
 * - Aset statis (css/js/ikon/font): cache dulu, diperbarui di latar.
 * - auth.php dan semua endpoint data: selalu jaringan, tidak di-cache.
 * Naikkan VERSI saat file kerangka berubah agar cache lama dibuang.
 */
const VERSI = 'ms-mobile-v17';
const KERANGKA = ['./', 'reset', 'home', 'absensi', 'antrean', 'periksa', 'akun', 'dashboard', 'laporan', 'hrd', 'user', 'lab', 'pasien', 'jadwal', 'kasir', 'harga', 'resep', 'obat', 'saya', 'pendaftaran', 'kunjungan', 'tiket', 'panggil', 'faskes', 'monitoring', 'assets/mobile.css?v=17', 'assets/ikon.js?v=17', 'assets/mobile.js?v=17', 'assets/biometrik.js?v=17', 'assets/periksa.css?v=17', 'assets/absen.css?v=17', 'assets/absen.js?v=17', 'assets/angka.js?v=17', 'assets/lembar.js?v=17', 'assets/kelola.css?v=17', 'assets/hrd.js?v=17', 'assets/user.js?v=17', 'assets/klinik.css?v=17', 'assets/lab.js?v=17', 'assets/pasien.js?v=17', 'assets/jadwal.js?v=17', 'assets/kasir.js?v=17', 'assets/harga.js?v=17', 'assets/resep.js?v=17', 'assets/obat.js?v=17', 'assets/saya.js?v=17', 'assets/kerangka.js?v=17', 'assets/pendaftaran.js?v=17', 'assets/kunjungan.js?v=17', 'assets/tiket.js?v=17', 'assets/panggil.js?v=17', 'assets/faskes.js?v=17', 'assets/monitoring.js?v=17', 'assets/laporan.css?v=17', 'assets/laporan.js?v=17', 'assets/dashboard.css?v=17', 'assets/dashboard.js?v=17', 'assets/adaptor.js?v=17', 'assets/icare.js?v=17', 'assets/chart.umd.min.js?v=4.4.1', 'manifest.json',
  'icons/icon-192.png', 'icons/icon-512.png', 'icons/maskable-512.png', 'icons/apple-180.png'];

const OFFLINE_HTML = '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
  + '<title>Offline</title><body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#f5f8fb;color:#1f2a37;text-align:center;padding:24px">'
  + '<div><h2 style="margin:0 0 8px">Tidak ada koneksi</h2><p style="color:#6b7684;margin:0 0 18px">Periksa jaringan internet Anda, lalu coba lagi.</p>'
  + '<button onclick="location.reload()" style="border:0;border-radius:12px;background:#d90f70;color:#fff;font-weight:700;padding:14px 22px;font-size:15px">Coba lagi</button></div></body></html>';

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
  // endpoint data (.php selain navigasi halaman: auth.php, ringkasan.php, ...): selalu jaringan, data pasien tidak pernah di-cache
  if (url.pathname.endsWith('.php') && req.mode !== 'navigate') return;

  if (req.mode === 'navigate') {
    // simpan tanpa ?no=&rm= : kerangka halaman sama untuk semua pasien, dan nomor RM tidak tertinggal di cache
    const kunci = url.origin + url.pathname;
    e.respondWith(fetch(req).then((res) => {
      if (res.ok && !res.redirected) { const salin = res.clone(); caches.open(VERSI).then((c) => c.put(kunci, salin)); }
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
