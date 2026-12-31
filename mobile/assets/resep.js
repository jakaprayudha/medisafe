// Resep farmasi mobile: daftar permintaan, rincian tiket, status, ubah obat, panggil pasien, cetak. API & aturan sama dengan web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc, rp = MD.rp;
  var F_ = '../controller/farmasi/', ITEM = '../controller/visit/permintaanFarmasiDetails.php', SIMPAN = 'ms_resep', user = null, R, urut = 0;
  var STATUS = { menunggu: ['Menunggu', 'merah'], diproses: ['Disiapkan', ''], draf: ['Draf dokter', ''], selesai: ['Selesai', 'hijau'] }, TIKET = { 1: ['Menunggu', 'merah'], 2: ['Disiapkan', ''], 3: ['Selesai', 'hijau'] };

  function balik(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); } return j.galat ? { status: 'error', galat: true, kode: j.kode, message: j.pesan } : j; }
  function minta(url, o) { return MS.minta(url, o).then(balik); }
  function kirim(url, o) { return minta(url, o).then(function (j) { return { ok: j.status === 'success', pesan: j.message, data: j }; }); }
  function gabung(a, p) { return a.filter(Boolean).join(p || ', '); }
  function isi(v) { return /[\p{L}\p{N}]/u.test(String(v == null ? '' : v)) ? String(v).trim() : ''; }
  function kapan(t) { t = String(t || ''); var d = t.slice(0, 10); return gabung([d === MD.hariIni() ? 'Hari ini' : /^\d{4}-\d\d-\d\d$/.test(d) && d > '1900' ? MD.tgl(d) : '', t.slice(11, 16)], ' pukul '); }
  // lama tunggu sejak resep masuk (jam server = WIB)
  function menit(t) { var d = new Date(String(t).slice(0, 19).replace(' ', 'T') + '+07:00'); return isNaN(d) ? null : Math.max(0, Math.round((Date.now() - d) / 60000)); }
  function durasi(m) { return m < 60 ? m + ' mnt' : m < 1440 ? Math.floor(m / 60) + ' jam ' + (m % 60 ? m % 60 + ' mnt' : '') : Math.floor(m / 1440) + ' hari'; }
  function umur(t) {
    var a = String(t || '').slice(0, 10), h = MD.hariIni(); if (!/^\d{4}-\d\d-\d\d$/.test(a) || a < '1900' || a > h) return '';
    var b = (h.slice(0, 4) - a.slice(0, 4)) * 12 + (h.slice(5, 7) - a.slice(5, 7)) - (h.slice(8) < a.slice(8) ? 1 : 0);
    return b >= 12 ? Math.floor(b / 12) + ' th' : b + ' bln';
  }
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || '\u00a0';
    var b = $('kAksi'); b.hidden = !aksi; b.classList.remove('ada');
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang) { document.body.classList.remove('isi-form'); $('kIsi').innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = ulang; }

  // ==================== daftar ====================
  var AWAL = { p: 'hari', dari: '', sampai: '', st: '', bayar: '', asal: '', poli: '', dokter: '', jenis: '', q: '' }, f = Object.assign({}, AWAL), DATA = null, kunciData = '', tMuat = 0, sibuk = 0, batas = 40, posisi = 0;
  try { var s = JSON.parse(localStorage.getItem(SIMPAN) || 'null'); if (s && s.hari === MD.hariIni()) Object.assign(f, s.f); } catch (e) {}
  function ingat() { try { localStorage.setItem(SIMPAN, JSON.stringify({ hari: MD.hariIni(), f: Object.assign({}, f, { q: '' }) })); } catch (e) {} }
  function rentang() {
    var h = MD.hariIni();
    return f.p === 'kemarin' ? [MD.geser(h, -1), MD.geser(h, -1)] : f.p === 'pilih' && f.dari ? [f.dari, f.sampai] : MD.periode(f.p) || [h, h];
  }
  function daftar() {
    var r = rentang(), h = MD.hariIni();
    kepala('Resep', r[0] === h && r[1] === h ? user.klinik : MD.jarak(r[0], r[1]), ['saring', 'Saring resep', saring]);
    $('kIsi').innerHTML = '<div class="pd-periode" id="sPeriode" role="group" aria-label="Periode resep masuk">' + [['hari', 'Hari ini'], ['kemarin', 'Kemarin'], ['7', '7 hari'], ['bulan', 'Bulan ini'], ['pilih', 'Pilih tanggal']].map(function (x) { return '<button type="button" data-p="' + x[0] + '" class="' + (f.p === x[0] ? 'aktif' : '') + '" aria-pressed="' + (f.p === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>'
      + '<div class="kl-status" id="sStatus" role="group" aria-label="Saring status"></div>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="sCari" placeholder="Nama, no. RM, atau no. resep" autocomplete="off" enterkeyhint="search" value="' + esc(f.q) + '"></label>'
      + '<div id="sDaftar"></div><p class="pq-waktu" id="sWaktu"></p>';
    $('sPeriode').onclick = function (e) {
      var b = e.target.closest('[data-p]'); if (!b) return;
      if (b.getAttribute('data-p') === 'pilih') return pilihTanggal();
      f.p = b.getAttribute('data-p'); batas = 40; ingat(); daftar();
    };
    $('sCari').oninput = function () { f.q = this.value; batas = 40; tampil(); };
    var y = posisi; posisi = 0;
    if (DATA && y) requestAnimationFrame(function () { scrollTo(0, y); });
    muatDaftar();
  }
  function pilihTanggal() {
    var r = rentang(), h = MD.hariIni();
    ML.buka('Pilih tanggal', ML.dua(ML.isian('Dari', 'dari', r[0], { tipe: 'date', atr: 'max="' + h + '"' }), ML.isian('Sampai', 'sampai', r[1], { tipe: 'date', atr: 'max="' + h + '"' })) + '<p class="pk-ket">Paling lama 62 hari.</p>' + ML.peringatan() + ML.tombol('Tampilkan'), function (F) {
      var d = ML.nilai(F);
      if (!d.dari || !d.sampai) return ML.salah(F, d.dari ? 'sampai' : 'dari', 'Isi kedua tanggal.');
      if (d.sampai < d.dari) return ML.salah(F, 'sampai', 'Tanggal sampai tidak boleh sebelum tanggal dari.');
      if (MD.lama(d.dari, d.sampai) > 63) return ML.salah(F, 'dari', 'Rentang tanggal paling lama 62 hari.');
      f.p = 'pilih'; f.dari = d.dari; f.sampai = d.sampai; batas = 40; ingat(); ML.tutup(); daftar();
    });
  }
  function muatDaftar(diam) {
    var r = rentang(), kunci = r.join(), id = ++urut;
    if (!diam) { if (kunci !== kunciData) { DATA = null; $('sDaftar').innerHTML = MD.rangka(2); } else { tampil(); $('sDaftar').classList.add('memuat'); } }
    sibuk = id;
    minta(F_ + 'permintaanResepList?fromDate=' + r[0] + '&toDate=' + r[1]).then(function (j) {
      if (sibuk === id) sibuk = 0;
      if (id !== urut || !$('sDaftar')) return;
      $('sDaftar').classList.remove('memuat');
      if (j.status !== 'success') {
        if (diam || (DATA && kunci === kunciData)) { $('sWaktu').textContent = 'Gagal memperbarui. ' + (j.message || ''); return; }
        $('sDaftar').innerHTML = MD.galat(j.message || 'Resep gagal dimuat.', 'x'); $('sDaftar').querySelector('[data-ulang]').onclick = function () { muatDaftar(); }; return;
      }
      DATA = j.data || []; kunciData = kunci; tMuat = Date.now(); tampil();
      $('sWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    });
  }
  function cocok(r) {
    if (f.bayar && String(r.provider_name || '') !== f.bayar) return false;
    if (f.asal && String(r.source_hub || '') !== f.asal) return false;
    if (f.poli && String(r.id_poli || '') !== f.poli) return false;
    if (f.dokter && String(r.id_doctor || '') !== f.dokter) return false;
    if (f.jenis === 'racikan' && !r.racikan) return false;
    if (f.jenis === 'bmhp' && !r.bmhp) return false;
    if (f.jenis === 'non' && (r.racikan || r.bmhp)) return false;
    var t = [r.patient_name, r.nomor_rm, r.nomor].join(' ').toLowerCase();
    return f.q.trim().toLowerCase().split(/\s+/).every(function (w) { return t.indexOf(w) >= 0; });
  }
  function adaSaring() { return !!(f.bayar || f.asal || f.poli || f.dokter || f.jenis); }
  function tampil() {
    $('kAksi').classList.toggle('ada', adaSaring());
    if (!DATA) return;
    var lolos = DATA.filter(cocok), hit = function (k) { return lolos.filter(function (r) { return r.status === k; }).length; };
    $('sStatus').innerHTML = ['menunggu', 'diproses', 'draf', 'selesai'].map(function (k) {
      var a = f.st === k, n = hit(k);
      return '<button type="button" data-s="' + k + '" aria-pressed="' + a + '" class="' + (a ? 'aktif' : '') + (k === 'menunggu' && n ? ' perlu' : '') + '"><b>' + n + '</b><span>' + (k === 'draf' ? 'Draf' : STATUS[k][0]) + '</span></button>';
    }).join('');
    $('sStatus').querySelectorAll('button').forEach(function (b) { b.onclick = function () { var k = b.getAttribute('data-s'); f.st = f.st === k ? '' : k; batas = 40; ingat(); tampil(); }; });
    var r = lolos.filter(function (x) { return f.st ? x.status === f.st : x.status !== 'selesai'; }), saringan = f.q || adaSaring();
    if (f.st === 'selesai') r.sort(function (a, b) { return String(b.terakhir).localeCompare(String(a.terakhir)); });
    if (!r.length) {
      var beres = !saringan && !f.st && DATA.length;
      $('sDaftar').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(saringan ? 'cari' : beres ? 'cekbulat' : 'resep') + '<p>' + (saringan ? 'Tidak ada resep yang cocok dengan pencarian atau saringan.' : beres ? 'Semua resep sudah selesai.' : DATA.length ? 'Tidak ada resep dengan status ini.' : 'Tidak ada permintaan resep pada periode ini.') + '</p>' + (saringan ? '<button type="button" class="pa-aktifkan" id="sHapus">Hapus saringan</button>' : '') + '</div>';
      if (saringan) $('sHapus').onclick = function () { f.q = f.bayar = f.asal = f.poli = f.dokter = f.jenis = ''; $('sCari').value = ''; ingat(); tampil(); };
      return;
    }
    $('sDaftar').innerHTML = '<p class="pl-jumlah">' + r.length + ' kunjungan ' + ({ menunggu: 'menunggu', diproses: 'sedang disiapkan', draf: 'masih draf dokter', selesai: 'selesai' }[f.st] || 'belum selesai') + '</p><div class="pl-baris">' + r.slice(0, batas).map(function (x) {
      var m = x.status === 'selesai' || x.status === 'draf' ? null : menit(x.created_at), non = x.jumlah - x.racikan - x.bmhp;
      return '<button type="button" class="kl-minta" data-no="' + esc(x.visit_ID) + '"><span><b>' + esc(x.patient_name || 'Tanpa nama') + '</b><em class="' + (m !== null && m > 30 ? 'merah' : '') + '">' + (m === null ? esc(String(x.status === 'selesai' ? x.terakhir : x.created_at).slice(11, 16)) : durasi(m)) + '</em></span>'
        + '<small>' + esc(gabung([MS.rm(x.nomor_rm), +x.id_provider === 1 ? 'BPJS' : x.provider_name, x.ranap ? 'Rawat inap' : ''])) + '<br>' + esc(gabung([x.id_poli || x.source_hub, x.id_doctor])) + '<br>'
        + esc(gabung([gabung([non > 0 ? non + ' resep' : '', x.racikan ? x.racikan + ' racikan' : '', x.bmhp ? x.bmhp + ' BMHP' : ''], ' + '), x.obat_pulang ? 'obat pulang' : '', 'masuk ' + kapan(x.created_at).replace('Hari ini pukul ', '')])) + '</small>'
        + '<small class="rs-status ' + STATUS[x.status][1] + '">' + STATUS[x.status][0] + (x.status !== 'selesai' && x.s3 ? ', ' + x.s3 + ' dari ' + x.jumlah + ' tiket selesai' : '') + '</small></button>';
    }).join('') + '</div>' + (r.length > batas ? '<button type="button" class="pl-lagi" id="sLagi">Tampilkan ' + Math.min(40, r.length - batas) + ' lagi</button>' : '');
    $('sDaftar').querySelectorAll('[data-no]').forEach(function (b) { b.onclick = function () { posisi = scrollY; R.ke('no=' + encodeURIComponent(b.getAttribute('data-no'))); }; });
    if ($('sLagi')) $('sLagi').onclick = function () { batas += 40; tampil(); };
  }
  function saring() {
    var D = DATA || [], unik = function (k, kini) {
      var o = {}; D.forEach(function (r) { if (r[k]) o[r[k]] = 1; }); if (kini) o[kini] = 1;
      return [['', 'Semua']].concat(Object.keys(o).sort(function (x, y) { return x.localeCompare(y, 'id'); }).map(function (v) { return [v, v]; }));
    };
    var el = ML.buka('Saring resep', ML.pilihan('Jenis resep', 'jenis', f.jenis, [['', 'Semua'], ['non', 'Non racikan saja'], ['racikan', 'Ada racikan'], ['bmhp', 'Ada BMHP']]) + ML.pilihan('Jenis bayar', 'bayar', f.bayar, unik('provider_name', f.bayar)) + ML.pilihan('Asal layanan', 'asal', f.asal, unik('source_hub', f.asal))
      + ML.pilihan('Poli', 'poli', f.poli, unik('id_poli', f.poli)) + ML.pilihan('Dokter', 'dokter', f.dokter, unik('id_doctor', f.dokter)) + ML.tombol('Terapkan') + '<button type="button" class="pk-tombol" data-kosong>Hapus semua saringan</button>', function (F) { Object.assign(f, ML.nilai(F)); batas = 40; ingat(); ML.tutup(); tampil(); });
    el.querySelector('[data-kosong]').onclick = function () { f = Object.assign({}, AWAL); batas = 40; ingat(); ML.tutup(); daftar(); };
  }
  // resep baru muncul sendiri: tiap 60 detik selama daftar terlihat; rincian disegarkan saat aplikasi dibuka lagi
  function segar() {
    if (document.hidden || !user || ML.terbuka() || document.querySelector('.mt-wadah,.pl-cetak')) return;
    if ($('sDaftar')) { if (!sibuk && !location.search && rentang()[1] === MD.hariIni() && Date.now() - tMuat >= 15000 && document.activeElement !== $('sCari')) muatDaftar(true); }
    else if (K && !kerja && Date.now() - tRinci > 15000) rinci(K.no);
  }
  setInterval(function () { if ($('sDaftar')) segar(); }, 60000);
  document.addEventListener('visibilitychange', segar);

  // ==================== rincian ====================
  var K = null, OBAT = null, kerja = false, tRinci = 0, jedaPanggil = 0;   // K = { no, p: pasien, t: tiket[], r: ringkas }
  function rinci(no) {
    var id = ++urut, el = $('kIsi'), ada = K && K.no === no;
    kepala('Rincian resep', ada ? K.p.nama : '');
    if (ada) { gambarRinci(); el.classList.add('memuat'); } else { K = null; el.innerHTML = MD.rangka(2); }
    var a = encodeURIComponent(no);
    return Promise.all([ada ? { ok: true, pasien: K.p } : minta('farmasi_data.php?pasien=' + a), minta(F_ + 'resepDetailVisit?no=' + a)]).then(function (h) {
      if (id !== urut) return;
      el.classList.remove('memuat');
      if (!h[0].ok) { if (h[0].kode === 404) { el.innerHTML = '<div class="pq-kosong">' + MS.ikon('cari') + '<p>Kunjungan tidak ditemukan di klinik ini.</p></div>'; return; } return gagal(h[0].pesan || h[0].message, function () { rinci(no); }); }
      if (h[1].status !== 'success') return ada ? MS.toast(h[1].message || 'Resep gagal diperbarui.', 'err') : gagal(h[1].message, function () { rinci(no); });
      K = { no: no, p: h[0].pasien, t: h[1].tiket || [], r: h[1].ringkas || {} }; tRinci = Date.now();
      gambarRinci();
    });
  }
  function namaObat(d) { var g = isi(d.pharmacy_name_generic), t = isi(d.pharmacy_name_trade); return g && t && g.toLowerCase() !== t.toLowerCase() ? g + ' / ' + t : g || t || '-'; }
  // status kunjungan: urutan sama dengan web (disiapkan, menunggu, selesai)
  function kini() { var ada = function (x) { return K.t.some(function (t) { return t.status_permintaan === x; }); }; return !K.t.length ? 0 : ada(2) ? 2 : ada(1) ? 1 : 3; }
  function tiketHtml(t) {
    var L = t.status_permintaan === 3, id = t.id_permintaan_farmasi, harga = t.items.some(function (d) { return d.harga > 0; }), rac = String(t.tipe_obat || '').toLowerCase() === 'racikan';
    return '<section class="ph-panel"><div class="kl-atas"><h2>' + esc(t.tipe_obat || 'Resep') + (+t.status_obat_pulang ? ', obat pulang' : '') + '</h2><em class="' + TIKET[t.status_permintaan][1] + '">' + TIKET[t.status_permintaan][0] + '</em></div>'
      + '<p class="kl-ket">' + esc(gabung([t.permintaan_number, kapan(t.created_at)])) + '</p>'
      + (rac && (t.rck_nama || t.rck_jumlah || t.rck_signa) ? '<p class="rs-racik"><b>' + esc(t.rck_nama || 'Racikan') + '</b>' + esc(gabung([t.rck_jumlah ? t.rck_jumlah + ' ' + (t.rck_satuan || '') : '', t.rck_signa])) + '</p>' : '')
      + (isi(t.catatan_permintaan) ? '<p class="pk-awas">Catatan dokter: ' + esc(t.catatan_permintaan) + '</p>' : '')
      + (t.items.length ? t.items.map(function (d) {
        var h = '<span><b>' + esc(namaObat(d)) + '</b><small class="rs-signa">' + esc(d.signa || 'Signa belum diisi') + '</small>' + (isi(d.catatan) || harga ? '<small>' + esc(gabung([harga ? rp(d.subtotal) : '', isi(d.catatan)])) + '</small>' : '') + '</span><em>' + MD.ang(d.qty) + (d.pharmacy_unit ? '<i>' + esc(d.pharmacy_unit) + '</i>' : '') + '</em>';
        return L ? '<div class="pd-baris rs-obat">' + h + '</div>' : '<button type="button" class="pd-baris rs-obat" data-item="' + d.id_pharmacy_details + '">' + h + MS.ikon('panah') + '</button>';
      }).join('') : MD.kosong('Belum ada obat di tiket ini.'))
      + (harga && t.items.length > 1 ? '<div class="ks-kembali"><span>Total tiket</span><b style="font-size:17px">' + rp(t.total) + '</b></div>' : '')
      + '<div class="pk-dua"><button type="button" data-tambah="' + id + '">Tambah obat</button><button type="button" data-cetak="' + id + '">Cetak</button></div></section>';
  }
  function gambarRinci() {
    var p = K.p, nama = p.nama || 'Tanpa nama', n = K.t.length, st = kini(), jalan = st === 1 || st === 2;
    kepala('Rincian resep', nama);
    document.body.classList.toggle('isi-form', jalan);
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="kl-pasien"><span class="pr-foto" aria-hidden="true">' + esc(nama.trim().charAt(0).toUpperCase()) + '</span><div><b>' + esc(nama) + '</b><small>' + esc(gabung([MS.rm(p.nomor_rm), p.patient_gender, umur(p.patient_datebirth)])) + '</small><small>' + esc(gabung([+p.id_provider === 1 ? 'BPJS' : p.provider_name, p.id_poli || p.source_hub, p.id_doctor])) + '</small><small>' + esc(gabung([kapan(p.visit_date + ' ' + (p.visit_time || '')), p.visit_antrian ? 'antrean ' + p.visit_antrian : ''])) + '</small></div></div>'
      + (p.alergi ? '<p class="rs-alergi">' + MS.ikon('awas') + '<span><b>Alergi</b>' + esc(p.alergi) + '</span></p>' : '')
      + (n ? '<button type="button" class="kl-tambah" id="sPanggil">' + MS.ikon('suara') + 'Panggil pasien</button>' : '') + '</section>'
      + (n ? '<p class="pl-jumlah">' + n + ' tiket' + (K.r.total ? ', total ' + rp(K.r.total) : '') + '</p>' + K.t.map(tiketHtml).join('') : '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon('resep') + '<p>Belum ada resep yang dikirim dokter ke farmasi untuk kunjungan ini.</p></div>')
      + (st === 2 ? '<button type="button" class="pk-tombol" id="sMundur">Kembalikan ke Menunggu</button>' : '')
      + (jalan ? '<div class="pk-kaki"><button type="button" class="m-btn pm-btn" id="sMaju"><span class="m-spin"></span><span class="t">' + (st === 1 ? 'Mulai siapkan' : 'Obat sudah diserahkan') + '</span></button></div>' : '');
    var q = function (s, fn) { $('kIsi').querySelectorAll(s).forEach(function (b) { b.onclick = function () { fn(b); }; }); };
    q('[data-item]', function (b) { var id = b.getAttribute('data-item'); K.t.forEach(function (t) { t.items.forEach(function (d) { if (String(d.id_pharmacy_details) === id) isian(t, d, null); }); }); });
    q('[data-tambah]', function (b) { pilihObat(tiket(b.getAttribute('data-tambah'))); });
    q('[data-cetak]', function (b) { pilihCetak(b.getAttribute('data-cetak')); });
    if ($('sPanggil')) { $('sPanggil').onclick = panggil; $('sPanggil').disabled = Date.now() < jedaPanggil; }
    if ($('sMaju')) $('sMaju').onclick = function () { ubahStatus(st + 1, this); };
    if ($('sMundur')) $('sMundur').onclick = function () { ubahStatus(1, $('sMaju')); };
  }
  function tiket(id) { return K.t.filter(function (t) { return t.id_permintaan_farmasi === +id; })[0]; }

  // ---------- status ----------
  function ubahStatus(s, b) {
    var no = K.no, sisa = K.t.filter(function (t) { return t.status_permintaan !== 3; }).length, tanpa = K.t.some(function (t) { return t.status_permintaan !== 3 && !t.items.length; });
    (s === 2 ? Promise.resolve(true) : MS.tanya(s === 3 ? { judul: 'Tandai selesai?', isi: (sisa > 1 ? sisa + ' tiket ditandai selesai. ' : '') + (tanpa ? 'Ada tiket tanpa obat. ' : '') + 'Obat pada tiket selesai tidak bisa diubah atau dihapus lagi.', jenis: 'awas', ya: 'Tandai selesai' } : { judul: 'Kembalikan ke Menunggu?', isi: 'Berlaku untuk semua tiket yang belum selesai.', jenis: 'awas', ya: 'Kembalikan' })).then(function (ya) {
      if (!ya || !K || K.no !== no || kerja) return;
      kerja = true; MS.tombolMuat(b, true, 'Menyimpan…'); if ($('sMundur')) $('sMundur').disabled = true;
      kirim(F_ + 'approveTiketOrder.php', { json: { visit: no, status: s } }).then(function (h) {
        kerja = false;
        MS.toast(h.ok ? { 1: 'Resep dikembalikan ke Menunggu.', 2: 'Resep sedang disiapkan.', 3: 'Resep selesai.' }[s] : h.pesan || 'Status tidak berubah.', h.ok ? 'ok' : 'err');
        if (K && K.no === no && !$('sDaftar')) rinci(no);
      });
    });
  }
  function panggil() {
    var p = K.p, b = $('sPanggil');
    b.disabled = true; jedaPanggil = Date.now() + 15000;
    MS.minta('../controller/admisi/soundFarmasi.php', { data: { text: 'pasien ' + p.nama + ', dipersilahkan untuk mengambil obat', requestIdFarmasi: window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now() + '' + Math.random(), nama_pasien: p.nama || '', asalpoli: p.id_poli || '', visit_id: K.no } }).then(balik).then(function (j) {
      MS.toast(j.success ? 'Pasien dipanggil.' : 'Panggilan gagal dikirim. Coba lagi.', j.success ? 'ok' : 'err');
      jedaPanggil = Date.now() + (j.success ? 5000 : 0);
      setTimeout(function () { if ($('sPanggil')) $('sPanggil').disabled = false; }, j.success ? 5000 : 0);
    });
  }
  function pilihCetak(id) {
    var q = '?no=' + encodeURIComponent(K.no) + '&rm=' + encodeURIComponent(K.p.nomor_rm || '') + '&id=' + id;
    ML.buka('Cetak', '<div class="pl-aksi"><button type="button" data-c="struk">' + MS.ikon('tagihan', 'ik', 'duotone') + '<span>Struk obat<small>Untuk printer thermal</small></span></button><button type="button" data-c="resep">' + MS.ikon('dokumen', 'ik', 'duotone') + '<span>Resep<small>Lembar resep, bisa disimpan sebagai PDF</small></span></button></div>').querySelectorAll('[data-c]').forEach(function (b) {
      b.onclick = function () { var s = b.getAttribute('data-c') === 'struk'; ML.cetak('../module/print/' + (s ? 'struk_obat' : 'resep') + q, s ? 'Struk obat' : 'Resep', s ? 380 : 860); };
    });
  }

  // ---------- obat ----------
  // tiket sudah dikirim dokter: perubahan obat ikut diperbarui di PCare (hanya pasien BPJS, aturan sama dengan sinkronObatPcare)
  function sinkron(t, pesan) {
    if (+K.p.id_provider !== 1) { MS.toast(pesan, 'ok'); return; }
    MS.toast(pesan + ' Memperbarui PCare…');
    return kirim(F_ + 'sinkronObatPcare.php', { json: { id_permintaan_farmasi: t.id_permintaan_farmasi } }).then(function (h) {
      if (h.ok || h.data.status === 'skip') return MS.toast(pesan + (h.ok ? ' PCare sudah diperbarui.' : ''), 'ok');
      return MS.tanya({ judul: 'PCare belum diperbarui', isi: (h.pesan || 'Gagal mengirim ke PCare.') + ' Data obat di klinik sudah tersimpan.', jenis: 'awas', ya: 'Coba lagi', tidak: 'Tutup' }).then(function (ya) { if (ya && K) return sinkron(t, 'Obat dikirim ulang.'); });
    });
  }
  function usai(t, pesan) { ML.tutup(); var no = K.no; sinkron(t, pesan); rinci(no); }
  function pilihObat(t, d) {
    var no = K.no;
    (OBAT ? Promise.resolve(true) : minta('farmasi_data.php?obat=1').then(function (j) { if (j.ok) { OBAT = j.obat; return true; } MS.toast(j.pesan || j.message || 'Daftar obat gagal dimuat.', 'err'); })).then(function (ok) {
      if (!ok || !K || K.no !== no) return;
      if (!OBAT.length) { OBAT = null; return MS.tanya({ judul: 'Belum ada obat aktif', isi: 'Tambahkan obat lewat menu Stok obat.', jenis: 'awas', ya: 'Mengerti', tidak: null }); }
      ML.buka(d ? 'Ganti obat' : 'Pilih obat', '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari obat</span><input type="search" id="tCari" placeholder="Cari nama obat" autocomplete="off"></label><div class="ks-pilih" id="tDaftar"></div>');
      function isiDaftar() {
        var w = $('tCari').value.trim().toLowerCase().split(/\s+/), a = OBAT.filter(function (x) { var s = (x.nama + ' ' + x.dagang).toLowerCase(); return w.every(function (k) { return s.indexOf(k) >= 0; }); });
        $('tDaftar').innerHTML = a.length ? a.slice(0, 60).map(function (x) { return '<button type="button" class="pd-baris" data-i="' + OBAT.indexOf(x) + '"><span><b>' + esc(x.nama) + '</b>' + (x.dagang || x.unit ? '<small>' + esc(gabung([x.dagang, x.unit])) + '</small>' : '') + '</span><em>' + (x.harga > 0 ? rp(x.harga) : '') + '</em></button>'; }).join('') + (a.length > 60 ? '<p class="pk-ket">' + (a.length - 60) + ' lainnya. Ketik nama untuk mempersempit.</p>' : '') : MD.kosong('Tidak ada obat yang cocok.');
      }
      $('tCari').oninput = isiDaftar;
      $('tCari').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } };
      $('tDaftar').onclick = function (e) { var b = e.target.closest('[data-i]'); if (b) isian(t, d, OBAT[+b.getAttribute('data-i')]); };
      isiDaftar();
    });
  }
  var urutStok = 0;
  // d = item yang diubah (null = tambah), o = obat terpilih (null = tetap obat pada item)
  function isian(t, d, o) {
    var F = ML.el, x = o || { id: d.id_pharmacy, nama: namaObat(d), dagang: '', unit: d.pharmacy_unit || '', harga: d.harga }, ke = ++urutStok, stok = null;
    var el = ML.buka(d ? 'Ubah obat' : 'Tambah obat', '<div class="pd-baris" style="margin-top:6px"><span><b>' + esc(x.nama) + '</b><small>' + esc(gabung([x.dagang, x.harga > 0 ? rp(x.harga) : ''])) + '</small><small id="tStok" role="status">Memeriksa stok…</small></span><button type="button" class="pa-aktifkan" data-ganti>Ganti</button></div>'
      + (!d && t.status_permintaan === 3 ? '<p class="pk-awas">Tiket ini sudah selesai. Obat yang ditambahkan langsung terkunci.</p>' : '')
      + ML.isian('Jumlah' + (x.unit ? ' (' + esc(x.unit) + ')' : ''), 'qty', d ? d.qty : '', { mode: 'numeric', maks: 6, wajib: 1 }) + '<p class="pk-ket" id="tKurang" style="color:#b83737" hidden></p>'
      + ML.isian('Signa', 'signa', d ? d.signa || '' : '', { maks: 255, wajib: 1, isi: 'Contoh: 3 x 1 sesudah makan' }) + '<div class="ks-cepat" id="tSigna">' + ['1 x 1', '2 x 1', '3 x 1', '4 x 1'].map(function (v) { return '<button type="button">' + v + '</button>'; }).join('') + '</div>'
      + ML.area('Catatan', 'catatan', d ? d.catatan || '' : '', { maks: 1000 }) + ML.peringatan() + ML.tombol(d ? 'Simpan' : 'Tambahkan') + (d ? '<button type="button" class="pk-hapus" data-hapus>Hapus obat</button>' : ''), function () {
        var n = ML.nilai(F);
        if (!/^[1-9]\d{0,5}$/.test(n.qty)) return ML.salah(F, 'qty', 'Jumlah harus angka bulat, minimal 1.');
        if (!n.signa) return ML.salah(F, 'signa', 'Isi signa atau aturan pakai.');
        var data = { id_permintaan_farmasi: t.id_permintaan_farmasi, id_pharmacy: x.id, qty: n.qty, signa: n.signa, catatan: n.catatan };
        if (d) data.id_pharmacy_details = d.id_pharmacy_details;
        ML.proses(F, function () { return kirim(ITEM, { cara: d ? 'PUT' : 'POST', data: data }); }, function () { usai(t, d ? 'Obat diperbarui.' : 'Obat ditambahkan.'); });
      }, true);
    el.querySelector('[data-ganti]').onclick = function () { pilihObat(t, d); };
    var Q = F.querySelector('[name=qty]'), S = F.querySelector('[name=signa]');
    // stok di server sudah dikurangi jumlah lama item ini, jadi yang dibandingkan hanya tambahannya
    function cekStok() {
      var butuh = (parseInt(Q.value, 10) || 0) - (d && String(d.id_pharmacy) === String(x.id) ? d.qty : 0), w = $('tKurang');
      if (!w) return;
      w.hidden = stok === null || butuh <= 0 || butuh <= stok; if (!w.hidden) w.textContent = 'Melebihi stok saat ini. Obat tetap bisa disimpan.';
    }
    [Q, S].forEach(function (e) { e.addEventListener('input', function () { MS.alertHapus(F.querySelector('[data-alert]')); cekStok(); }); });
    $('tSigna').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; S.value = b.textContent + (S.value.trim() ? ' ' + S.value.trim().replace(/^\d+\s*x\s*\d+\s*/i, '') : ''); S.value = S.value.trim(); S.dispatchEvent(new Event('input', { bubbles: true })); };
    minta('../controller/pharmacy/pharmacyStockController.php?action=detail&id_pharmacy=' + encodeURIComponent(x.id)).then(function (j) {
      if (ke !== urutStok || !$('tStok')) return;
      if (j.status !== true) { $('tStok').textContent = 'Stok tidak tersedia'; return; }
      stok = +j.data.stok_saat_ini; $('tStok').textContent = 'Stok saat ini ' + MD.ang(stok) + ' ' + (j.data.satuan || ''); cekStok();
    });
    if (d) el.querySelector('[data-hapus]').onclick = function () {
      MS.tanya({ judul: 'Hapus obat?', isi: gabung([namaObat(d), d.qty + ' ' + (d.pharmacy_unit || ''), d.signa]), jenis: 'awas', ya: 'Hapus', bahaya: true }).then(function (ya) {
        if (ya) kirim(ITEM + '?id=' + encodeURIComponent(d.id_pharmacy_details), { cara: 'DELETE' }).then(function (h) { if (h.ok) usai(t, 'Obat dihapus.'); else MS.toast(h.pesan || 'Obat gagal dihapus.', 'err'); });
      });
    };
  }

  // ==================== mulai ====================
  var luarHalaman = false; try { luarHalaman = document.referrer && new URL(document.referrer).pathname !== location.pathname && /\/mobile\//.test(document.referrer); } catch (e) {}
  R = ML.rute({
    gambar: function (q) {
      var no = q.get('no') || '';
      document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat');
      $('kLogo').hidden = !!no; $('kKembali').hidden = !no;
      if (no) rinci(no); else daftar();
    },
    induk: function () { return ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali');
  // dibuka dari halaman Antrean: kembali ke sana, bukan ke daftar resep
  $('kKembali').onclick = function () { if (luarHalaman && !(history.state && history.state.dalam)) history.back(); else R.kembali(); };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('resep').then(function (u) {
    if (!u) { gagal('Tidak ada koneksi internet.', function () { location.reload(); }); return; }
    user = u;
    if (!u.kelola || !u.kelola.resep) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke resep farmasi. Hubungi admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    R.mulai();
  });
})();
