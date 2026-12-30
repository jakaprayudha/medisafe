// Potongan bersama halaman Dashboard & Laporan mobile: format angka/tanggal, periode, panel, batang, dan grafik (Chart.js)
(function () {
  var esc = MS.esc, grafik = {}, $ = function (id) { return document.getElementById(id); };
  var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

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

  window.MD = { BLN: BLN, ang: ang, rp: rp, rpP: rpP, pct: pct, pc: pc, tgl: tgl, jarak: jarak, dua: dua, hariIni: hariIni, geser: geser, lama: lama, periode: periode, panel: panel, kosong: kosong, delta: delta, batang: batang, daftarBatang: daftarBatang, baris: baris, pilih: pilih, rangka: rangka, galat: galat, muatChart: muatChart, gambar: gambar, opsiGrafik: opsiGrafik, ringkasTren: ringkasTren };
})();
