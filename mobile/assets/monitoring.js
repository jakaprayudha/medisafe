// Monitoring antrean online BPJS per faskes di mobile (superadmin, hanya baca). API dan aturan masalah sama dengan module/admin/monitoring-antrean di web.
(function () {
  var $ = MK.$, esc = MS.esc, API = '../controller/dashboard/antreanMonitoringController.php', R, urut = 0, F = null, J = null, C = { f: '', t: 'hari', m: '', n: 30, k: 'poli' }, KUNCI = 'ms_monitoring';
  try { C.f = localStorage.getItem(KUNCI) || ''; } catch (e) {}
  var JENIS = { lapor: ['Belum dilaporkan', 'Belum dilaporkan hadir atau tidak hadir'], checkin: ['Tidak check-in', 'Booking Mobile JKN tidak check-in, belum dibatalkan'], antrol: ['Tanpa antrean online', 'Kunjungan sakit tidak masuk antrean online'], nonaktif: ['Antrol nonaktif', 'Antrol belum aktif, antrean tidak dikirim'], obat: ['Obat belum ke PCare', 'Obat belum dikirim ke PCare'] };
  function masalah(r) {
    var m = [];
    if (r.status_panggil === 'belum_lapor') m.push('lapor'); if (r.status_panggil === 'tidak_checkin') m.push('checkin');
    if (r.status_add === 'tidak_dikirim' && r.dilayani) m.push('antrol'); if (r.status_add === 'nonaktif' && r.dilayani) m.push('nonaktif');
    if (['belum', 'belum_pcare', 'tiket_kosong'].indexOf(r.status_obat) >= 0) m.push('obat');
    return m;
  }
  function persen(v) { return v == null ? '–' : MD.ang(v) + '%'; }
  function faskes() { return F.filter(function (x) { return String(x.id_customer) === C.f; })[0]; }
  function awal() {
    $('kIsi').innerHTML = MD.rangka(2);
    MK.minta(API + '?action=faskes').then(function (j) {
      if (j.status !== 'success') return MK.gagal(j.message, awal);
      F = j.data; if (!faskes()) C.f = F.length ? String(F[0].id_customer) : '';
      if (!C.f) { $('kIsi').innerHTML = MK.kosong('faskes', 'Belum ada faskes.'); return; }
      kerangka();
    });
  }
  function kerangka() {
    var f = faskes();
    MK.kepala('Monitoring antrean', 'Antrean online BPJS', ['segarkan', 'Muat ulang', muat]);
    $('kIsi').innerHTML = '<button type="button" class="pd-baris gj-loket" id="oFaskes"><span><b>' + esc(f.clinic_name) + '</b><small>' + (+f.antrol_aktif ? 'Antrean online aktif' : 'Antrean online belum aktif') + '</small></span><em>Ganti</em></button>'
      + '<div class="pd-periode" role="group" aria-label="Periode">' + [['hari', 'Hari ini'], ['kemarin', 'Kemarin'], ['7', '7 hari'], ['30', '30 hari'], ['bulan', 'Bulan ini']].map(function (x) { return '<button type="button" data-t="' + x[0] + '" class="' + (x[0] === C.t ? 'aktif' : '') + '" aria-pressed="' + (x[0] === C.t) + '">' + x[1] + '</button>'; }).join('') + '</div><div id="oIsi">' + MD.rangka(2) + '</div>';
    $('oFaskes').onclick = pilihFaskes;
    $('kIsi').querySelectorAll('[data-t]').forEach(function (b) { b.onclick = function () { C.t = b.getAttribute('data-t'); C.m = ''; C.n = 30; kerangka(); }; });
    muat();
  }
  function pilihFaskes() {
    ML.buka('Pilih faskes', '<label class="pl-cari" style="margin-top:0">' + MS.ikon('cari') + '<span class="pm-sr">Cari faskes</span><input type="search" id="oCari" placeholder="Nama faskes" autocomplete="off"></label><div class="ks-pilih" id="oDaftar"></div>');
    function isi() {
      var q = $('oCari').value.trim().toLowerCase(), a = F.filter(function (x) { return !q || String(x.clinic_name).toLowerCase().indexOf(q) >= 0; }).slice(0, 80);
      $('oDaftar').innerHTML = a.map(function (x) { return '<button type="button" class="pd-baris" data-f="' + esc(x.id_customer) + '"><span><b>' + esc(x.clinic_name || 'Tanpa nama') + '</b><small>' + (+x.antrol_aktif ? 'Antrean online aktif' : 'Belum aktif') + '</small></span>' + (String(x.id_customer) === C.f ? '<em class="hijau">Dipilih</em>' : '') + '</button>'; }).join('') || MD.kosong('Faskes tidak ditemukan.');
      $('oDaftar').querySelectorAll('[data-f]').forEach(function (b) { b.onclick = function () { C.f = b.getAttribute('data-f'); C.m = ''; C.n = 30; try { localStorage.setItem(KUNCI, C.f); } catch (e) {} ML.tutup(); kerangka(); }; });
    }
    $('oCari').oninput = isi; isi();
  }
  function muat() {
    var id = ++urut, h = MD.hariIni(), p = C.t === 'kemarin' ? [MD.geser(h, -1), MD.geser(h, -1)] : MD.periode(C.t), el = $('oIsi'); if (!el) return;
    el.classList.add('memuat');
    MK.minta(API + '?' + new URLSearchParams({ id_customer: C.f, from: p[0], to: p[1] })).then(function (j) {
      if (id !== urut || !$('oIsi')) return;
      el.classList.remove('memuat');
      if (j.status !== 'success') return MK.gagal(j.message, muat, el);
      J = j; J.rows = j.detail.map(function (a) { var o = {}; j.kolom.forEach(function (k, i) { o[k] = a[i]; }); o.m = masalah(o); return o; }).filter(function (r) { return r.m.length; });
      $('kSub').textContent = MD.jarak(p[0], p[1]); gambar();
    });
  }
  function gambar() {
    var k = J.kpi, el = $('oIsi'), a = function (n, v, s) { return '<div><span>' + n + '</span><b>' + v + '</b><small>' + s + '</small></div>'; };
    if (!k.total) { el.innerHTML = MK.kosong('antrean', 'Tidak ada kunjungan BPJS pada periode ini.'); return; }
    var hit = {}; J.rows.forEach(function (r) { r.m.forEach(function (x) { hit[x] = (hit[x] || 0) + 1; }); }); if (C.m && !hit[C.m]) C.m = '';
    var g = J[C.k].slice().sort(function (x, y) { return y.dilayani - x.dilayani; }), rows = C.m ? J.rows.filter(function (r) { return r.m.indexOf(C.m) >= 0; }) : J.rows;
    el.innerHTML = '<section class="ph-panel pd-angka">' + a('Antrean online', persen(k.pct_online), MD.ang(k.online_dilayani) + ' dari ' + MD.ang(k.dilayani) + ' dilayani') + a('Mobile JKN', persen(k.pct_mobile), MD.ang(k.mobile_dilayani) + ' dilayani') + a('Hadir terlapor', persen(k.pct_terlapor), MD.ang(k.belum_lapor + k.tidak_checkin) + ' belum dilaporkan') + a('Hadir ke periksa', k.m_hadir_periksa_med == null ? '–' : MD.ang(k.m_hadir_periksa_med) + ' mnt', 'median ' + MD.ang(k.m_hadir_periksa_n) + ' kunjungan') + '</section>'
      + MD.panel('Rincian kunjungan', MK.kolom([['Total kunjungan BPJS', MD.ang(k.total)], ['Mobile JKN', MD.ang(k.mobile)], ['Onsite', MD.ang(k.onsite)], ['Tanpa antrean online', MD.ang(k.tanpa_antrol)], ['Batal', MD.ang(k.batal)], ['Tidak check-in', MD.ang(k.tidak_checkin)], ['Kunjungan sehat', MD.ang(k.sehat)], ['Obat belum dikirim', MD.ang(k.obat_belum)]]))
      + MD.panel('Persentase online', MD.pilih('k', [['poli', 'Poli'], ['dokter', 'Dokter'], ['harian', 'Harian']], C.k) + MD.daftarBatang((C.k === 'harian' ? J.harian : g).map(function (x) { return MD.batang(C.k === 'harian' ? MD.tgl(x.nama, false) : x.nama, x.pct_online || 0, 100, persen(x.pct_online), MD.ang(x.online_dilayani) + ' dari ' + MD.ang(x.dilayani)); }), 'Belum ada data.'))
      + '<section class="ph-panel"><div class="ph-judul"><h2>Perlu ditindaklanjuti</h2><small>' + MD.ang(J.rows.length) + '</small></div>' + (J.rows.length ? '<div class="pd-periode" role="group" aria-label="Jenis masalah" style="margin-top:12px"><button type="button" data-m="" class="' + (C.m ? '' : 'aktif') + '">Semua</button>' + Object.keys(JENIS).filter(function (x) { return hit[x]; }).map(function (x) { return '<button type="button" data-m="' + x + '" class="' + (C.m === x ? 'aktif' : '') + '">' + JENIS[x][0] + ' ' + MD.ang(hit[x]) + '</button>'; }).join('') + '</div>'
        + rows.slice(0, C.n).map(function (r) { return '<div class="pd-baris"><span><b>' + esc(r.pasien || 'Tanpa nama') + '</b><small>' + esc(MK.gabung([MD.tgl(r.tanggal, false), r.antrean ? 'antrean ' + r.antrean : '', r.poli, r.dokter])) + '</small>' + r.m.map(function (x) { return '<small style="color:' + (x === 'lapor' || x === 'checkin' ? '#b83737' : '#8a6100') + '">' + JENIS[x][1] + '</small>'; }).join('') + '</span></div>'; }).join('') + (rows.length > C.n ? '<button type="button" class="pd-lagi" id="oLagi">Tampilkan lebih banyak</button>' : '') : MD.kosong('Tidak ada masalah pada periode ini.')) + '</section>';
    var tetap = function () { var y = scrollY; gambar(); scrollTo(0, y); };
    el.querySelectorAll('[data-k]').forEach(function (b) { b.onclick = function () { C.k = b.getAttribute('data-k'); tetap(); }; });
    el.querySelectorAll('[data-m]').forEach(function (b) { b.onclick = function () { C.m = b.getAttribute('data-m'); C.n = 30; tetap(); }; });
    el.querySelectorAll('[data-lagi]').forEach(function (b) { b.onclick = function () { b.previousElementSibling.hidden = false; b.remove(); }; });
    if ($('oLagi')) $('oLagi').onclick = function () { C.n += 30; tetap(); };
  }
  R = MK.mulai({
    menu: 'monitoring', tolak: 'Halaman ini hanya untuk superadmin.', izin: function (u) { return u.kelola && u.kelola.monitoring; },
    gambar: function () { MK.kepala('Monitoring antrean'); awal(); }
  });
})();
