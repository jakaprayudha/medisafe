// Jadwal dokter mobile (hanya lihat): tujuh hari ke depan, status praktik hari ini, dan jadwal seminggu per dokter. Data: jadwal_data.php.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
  var HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], URUT = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
  var data = null, pilih = MD.hariIni(), cari = '', segar = 0;

  function hari(t) { return HARI[new Date(t + 'T00:00:00Z').getUTCDay()]; }
  function jamKini() { return new Date().toLocaleTimeString('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit' }); }
  function jam(j) { return esc(j.mulai) + ' sampai ' + esc(j.selesai); }
  function lama(m) { return m < 60 ? m + ' menit' : Math.floor(m / 60) + ' jam' + (m % 60 ? ' ' + m % 60 + ' mnt' : ''); }
  function menit(a, b) { return (b.slice(0, 2) - a.slice(0, 2)) * 60 + (b.slice(3) - a.slice(3)); }
  function sama(a, b) { return a.kode === b.kode && a.nama === b.nama; }

  function muat() {
    if (!data) $('kIsi').innerHTML = MD.rangka(2);
    MS.minta('jadwal_data.php').then(function (j) {
      if (j.kode === 401) { MS.sesiHapus(); location.replace('./'); return; }
      if (!j.ok) {
        if (data) return;   // penyegaran di latar gagal: tampilan lama tetap dipakai
        $('kIsi').innerHTML = MD.galat(j.pesan || 'Jadwal gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = muat; return;
      }
      var baru = !data; data = j.jadwal; segar = Date.now();
      if (baru) kerangka(); else daftar();
    });
  }
  function kerangka() {
    if (!data.length) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kalender') + '<p>Belum ada jadwal dokter yang aktif. Jadwal diatur oleh admin klinik.</p></div>'; return; }
    $('kIsi').innerHTML = '<div class="pk-hari" id="jHari" style="margin-top:0" role="group" aria-label="Pilih hari"></div>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari dokter atau poli</span><input type="search" id="jCari" placeholder="Cari dokter atau poli" autocomplete="off" enterkeyhint="search"></label><div id="jDaftar"></div>';
    $('jCari').oninput = function () { cari = this.value.trim().toLowerCase(); daftar(); };
    $('jHari').onclick = function (e) { var b = e.target.closest('[data-t]'); if (b) { pilih = b.getAttribute('data-t'); daftar(); } };
    $('jDaftar').onclick = function (e) { var b = e.target.closest('[data-i]'); if (b) mingguan(data[+b.getAttribute('data-i')]); };
    daftar();
  }
  function daftar() {
    if (!$('jHari')) { if (data.length) kerangka(); return; }
    if (!data.length) return kerangka();
    var kini = MD.hariIni(), j = jamKini();
    if (pilih < kini) pilih = kini;   // aplikasi dibiarkan terbuka melewati tengah malam
    var geser = $('jHari').scrollLeft;
    $('jHari').innerHTML = [0, 1, 2, 3, 4, 5, 6].map(function (n) {
      var t = MD.geser(kini, n), h = hari(t), a = t === pilih;
      return '<button type="button" data-t="' + t + '" class="' + (h === 'Minggu' ? 'minggu' : '') + (a ? ' aktif' : '') + '" aria-pressed="' + a + '" aria-label="' + h + ' ' + MD.tgl(t) + '"><small>' + h.slice(0, 3) + '</small>' + (+t.slice(8)) + '</button>';
    }).join('');
    $('jHari').scrollLeft = geser;
    $('kSub').textContent = (pilih === kini ? 'Hari ini, ' : '') + hari(pilih) + ' ' + MD.tgl(pilih);

    var isi = data.map(function (x, i) { return { x: x, i: i }; }).filter(function (o) { return o.x.hari === hari(pilih) && (!cari || (o.x.nama + ' ' + o.x.poli).toLowerCase().indexOf(cari) >= 0); });
    if (!isi.length) {
      $('jDaftar').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(cari ? 'cari' : 'kalender') + '<p>' + (cari ? 'Tidak ada yang cocok di hari ' + hari(pilih) + '.' : 'Tidak ada dokter praktik di hari ' + hari(pilih) + '.') + '</p></div>'; return;
    }
    var grup = pilih !== kini ? [['', isi]] : [
      ['Sedang praktik', isi.filter(function (o) { return o.x.mulai <= j && j < o.x.selesai; })],
      ['Berikutnya', isi.filter(function (o) { return o.x.mulai > j; })],
      ['Sudah selesai', isi.filter(function (o) { return o.x.selesai <= j; })]];
    $('jDaftar').innerHTML = grup.filter(function (g) { return g[1].length; }).map(function (g) {
      return '<p class="pl-jumlah">' + (g[0] ? g[0] + ', ' : '') + g[1].length + ' jadwal</p><div class="pl-baris">' + g[1].map(function (o) {
        var x = o.x, ket = g[0] === 'Sedang praktik' ? '<br><span style="color:#13795b;font-weight:600">Selesai ' + lama(menit(j, x.selesai)) + ' lagi</span>' : g[0] === 'Berikutnya' ? '<br>Mulai ' + lama(menit(j, x.mulai)) + ' lagi' : '';
        return '<button type="button" class="pd-baris" data-i="' + o.i + '"><span><b>' + esc(x.nama) + '</b><small>' + esc(x.poli || 'Poli belum diisi') + ket + '</small></span><em' + (g[0] === 'Sudah selesai' ? ' style="color:var(--m-muted)"' : '') + '>' + esc(x.mulai) + '<br>' + esc(x.selesai) + '</em>' + MS.ikon('panah') + '</button>';
      }).join('') + '</div>';
    }).join('');
  }
  function mingguan(d) {
    var punya = data.filter(function (x) { return sama(x, d); }), kini = hari(MD.hariIni());
    var poli = punya.map(function (x) { return x.poli; }).filter(function (p, i, a) { return p && a.indexOf(p) === i; });
    ML.buka(d.nama, '<p class="pk-ket">' + esc(poli.join(', ') || 'Poli belum diisi') + '</p><dl class="pl-rinci">' + URUT.map(function (h) {
      var a = punya.filter(function (x) { return x.hari === h; });
      return '<div><dt>' + h + (h === kini ? ' (hari ini)' : '') + '</dt><dd>' + (a.length ? a.map(function (x) { return jam(x) + (poli.length > 1 && x.poli ? '<br><small>' + esc(x.poli) + '</small>' : ''); }).join('<br>') : '<span style="color:var(--m-muted);font-weight:400">Tidak praktik</span>') + '</dd></div>';
    }).join('') + '</dl>');
  }

  $('kKembali').innerHTML = MS.ikon('kembali');
  $('kKembali').onclick = function () { if (history.length > 1 && document.referrer.indexOf(location.origin) === 0) history.back(); else location.href = 'home'; };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('jadwal').then(function (u) {
    if (!u) { $('kIsi').innerHTML = MD.galat('Tidak ada koneksi internet.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = function () { location.reload(); }; return; }
    muat();
    // status "sedang praktik" ikut jam; data diambil ulang tiap 10 menit
    setInterval(function () { if (document.hidden || !data || ML.terbuka()) return; if (Date.now() - segar > 6e5) muat(); else if (data.length) daftar(); }, 30000);
  });
})();
