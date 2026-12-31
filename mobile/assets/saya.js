// Kepegawaian saya: jadwal 7 hari, cuti & izin, slip gaji. API & aturan sama dengan module/admin/hrd_saya di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc, rp = MD.rp, API = '../controller/hrd/hrdController', D = null;
  var JENIS = { cuti_tahunan: 'Cuti tahunan', cuti_khusus: 'Cuti khusus', izin: 'Izin', sakit: 'Sakit' }, STATUS = { diajukan: ['Menunggu', 'kuning'], disetujui: ['Disetujui', 'hijau'], ditolak: ['Ditolak', 'merah'], dibatalkan: ['Dibatalkan', ''] };
  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  function minta(o) { return MS.minta(o ? API : API + '?aksi=saya', o ? { data: o } : undefined).then(function (j) { if (j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); } return j; }); }
  function kirim(d) { return minta(d).then(function (j) { return { ok: j.success === true, pesan: j.message || j.pesan }; }); }
  function namaBulan(p) { return BULAN[+String(p).slice(5, 7) - 1] + ' ' + String(p).slice(0, 4); }
  function jam(t) { return String(t || '').slice(0, 5); }
  function muat() {
    if (!D) $('kIsi').innerHTML = MD.rangka(2);
    return minta().then(function (j) {
      if (!j.success) { if (D) return MS.toast(j.message || j.pesan, 'err'); $('kIsi').innerHTML = MD.galat(j.message || j.pesan || 'Data gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = muat; return; }
      if (!j.terdaftar) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('pegawai') + '<p>Akun Anda belum ditautkan ke data pegawai. Hubungi HRD atau admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
      D = j; gambar();
    });
  }
  function gambar() {
    var s = D.saldo_cuti, h = String(D.server_waktu).slice(0, 10), peta = {}, hari = [];
    D.jadwal.forEach(function (x) { peta[x.tanggal] = x; });
    for (var i = 0; i < 7; i++) hari.push(MD.geser(h, i));
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="ks-total"><span>Sisa cuti tahunan ' + h.slice(0, 4) + '</span><b>' + (s.kuota - s.pakai) + ' <small style="font-size:15px;font-weight:500;letter-spacing:0">dari ' + s.kuota + ' hari</small></b></div>' + (+s.tunggu ? '<p class="pk-ket">' + s.tunggu + ' hari menunggu persetujuan.</p>' : '') + '<button type="button" class="kl-tambah" id="sAjukan">' + MS.ikon('tambah') + 'Ajukan cuti atau izin</button></section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Pengajuan</h2></div>' + (D.cuti.length ? D.cuti.map(function (c, i) {
        var t = STATUS[c.status] || [c.status, ''];
        return '<button type="button" class="pd-baris" data-c="' + i + '"><span><b>' + esc(JENIS[c.jenis] || c.jenis) + ', ' + c.hari + ' hari</b><small>' + MD.jarak(c.tgl_mulai, c.tgl_selesai) + '</small></span><em class="' + t[1] + '">' + esc(t[0]) + '</em>' + MS.ikon('panah') + '</button>';
      }).join('') : MD.kosong('Belum ada pengajuan.')) + '</section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Jadwal 7 hari</h2></div>' + hari.map(function (t, i) {
        var x = peta[t], n = HARI[new Date(t + 'T12:00:00').getDay()];
        return '<div class="pd-baris"><span><b>' + (i === 0 ? 'Hari ini' : i === 1 ? 'Besok' : n) + '</b><small>' + (i < 2 ? n + ', ' : '') + MD.tgl(t, false) + '</small></span><em style="font-weight:' + (x && x.kode ? 700 : 400) + '">' + (x ? x.kode ? esc(x.nama) + '<i class="ob-saldo">' + jam(x.jam_masuk) + ' sampai ' + jam(x.jam_pulang) + '</i>' : 'Libur' : 'Belum dijadwalkan') + '</em></div>';
      }).join('') + '</section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Slip gaji</h2></div>' + (D.slip.length ? D.slip.map(function (x) { return '<button type="button" class="pd-baris" data-slip="' + x.id + '" data-nama="' + esc(namaBulan(x.periode)) + '"><span><b>' + esc(namaBulan(x.periode)) + '</b></span><em>' + rp(x.gaji_bersih) + '</em>' + MS.ikon('panah') + '</button>'; }).join('') : MD.kosong('Belum ada slip gaji.')) + '</section>';
    $('sAjukan').onclick = ajukan;
    $('kIsi').querySelectorAll('[data-c]').forEach(function (b) { b.onclick = function () { lihat(D.cuti[+b.getAttribute('data-c')]); }; });
    $('kIsi').querySelectorAll('[data-slip]').forEach(function (b) { b.onclick = function () { ML.cetak('../module/admin/hrd_slip?id=' + b.getAttribute('data-slip'), 'Slip gaji ' + b.getAttribute('data-nama')); }; });
  }
  function lihat(c) {
    var b = ML.buka(JENIS[c.jenis] || c.jenis, '<dl class="ks-rinci">' + [['Status', (STATUS[c.status] || [c.status])[0]], ['Tanggal', MD.jarak(c.tgl_mulai, c.tgl_selesai)], ['Lama', c.hari + ' hari'], ['Alasan', c.alasan], ['Diputuskan oleh', c.diputuskan_oleh], ['Catatan', c.catatan]].filter(function (x) { return x[1]; }).map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl>'
      + (c.status === 'diajukan' ? '<button type="button" class="pk-hapus" data-batal>Batalkan pengajuan</button>' : '')).querySelector('[data-batal]');
    if (b) b.onclick = function () {
      MS.tanya({ judul: 'Batalkan pengajuan?', isi: JENIS[c.jenis] + ', ' + MD.jarak(c.tgl_mulai, c.tgl_selesai), jenis: 'awas', ya: 'Batalkan', tidak: 'Tidak', bahaya: true }).then(function (ya) {
        if (ya) kirim({ aksi: 'cuti_batal', id: c.id }).then(function (h) { MS.toast(h.pesan || 'Gagal membatalkan.', h.ok ? 'ok' : 'err'); if (h.ok) { ML.tutup(); muat(); } });
      });
    };
  }
  function ajukan() {
    var F = ML.el, s = D.saldo_cuti, h = MD.hariIni();
    ML.buka('Ajukan cuti atau izin', ML.pilihan('Jenis', 'jenis', 'cuti_tahunan', Object.keys(JENIS).map(function (k) { return [k, JENIS[k]]; })) + ML.dua(ML.isian('Mulai', 'tgl_mulai', h, { tipe: 'date', wajib: 1 }), ML.isian('Selesai', 'tgl_selesai', h, { tipe: 'date', wajib: 1 })) + '<p class="pk-ket" id="sInfo" role="status"></p>' + ML.area('Alasan', 'alasan', '', { maks: 500, wajib: 1 }) + ML.peringatan() + ML.tombol('Kirim pengajuan'), function () {
      var d = ML.nilai(F);
      if (!d.tgl_mulai) return ML.salah(F, 'tgl_mulai', 'Isi tanggal mulai.');
      if (!d.tgl_selesai || d.tgl_selesai < d.tgl_mulai) return ML.salah(F, 'tgl_selesai', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
      if (!d.alasan) return ML.salah(F, 'alasan', 'Isi alasan.');
      d.aksi = 'cuti_ajukan';
      ML.proses(F, function () { return kirim(d); }, function (r) { ML.tutup(); MS.toast(r.pesan, 'ok'); muat(); });
    }, true);
    function info() {
      if (!$('sInfo')) return;
      var d = ML.nilai(F), n = d.tgl_mulai && d.tgl_selesai >= d.tgl_mulai ? MD.lama(d.tgl_mulai, d.tgl_selesai) : 0;
      $('sInfo').textContent = (n ? n + ' hari kalender. ' : '') + (d.jenis === 'cuti_tahunan' ? 'Sisa cuti tahunan ' + (s.kuota - s.pakai - s.tunggu) + ' hari.' : '');
    }
    F.querySelectorAll('select,input').forEach(function (e) { e.addEventListener('change', function () { MS.alertHapus(F.querySelector('[data-alert]')); info(); }); }); info();
  }
  window.addEventListener('popstate', function () { ML.tutupCetak(); });
  $('kKembali').innerHTML = MS.ikon('kembali');
  $('kKembali').onclick = function () { if (history.length > 1 && document.referrer.indexOf(location.origin) === 0) history.back(); else location.href = 'home'; };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('home').then(function (u) {
    if (!u) { $('kIsi').innerHTML = MD.galat('Tidak ada koneksi internet.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = function () { location.reload(); }; return; }
    $('kSub').textContent = u.nama || '\u00a0';
    muat();
  });
})();
