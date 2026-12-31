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
      var fd = Object.keys(data).some(function (k) { return data[k] instanceof Blob; }) ? new FormData() : new URLSearchParams();
      fd.append('aksi', aksi);
      Object.keys(data).forEach(function (k) { if (data[k] instanceof Blob) fd.append(k, data[k], k + '.jpg'); else fd.append(k, data[k]); });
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

  // ringkasan "hari ini" per role untuk Beranda (mobile/ringkasan.php)
  function daftar(tab) {
    return fetch('daftar.php' + (tab ? '?tab=' + encodeURIComponent(tab) : ''), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } })
      .then(function (r) { return r.json(); })
      .catch(function () { return { ok: false, offline: !navigator.onLine, pesan: navigator.onLine ? 'Gagal memuat data.' : 'Tidak ada koneksi internet.' }; });
  }
  function ringkasan(rentang) {
    return fetch('ringkasan.php' + (rentang ? '?rentang=' + rentang : ''), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } })
      .then(function (r) { return r.json(); })
      .catch(function () { return { ok: false }; });
  }

  // ---------- ikon (assets/ikon.js) ----------
  // gaya: '' = garis (teks & tombol kecil), 'duotone' = menu, 'fill' = menu aktif
  function ikon(nama, kelas, gaya) {
    var d = (window.MS_IKON || {})[nama] || (window.MS_IKON || {}).web || ['', '', ''];
    return '<svg class="' + (kelas || 'ik') + '" viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">' + d[gaya === 'duotone' ? 1 : gaya === 'fill' ? 2 : 0] + '</svg>';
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
        + ikon(nama, 'ik', aktif === kunci ? 'fill' : '') + '<span>' + esc(label) + '</span></a>';
    };
    var kosong = '<span class="m-nav-item kosong"></span>';
    el.innerHTML = item('home', 'beranda', 'Beranda', 'home')
      + (m1 ? item(m1.url, m1.ikon, m1.label, m1.url === aktif ? aktif : 'r1', /^\.\.\//.test(m1.url)) : kosong)
      + '<a class="m-nav-fab' + (aktif === 'absensi' ? ' aktif' : '') + '" href="absensi"' + (aktif === 'absensi' ? ' aria-current="page"' : '') + '><span class="m-fab-bulat">' + ikon('absen') + '</span><span>Absensi</span></a>'
      + (m2 ? item(m2.url, m2.ikon, m2.label, m2.url === aktif ? aktif : 'r2', /^\.\.\//.test(m2.url)) : kosong)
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

  // ---------- dialog konfirmasi / pesan (lembar bawah) ----------
  // tanya({ judul, isi, html, jenis: 'awas'|'err'|'ok', ya, tidak, bahaya, tetap }) -> Promise<boolean>. tidak: null = satu tombol.
  function tanya(o) {
    return new Promise(function (selesai) {
      var asal = document.activeElement;
      var w = document.createElement('div');
      w.className = 'mt-wadah';
      w.innerHTML = '<div class="pa-lapis"></div><div class="pa-lembar mt-lembar" role="alertdialog" aria-modal="true" aria-label="' + esc(o.judul || 'Konfirmasi') + '">'
        + '<div class="pa-lembar-pegangan"></div>'
        + (o.jenis ? '<span class="mt-ikon ' + o.jenis + '">' + ikon(o.jenis === 'ok' ? 'cekbulat' : o.jenis === 'err' ? 'silang' : 'awas', 'ik', 'fill') + '</span>' : '')
        + '<h2></h2><div class="mt-isi"></div><div class="mt-aksi">'
        + (o.tidak === null ? '' : '<button type="button" class="mt-tidak"></button>')
        + (o.ya === null ? '' : '<button type="button" class="mt-ya' + (o.bahaya ? ' bahaya' : '') + '"></button>') + '</div></div>';
      w.querySelector('h2').textContent = o.judul || '';
      var isi = w.querySelector('.mt-isi');
      if (o.html instanceof Node) isi.appendChild(o.html); else if (o.html) isi.innerHTML = o.html; else isi.textContent = o.isi || '';
      isi.hidden = !isi.textContent.trim();
      var ya = w.querySelector('.mt-ya'), tidak = w.querySelector('.mt-tidak');
      if (ya) ya.textContent = o.ya || 'OK';
      if (tidak) tidak.textContent = o.tidak || 'Batal';
      document.body.appendChild(w);
      var lapis = w.firstChild, lembar = w.lastChild, sudah = false;
      function tutup(hasil) {
        if (sudah) return;
        sudah = true;
        lapis.classList.remove('buka'); lembar.classList.remove('buka');
        document.removeEventListener('keydown', kunci);
        setTimeout(function () { w.remove(); }, 230);
        if (asal && asal.focus && document.contains(asal)) try { asal.focus({ preventScroll: true }); } catch (e) {}
        selesai(hasil);
      }
      function kunci(e) { if (e.key === 'Escape' && !o.tetap) tutup(false); }
      document.addEventListener('keydown', kunci);
      if (ya) ya.onclick = function () { tutup(true); };
      if (tidak) tidak.onclick = function () { tutup(false); };
      if (!o.tetap) lapis.onclick = function () { tutup(false); };
      if (o.saatBuka) o.saatBuka(tutup, lembar);
      requestAnimationFrame(function () { requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); if (ya || tidak) (ya || tidak).focus({ preventScroll: true }); }); });
    });
  }

  // nomor RM dengan awalan "RM" (sebagian faskes sudah menulisnya di nomornya)
  function rm(n) { n = String(n || '').trim(); return !n ? '' : /^rm/i.test(n) ? n : 'RM ' + n; }

  // permintaan JSON ke endpoint web (../controller/...); opsi.cara = PUT / DELETE bila perlu. Galat jaringan / isi bukan JSON -> { galat: true, pesan }
  function minta(url, opsi) {
    opsi = opsi || {};
    var o = { method: opsi.cara || (opsi.data || opsi.json ? 'POST' : 'GET'), credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } };
    if (opsi.json) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(opsi.json); }
    else if (opsi.data) o.body = opsi.data instanceof URLSearchParams || opsi.data instanceof FormData ? opsi.data : new URLSearchParams(opsi.data);
    return fetch(url, o).then(function (r) {
      var kode = +r.headers.get('X-Kode') || (r.ok ? 0 : r.status);   // utility/jawabMobile.php
      return r.json().then(function (j) { if (kode && j && !j.kode) j.kode = kode; return j; }).catch(function () { return { galat: true, kode: kode, pesan: r.status === 401 ? 'Sesi berakhir, silakan masuk lagi.' : 'Server tidak merespon dengan benar. Coba beberapa saat lagi.' }; });
    }, function () { return { galat: true, pesan: navigator.onLine ? 'Server tidak merespon.' : 'Tidak ada koneksi internet.' }; });
  }

  // ---------- perpindahan halaman yang halus ----------
  // Browser modern: View Transitions antarhalaman (CSS @view-transition) -> kartu atas bergeser, isi memudar.
  // Browser lama (html.tanpa-vt): halaman memudar keluar sebentar sebelum pindah. Link "kembali" (data-mundur)
  // membalik arah animasi. Halaman tujuan juga diambil lebih awal saat link disentuh agar terbuka lebih cepat.
  (function () {
    var root = document.documentElement, sudah = {};
    function internal(a) {
      if (!a || a.target === '_blank' || a.hasAttribute('download')) return false;
      var u; try { u = new URL(a.href, location.href); } catch (e) { return false; }
      return u.origin === location.origin && u.pathname.indexOf('/mobile/') !== -1 && u.pathname.slice(-3) !== '.js'
        && u.pathname !== location.pathname && !/auth\.php$/.test(u.pathname);
    }
    function ambilAwal(e) {
      var a = e.target.closest && e.target.closest('a[href]');
      if (!internal(a) || sudah[a.href]) return;
      sudah[a.href] = 1;
      var l = document.createElement('link'); l.rel = 'prefetch'; l.href = a.href; document.head.appendChild(l);
    }
    document.addEventListener('touchstart', ambilAwal, { passive: true });
    document.addEventListener('mouseover', ambilAwal, { passive: true });
    document.addEventListener('click', function (e) {
      var a = e.target.closest && e.target.closest('a[href]');
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || !internal(a)) return;
      try { sessionStorage.setItem('ms_arah', a.hasAttribute('data-mundur') ? 'mundur' : 'maju'); } catch (err) {}
      if (!root.classList.contains('tanpa-vt') || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      e.preventDefault();
      root.classList.add('keluar');
      setTimeout(function () { location.href = a.href; }, 140);
    });
    // kembali lewat tombol back browser (bfcache): hapus efek keluar agar halaman tidak tetap pudar
    window.addEventListener('pageshow', function () { root.classList.remove('keluar'); });
  })();

  window.MS = { api: api, hrd: hrd, ringkasan: ringkasan, daftar: daftar, alertSet: alertSet, alertHapus: alertHapus, tombolMuat: tombolMuat, tandaiKosong: tandaiKosong,
    ikon: ikon, esc: esc, sesi: sesi, sesiHapus: sesiHapus, halaman: halaman, nav: nav, toast: toast, tanya: tanya, minta: minta, rm: rm };
})();
