/*
 * Absensi: lokasi HP terhadap klinik, info perangkat, dan layar kamera foto wajah.
 * Layar kameranya juga dipakai merekam wajah pasien: MS.absen.buka({ judul, nama, ket, simpan(blob) -> Promise<{ok, pesan}> }), tanpa lokasi.
 * MS.absen.lokasi(klinik) / MS.absen.perangkat() / MS.absen.buka({ tipe, klinik, lokasi, perangkat }) -> Promise<pesan sukses|null>
 * Wajah hanya dideteksi (ada tepat satu wajah di bingkai), tidak dicocokkan dengan identitas. Jarak yang dipakai
 * untuk keputusan selalu dihitung ulang di server.
 */
(function () {
  'use strict';
  var esc = MS.esc, AKURASI_MAKS = 50;

  function meter(m) { return m >= 1000 ? (m / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km' : Math.round(m) + ' m'; }
  function jarak(a, b) {
    var r = Math.PI / 180, x = Math.pow(Math.sin((b.lat - a.lat) * r / 2), 2) + Math.cos(a.lat * r) * Math.cos(b.lat * r) * Math.pow(Math.sin((b.lng - a.lng) * r / 2), 2);
    return Math.round(6371000 * 2 * Math.asin(Math.min(1, Math.sqrt(x))));
  }

  // hasil: { st: 'ok'|'tolak'|'gagal', lat, lng, akurasi, jarak, dalam, waktu }
  function lokasi(k) {
    return new Promise(function (ok) {
      if (!navigator.geolocation) return ok({ st: 'gagal' });
      navigator.geolocation.getCurrentPosition(function (p) {
        var h = { st: 'ok', lat: p.coords.latitude, lng: p.coords.longitude, akurasi: Math.round(p.coords.accuracy || 0), jarak: null, dalam: null, waktu: Date.now() };
        if (k && k.lat !== null) { h.jarak = jarak(h, k); h.dalam = h.jarak <= k.radius + Math.min(h.akurasi, AKURASI_MAKS); }
        ok(h);
      }, function (e) { ok({ st: e.code === 1 ? 'tolak' : 'gagal' }); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
    });
  }
  // teks baris lokasi: { judul, ket, kelas }
  function teksLokasi(l, k) {
    if (!l) return { judul: 'Lokasi belum dibaca', ket: 'Ketuk untuk memeriksa jarak ke klinik', kelas: 'abu' };
    if (l.st === 'cari') return { judul: 'Membaca lokasi…', ket: 'Pastikan GPS HP menyala', kelas: 'abu' };
    if (l.st === 'tolak') return { judul: 'Izin lokasi diblokir', ket: 'Izinkan lokasi untuk Medisafe di pengaturan HP', kelas: 'awas' };
    if (l.st === 'gagal') return { judul: 'Lokasi tidak terbaca', ket: 'Nyalakan GPS lalu ketuk untuk mencoba lagi', kelas: 'awas' };
    var ak = 'akurasi GPS ±' + meter(l.akurasi);
    if (l.jarak === null) return { judul: 'Lokasi terbaca', ket: 'Koordinat klinik belum diisi · ' + ak, kelas: 'abu' };
    return l.dalam ? { judul: 'Di area klinik', ket: meter(l.jarak) + ' dari ' + k.nama + ' · ' + ak, kelas: 'ok' }
      : { judul: 'Di luar area klinik', ket: meter(l.jarak) + ' dari ' + k.nama + ' · batas ' + meter(k.radius), kelas: 'awas' };
  }

  // ---------- perangkat ----------
  function idPerangkat() {
    var id = null;
    try {
      id = localStorage.getItem('ms_perangkat');
      if (!id) {
        id = window.crypto && crypto.randomUUID ? crypto.randomUUID() : 'p-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
        localStorage.setItem('ms_perangkat', id);
      }
    } catch (e) {}
    return id || '';
  }
  function perangkat() {
    var ua = navigator.userAgent, m, uad = navigator.userAgentData;
    var browser = /SamsungBrowser/.test(ua) ? 'Samsung Internet' : /Edg\w*\//.test(ua) ? 'Edge' : /OPR\//.test(ua) ? 'Opera' : /Firefox|FxiOS/.test(ua) ? 'Firefox' : /Chrome|CriOS/.test(ua) ? 'Chrome' : /Safari/.test(ua) ? 'Safari' : 'Browser';
    var model = '', os = '';
    if ((m = /Android ([\d.]+)(?:; ([^;)]+))?/.exec(ua))) { os = 'Android ' + m[1]; model = (m[2] || '').replace(/ Build.*/, '').trim(); if (model === 'K') model = ''; }
    else if ((m = /(iPhone|iPad).*? OS ([\d_]+)/.exec(ua))) { model = m[1]; os = 'iOS ' + m[2].replace(/_/g, '.'); }
    else if (/Windows/.test(ua)) os = 'Windows'; else if (/Mac OS X/.test(ua)) os = 'macOS'; else if (/Linux/.test(ua)) os = 'Linux';
    var terpasang = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    function susun() { return { id: idPerangkat(), model: model || os || 'Perangkat', ket: [model ? os : '', browser, terpasang ? 'aplikasi terpasang' : ''].filter(Boolean).join(' · ') }; }
    if (!uad || !uad.getHighEntropyValues) return Promise.resolve(susun());
    return uad.getHighEntropyValues(['model', 'platformVersion']).then(function (h) {
      if (h.model) model = h.model;
      if (/android/i.test(uad.platform || '') && h.platformVersion) os = 'Android ' + h.platformVersion.split('.')[0];
      return susun();
    }).catch(susun);
  }

  // ---------- deteksi wajah (model yang sama dengan eKYC; dimuat saat kamera pertama dibuka) ----------
  var detektor = null;
  function siapDetektor() {
    if (detektor) return detektor;
    var akar = new URL('../', document.baseURI).href;
    detektor = new Promise(function (ok, gagal) {
      if (window.faceapi) return ok();
      var s = document.createElement('script');
      s.src = akar + 'assets/js/face-api.min.js'; s.onload = ok; s.onerror = gagal;
      document.head.appendChild(s);
    }).then(function () { return faceapi.nets.tinyFaceDetector.loadFromUri(akar + 'models'); });
    detektor.catch(function () { detektor = null; });
    return detektor;
  }

  var terbuka = false;
  function buka(o) {
    if (terbuka) return Promise.resolve(null);
    terbuka = true;
    return new Promise(function (selesai) {
      var lain = !!o.simpan, judul = o.judul || 'Absen ' + o.tipe, arah = lain ? 'environment' : 'user', k = o.klinik || { wajib_foto: 1 }, hp = o.perangkat, lok = o.lokasi && o.lokasi.st === 'ok' && Date.now() - o.lokasi.waktu < 60000 ? o.lokasi : null;
      var asal = document.activeElement, stream = null, jam = 0, sudah = false, hasil = null, foto = null, alamatFoto = '', wajah = null, mulaiKamera = 0, kirim = false;
      var w = document.createElement('div');
      w.className = 'ab-layar'; w.setAttribute('role', 'dialog'); w.setAttribute('aria-modal', 'true'); w.setAttribute('aria-label', judul);
      w.innerHTML = '<div class="ab-kamera"><video playsinline muted autoplay></video><img alt="Foto absen" hidden><div class="ab-bingkai"></div>'
        + '<header><button type="button" class="ab-tutup" aria-label="Tutup">' + MS.ikon('kembali') + '</button><b>' + esc(judul) + '</b></header>'
        + '<p class="ab-pesan" role="status">Menyalakan kamera…</p></div>'
        + '<div class="ab-panel">' + (lain ? '<div class="ab-baris"><span>' + MS.ikon('akun') + '</span><div><b>' + esc(o.nama) + '</b><small>' + esc(o.ket) + '</small></div><button type="button" class="ab-balik">Ganti kamera</button></div>'
          : '<div class="ab-baris ab-lok"></div><div class="ab-baris"><span>' + MS.ikon('hp') + '</span><div><b>' + esc(hp.model) + '</b><small>' + esc(hp.ket) + '</small></div></div>')
        + '<div class="ab-aksi"></div></div>';
      var video = w.querySelector('video'), img = w.querySelector('img'), bingkai = w.querySelector('.ab-bingkai'), pesan = w.querySelector('.ab-pesan'), aksi = w.querySelector('.ab-aksi'), bLok = w.querySelector('.ab-lok');
      document.body.appendChild(w);
      document.documentElement.classList.add('ab-buka');
      history.pushState({ absen: 1 }, '');
      window.addEventListener('popstate', hilang);
      document.addEventListener('visibilitychange', tampak);
      requestAnimationFrame(function () { requestAnimationFrame(function () { w.classList.add('buka'); }); });

      var kirimTeks = lain ? 'Simpan foto' : 'Kirim absen ' + o.tipe;
      function matikan() { clearTimeout(jam); if (stream) stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; video.srcObject = null; }
      function hilang() {
        if (sudah) return;
        sudah = true; terbuka = false;
        matikan();
        if (alamatFoto) URL.revokeObjectURL(alamatFoto);
        window.removeEventListener('popstate', hilang);
        document.removeEventListener('visibilitychange', tampak);
        document.documentElement.classList.remove('ab-buka');
        w.classList.remove('buka');
        setTimeout(function () { w.remove(); }, 240);
        if (asal && document.contains(asal)) try { asal.focus({ preventScroll: true }); } catch (e) {}
        selesai(hasil);
      }
      w.querySelector('.ab-tutup').onclick = function () { if (!kirim) history.back(); };
      // kamera dimatikan sistem saat aplikasi ditinggal: nyalakan lagi ketika kembali
      function tampak() { if (document.hidden) { if (!foto) matikan(); } else if (!foto && !stream) kamera(); }

      function kata(t, kelas) { pesan.textContent = t; bingkai.className = 'ab-bingkai ' + (kelas || ''); }
      function gambarLok() {
        var t = teksLokasi(lok || { st: 'cari' }, k);
        bLok.className = 'ab-baris ab-lok ' + t.kelas;
        bLok.innerHTML = '<span>' + MS.ikon('lokasi') + '</span><div><b>' + esc(t.judul) + '</b><small>' + esc(t.ket) + '</small></div>' + (lok && !(lok.st === 'ok' && lok.dalam !== false) ? '<button type="button">Baca ulang</button>' : '');
        var b = bLok.querySelector('button'); if (b) b.onclick = function () { lok = null; cariLok(); };
        aturKirim();
      }
      function cariLok() { gambarLok(); lokasi(k).then(function (l) { if (sudah) return; lok = l; gambarLok(); }); }
      // lokasi masih dibaca, atau klinik menolak absen dari luar area
      function halangan() { return lain ? '' : !lok ? 'Menunggu lokasi…' : k.tolak_luar && k.lat !== null && !(lok.st === 'ok' && lok.dalam) ? (lok.st === 'ok' ? 'Di luar area klinik' : 'Lokasi wajib aktif') : ''; }
      function aturKirim() {
        var b = aksi.querySelector('.ab-kirim'); if (!b || kirim) return;
        var h = halangan(); b.disabled = !!h; b.querySelector('.t').textContent = h || kirimTeks;
      }

      function modeKamera() {
        img.hidden = true; video.hidden = false; w.classList.remove('tinjau');
        aksi.innerHTML = '<button type="button" class="ab-jepret" disabled aria-label="Ambil foto"></button>' + (k.wajib_foto ? '' : '<button type="button" class="ab-lewati">Lanjut tanpa foto</button>');
        aksi.firstChild.onclick = jepret;
        var l = aksi.querySelector('.ab-lewati'); if (l) l.onclick = function () { matikan(); modeTinjau(); };
      }
      function kamera() {
        modeKamera();
        kata('Menyalakan kamera…');
        w.classList.toggle('belakang', arah !== 'user');
        if (!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) return kata('Browser ini tidak mendukung kamera.', 'awas');
        navigator.mediaDevices.getUserMedia({ video: { facingMode: arah, width: { ideal: 960 }, height: { ideal: 1280 } }, audio: false }).then(function (s) {
          if (sudah || document.hidden || foto) return s.getTracks().forEach(function (t) { t.stop(); });
          stream = s; video.srcObject = s; mulaiKamera = Date.now(); wajah = null;
          return video.play().catch(function () {}).then(function () { kata('Posisikan wajah di dalam bingkai'); periksa(); });
        }).catch(function (e) {
          if (sudah) return;
          kata(e && e.name === 'NotAllowedError' ? 'Izin kamera diblokir. Izinkan kamera untuk Medisafe di pengaturan HP, lalu coba lagi.' : 'Kamera tidak bisa dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.', 'awas');
          aksi.insertAdjacentHTML('afterbegin', '<button type="button" class="m-btn pm-btn ab-ulangi">Coba lagi</button>');
          aksi.querySelector('.ab-jepret').remove();
          aksi.querySelector('.ab-ulangi').onclick = kamera;
        });
      }
      function nilai(d) {
        if (!d.length) return ['Posisikan wajah di dalam bingkai', 0];
        if (d.length > 1) return ['Hanya boleh satu wajah di kamera', 0];
        var b = d[0].box, vw = video.videoWidth, vh = video.videoHeight, sisi = Math.min(vw, vh);
        if (b.width < sisi * .22) return ['Dekatkan wajah ke kamera', 0];
        if (Math.abs(b.x + b.width / 2 - vw / 2) > sisi * .2 || Math.abs(b.y + b.height / 2 - vh / 2) > vh * .25) return ['Geser wajah ke tengah', 0];
        return ['Wajah terlihat. Ketuk tombol untuk foto', 1];
      }
      function periksa() {
        if (sudah || !stream || foto) return;
        var b = aksi.querySelector('.ab-jepret'), lama = Date.now() - mulaiKamera > 12000;
        var lagi = function (n) { jam = setTimeout(periksa, n); };
        // detektor tidak bisa dipakai atau wajah sulit dikenali (masker, cahaya kurang): tetap boleh foto, ditandai untuk HRD
        var bebas = function (t) { wajah = 0; if (b) b.disabled = false; kata(t, 'awas'); };
        var batas = new Promise(function (x, g) { setTimeout(g, 12000); });
        Promise.race([siapDetektor(), batas]).then(function () {
          if (sudah || !stream || foto) return;
          if (!video.videoWidth) return lagi(200);
          return faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: .5 })).then(function (d) {
            if (sudah || !stream || foto) return;
            var h = nilai(d);
            if (h[1]) { wajah = 1; if (b) b.disabled = false; kata(h[0], 'ok'); }
            else if (lama && d.length < 2) bebas(h[0] + ', atau foto apa adanya');
            else { wajah = null; if (b) b.disabled = true; kata(h[0]); }
            lagi(250);
          });
        }).catch(function () { if (sudah || !stream || foto) return; bebas('Posisikan wajah di tengah, lalu ambil foto'); wajah = null; });
      }
      function jepret() {
        var vw = video.videoWidth, vh = video.videoHeight; if (!vw) return;
        // potong tengah 3:4 supaya sama dengan yang terlihat di bingkai
        var t = Math.min(vh, vw * 4 / 3), l = t * 3 / 4, c = document.createElement('canvas'), tanda = wajah;
        c.width = 480; c.height = 640;
        c.getContext('2d').drawImage(video, (vw - l) / 2, (vh - t) / 2, l, t, 0, 0, 480, 640);
        c.toBlob(function (b) {
          if (!b || sudah) return;
          foto = b; wajah = tanda;
          if (navigator.vibrate) navigator.vibrate(30);
          matikan();
          if (alamatFoto) URL.revokeObjectURL(alamatFoto);
          alamatFoto = URL.createObjectURL(b); img.src = alamatFoto; img.hidden = false; video.hidden = true;
          modeTinjau();
        }, 'image/jpeg', .82);
      }
      function modeTinjau() {
        w.classList.add('tinjau');
        kata(foto ? 'Periksa foto sebelum dikirim' : 'Tanpa foto');
        aksi.innerHTML = '<button type="button" class="ab-ulang">' + (foto ? 'Foto ulang' : 'Ambil foto') + '</button><button type="button" class="m-btn pm-btn ab-kirim"><span class="m-spin"></span><span class="t"></span></button>';
        aksi.querySelector('.ab-ulang').onclick = function () { if (kirim) return; foto = null; kamera(); };
        aksi.querySelector('.ab-kirim').onclick = kirimkan;
        aturKirim();
      }
      function kirimkan() {
        if (kirim || halangan()) return;
        kirim = true;
        var b = aksi.querySelector('.ab-kirim');
        if (lain) {
          MS.tombolMuat(b, true, 'Menyimpan…');
          return o.simpan(foto).then(function (r) {
            kirim = false; MS.tombolMuat(b, false, kirimTeks);
            if (sudah) return;
            if (r.ok) { hasil = r.pesan || 'Foto tersimpan.'; return history.back(); }
            MS.tanya({ jenis: 'err', judul: 'Foto belum tersimpan', isi: r.pesan || 'Coba beberapa saat lagi.', ya: 'Mengerti', tidak: null });
          });
        }
        var d = { tipe: o.tipe, perangkat_id: hp.id, perangkat: [hp.model, hp.ket].filter(Boolean).join(' · ') };
        if (foto) { d.foto = foto; if (wajah !== null) d.wajah = wajah; }
        if (lok.st === 'ok') { d.lat = lok.lat; d.lng = lok.lng; d.akurasi = lok.akurasi; }
        MS.tombolMuat(b, true, 'Mengirim…');
        MS.hrd('absen', d).then(function (r) {
          kirim = false;
          MS.tombolMuat(b, false, kirimTeks);
          if (sudah) return;
          if (r.success) { if (navigator.vibrate) navigator.vibrate(60); hasil = r.message || 'Absen tercatat.'; return history.back(); }
          MS.tanya({ jenis: 'err', judul: 'Absen belum tercatat', isi: r.message || 'Coba beberapa saat lagi.', ya: 'Mengerti', tidak: null });
        });
      }

      kamera();
      if (!lain) { if (lok) gambarLok(); else cariLok(); }
      else w.querySelector('.ab-balik').onclick = function () { if (kirim || foto || !stream) return; arah = arah === 'user' ? 'environment' : 'user'; matikan(); kamera(); };
      w.querySelector('.ab-tutup').focus({ preventScroll: true });
    });
  }

  MS.absen = { lokasi: lokasi, teksLokasi: teksLokasi, perangkat: perangkat, buka: buka, meter: meter };
})();
