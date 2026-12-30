<?php $judul = 'Absensi'; require __DIR__ . '/_kepala.php'; ?>
<body>
  <div class="m-app dalam">
    <header class="m-hero" style="text-align:center;padding-bottom:52px">
      <div class="m-merek"><img src="icons/icon-192.png" alt=""><span>Medisafe</span></div>
      <div class="m-jam" id="mJam">--:--:--</div>
      <div class="m-tanggal" id="mTanggal">&nbsp;</div>
      <div class="m-shift" id="mShift" hidden></div>
    </header>

    <main class="m-sheet">
      <div id="mIsi">
        <div class="m-kartu"><div class="m-kosong"><span class="m-skel" style="width:60%"></span></div></div>
      </div>
    </main>
  </div>
  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      var TZ = 'Asia/Jakarta', selisih = 0, data = null, sibuk = false;
      var HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
      var STATUS = { hadir: 'Hadir', izin: 'Izin', sakit: 'Sakit', cuti: 'Cuti', alpa: 'Alpa', libur: 'Libur' };
      var jam = function (t) { return t ? String(t).substr(11, 5) : '--:--'; };
      var tglWib = function (s) { return new Date(String(s).replace(' ', 'T') + '+07:00'); };

      // jam mengikuti waktu server (WIB), bukan jam HP
      function detak() {
        var d = new Date(Date.now() + selisih);
        $('mJam').textContent = d.toLocaleTimeString('id-ID', { timeZone: TZ, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }).replace(/\./g, ':');
        $('mTanggal').textContent = d.toLocaleDateString('id-ID', { timeZone: TZ, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      }
      detak(); setInterval(detak, 1000);

      function render() {
        var r = data, isi = $('mIsi');
        if (!r.success) { isi.innerHTML = '<div class="m-kartu"><div class="m-kosong">' + MS.esc(r.message || 'Gagal memuat absensi.') + '</div></div>'; return; }
        if (!r.terdaftar) {
          isi.innerHTML = '<div class="m-kartu"><div class="m-kosong">' + MS.ikon('pegawai') + '<br><b>Akun belum terdaftar sebagai pegawai aktif</b><br>'
            + (/^(console|administrator)$/.test((MS.user || {}).role || '') ? 'Akun jenis ini tidak memakai absensi.' : 'Data pegawai Anda dinonaktifkan atau belum dibuat. Hubungi HRD/admin klinik (menu HRD → Pegawai).') + '</div></div>';
          return;
        }
        var buka = r.absen_terbuka, hi = r.hari_ini, sh = r.shift_hari_ini;
        if (sh) { $('mShift').hidden = false; $('mShift').innerHTML = MS.ikon('jam') + 'Shift ' + MS.esc(sh.nama) + ' · ' + String(sh.jam_masuk).substr(0, 5) + '–' + String(sh.jam_pulang).substr(0, 5); }
        else { $('mShift').hidden = false; $('mShift').innerHTML = MS.ikon('jam') + 'Tidak ada jadwal shift hari ini'; }

        var mode = buka ? 'pulang' : (hi ? 'selesai' : 'masuk');
        var label = { masuk: 'Absen Masuk', pulang: 'Absen Pulang', selesai: 'Sudah Absen' }[mode];
        var ket = mode === 'masuk' ? 'Ketuk tombol saat tiba di klinik.'
          : mode === 'pulang' ? 'Masuk pukul ' + jam(buka.jam_masuk) + (buka.tanggal !== String(r.server_waktu).substr(0, 10) ? ' (kemarin)' : '') + '. Ketuk saat selesai bertugas.'
          : (hi.jam_masuk ? 'Absensi hari ini lengkap. Terima kasih!' : 'Hari ini tercatat sebagai ' + (STATUS[hi.status] || hi.status) + ' oleh HRD.');
        var masukRow = buka || hi;
        var telat = masukRow && +masukRow.telat_menit > 0 ? '<em class="telat">Terlambat ' + masukRow.telat_menit + ' menit</em>' : (masukRow && masukRow.jam_masuk ? '<em>Tepat waktu</em>' : '<em>Belum</em>');

        var h = '';
        if (!r.ip_boleh) h += '<div class="m-peringatan">' + MS.ikon('lokasi') + '<div>Absen hanya bisa dari <b>jaringan Wi-Fi klinik</b>. Sambungkan HP ke Wi-Fi klinik lalu muat ulang. (IP Anda: ' + MS.esc(r.ip) + ')</div></div>';
        h += '<div class="m-kartu"><div class="m-tombol-absen"><button type="button" id="mAbsen" class="' + mode + '"' + (mode === 'selesai' || !r.ip_boleh ? ' disabled' : '') + '>'
          + MS.ikon('absen') + '<span>' + label + '</span></button><p>' + MS.esc(ket) + '</p></div>'
          + '<div class="m-dua"><div><span>Masuk</span><b>' + jam(masukRow && masukRow.jam_masuk) + '</b>' + telat + '</div>'
          + '<div><span>Pulang</span><b>' + jam(hi && hi.jam_pulang) + '</b><em>' + (hi && hi.jam_pulang ? 'Tercatat' : 'Belum') + '</em></div></div></div>';

        var rk = r.rekap || {};
        h += '<div class="m-judul-seksi">Rekap bulan ini</div><div class="m-kartu"><div class="m-rekap">'
          + '<div class="hijau"><b>' + (rk.hadir || 0) + '</b><span>Hadir</span></div>'
          + '<div class="oranye"><b>' + (rk.telat_kali || 0) + '</b><span>Telat</span></div>'
          + '<div class="biru"><b>' + ((+rk.izin || 0) + (+rk.sakit || 0) + (+rk.cuti || 0)) + '</b><span>Izin/Cuti</span></div>'
          + '<div class="merah"><b>' + (rk.alpa || 0) + '</b><span>Alpa</span></div></div></div>';

        if ((r.jadwal || []).length) {
          var hariIni = String(r.server_waktu).substr(0, 10);
          h += '<div class="m-judul-seksi">Jadwal 7 hari</div><div class="m-jadwal">' + r.jadwal.map(function (j) {
            var d = new Date(j.tanggal + 'T12:00:00'); // tanggal saja: hari dalam minggu tidak tergantung zona waktu
            return '<div class="' + (j.tanggal === hariIni ? 'ini' : '') + '" style="--w:' + MS.esc(j.warna || '#c9d1db') + '"><small>' + HARI[d.getDay()] + '</small><b>' + +j.tanggal.substr(8, 2) + '</b><span>' + MS.esc(j.nama ? (j.kode || j.nama) : 'Libur') + '</span></div>';
          }).join('') + '</div>';
        }

        var rw = r.riwayat || [];
        h += '<div class="m-judul-seksi">Riwayat bulan ini <small>' + rw.length + ' hari</small></div><div class="m-kartu">';
        if (!rw.length) h += '<div class="m-kosong">Belum ada absensi bulan ini.</div>';
        else h += '<ul class="m-riwayat">' + rw.map(function (a) {
          var d = new Date(a.tanggal + 'T00:00:00'), kelas = a.status === 'hadir' && +a.telat_menit > 0 ? 'telat' : a.status;
          var lbl = kelas === 'telat' ? 'Telat ' + a.telat_menit + 'm' : (STATUS[a.status] || a.status);
          return '<li><div class="m-tgl"><b>' + d.getDate() + '</b><small>' + HARI[d.getDay()] + '</small></div><div class="isi">'
            + (a.jam_masuk ? jam(a.jam_masuk) + ' – ' + jam(a.jam_pulang) : (MS.esc(a.keterangan) || '—'))
            + '<small>' + MS.esc(a.shift ? 'Shift ' + a.shift : 'Tanpa shift') + '</small></div><span class="m-label ' + kelas + '">' + MS.esc(lbl) + '</span></li>';
        }).join('') + '</ul>';
        h += '</div>';
        isi.innerHTML = h;

        var b = $('mAbsen');
        if (b && !b.disabled) b.addEventListener('click', absen);
      }

      function muat() {
        return MS.hrd('saya').then(function (r) {
          data = r;
          if (r.tertaut_otomatis) MS.toast('Akun Anda otomatis didaftarkan sebagai pegawai. Silakan absen.', 'ok');
          if (r.server_waktu) selisih = tglWib(r.server_waktu).getTime() - Date.now();
          render();
        });
      }

      function absen() {
        if (sibuk || !data) return;
        var tipe = data.absen_terbuka ? 'pulang' : 'masuk';
        if (tipe === 'pulang' && !confirm('Absen pulang sekarang?')) return;
        sibuk = true;
        var b = $('mAbsen');
        b.classList.add('loading'); b.disabled = true;
        MS.hrd('absen', { tipe: tipe }).then(function (r) {
          sibuk = false;
          if (r.success) { if (navigator.vibrate) navigator.vibrate(60); MS.toast(r.message || 'Absen tercatat.', 'ok'); }
          else MS.toast(r.message || 'Gagal absen.', 'err');
          muat();
        });
      }

      MS.halaman('absensi').then(function (u) { MS.user = u; return muat(); });
    })();
  </script>
</body>
</html>
