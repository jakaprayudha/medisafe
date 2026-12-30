// Medisafe Mobile (PWA /mobile): helper bersama halaman login, reset, dan beranda
(function () {
  var API = 'auth.php';

  // panggil API sesi; data dikirim sebagai form (POST) dengan header penanda aplikasi
  function api(aksi, data) {
    var opsi = { credentials: 'same-origin', cache: 'no-store' };
    var url = API;
    if (data) {
      var fd = new URLSearchParams();
      fd.append('aksi', aksi);
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
      opsi.method = 'POST';
      opsi.body = fd;
      opsi.headers = { 'X-Requested-With': 'medisafe-mobile', 'Content-Type': 'application/x-www-form-urlencoded' };
    } else {
      url += '?aksi=' + encodeURIComponent(aksi);
    }
    return fetch(url, opsi).then(function (r) {
      return r.json().catch(function () { return { ok: false, pesan: 'Respon server tidak valid (' + r.status + ').' }; });
    }, function () {
      return { ok: false, offline: true, pesan: 'Tidak ada koneksi internet. Periksa jaringan lalu coba lagi.' };
    });
  }

  function alertSet(el, jenis, teks) {
    if (!el) return;
    el.className = 'm-alert show ' + jenis;
    el.textContent = teks;
  }
  function alertHapus(el) { if (el) el.className = 'm-alert'; }

  function tombolMuat(btn, muat, teks) {
    if (!btn) return;
    btn.classList.toggle('loading', muat);
    btn.disabled = muat;
    var t = btn.querySelector('.t');
    if (t && teks) t.textContent = teks;
  }

  function tandaiKosong(els) {
    var kosong = els.filter(function (el) { return el && !el.value.trim(); });
    kosong.forEach(function (el) {
      el.classList.add('salah');
      el.addEventListener('input', function h() { el.classList.remove('salah'); el.removeEventListener('input', h); });
    });
    if (kosong.length) kosong[0].focus();
    return kosong.length > 0;
  }

  // service worker (cache tampilan agar app tetap terbuka saat sinyal lemah) + tombol pasang
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () { navigator.serviceWorker.register('sw.js').catch(function () {}); });
  }
  var promptPasang = null;
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    promptPasang = e;
    var b = document.getElementById('mPasang');
    if (b) b.classList.add('show');
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('#mPasang');
    if (!b || !promptPasang) return;
    promptPasang.prompt();
    promptPasang.userChoice.finally(function () { promptPasang = null; b.classList.remove('show'); });
  });

  // penanda offline
  function cekOnline() {
    var el = document.getElementById('mOffline');
    if (el) el.classList.toggle('show', !navigator.onLine);
  }
  window.addEventListener('online', cekOnline);
  window.addEventListener('offline', cekOnline);
  document.addEventListener('DOMContentLoaded', cekOnline);

  // ---------- API HRD (absensi) ----------
  function hrd(aksi, data) {
    var opsi = { credentials: 'same-origin', cache: 'no-store' };
    var url = '../controller/hrd/hrdController.php';
    if (data) {
      var fd = new URLSearchParams();
      fd.append('aksi', aksi);
      Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
      opsi.method = 'POST';
      opsi.body = fd;
    } else {
      url += '?aksi=' + encodeURIComponent(aksi);
    }
    // penanda aplikasi mobile: server menautkan akun ke data pegawai otomatis & mencatat sumber absen "mobile"
    opsi.headers = { 'X-Requested-With': 'medisafe-mobile' };
    return fetch(url, opsi).then(function (r) {
      return r.json().catch(function () { return { success: false, message: r.status === 200 ? 'Sesi berakhir, silakan masuk lagi.' : 'Respon server tidak valid (' + r.status + ').' }; });
    }, function () { return { success: false, offline: true, message: 'Tidak ada koneksi internet.' }; });
  }

  // ---------- ikon (garis, 24px) ----------
  var IKON = {
    beranda: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    akun: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    absen: '<path d="M12 11v2"/><path d="M8.5 7.5A5 5 0 0 1 17 11v1.5c0 2-.4 3.9-1.2 5.6"/><path d="M7 11a5 5 0 0 1 .3-1.7"/><path d="M7 14c0 2.2-.6 4.2-1.6 5.9"/><path d="M12 15c0 2.4-.6 4.6-1.7 6.5"/><path d="M14.6 21c.5-1 .9-2.1 1.1-3.2"/><path d="M4.5 16.5c.3-1.7.5-3.5.5-5.5a7 7 0 0 1 12.9-3.8"/><path d="M19.6 10.5c.3 1.6.4 3.3.2 5"/>',
    stetoskop: '<path d="M6 3v5a4 4 0 0 0 8 0V3"/><path d="M10 12v3a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/>',
    riwayat: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
    daftar: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/>',
    kasir: '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
    laporan: '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    resep: '<rect x="3" y="8" width="18" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M8.5 8.5l7 7"/>',
    stok: '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
    lab: '<path d="M9 3h6M10 3v6L4.5 18.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7 15h10"/>',
    pegawai: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
    cuti: '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M9 16l2 2 4-4"/>',
    dashboard: '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    monitor: '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4M6 12l3-3 3 3 5-5"/>',
    faskes: '<path d="M3 21h18M5 21V7l7-4 7 4v14"/><path d="M10 9h4M12 7v4M9 21v-5h6v5"/>',
    tiket: '<path d="M3 7a2 2 0 0 0 2-2h14a2 2 0 0 0 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 0-2 2H5a2 2 0 0 0-2-2v-3a2 2 0 0 0 0-4z"/><path d="M13 5v14" stroke-dasharray="2 2"/>',
    panggil: '<path d="M11 5 6 9H2v6h4l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/>',
    web: '<path d="M14 3h7v7"/><path d="M10 14 21 3"/><path d="M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/>',
    keluar: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/>',
    unduh: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5M12 15V3"/>',
    jam: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    lokasi: '<path d="M12 21s7-6.1 7-11a7 7 0 0 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>'
  };
  function ikon(nama, kelas) {
    return '<svg class="' + (kelas || 'ik') + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (IKON[nama] || IKON.web) + '</svg>';
  }
  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  // ---------- sesi (cache per tab agar menu langsung tampil) ----------
  var KUNCI_SESI = 'ms_mobile_user';
  function sesiCache() { try { return JSON.parse(sessionStorage.getItem(KUNCI_SESI) || 'null'); } catch (e) { return null; } }
  function sesi() {
    return api('sesi').then(function (r) {
      if (r.offline) return sesiCache();
      if (!r.ok || !r.masuk) { try { sessionStorage.removeItem(KUNCI_SESI); } catch (e) {} location.replace('./'); return new Promise(function () {}); }
      try { sessionStorage.setItem(KUNCI_SESI, JSON.stringify(r.user)); } catch (e) {}
      return r.user;
    });
  }
  function sesiHapus() { try { sessionStorage.removeItem(KUNCI_SESI); } catch (e) {} }

  // ---------- menu bawah: Beranda · role · ABSENSI · role · Akun ----------
  function nav(aktif, user) {
    var el = document.getElementById('mNav');
    if (!el) return;
    var menu = (user && user.menu) || [];
    var m1 = menu[0], m2 = menu[1];
    var item = function (href, nama, label, kunci, luar) {
      return '<a class="m-nav-item' + (aktif === kunci ? ' aktif' : '') + '" href="' + esc(href) + '"' + (aktif === kunci ? ' aria-current="page"' : '') + '>'
        + ikon(nama) + '<span>' + esc(label) + '</span>' + (luar ? '<i class="m-nav-luar" aria-label="buka versi web"></i>' : '') + '</a>';
    };
    var kosong = '<span class="m-nav-item kosong"></span>';
    el.innerHTML = item('home', 'beranda', 'Beranda', 'home')
      + (m1 ? item(m1.url, m1.ikon, m1.label, 'r1', /^\.\.\//.test(m1.url)) : kosong)
      + '<a class="m-nav-fab' + (aktif === 'absensi' ? ' aktif' : '') + '" href="absensi"' + (aktif === 'absensi' ? ' aria-current="page"' : '') + '><span class="m-fab-bulat">' + ikon('absen') + '</span><span>Absensi</span></a>'
      + (m2 ? item(m2.url, m2.ikon, m2.label, 'r2', /^\.\.\//.test(m2.url)) : kosong)
      + item('akun', 'akun', 'Akun', 'akun');
  }
  // halaman dalam aplikasi: tampilkan menu dari cache dulu, lalu perbarui dari server
  function halaman(aktif) {
    nav(aktif, sesiCache());
    return sesi().then(function (u) { if (u) nav(aktif, u); return u; });
  }

  // ---------- toast ----------
  var tTimer;
  function toast(teks, jenis) {
    var el = document.getElementById('mToast');
    if (!el) { el = document.createElement('div'); el.id = 'mToast'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
    el.className = 'm-toast show ' + (jenis || '');
    el.textContent = teks;
    clearTimeout(tTimer);
    tTimer = setTimeout(function () { el.className = 'm-toast ' + (jenis || ''); }, 3800);
  }

  window.MS = { api: api, hrd: hrd, alertSet: alertSet, alertHapus: alertHapus, tombolMuat: tombolMuat, tandaiKosong: tandaiKosong,
    ikon: ikon, esc: esc, sesi: sesi, sesiHapus: sesiHapus, halaman: halaman, nav: nav, toast: toast };
})();
