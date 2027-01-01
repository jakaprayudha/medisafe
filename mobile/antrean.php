<?php $judul = 'Antrean'; $warnaTema = '#f6f9fb'; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-antrean">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" src="icons/icon-192.png" alt="Medisafe">
      <div class="pq-judul">
        <h1 id="mJudul">Antrean</h1>
        <small id="mSub">Hari ini</small>
      </div>
      <button type="button" class="pb-tombol" id="mMuat" aria-label="Muat ulang"></button>
    </header>

    <main class="pb-isi pq-isi">
      <div class="pq-ringkas" id="mRingkas" hidden></div>
      <div class="pq-tab" id="mTab" role="tablist"></div>
      <div class="pq-daftar" id="mDaftar" aria-live="polite"></div>
      <a class="pq-semua" id="mSemua" href="#" hidden></a>
      <p class="pq-waktu" id="mWaktu"></p>
    </main>
  </div>

  <!-- lembar alasan penolakan cuti (HRD) -->
  <div class="pa-lapis" id="mLapis" hidden></div>
  <form class="pa-lembar" id="mFormTolak" novalidate hidden role="dialog" aria-modal="true" aria-labelledby="mTolakJudul">
    <div class="pa-lembar-pegangan"></div>
    <div class="pa-lembar-atas">
      <h2 id="mTolakJudul">Tolak pengajuan</h2>
      <button type="button" class="pb-tombol" id="mTolakTutup" aria-label="Tutup"></button>
    </div>
    <p class="pq-tolak-nama" id="mTolakNama"></p>
    <label class="pm-sr" for="mAlasan">Alasan penolakan</label>
    <textarea class="pq-alasan" id="mAlasan" rows="3" maxlength="255" placeholder="Tulis alasan penolakan (wajib)"></textarea>
    <div class="m-alert" id="mTolakAlert" role="alert"></div>
    <button type="submit" class="m-btn pm-btn pq-btn-tolak" id="mTolakBtn"><span class="m-spin"></span><span class="t">Tolak pengajuan</span></button>
  </form>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      $('mMuat').innerHTML = MS.ikon('segarkan');
      $('mTolakTutup').innerHTML = MS.ikon('tutup');
      $('mSub').textContent = new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
      MS.halaman('r2');

      var tab = (location.hash || '').replace('#', ''), data = null, memuat = false;
      var KERANGKA = new Array(4).join('<div class="pq-item kerangka"><span class="pq-no"></span><span class="pq-teks"><span class="m-skel" style="width:60%"></span><span class="m-skel" style="width:40%;margin-top:8px"></span></span></div>');

      // alamat lengkap: '#tab' saja akan mengacu ke <base href="/mobile/"> sehingga muat ulang/kembali keluar dari halaman ini
      function simpanTab() { history.replaceState(null, '', location.pathname + '#' + tab); }
      function gambarTab() {
        $('mTab').innerHTML = (data.tabs || []).map(function (t) {
          var akt = t.kunci === data.tab;
          return '<button type="button" role="tab" aria-selected="' + akt + '" class="' + (akt ? 'aktif' : '') + '" data-tab="' + MS.esc(t.kunci) + '">'
            + MS.esc(t.label) + (t.jumlah == null ? '' : '<span>' + MS.esc(t.jumlah) + '</span>') + '</button>';
        }).join('');
        $('mTab').hidden = (data.tabs || []).length < 2;
        $('mTab').classList.toggle('banyak', (data.tabs || []).length > 3);
        var pilih = $('mTab').querySelector('.aktif'); if (pilih) $('mTab').scrollLeft = pilih.offsetLeft - ($('mTab').clientWidth - pilih.offsetWidth) / 2;
      }
      function gambarDaftar() {
        var el = $('mDaftar');
        if (!data.item.length) { el.innerHTML = '<div class="pq-kosong">' + MS.ikon('cek') + '<p>' + MS.esc(data.kosong) + '</p></div>'; return; }
        el.innerHTML = data.item.map(function (x) {
          var isi = '<span class="pq-no">' + MS.esc(x.a == null || x.a === '' ? '–' : x.a) + '</span>'
            + '<span class="pq-teks"><b>' + MS.esc(x.b || '-') + '</b><small>' + MS.esc(x.c || '') + '</small></span>'
            + (x.d ? '<span class="pq-kanan">' + MS.esc(x.d) + '</span>' : '')
            + (x.url ? MS.ikon('panah') : '');
          if (x.aksi) {
            return '<div class="pq-item pq-cuti" data-id="' + x.id + '" data-putus="' + MS.esc(x.putus || 'cuti_putus') + '"><div class="pq-baris">' + isi + '</div>'
              + '<div class="pq-aksi"><button type="button" class="pq-tolak" data-aksi="tolak">Tolak</button><button type="button" class="pq-setuju" data-aksi="setuju">Setujui</button></div></div>';
          }
          return x.url ? '<a class="pq-item" href="' + MS.esc(x.url) + '">' + isi + '</a>' : '<div class="pq-item">' + isi + '</div>';
        }).join('');
      }
      function muat(diam) {
        if (memuat) return;
        memuat = true;
        if (!diam) $('mDaftar').innerHTML = KERANGKA;
        $('mMuat').classList.add('putar');
        MS.daftar(tab).then(function (r) {
          memuat = false;
          $('mMuat').classList.remove('putar');
          if (!r || !r.ok) {
            if (!diam || !data) $('mDaftar').innerHTML = '<div class="pq-kosong galat">' + MS.ikon('web') + '<p>' + MS.esc((r && r.pesan) || 'Gagal memuat data.') + '</p><button type="button" class="pa-aktifkan" id="mUlang">Coba lagi</button></div>';
            var u = $('mUlang'); if (u) u.onclick = function () { muat(); };
            return;
          }
          data = r;
          tab = r.tab;
          if (location.hash.replace('#', '') !== tab) simpanTab();
          $('mJudul').textContent = r.judul || 'Antrean';
          var rg = $('mRingkas');
          rg.hidden = !(r.ringkas && r.ringkas.length);
          rg.innerHTML = (r.ringkas || []).map(function (k) { return '<div><small>' + MS.esc(k.label) + '</small><b>' + MS.esc(k.nilai) + '</b></div>'; }).join('');
          gambarTab();
          gambarDaftar();
          var s = $('mSemua');
          s.hidden = !r.semua;
          if (r.semua) { s.href = r.semua; s.innerHTML = r.semua === 'kunjungan' ? MS.ikon('riwayat') + 'Buka semua kunjungan & tanggal lain' : r.semua === 'monitoring' ? MS.ikon('monitor') + 'Buka monitoring antrean' : r.semua === 'faskes' ? MS.ikon('faskes') + 'Buka daftar faskes' : r.semua === 'dashboard' ? MS.ikon('dashboard') + 'Buka dashboard lengkap' : r.semua === 'hrd?m=pengajuan' ? MS.ikon('jam') + 'Buka semua koreksi & lembur' : /^hrd/.test(r.semua) ? MS.ikon('cuti') + 'Buka semua cuti & izin' : r.semua === 'lab' ? MS.ikon('lab') + 'Buka semua permintaan & tanggal lain' : MS.ikon('stetoskop') + 'Buka semua pasien & tanggal lain'; }
          $('mWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        });
      }

      $('mTab').addEventListener('click', function (e) {
        var b = e.target.closest('[data-tab]');
        if (!b || b.getAttribute('data-tab') === tab) return;
        tab = b.getAttribute('data-tab');
        simpanTab();
        memuat = false;
        muat();
      });
      $('mMuat').addEventListener('click', function () { muat(true); });
      // segarkan otomatis tiap 60 detik selama halaman terlihat, dan saat kembali ke aplikasi
      setInterval(function () { if (!document.hidden) muat(true); }, 60000);
      document.addEventListener('visibilitychange', function () { if (!document.hidden && data) muat(true); });

      // ---------- HRD: setujui / tolak (controller/hrd/hrdController.php aksi cuti_putus & pengajuan_putus) ----------
      var lapis = $('mLapis'), lembar = $('mFormTolak'), idTolak = 0, aksiPutus = 'cuti_putus';
      function putus(id, keputusan, catatan) {
        return MS.hrd(aksiPutus, { id: id, keputusan: keputusan, catatan: catatan || '' });
      }
      $('mDaftar').addEventListener('click', function (e) {
        var b = e.target.closest('[data-aksi]');
        if (!b) return;
        var kartu = b.closest('.pq-cuti'), id = +kartu.getAttribute('data-id'), nama = kartu.querySelector('b').textContent;
        aksiPutus = kartu.getAttribute('data-putus');
        if (b.getAttribute('data-aksi') === 'tolak') {
          idTolak = id;
          $('mTolakNama').textContent = nama + ' · ' + kartu.querySelector('small').textContent;
          lapis.hidden = false; lembar.hidden = false;
          requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); });
          return;
        }
        if (!confirm('Setujui pengajuan ' + nama + '?')) return;
        kartu.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
        b.textContent = 'Menyimpan…';
        putus(id, 'disetujui').then(function (r) {
          if (r.success) { MS.toast(r.message || 'Pengajuan disetujui.', 'ok'); memuat = false; muat(true); return; }
          kartu.querySelectorAll('button').forEach(function (x) { x.disabled = false; });
          b.textContent = 'Setujui';
          MS.toast(r.message || 'Gagal menyimpan.', 'err');
        });
      });
      function tutupTolak() {
        lapis.classList.remove('buka'); lembar.classList.remove('buka');
        setTimeout(function () { lapis.hidden = true; lembar.hidden = true; lembar.reset(); MS.alertHapus($('mTolakAlert')); }, 220);
      }
      $('mTolakTutup').addEventListener('click', tutupTolak);
      lapis.addEventListener('click', tutupTolak);
      lembar.addEventListener('submit', function (e) {
        e.preventDefault();
        var al = $('mTolakAlert'), btn = $('mTolakBtn'), alasan = $('mAlasan');
        MS.alertHapus(al);
        if (MS.tandaiKosong([alasan]) || btn.disabled) return;
        MS.tombolMuat(btn, true, 'Menyimpan…');
        putus(idTolak, 'ditolak', alasan.value.trim()).then(function (r) {
          MS.tombolMuat(btn, false, 'Tolak pengajuan');
          if (r.success) { tutupTolak(); MS.toast(r.message || 'Pengajuan ditolak.', 'ok'); memuat = false; muat(true); return; }
          MS.alertSet(al, 'err', r.message || 'Gagal menyimpan.');
        });
      });

      muat();
    })();
  </script>
</body>
</html>
