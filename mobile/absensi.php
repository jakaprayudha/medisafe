<?php $judul = 'Absensi'; $warnaTema = '#f6f9fb'; $gaya = ['laporan', 'kelola', 'periksa', 'absen']; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-absensi">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" src="icons/icon-192.png" alt="Medisafe">
      <div class="pq-judul"><h1>Absensi</h1><small id="mTanggal">&nbsp;</small></div>
      <button type="button" class="pb-tombol" id="mMuat" aria-label="Muat ulang"></button>
    </header>
    <main class="pb-isi" id="mIsi">
      <section class="ph-panel ab-utama"><span class="m-skel" style="width:45%;margin:0 auto"></span><span class="m-skel" style="width:65%;height:40px;margin:14px auto"></span><span class="m-skel" style="width:100%;height:50px;margin-top:18px"></span></section>
    </main>
  </div>
  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/lembar.js?v=<?= $v ?>"></script>
  <script src="assets/absen.js?v=<?= $v ?>"></script>
  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
      var TZ = 'Asia/Jakarta', selisih = 0, data = null, lok = null, hp = null, bulan = '';
      var HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
      var STATUS = { hadir: 'Hadir', izin: 'Izin', sakit: 'Sakit', cuti: 'Cuti', alpa: 'Alpa', libur: 'Libur' };
      var jam = function (t) { return t ? String(t).substr(11, 5) : '--:--'; };
      $('mMuat').innerHTML = MS.ikon('segarkan');

      // jam mengikuti waktu server (WIB), bukan jam HP
      function detak() {
        var d = new Date(Date.now() + selisih), el = $('mJam');
        $('mTanggal').textContent = d.toLocaleDateString('id-ID', { timeZone: TZ, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        if (!el) return;
        var t = d.toLocaleTimeString('id-ID', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).replace(/\./g, ':');
        el.innerHTML = t.slice(0, 5) + '<small>' + t.slice(5) + '</small>';
      }
      detak(); setInterval(detak, 1000);

      function kosong(ikon, judul, ket, ulang) {
        $('mIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon(ikon) + '<b>' + esc(judul) + '</b><p>' + esc(ket) + '</p>' + (ulang ? '<button type="button" class="pa-aktifkan" id="mUlang">Coba lagi</button>' : '') + '</div>';
        if (ulang) $('mUlang').onclick = muat;
      }
      function foto(b, nama) { return b && +b.ada_foto ? '<img loading="lazy" alt="Foto absen ' + nama + '" src="../controller/hrd/hrdController.php?aksi=absensi_foto&amp;id=' + +b.id + '">' : ''; }
      function letak(b) { return b && b.jarak !== null ? (+b.dalam_area ? 'Di area klinik' : MS.absen.meter(+b.jarak) + ' dari klinik') : 'Tercatat'; }

      function render() {
        var r = data;
        if (!r.success) return kosong('web', 'Absensi gagal dimuat', r.message || 'Coba beberapa saat lagi.', true);
        if (!r.terdaftar) return kosong('pegawai', 'Akun belum terdaftar sebagai pegawai aktif',
          /^(console|administrator)$/.test((MS.user || {}).role || '') ? 'Akun jenis ini tidak memakai absensi.' : 'Data pegawai Anda dinonaktifkan atau belum dibuat. Hubungi HRD atau admin klinik.');
        var buka = r.absen_terbuka, hi = r.hari_ini, sh = r.shift_hari_ini, k = r.klinik, bk = r.bukti || {}, hariIni = String(r.server_waktu).substr(0, 10);
        var mode = buka ? 'pulang' : hi ? 'selesai' : 'masuk', baris = buka || hi;
        var ket = mode === 'masuk' ? 'Foto wajah dan lokasi dicatat saat absen.'
          : mode === 'pulang' ? (buka.tanggal !== hariIni ? 'Anda masuk kemarin pukul ' + jam(buka.jam_masuk) + ' dan belum absen pulang.' : 'Selamat bertugas. Absen pulang saat selesai.')
          : hi.jam_masuk ? '' : 'Hari ini dicatat HRD sebagai ' + (STATUS[hi.status] || hi.status) + '.';

        var h = '<section class="ph-panel ab-utama"><span class="ab-shift">' + MS.ikon('jam') + (sh ? 'Shift ' + esc(sh.nama) + ' · ' + String(sh.jam_masuk).substr(0, 5) + '–' + String(sh.jam_pulang).substr(0, 5) : 'Tidak ada jadwal shift hari ini') + '</span>'
          + '<div class="ab-jam" id="mJam"></div>' + (ket ? '<p class="ab-ket">' + esc(ket) + '</p>' : '')
          + (mode === 'selesai' ? (hi.jam_masuk ? '<div class="ab-selesai">' + MS.ikon('cekbulat', 'ik', 'fill') + 'Absensi hari ini lengkap</div>' : '')
            : '<button type="button" class="m-btn pm-btn ' + mode + '" id="mAbsen"' + (r.ip_boleh ? '' : ' disabled') + '>' + MS.ikon('kamera') + '<span class="t">Absen ' + mode + '</span></button>')
          + (r.ip_boleh ? '' : '<p class="ab-ket merah">Absen hanya bisa dari Wi-Fi klinik. Sambungkan HP ke Wi-Fi klinik lalu muat ulang (IP Anda ' + esc(r.ip) + ').</p>')
          + (mode !== 'pulang' && (r.lupa_pulang || []).length ? '<a class="pk-awas" style="display:block;text-align:left;text-decoration:none" href="saya?koreksi=' + r.lupa_pulang[0].tanggal + '">Anda belum absen pulang pada ' + MD.tgl(r.lupa_pulang[0].tanggal) + '. <b>Ajukan koreksi</b></a>' : '')
          + '<div class="ab-dua"><div>' + foto(bk.masuk, 'masuk') + '<div><span>Masuk</span><b>' + jam(baris && baris.jam_masuk) + '</b>'
          + (baris && +baris.telat_menit > 0 ? '<em class="telat">Telat ' + +baris.telat_menit + ' menit</em>' : '<em>' + (baris && baris.jam_masuk ? letak(bk.masuk) : 'Belum') + '</em>') + '</div></div>'
          + '<div>' + foto(bk.pulang, 'pulang') + '<div><span>Pulang</span><b>' + jam(baris && baris.jam_pulang) + '</b><em>' + (baris && baris.jam_pulang ? letak(bk.pulang) : 'Belum') + '</em></div></div></div></section>';

        h += '<section class="ab-info"><button type="button" class="ab-baris" id="mLokasi"></button>'
          + '<div class="ab-baris"><span>' + MS.ikon('hp') + '</span><div><b>' + esc(hp.model) + '</b><small>' + esc(hp.ket) + '</small></div></div></section>';

        var rk = r.rekap || {};
        h += '<h2 class="pb-seksi">Bulan ini</h2><section class="ph-panel ab-rekap" style="margin-top:0"><div><b>' + (+rk.hadir || 0) + '</b><span>Hadir</span></div>'
          + '<div class="' + (+rk.telat_kali ? 'telat' : '') + '"><b>' + (+rk.telat_kali || 0) + '</b><span>Telat</span></div>'
          + '<div><b>' + ((+rk.izin || 0) + (+rk.sakit || 0) + (+rk.cuti || 0)) + '</b><span>Izin/cuti</span></div>'
          + '<div class="' + (+rk.alpa ? 'alpa' : '') + '"><b>' + (+rk.alpa || 0) + '</b><span>Alpa</span></div></section>';

        if ((r.jadwal || []).length) {
          h += '<h2 class="pb-seksi">Jadwal 7 hari</h2><section class="ph-panel" style="margin-top:0;padding:10px"><div class="ab-minggu" style="margin:0">' + r.jadwal.map(function (j) {
            var d = new Date(j.tanggal + 'T12:00:00'); // tanggal saja: hari dalam minggu tidak tergantung zona waktu
            return '<div class="' + (j.tanggal === hariIni ? 'ini' : '') + (j.nama ? '' : ' libur') + '"><small>' + HARI[d.getDay()] + '</small><b>' + +j.tanggal.substr(8, 2) + '</b><span>' + esc(j.nama ? (j.kode || j.nama) : 'Libur') + '</span></div>';
          }).join('') + '</div></section>';
        }

        h += '<h2 class="pb-seksi">Riwayat</h2><div class="pk-geser"><button type="button" data-g="-1" aria-label="Bulan sebelumnya">' + MS.ikon('kembali') + '</button><label><span id="mBulan"></span></label><button type="button" data-g="1" aria-label="Bulan berikutnya">' + MS.ikon('panah') + '</button></div>'
          + '<div id="mRiwayat" style="margin-top:12px"></div><div class="pk-dua"><button type="button" id="mUnduh">Unduh laporan</button><button type="button" id="mKoreksi">Ajukan koreksi</button></div>';
        $('mIsi').innerHTML = h;
        if (!bulan) bulan = hariIni.slice(0, 7);
        riwayat();
        document.querySelectorAll('[data-g]').forEach(function (b) { b.onclick = function () {
          var d = new Date(bulan + '-01T00:00:00Z'); d.setUTCMonth(d.getUTCMonth() + +b.getAttribute('data-g'));
          bulan = d.toISOString().slice(0, 7); riwayat();
        }; });
        $('mKoreksi').onclick = function () { location.href = 'saya?koreksi=' + hariIni; };
        $('mUnduh').onclick = function () {
          var akhir = new Date(Date.UTC(+bulan.slice(0, 4), +bulan.slice(5), 0)).getUTCDate();
          ML.laporan('Absensi ' + namaBulan(), { jenis: 'rincian', saya: 1, dari: bulan + '-01', sampai: bulan + '-' + akhir });
        };
        detak(); gambarLokasi();
        $('mLokasi').onclick = bacaLokasi;
        var b = $('mAbsen'); if (b) b.onclick = function () { absen(mode); };
      }

      // riwayat per bulan: bulan ini sudah ikut di data utama, bulan lain diambil saat dibuka
      function namaBulan() { return new Date(bulan + '-15T12:00:00Z').toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }); }
      function riwayat() {
        var kini = String(data.server_waktu).slice(0, 7), minta = bulan, el = $('mRiwayat');
        $('mBulan').textContent = namaBulan(); document.querySelector('[data-g="1"]').disabled = bulan >= kini;
        if (bulan === kini) return tampilRiwayat(data.riwayat || []);
        el.innerHTML = '<section class="ph-panel" style="margin-top:0"><span class="m-skel" style="width:70%"></span></section>';
        fetch('../controller/hrd/hrdController.php?aksi=riwayat&bulan=' + bulan, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } }).then(function (r) { return r.json(); }).catch(function () { return { success: false, message: 'Riwayat gagal dimuat. Periksa koneksi internet.' }; }).then(function (j) {
          if (minta !== bulan || $('mRiwayat') !== el) return;
          if (j.success) tampilRiwayat(j.riwayat); else el.innerHTML = '<section class="ph-panel" style="margin-top:0"><p class="m-kosong">' + esc(j.message) + '</p></section>';
        });
      }
      function tampilRiwayat(rw) {
        var h = '<section class="ph-panel" style="margin-top:0;padding:6px 18px">';
        h += !rw.length ? '<p class="m-kosong">Belum ada absensi pada bulan ini.</p>' : '<ul class="m-riwayat">' + rw.map(function (a) {
          var d = new Date(a.tanggal + 'T12:00:00'), telat = a.status === 'hadir' && +a.telat_menit > 0;
          return '<li><div class="m-tgl"><b>' + d.getDate() + '</b><small>' + HARI[d.getDay()] + '</small></div><div class="isi">'
            + (a.jam_masuk ? jam(a.jam_masuk) + ' – ' + jam(a.jam_pulang) : (esc(a.keterangan) || '–'))
            + '<small>' + esc(a.shift ? 'Shift ' + a.shift : 'Tanpa shift') + '</small></div><span class="m-label ' + (telat ? 'telat' : esc(a.status)) + '">' + (telat ? 'Telat ' + +a.telat_menit + ' mnt' : esc(STATUS[a.status] || a.status)) + '</span></li>';
        }).join('') + '</ul>';
        $('mRiwayat').innerHTML = h + '</section>';
      }

      function gambarLokasi() {
        var el = $('mLokasi'); if (!el) return;
        var t = MS.absen.teksLokasi(lok, data.klinik);
        el.className = 'ab-baris ' + t.kelas;
        el.innerHTML = '<span>' + MS.ikon('lokasi') + '</span><div><b>' + esc(t.judul) + '</b><small>' + esc(t.ket) + '</small></div><i>' + (lok ? (lok.st === 'cari' ? '' : 'Perbarui') : 'Periksa') + '</i>';
      }
      function bacaLokasi() {
        if (lok && lok.st === 'cari') return;
        lok = { st: 'cari' }; gambarLokasi();
        MS.absen.lokasi(data.klinik).then(function (l) { lok = l; gambarLokasi(); });
      }

      function muat() {
        $('mMuat').classList.add('putar');
        return Promise.all([MS.hrd('saya'), hp || MS.absen.perangkat()]).then(function (x) {
          $('mMuat').classList.remove('putar');
          var r = x[0], awal = !data; hp = x[1];
          if (!r.success && data && data.success) return MS.toast(r.message || 'Gagal memuat ulang.', 'err');
          data = r;
          if (r.tertaut_otomatis) MS.toast('Akun Anda otomatis didaftarkan sebagai pegawai. Silakan absen.', 'ok');
          if (r.server_waktu) selisih = new Date(r.server_waktu.replace(' ', 'T') + '+07:00').getTime() - Date.now();
          render();
          // izin sudah pernah diberikan: langsung baca lokasi; kalau belum, tunggu pengguna mengetuk
          if (awal && r.terdaftar && navigator.permissions) navigator.permissions.query({ name: 'geolocation' }).then(function (p) { if (p.state === 'granted') bacaLokasi(); }).catch(function () {});
        });
      }
      function absen(tipe) {
        MS.absen.buka({ tipe: tipe, klinik: data.klinik, lokasi: lok, perangkat: hp }).then(function (pesan) {
          if (!pesan) return;
          MS.toast(pesan, 'ok');
          muat();
        });
      }
      $('mMuat').onclick = muat;
      MS.halaman('absensi').then(function (u) { MS.user = u; return muat(); });
    })();
  </script>
</body>
</html>
