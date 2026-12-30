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

  window.MS = { api: api, alertSet: alertSet, alertHapus: alertHapus, tombolMuat: tombolMuat, tandaiKosong: tandaiKosong };
})();
