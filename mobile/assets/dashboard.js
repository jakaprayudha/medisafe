// Dashboard mobile admin klinik & superadmin. Sumber data sama dengan dashboard web (controller/dashboard/*).
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
  var BIRU = '#51ade5', MAGENTA = '#d90f70', ABU = '#9aa8b6';
  var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  var HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'], HARI_P = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
  var pusat = false, user = null, urut = 0, data = null, siap = false, opsi = { poli: [], penjamin: [] };
  var grafik = {}, modeTren = 'kunjungan', modeRamai = 'jam', terakhir = 0;

  // ---------- format ----------
  function ang(n) { return (+n || 0).toLocaleString('id-ID', { maximumFractionDigits: 1 }); }
  function rp(n) { return 'Rp ' + Math.round(+n || 0).toLocaleString('id-ID'); }
  function rpP(n) {
    n = +n || 0;
    var a = Math.abs(n), f = function (x, s) { return 'Rp ' + x.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + s; };
    return a >= 1e9 ? f(n / 1e9, ' M') : a >= 1e6 ? f(n / 1e6, ' jt') : a >= 1e3 ? f(Math.round(n / 1e3), ' rb') : rp(n);
  }
  function pct(a, b) { return b ? Math.round(a / b * 1000) / 10 : 0; }
  function pc(a, b) { return ang(pct(a, b)) + '%'; }
  function tgl(t, tahun) { var p = String(t).split('-'); return +p[2] + ' ' + BLN[+p[1] - 1] + (tahun === false ? '' : ' ' + p[0]); }
  function jarak(a, b) { return a === b ? tgl(a) : tgl(a, a.slice(0, 4) !== b.slice(0, 4)) + ' – ' + tgl(b); }
  function dua(n) { return String(n).padStart(2, '0'); }

  // ---------- periode ----------
  function hariIni() { return new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' }); }   // server juga WIB
  function geser(t, n) { var d = new Date(t + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
  function lama(a, b) { return Math.round((new Date(b) - new Date(a)) / 864e5) + 1; }
  function periode(k) {
    var h = hariIni(), awal = h.slice(0, 8) + '01';
    switch (k) {
      case 'hari': return [h, h];
      case 'minggu': return [geser(h, -((new Date(h + 'T00:00:00Z').getUTCDay() + 6) % 7)), h];
      case '7': return [geser(h, -6), h];
      case '30': return [geser(h, -29), h];
      case 'bulan': return [awal, h];
      case 'lalu': var x = geser(awal, -1); return [x.slice(0, 8) + '01', x];
      case 'tahun': return [h.slice(0, 4) + '-01-01', h];
    }
  }
  var PILIHAN = [['hari', 'Hari ini'], ['7', '7 hari'], ['30', '30 hari'], ['bulan', 'Bulan ini'], ['lalu', 'Bulan lalu'], ['tahun', 'Tahun ini']];
  var PILIHAN_PUSAT = [['hari', 'Hari ini'], ['minggu', 'Minggu ini'], ['bulan', 'Bulan ini'], ['lalu', 'Bulan lalu'], ['tahun', 'Tahun ini']];
  var f = { k: 'bulan', dari: '', sampai: '', poli: '', penjamin: '' };
  function kunci() { return 'ms_dash_' + (user ? user.username : ''); }
  function simpan() { try { sessionStorage.setItem(kunci(), JSON.stringify(f)); } catch (e) {} }
  // periode cepat dihitung ulang tiap muat agar tetap benar saat aplikasi terbuka melewati tengah malam
  function terapkanPeriode() { var r = periode(f.k); if (r) { f.dari = r[0]; f.sampai = r[1]; } }
  function gambarPeriode() {
    $('dPeriode').innerHTML = (pusat ? PILIHAN_PUSAT : PILIHAN).map(function (p) {
      return '<button type="button" data-k="' + p[0] + '" class="' + (f.k === p[0] ? 'aktif' : '') + '" aria-pressed="' + (f.k === p[0]) + '">' + p[1] + '</button>';
    }).join('') + (f.k === 'bebas' ? '<button type="button" data-k="bebas" class="aktif" aria-pressed="true">' + jarak(f.dari, f.sampai) + '</button>' : '');
    var a = $('dPeriode').querySelector('.aktif'), w = $('dPeriode');
    if (a) w.scrollLeft = a.offsetLeft - w.offsetLeft - (w.clientWidth - a.offsetWidth) / 2;
    $('dSaring').classList.toggle('ada', !!(f.poli || f.penjamin || f.k === 'bebas'));
  }

  // ---------- potongan tampilan ----------
  function panel(judul, isi, kanan) { return '<section class="ph-panel"><div class="ph-judul"><h2>' + judul + '</h2>' + (kanan || '') + '</div>' + isi + '</section>'; }
  function kosong(t) { return '<p class="pd-kosong">' + t + '</p>'; }
  function delta(kini, lalu, balik) {
    if (!lalu) return '';
    var p = Math.round((kini - lalu) / lalu * 1000) / 10;
    if (p >= 1000) return '<span class="pd-delta ' + (balik ? 'buruk' : 'baik') + '">' + ang(Math.round(kini / lalu)) + ' kali lipat</span>';
    if (!p) return '<span class="pd-delta tetap">sama</span>';
    return '<span class="pd-delta ' + ((p > 0) !== !!balik ? 'baik' : 'buruk') + '">' + (p > 0 ? 'naik ' : 'turun ') + ang(Math.abs(p)) + '%</span>';
  }
  function batang(nama, nilai, maks, teks, kecil, kelas) {
    return '<div><p><span>' + esc(nama) + '</span><b>' + teks + (kecil ? ' <small>' + kecil + '</small>' : '') + '</b></p><em><u class="' + (kelas || '') + '" style="width:'
      + (maks && nilai ? Math.max(2, Math.min(100, nilai / maks * 100)) : 0) + '%"></u></em></div>';
  }
  // 5 baris pertama, sisanya dibuka dengan tombol
  function daftarBatang(baris, pesan) {
    if (!baris.length) return kosong(pesan);
    return '<div class="pd-batang">' + baris.slice(0, 5).join('') + '</div>' + (baris.length > 5
      ? '<div class="pd-batang" hidden>' + baris.slice(5).join('') + '</div><button type="button" class="pd-lagi" data-lagi>Tampilkan ' + (baris.length - 5) + ' lainnya</button>' : '');
  }
  function baris(judul, ket, nilai, kelas, url) {
    var isi = '<span><b>' + esc(judul) + '</b>' + (ket ? '<small>' + ket + '</small>' : '') + '</span>' + (nilai ? '<em class="' + (kelas || '') + '">' + nilai + '</em>' : '');
    return url ? '<a class="pd-baris" href="' + esc(url) + '">' + isi + MS.ikon('panah') + '</a>' : '<div class="pd-baris">' + isi + '</div>';
  }
  function pilih(nama, daftar, aktif) {
    return '<div class="pd-pilih" role="group">' + daftar.map(function (x) { return '<button type="button" data-' + nama + '="' + x[0] + '" class="' + (x[0] === aktif ? 'aktif' : '') + '" aria-pressed="' + (x[0] === aktif) + '">' + x[1] + '</button>'; }).join('') + '</div>';
  }
  function rangka(n) {
    return '<div class="pd-kerangka">' + new Array(n + 1).join('<div class="ph-panel"><span class="m-skel" style="width:40%"></span><span class="m-skel" style="width:65%;height:30px;margin-top:14px"></span><span class="m-skel" style="margin-top:14px;height:70px"></span></div>') + '</div>';
  }
  function galat(pesan, aksi) {
    return '<div class="pq-kosong galat pd-galat">' + MS.ikon('awas') + '<p>' + esc(pesan) + '</p><button type="button" class="pa-aktifkan" data-ulang="' + aksi + '">Coba lagi</button></div>';
  }

  // ---------- grafik ----------
  var chartSiap = null;
  function muatChart() {
    return chartSiap || (chartSiap = new Promise(function (ok, gagal) {
      if (window.Chart) return ok();
      var s = document.createElement('script');
      s.src = 'assets/chart.umd.min.js?v=4.4.1'; s.onload = ok;
      s.onerror = function () { chartSiap = null; gagal(); };
      document.head.appendChild(s);
    }).then(function () {
      Chart.defaults.font.family = '"Plus Jakarta Sans", system-ui, sans-serif';
      Chart.defaults.color = '#6b7684';
    }));
  }
  function gambar(id, buat) {
    muatChart().then(function () {
      if (grafik[id]) { grafik[id].destroy(); delete grafik[id]; }
      var c = $(id); if (c) grafik[id] = new Chart(c, buat());
    }, function () { var c = $(id); if (c) c.parentNode.outerHTML = kosong('Grafik tidak bisa dimuat. Periksa koneksi internet.'); });
  }
  function opsiGrafik(judul, label, uang, maks) {
    return {
      responsive: true, maintainAspectRatio: false, animation: { duration: 350 }, interaction: { mode: 'index', intersect: false },
      scales: {
        x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 7, font: { size: 11 } } },
        y: { beginAtZero: true, suggestedMax: maks < 4 ? 4 : undefined, grid: { color: '#eef2f6' }, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 5, font: { size: 11 }, callback: function (v) { return uang ? rpP(v) : ang(v); } } }
      },
      plugins: { legend: { display: false }, tooltip: { backgroundColor: '#17384d', padding: 10, cornerRadius: 10, displayColors: false, callbacks: { title: judul, label: label } } }
    };
  }
  // rentang panjang diringkas per minggu / bulan agar batang tetap terbaca di layar HP
  function ringkasTren(tren, lalu) {
    var h = tren.length, per = h <= 31 ? 1 : h <= 120 ? 7 : 0, k = [], peta = {};
    tren.forEach(function (t, i) {
      var id = per ? Math.floor(i / per) : t.tgl.slice(0, 7);
      if (!(id in peta)) { peta[id] = k.length; k.push({ dari: t.tgl, sampai: t.tgl, kunjungan: 0, batal: 0, pendapatan: 0, lalu: 0 }); }
      var x = k[peta[id]];
      x.sampai = t.tgl; x.kunjungan += +t.kunjungan || 0; x.batal += +t.batal || 0; x.pendapatan += +t.pendapatan || 0; x.lalu += lalu ? +lalu[i] || 0 : 0;
    });
    k.forEach(function (x) { var p = x.dari.split('-'); x.label = per ? +p[2] + (h > 7 && k.length > 8 ? '/' + (+p[1]) : ' ' + BLN[+p[1] - 1]) : BLN[+p[1] - 1]; });
    k.satuan = per === 1 ? 'hari' : per === 7 ? 'minggu' : 'bulan';
    return k;
  }
  function gambarTren(tren, lalu) {
    var k = ringkasTren(tren, lalu), uang = modeTren === 'pendapatan', nilai = k.map(function (x) { return x[modeTren]; });
    var ds = [{ type: 'bar', data: nilai, backgroundColor: BIRU, hoverBackgroundColor: '#2679ab', borderRadius: 4, maxBarThickness: 26, order: 2 }];
    if (lalu && !uang) ds.push({ type: k.length > 1 ? 'line' : 'bar', data: k.map(function (x) { return x.lalu; }), borderColor: ABU, backgroundColor: k.length > 1 ? ABU : '#d5dde4', borderWidth: k.length > 1 ? 2 : 0, borderDash: [5, 4], borderRadius: 4, maxBarThickness: 26, pointRadius: 0, pointHoverRadius: 4, cubicInterpolationMode: 'monotone', order: 1 });
    gambar('gTren', function () {
      return { data: { labels: k.map(function (x) { return x.label; }), datasets: ds }, options: opsiGrafik(
        function (it) { var x = k[it[0].dataIndex]; return jarak(x.dari, x.sampai); },
        function (c) { var x = k[c.dataIndex]; return c.datasetIndex ? 'Sebelumnya: ' + ang(c.raw) : uang ? rp(c.raw) : ['Kunjungan: ' + ang(c.raw)].concat(x.batal ? ['Batal: ' + ang(x.batal)] : []); },
        uang, Math.max.apply(null, nilai.concat(ds[1] ? ds[1].data : []))) };
    });
    return k;
  }

  // ==================== ADMIN KLINIK ====================
  function rataHari(j) {
    var n = [0, 0, 0, 0, 0, 0, 0];
    j.tren.forEach(function (t) { n[(new Date(t.tgl + 'T00:00:00Z').getUTCDay() + 6) % 7]++; });
    return j.hari_minggu.map(function (x, i) { return n[i] ? Math.round(x / n[i] * 10) / 10 : 0; });
  }
  function sorotan(j) {
    var k = j.kpi, o = [], jamMax = Math.max.apply(null, j.jam), rh = rataHari(j), hMax = Math.max.apply(null, rh);
    if (j.penjamin.length) o.push('Penjamin terbanyak <b>' + esc(j.penjamin[0].nama) + '</b>, ' + pc(j.penjamin[0].n, k.kunjungan) + ' dari kunjungan.');
    if (jamMax > 0) { var a = j.jam.indexOf(jamMax); o.push('Paling ramai pukul <b>' + dua(a) + '.00–' + dua(a + 1) + '.00</b>' + (j.rentang.hari >= 7 && hMax > 0 ? ' dan hari <b>' + HARI_P[rh.indexOf(hMax)] + '</b>, rata-rata ' + ang(hMax) + ' kunjungan.' : '.')); }
    if (j.diagnosa.length && j.diagnosa_terisi >= k.kunjungan * .1) o.push('Diagnosa terbanyak <b>' + esc(j.diagnosa[0].kode + ' ' + (j.diagnosa[0].nama || '')) + '</b>, ' + ang(j.diagnosa[0].n) + ' kasus.');
    if (k.batal && pct(k.batal, k.batal + k.kunjungan) >= 3) o.push('<b>' + pc(k.batal, k.batal + k.kunjungan) + '</b> pendaftaran batal. Periksa penyebabnya.');
    return o;
  }
  function gambarRamai() {
    var j = data, jam = modeRamai === 'jam', nilai, label, judul;
    if (jam) {
      var ada = j.jam.map(function (n, i) { return n ? i : -1; }).filter(function (i) { return i >= 0; });
      var a = Math.min.apply(null, ada.concat([7])), b = Math.max.apply(null, ada.concat([17]));
      nilai = j.jam.slice(a, b + 1); label = nilai.map(function (_, i) { return dua(a + i); });
      judul = function (it) { return 'Pukul ' + it[0].label + '.00'; };
    } else { nilai = rataHari(j); label = HARI; judul = function (it) { return HARI_P[it[0].dataIndex]; }; }
    var m = Math.max.apply(null, nilai);
    gambar('gRamai', function () {
      return { type: 'bar', data: { labels: label, datasets: [{ data: nilai, backgroundColor: nilai.map(function (n) { return n && n === m ? MAGENTA : BIRU; }), borderRadius: 4, maxBarThickness: 28 }] },
        options: opsiGrafik(judul, function (c) { return (jam ? '' : 'Rata-rata ') + ang(c.raw) + ' kunjungan'; }, false, m) };
    });
    $('dRamaiKet').textContent = jam ? 'Jumlah kunjungan menurut jam datang' : 'Rata-rata kunjungan menurut hari';
  }
  function gambarTrenKlinik() {
    var k = data.kpi, p = data.sebelum, uang = modeTren === 'pendapatan';
    $('dUtama').innerHTML = '<b>' + (uang ? rpP(k.pendapatan) : ang(k.kunjungan)) + '</b>' + (uang ? delta(k.pendapatan, p.pendapatan) : delta(k.kunjungan, p.kunjungan));
    var g = gambarTren(data.tren, data.tren_lalu);
    $('dKunci').innerHTML = '<span><i></i>' + (uang ? 'Pendapatan' : 'Kunjungan') + ' per ' + g.satuan + '</span>' + (uang ? '' : '<span><i class="garis"></i>Periode sebelumnya</span>');
  }
  function renderKlinik(j) {
    data = j; opsi = j.opsi;
    var k = j.kpi, p = j.sebelum, h = j.rentang.hari, saring = [f.poli, f.penjamin && namaPenjamin(f.penjamin)].filter(Boolean);
    $('dRentang').textContent = jarak(j.rentang.dari, j.rentang.sampai) + ', dibanding ' + jarak(p.dari, p.sampai) + (saring.length ? '. Hanya ' + saring.join(', ') : '');
    var s = sorotan(j), g = j.gender, tg = g.L + g.P + g['?'];
    var um = Object.keys(j.umur).filter(function (u) { return u !== '?' || j.umur[u]; }), mu = Math.max.apply(null, um.map(function (u) { return j.umur[u]; }).concat([1]));
    var mt = j.metode.filter(function (x) { return x.total > 0 || x.n > 0; }), mm = Math.max.apply(null, mt.map(function (x) { return x.total; }).concat([1]));
    var B = function (d, nama, total) { return d.map(function (x) { return batang(nama ? nama(x) : x.nama, x.n, d[0].n, ang(x.n), pc(x.n, total)); }); };
    var angka = function (l, n, d, ket) { return '<div><span>' + l + '</span><b>' + n + '</b><small>' + d + ket + '</small></div>'; };
    $('dIsi').innerHTML =
      '<section class="ph-panel"><div class="ph-judul"><h2>Tren</h2>' + pilih('tren', [['kunjungan', 'Kunjungan'], ['pendapatan', 'Pendapatan']], modeTren) + '</div><div class="pd-utama" id="dUtama"></div>'
        + '<div class="pd-kanvas"><canvas id="gTren" role="img" aria-label="Grafik tren"></canvas></div><div class="pd-kunci" id="dKunci"></div></section>'
      + '<section class="ph-panel pd-angka">'
        + angka('Pendapatan', rpP(k.pendapatan), delta(k.pendapatan, p.pendapatan), ang(k.transaksi) + ' transaksi lunas')
        + angka('Pasien', ang(k.pasien_unik), delta(k.pasien_unik, p.pasien_unik), ang(k.pasien_baru) + ' pasien baru')
        + angka('Rata-rata per hari', ang(k.kunjungan / h), '', 'kunjungan dalam ' + h + ' hari')
        + angka('Selesai dilayani', pc(k.selesai, k.kunjungan), '', ang(k.selesai) + ' selesai, ' + ang(k.dilayani) + ' dalam layanan')
        + angka('Batal', ang(k.batal), delta(k.batal, p.batal, true), pc(k.batal, k.batal + k.kunjungan) + ' dari pendaftaran')
        + angka('Rawat inap', ang(k.rawat_inap), '', k.belum_checkin ? ang(k.belum_checkin) + ' belum check-in' : 'kunjungan') + '</section>'
      + (s.length ? panel('Sorotan', '<ul class="pd-sorotan"><li>' + s.join('</li><li>') + '</li></ul>') : '')
      + panel('Waktu ramai', '<p class="pd-ket" id="dRamaiKet"></p><div class="pd-kanvas pendek"><canvas id="gRamai" role="img" aria-label="Grafik waktu ramai"></canvas></div>', pilih('ramai', [['jam', 'Jam'], ['hari', 'Hari']], modeRamai))
      + panel('Kunjungan per poli', daftarBatang(B(j.poli, null, k.kunjungan), 'Belum ada kunjungan pada periode ini.'))
      + panel('Penjamin', daftarBatang(B(j.penjamin, null, k.kunjungan), 'Belum ada kunjungan pada periode ini.'))
      + panel('Pembayaran', daftarBatang(mt.map(function (x) { return batang(x.nama, x.total, mm, rpP(x.total), ang(x.n) + ' transaksi'); }), 'Belum ada pembayaran pada periode ini.'))
      + panel('Dokter', '<p class="pd-ket">' + ang(j.dokter_total) + ' dokter melayani</p>' + daftarBatang(B(j.dokter, null, k.kunjungan), 'Belum ada data dokter.'))
      + panel('Diagnosa terbanyak', (j.diagnosa_terisi ? '<p class="pd-ket">Dari ' + ang(j.diagnosa_terisi) + ' kunjungan yang diagnosanya terisi</p>' : '') + daftarBatang(B(j.diagnosa, function (x) { return x.kode + ' ' + (x.nama || ''); }, j.diagnosa_terisi), 'Belum ada diagnosa yang terisi.'))
      + panel('Pasien', tg ? '<div class="pd-kelamin">' + [g.P, g.L, g['?']].map(function (n) { return '<i style="width:' + n / tg * 100 + '%"></i>'; }).join('') + '</div><div class="pd-kelamin-ket"><span>Perempuan <b>' + pc(g.P, tg) + '</b></span><span>Laki-laki <b>' + pc(g.L, tg) + '</b></span></div>'
        + '<p class="pd-subjudul">Kelompok umur</p><div class="pd-batang">' + um.map(function (u) { return batang(u === '?' ? 'Tidak diketahui' : u + ' tahun', j.umur[u], mu, ang(j.umur[u]), pc(j.umur[u], tg)); }).join('') + '</div>' : kosong('Belum ada pasien pada periode ini.'));
    gambarTrenKlinik(); gambarRamai();
  }
  function namaPenjamin(id) { var x = opsi.penjamin.filter(function (o) { return String(o.id) === String(id); })[0]; return x ? x.nama : 'penjamin terpilih'; }

  // kondisi hari ini: tidak ikut periode; dimuat terpisah karena hitungan stok lebih lama
  var urutOps = 0;
  function muatHariIni(diam) {
    var id = ++urutOps;
    if (!diam) $('dHariIni').innerHTML = '<h2 class="pb-seksi">Kondisi hari ini</h2>' + rangka(2);
    MS.minta('../controller/dashboard/adminDashboard.php?bagian=operasional').then(function (j) {
      if (id !== urutOps) return;
      if (j.galat || j.status !== 'success') { if (!diam) $('dHariIni').innerHTML = '<h2 class="pb-seksi">Kondisi hari ini</h2>' + galat(j.pesan || j.message || 'Gagal memuat kondisi hari ini.', 'hariini'); return; }
      var h = j.hari_ini, s = j.stok;
      $('dHariIni').innerHTML = '<h2 class="pb-seksi">Kondisi hari ini</h2>'
        + panel('Status kunjungan', '<div class="ph-angka"><div><b>' + ang(h.layanan) + '</b><span>Dalam layanan</span></div><div><b>' + ang(h.selesai) + '</b><span>Selesai</span></div><div><b>' + ang(h.checkin) + '</b><span>Belum check-in</span></div></div>'
          + (j.per_poli.length ? '<div style="margin-top:10px">' + j.per_poli.map(function (x) {
            return baris(x.poli, [[x.layanan, 'dalam layanan'], [x.checkin, 'belum check-in'], [x.batal, 'batal'], [x.belum_bayar, 'belum bayar']].filter(function (y) { return +y[0]; }).map(function (y) { return ang(y[0]) + ' ' + y[1]; }).join(', '), ang(x.selesai) + ' selesai');
          }).join('') + '</div>' : kosong('Belum ada kunjungan hari ini.')))
        + (j.bed.length ? panel('Bed rawat inap', '<div class="pd-batang">' + j.bed.map(function (b) { return batang(b.kelas, b.terisi, b.total, ang(b.terisi) + '/' + ang(b.total), 'terisi', b.total && b.terisi / b.total >= .9 ? 'penuh' : ''); }).join('') + '</div>') : '')
        + panel('Stok obat kritis', s.total_item && s.habis === s.total_item ? kosong('Semua item tercatat stok 0. Stok farmasi tampaknya belum diisi lewat penerimaan barang.')
          : !s.items.length ? kosong('Tidak ada stok kritis.')
          : '<p class="pd-ket">' + ang(s.habis) + ' habis, ' + ang(s.minimum) + ' di bawah minimum, dari ' + ang(s.total_item) + ' item</p>' + s.items.map(function (o) {
            return baris(o.nama, [o.min ? 'Minimum ' + ang(o.min) : '', o.keluar_hari_ini ? 'dipakai hari ini' : ''].filter(Boolean).join(', '), o.stok <= 0 ? 'Habis' : ang(o.stok) + (o.satuan ? ' ' + esc(o.satuan) : ''), o.stok <= 0 ? 'merah' : 'kuning');
          }).join(''));
    });
  }

  // ==================== SUPERADMIN (seluruh faskes) ====================
  function urlWeb(u) { return u && /^module\/[\w\/.?=&#-]+$/.test(u) ? '../' + u : ''; }
  function renderPusat(d) {
    data = d;
    var k = d.kpi, kj = d.kunjungan, peta = {}, tren = [], top = kj.top || [];
    $('dRentang').textContent = jarak(d.period.start, d.period.end) + ', seluruh faskes';
    (kj.per_hari || []).forEach(function (x) { peta[x.d] = +x.n; });
    for (var t = d.period.start; t <= d.period.end; t = geser(t, 1)) tren.push({ tgl: t, kunjungan: peta[t] || 0 });
    var angka = function (l, n, ket) { return '<div><span>' + l + '</span><b>' + n + '</b><small>' + ket + '</small></div>'; };
    var mutu = function (l, x, ada) { return batang(l, x.persentase, 100, ang(x.persentase) + '%', ang(ada) + ' dari ' + ang(x.total)); };
    var perlu = (d.alerts || []).filter(function (a) { return a.type !== 'ok'; });
    var ST = { online: 'hijau', warning: 'kuning', error: 'merah' };
    var JOB = { pending: ['Menunggu', 'kuning'], processing: ['Diproses', 'kuning'], done: ['Selesai', 'hijau'], failed: ['Gagal', 'merah'] };
    $('dIsi').innerHTML =
      '<section class="ph-panel"><div class="ph-judul"><h2>Kunjungan</h2></div><div class="pd-utama"><b>' + ang(k.kunjungan.total) + '</b><span class="pd-ket">dari ' + ang(k.kunjungan.faskes_aktif) + ' faskes</span></div>'
        + '<div class="pd-kanvas"><canvas id="gTren" role="img" aria-label="Grafik kunjungan"></canvas></div><div class="pd-kunci" id="dKunci"></div></section>'
      + '<section class="ph-panel pd-angka">' + angka('Faskes', ang(k.faskes.total), ang(k.faskes.aktif) + ' aktif, ' + ang(k.faskes.pending) + ' belum aktif')
        + angka('Pasien', ang(k.pasien.total), 'terdaftar') + angka('Dokter', ang(k.dokter.total), ang(k.dokter.terverifikasi) + ' punya IDSH')
        + angka('SatuSehat', k.satusehat.total ? ang(k.satusehat.persentase) + '%' : '–', k.satusehat.total ? ang(k.satusehat.gagal) + ' gagal dari ' + ang(k.satusehat.total) : 'tidak ada pengiriman') + '</section>'
      + panel('Perlu tindak lanjut', perlu.length ? perlu.map(function (a) { return baris(a.title, esc(a.text), '', '', urlWeb(a.href)); }).join('') : kosong('Tidak ada. Semua indikator utama dalam kondisi baik.'))
      + panel('Faskes teraktif', daftarBatang(top.map(function (x) { return batang(x.nama, +x.n, +top[0].n, ang(x.n), pc(x.n, k.kunjungan.total)); }), 'Belum ada kunjungan pada periode ini.'))
      + panel('Kualitas data', '<div class="pd-batang">' + mutu('IDSH dokter', d.idsh.dokter, d.idsh.dokter.terverifikasi) + mutu('IDSH pasien', d.idsh.pasien, d.idsh.pasien.terverifikasi) + mutu('Kelengkapan RME', d.rme, d.rme.lengkap) + '</div>')
      + panel('Layanan sistem', d.integration.map(function (i) { return baris(i.name, esc(i.description), i.status === 'online' ? 'Normal' : i.status === 'warning' ? 'Perlu dicek' : i.status === 'error' ? 'Bermasalah' : 'Tidak aktif', ST[i.status] || ''); }).join(''))
      + panel('Import data', d.import.jobs && d.import.jobs.length ? d.import.jobs.map(function (x) { var s = JOB[x.status] || [esc(x.status), '']; return baris(x.type, 'Faskes #' + esc(x.id_faskes) + ', ' + ang(x.processed_rows) + ' dari ' + ang(x.total_rows) + ' baris' + (+x.error_count ? ', ' + ang(x.error_count) + ' gagal' : ''), s[0], s[1]); }).join('') : kosong('Belum ada proses import.'))
      + panel('Faskes terbaru', d.faskes && d.faskes.length ? d.faskes.map(function (x) { return baris(x.clinic_name || 'Faskes #' + x.id_faskes, esc([x.faskes_district, x.faskes_city].filter(Boolean).join(', ')), +x.faskes_status === 1 ? 'Aktif' : 'Belum aktif', +x.faskes_status === 1 ? 'hijau' : 'kuning'); }).join('') : kosong('Belum ada faskes.'));
    modeTren = 'kunjungan';
    $('dKunci').innerHTML = '<span><i></i>Kunjungan per ' + gambarTren(tren, null).satuan + '</span>';
  }

  // ---------- muat ----------
  function muat(diam, segar) {
    if (!siap) return;
    var id = ++urut;
    terapkanPeriode(); simpan(); gambarPeriode();
    if (data) $('dIsi').classList.toggle('memuat', !diam); else $('dIsi').innerHTML = rangka(3);
    $('dMuat').classList.add('putar');
    var q = pusat ? { action: 'dashboard', periode: 'custom', tanggal_mulai: f.dari, tanggal_selesai: f.sampai } : { bagian: 'statistik', dari: f.dari, sampai: f.sampai, poli: f.poli, penjamin: f.penjamin };
    if (pusat && segar) q.refresh = 1;
    MS.minta('../controller/dashboard/' + (pusat ? 'administratorDashboardController.php' : 'adminDashboard.php') + '?' + new URLSearchParams(q)).then(function (j) {
      if (id !== urut) return;   // periode sudah diganti lagi
      var ok = !j.galat && (pusat ? j.status === true : j.status === 'success'), pesan = j.pesan || j.message || 'Gagal memuat dashboard.';
      if (ok) {
        try { (pusat ? renderPusat : renderKlinik)(j); } catch (e) { ok = false; pesan = 'Data dashboard tidak bisa ditampilkan.'; if (window.console) console.error(e); }
      }
      $('dIsi').classList.remove('memuat');
      $('dMuat').classList.remove('putar');
      if (ok) { terakhir = Date.now(); $('dWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); return; }
      // gagal menyegarkan: angka lama tetap; gagal ganti periode: jangan tampilkan angka periode lain
      if (diam && data) return MS.toast(pesan, 'err');
      data = null; $('dRentang').textContent = jarak(f.dari, f.sampai); $('dWaktu').textContent = '';
      $('dIsi').innerHTML = galat(pesan, 'utama');
    });
  }
  function segarkan(segar) { muat(!!data, segar); if (!pusat) muatHariIni(true); }

  // ---------- lembar saring ----------
  var lapis = $('dLapis'), lembar = $('dForm');
  function isiPilihan(el, daftar, nilai, semua) {
    var ada = daftar.some(function (o) { return String(o.id) === nilai; });
    el.innerHTML = '<option value="">' + semua + '</option>' + (nilai && !ada ? '<option value="' + esc(nilai) + '">' + esc(el.id === 'dPoli' ? nilai : 'Penjamin terpilih') + '</option>' : '')
      + daftar.filter(function (o) { return String(o.id) !== ''; }).map(function (o) { return '<option value="' + esc(o.id) + '">' + esc(o.nama) + '</option>'; }).join('');
    el.value = nilai;
  }
  function buka() {
    $('dDari').value = f.dari; $('dSampai').value = f.sampai; $('dDari').max = $('dSampai').max = hariIni();
    isiPilihan($('dPoli'), opsi.poli, f.poli, 'Semua poli'); isiPilihan($('dPenjamin'), opsi.penjamin, f.penjamin, 'Semua penjamin');
    MS.alertHapus($('dAlert'));
    lapis.hidden = lembar.hidden = false;
    requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); $('dTutup').focus({ preventScroll: true }); });
  }
  function tutup() {
    lapis.classList.remove('buka'); lembar.classList.remove('buka');
    setTimeout(function () { lapis.hidden = lembar.hidden = true; }, 230);
    $('dSaring').focus({ preventScroll: true });
  }
  $('dSaring').onclick = function () { if (siap) buka(); };
  $('dTutup').onclick = lapis.onclick = tutup;
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !lembar.hidden) tutup(); });
  $('dHapus').onclick = function () { f = { k: 'bulan', dari: '', sampai: '', poli: '', penjamin: '' }; tutup(); muat(); };
  lembar.addEventListener('submit', function (e) {
    e.preventDefault();
    var a = $('dDari').value, b = $('dSampai').value, h = hariIni();
    var salah = !a || !b ? 'Isi kedua tanggal.' : b < a ? 'Tanggal akhir tidak boleh sebelum tanggal awal.' : b > h ? 'Tanggal akhir tidak boleh melewati hari ini.' : lama(a, b) > 366 ? 'Rentang paling lama 366 hari.' : '';
    if (salah) return MS.alertSet($('dAlert'), 'err', salah);
    if (a !== f.dari || b !== f.sampai) { f.k = 'bebas'; f.dari = a; f.sampai = b; }
    if (!pusat) { f.poli = $('dPoli').value; f.penjamin = $('dPenjamin').value; }
    tutup(); muat();
  });

  // ---------- ketukan ----------
  $('dPeriode').addEventListener('click', function (e) {
    var b = e.target.closest('[data-k]');
    if (!b || !siap || b.getAttribute('data-k') === f.k) return;
    f.k = b.getAttribute('data-k'); muat();
  });
  document.querySelector('main').addEventListener('click', function (e) {
    var b = e.target.closest('button');
    if (!b) return;
    var ulang = b.getAttribute('data-ulang');
    if (ulang === 'utama') return muat();
    if (ulang === 'hariini') return muatHariIni();
    if (b.hasAttribute('data-lagi')) {
      var s = b.previousElementSibling; s.hidden = !s.hidden;
      b.textContent = s.hidden ? 'Tampilkan ' + s.children.length + ' lainnya' : 'Ringkas';
      s.style.marginTop = '14px';
      return;
    }
    ['tren', 'ramai'].forEach(function (n) {
      var v = b.getAttribute('data-' + n);
      if (!v || !data) return;
      b.parentNode.querySelectorAll('button').forEach(function (x) { x.classList.toggle('aktif', x === b); x.setAttribute('aria-pressed', x === b); });
      if (n === 'tren') { modeTren = v; gambarTrenKlinik(); } else { modeRamai = v; gambarRamai(); }
    });
  });
  $('dMuat').onclick = function () { if (siap) segarkan(true); };

  // ---------- mulai ----------
  $('dSaring').innerHTML = MS.ikon('saring'); $('dMuat').innerHTML = MS.ikon('segarkan'); $('dTutup').innerHTML = MS.ikon('tutup');
  $('dIsi').innerHTML = rangka(3);
  MS.halaman('r1').then(function (u) {
    if (!u) { $('dIsi').innerHTML = galat('Tidak ada koneksi internet.', 'halaman'); $('dIsi').querySelector('button').onclick = function () { location.reload(); }; return; }
    user = u; pusat = u.role === 'superadmin';
    if (!pusat && u.role !== 'admin') { $('dSaring').hidden = $('dMuat').hidden = true; $('dIsi').innerHTML = '<div class="pq-kosong pd-galat">' + MS.ikon('kunci') + '<p>Dashboard hanya untuk admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    $('dKlinik').textContent = pusat ? 'Seluruh faskes' : u.klinik || 'Klinik Anda';
    $('dKhususKlinik').hidden = pusat;
    if (pusat) f.k = 'hari';
    try { var s = JSON.parse(sessionStorage.getItem(kunci()) || 'null'); if (s && (s.k === 'bebas' || periode(s.k))) f = s; } catch (e) {}
    siap = true;
    muat();
    if (!pusat) muatHariIni();
    // segarkan tiap 5 menit selama terlihat, dan saat kembali ke aplikasi setelah lama ditinggal
    setInterval(function () { if (!document.hidden) segarkan(); }, 300000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && Date.now() - terakhir > 300000) segarkan(); });
  });
})();
