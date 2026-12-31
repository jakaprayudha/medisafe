// Kasir mobile: daftar tagihan, rincian tindakan & obat, dan pembayaran. API & aturan sama dengan module/admin/kasir dan kasir_detail di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc, rp = MD.rp;
  var V = '../controller/visit/', SIMPAN = 'ms_kasir', user = null, R, urut = 0;

  function balik(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); } return j.galat ? { status: 'error', galat: true, message: j.pesan } : j; }
  function minta(url, o) { return MS.minta(url, o).then(balik); }
  function kirim(url, o) { return minta(url, o).then(function (j) { return { ok: j.status === 'success', pesan: j.message, data: j }; }); }
  function gabung(a, p) { return a.filter(Boolean).join(p || ', '); }
  function tgl(t) { t = String(t || '').slice(0, 10); return /^\d{4}-\d\d-\d\d$/.test(t) && t > '1900' ? MD.tgl(t) : ''; }
  function kapan(d, j) { return gabung([String(d).slice(0, 10) === MD.hariIni() ? 'Hari ini' : tgl(d), String(j || '').slice(0, 5)], ' pukul '); }
  function metodeTeks(m) { return m === 'AUTO' ? 'Tanpa tagihan' : m || '-'; }
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || ' ';
    var b = $('kAksi'); b.hidden = !aksi; b.classList.remove('ada');
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang) { document.body.classList.remove('isi-form'); $('kIsi').innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = ulang; }

  // ==================== daftar tagihan ====================
  var AWAL = { p: 'hari', dari: '', sampai: '', st: '', dokter: '', poli: '', bayar: '', q: '' }, f = Object.assign({}, AWAL), DATA = null, kunciData = '', tMuat = 0, sibuk = 0, batas = 40, posisi = 0;
  try { var s = JSON.parse(localStorage.getItem(SIMPAN) || 'null'); if (s && s.hari === MD.hariIni()) Object.assign(f, s.f); } catch (e) {}
  function ingat() { try { localStorage.setItem(SIMPAN, JSON.stringify({ hari: MD.hariIni(), f: Object.assign({}, f, { q: '' }) })); } catch (e) {} }
  function rentang() {
    var h = MD.hariIni();
    return f.p === 'kemarin' ? [MD.geser(h, -1), MD.geser(h, -1)] : f.p === 'pilih' && f.dari ? [f.dari, f.sampai] : MD.periode(f.p) || [h, h];
  }
  function daftar() {
    var r = rentang(), h = MD.hariIni();
    kepala('Kasir', r[0] === h && r[1] === h ? user.klinik : MD.jarak(r[0], r[1]), ['saring', 'Saring tagihan', saring]);
    $('kIsi').innerHTML = '<div class="pd-periode" id="sPeriode" role="group" aria-label="Periode kunjungan">' + [['hari', 'Hari ini'], ['kemarin', 'Kemarin'], ['7', '7 hari'], ['bulan', 'Bulan ini'], ['pilih', 'Pilih tanggal']].map(function (x) { return '<button type="button" data-p="' + x[0] + '" class="' + (f.p === x[0] ? 'aktif' : '') + '" aria-pressed="' + (f.p === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>'
      + '<section class="ph-panel ks-uang"><div><span>Belum dibayar</span><b id="sBelum">–</b></div><div><span>Sudah diterima</span><b id="sTerima">–</b></div></section>'
      + '<div class="kl-status tiga" id="sStatus" role="group" aria-label="Saring status"></div>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="sCari" placeholder="Nama, no. RM, atau no. transaksi" autocomplete="off" enterkeyhint="search" value="' + esc(f.q) + '"></label>'
      + '<div id="sDaftar"></div><p class="pq-waktu" id="sWaktu"></p>';
    $('sPeriode').onclick = function (e) {
      var b = e.target.closest('[data-p]'); if (!b) return;
      if (b.getAttribute('data-p') === 'pilih') return pilihTanggal();
      f.p = b.getAttribute('data-p'); batas = 40; ingat(); daftar();
    };
    $('sCari').oninput = function () { f.q = this.value; tampil(); };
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
    minta(V + 'kasirList?fromDate=' + r[0] + '&toDate=' + r[1]).then(function (j) {
      if (sibuk === id) sibuk = 0;
      if (id !== urut || !$('sDaftar')) return;
      $('sDaftar').classList.remove('memuat');
      if (j.status !== 'success') {
        if (diam || (DATA && kunci === kunciData)) { $('sWaktu').textContent = 'Gagal memperbarui. ' + (j.message || ''); return; }
        $('sDaftar').innerHTML = MD.galat(j.message || 'Tagihan gagal dimuat.', 'x'); $('sDaftar').querySelector('[data-ulang]').onclick = function () { muatDaftar(); }; return;
      }
      DATA = j.data || []; kunciData = kunci; tMuat = Date.now(); tampil();
      $('sWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    });
  }
  function cocok(r) {
    if (f.dokter && String(r.dokter || '') !== f.dokter) return false;
    if (f.poli && String(r.poli || '') !== f.poli) return false;
    if (f.bayar && String(r.provider_name || '') !== f.bayar) return false;
    var t = [r.patient_name, r.nomor_rm, r.nomor_transaksi].join(' ').toLowerCase();
    return f.q.trim().toLowerCase().split(/\s+/).every(function (w) { return t.indexOf(w) >= 0; });
  }
  function jumlah(a, k) { return a.reduce(function (n, r) { return n + (+r[k] || 0); }, 0); }
  function tampil() {
    $('kAksi').classList.toggle('ada', !!(f.dokter || f.poli || f.bayar));
    if (!DATA) return;
    var lolos = DATA.filter(cocok), S = { ada: function (r) { return !r.lunas && r.tagihan > 0; }, nol: function (r) { return !r.lunas && !(r.tagihan > 0); }, lunas: function (r) { return r.lunas; } };
    $('sBelum').textContent = rp(jumlah(lolos.filter(S.ada), 'tagihan')); $('sTerima').textContent = rp(jumlah(lolos.filter(S.lunas), 'dibayar'));
    $('sStatus').innerHTML = [['ada', 'Ada tagihan'], ['nol', 'Tanpa tagihan'], ['lunas', 'Lunas']].map(function (x) {
      var a = f.st === x[0];
      return '<button type="button" data-s="' + x[0] + '" aria-pressed="' + a + '" class="' + (a ? 'aktif' : '') + '"><b>' + lolos.filter(S[x[0]]).length + '</b><span>' + x[1] + '</span></button>';
    }).join('');
    $('sStatus').querySelectorAll('button').forEach(function (b) { b.onclick = function () { var s = b.getAttribute('data-s'); f.st = f.st === s ? '' : s; batas = 40; ingat(); tampil(); }; });
    var r = lolos.filter(f.st ? S[f.st] : function (x) { return !x.lunas; }), saringan = f.q || f.dokter || f.poli || f.bayar;
    if (!r.length) {
      var beres = !saringan && !f.st && DATA.length;
      $('sDaftar').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(saringan ? 'cari' : beres ? 'cekbulat' : 'tagihan') + '<p>' + (saringan ? 'Tidak ada tagihan yang cocok dengan pencarian atau saringan.' : beres ? 'Semua kunjungan sudah lunas.' : DATA.length ? { ada: 'Tidak ada tagihan yang belum dibayar.', nol: 'Tidak ada kunjungan tanpa tagihan.', lunas: 'Belum ada pembayaran pada periode ini.' }[f.st] : 'Belum ada kunjungan selesai pada periode ini. Pasien muncul setelah dokter menekan Selesai Pemeriksaan.') + '</p>' + (saringan ? '<button type="button" class="pa-aktifkan" id="sHapus">Hapus saringan</button>' : '') + '</div>';
      if (saringan) $('sHapus').onclick = function () { f.q = f.dokter = f.poli = f.bayar = ''; $('sCari').value = ''; ingat(); tampil(); };
      return;
    }
    $('sDaftar').innerHTML = '<p class="pl-jumlah">' + r.length + ' kunjungan ' + ({ ada: 'dengan tagihan belum dibayar', nol: 'tanpa tagihan', lunas: 'lunas' }[f.st] || 'belum bayar') + '</p><div class="pl-baris">' + r.slice(0, batas).map(function (x) {
      var uang = x.lunas ? x.dibayar : x.tagihan;
      return '<button type="button" class="kl-minta" data-no="' + esc(x.visit_ID) + '"><span><b>' + esc(x.patient_name || 'Tanpa nama') + '</b><em class="rp' + (uang > 0 ? '' : ' nol') + '">' + rp(uang) + '</em></span>'
        + '<small>' + esc(gabung([MS.rm(x.nomor_rm), x.id_provider === 1 ? 'BPJS' : x.provider_name, x.rawat_inap ? 'Rawat inap' : ''])) + '<br>' + esc(gabung([x.poli, x.dokter])) + '<br>' + esc(kapan(x.visit_date, x.visit_time))
        + (x.lunas ? '<br>' + esc(gabung([metodeTeks(x.metode_bayar), x.nomor_transaksi ? 'No. ' + x.nomor_transaksi : ''])) : '') + '</small></button>';
    }).join('') + '</div>' + (r.length > batas ? '<button type="button" class="pl-lagi" id="sLagi">Tampilkan ' + Math.min(40, r.length - batas) + ' lagi</button>' : '');
    $('sDaftar').querySelectorAll('[data-no]').forEach(function (b) { b.onclick = function () { posisi = scrollY; R.ke('no=' + encodeURIComponent(b.getAttribute('data-no'))); }; });
    if ($('sLagi')) $('sLagi').onclick = function () { batas += 40; tampil(); };
  }
  function saring() {
    var D = DATA || [], unik = function (k, kini) {
      var o = {}; D.forEach(function (r) { if (r[k]) o[r[k]] = 1; }); if (kini) o[kini] = 1;
      return [['', 'Semua']].concat(Object.keys(o).sort(function (x, y) { return x.localeCompare(y, 'id'); }).map(function (v) { return [v, v]; }));
    };
    var isi = ML.buka('Saring tagihan', ML.pilihan('Jenis bayar', 'bayar', f.bayar, unik('provider_name', f.bayar)) + ML.pilihan('Dokter', 'dokter', f.dokter, unik('dokter', f.dokter)) + ML.pilihan('Poli', 'poli', f.poli, unik('poli', f.poli))
      + ML.tombol('Terapkan') + '<button type="button" class="pk-tombol" data-kosong>Hapus semua saringan</button>', function (F) { Object.assign(f, ML.nilai(F)); batas = 40; ingat(); ML.tutup(); tampil(); });
    isi.querySelector('[data-kosong]').onclick = function () { f = Object.assign({}, AWAL); batas = 40; ingat(); ML.tutup(); daftar(); };
  }
  // tagihan baru muncul sendiri: tiap 60 detik selama daftar terlihat dan rentangnya sampai hari ini
  function segar() {
    if (document.hidden || !user || location.search || !$('sDaftar') || ML.terbuka() || sibuk || rentang()[1] !== MD.hariIni() || Date.now() - tMuat < 15000 || document.activeElement === $('sCari')) return;
    muatDaftar(true);
  }
  setInterval(segar, 60000);
  document.addEventListener('visibilitychange', segar);

  // ==================== rincian satu kunjungan ====================
  var K = null, TARIF = null, TIKET = { 0: 'Draf dokter', 1: 'Menunggu farmasi', 2: 'Disiapkan', 3: 'Selesai' };   // K = { no, k: kunjungan, t: tagihan }
  function ambil(no) { return minta(V + 'kasirDetail?no=' + encodeURIComponent(no)).then(function (j) { if (j.status === 'success') K = { no: no, k: j.kunjungan, t: j.tagihan }; return j; }); }
  function umur(t) {
    var a = String(t || '').slice(0, 10), h = MD.hariIni(); if (!tgl(a) || a > h) return '';
    var b = (h.slice(0, 4) - a.slice(0, 4)) * 12 + (h.slice(5, 7) - a.slice(5, 7)) - (h.slice(8) < a.slice(8) ? 1 : 0);
    return b >= 12 ? Math.floor(b / 12) + ' th' : b + ' bln';
  }
  function rinci(no) {
    var id = ++urut, el = $('kIsi');
    kepala('Rincian tagihan', K && K.no === no ? K.k.patient_name : '');
    if (K && K.no === no) { gambarRinci(); el.classList.add('memuat'); } else { K = null; el.innerHTML = MD.rangka(2); }
    return ambil(no).then(function (j) {
      if (id !== urut) return;
      el.classList.remove('memuat');
      if (j.status !== 'success') { $('kAksi').hidden = true; if (j.kode === 404) { el.innerHTML = '<div class="pq-kosong">' + MS.ikon('cari') + '<p>Kunjungan tidak ditemukan di klinik ini.</p></div>'; return; } return gagal(j.message, function () { rinci(no); }); }
      gambarRinci();
      return true;
    });
  }
  function kolom(a) { return '<dl class="ks-rinci">' + a.map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl>'; }
  function gambarRinci() {
    var k = K.k, t = K.t, nama = k.patient_name || 'Tanpa nama', L = k.lunas, tiket = null, ke = 0;
    kepala('Rincian tagihan', nama, ['cetak', 'Cetak', pilihCetak]);
    document.body.classList.toggle('isi-form', !L);
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="kl-pasien"><span class="pr-foto" aria-hidden="true">' + esc(nama.trim().charAt(0).toUpperCase()) + '</span><div><b>' + esc(nama) + '</b><small>' + esc(gabung([MS.rm(k.nomor_rm), k.patient_gender, umur(k.patient_datebirth)])) + '</small><small>' + esc(gabung([k.provider_name, k.id_poli, k.id_doctor])) + '</small><small>' + esc(kapan(k.visit_date, k.visit_time)) + (+k.status_rawatinap === 1 ? ', rawat inap' : '') + '</small></div></div></section>'
      + '<section class="ph-panel"><div class="kl-atas"><div class="ks-total"><span>' + (L ? 'Sudah dibayar' : 'Total tagihan') + '</span><b>' + rp(L ? k.amount_results : t.total) + '</b></div><em class="' + (L ? 'hijau' : '') + '">' + (L ? 'Lunas' : 'Belum bayar') + '</em></div>'
      + kolom([['Tindakan dan administrasi', rp(t.total_jasa)], ['Obat dan BMHP', rp(t.total_obat)]].concat(L ? [['Metode', metodeTeks(k.metode_bayar)], ['No. transaksi', k.nomor_transaksi || '-'], ['Uang diterima', rp(k.amount_payment)], ['Kembalian', rp(k.amount_changes)]] : []))
      + (L && k.amount_results !== t.total ? '<p class="pk-awas">Rincian sekarang ' + rp(t.total) + ', berbeda dari yang sudah dibayar.</p>' : '')
      + (!L && t.tiket_belum_selesai ? '<p class="pk-awas">' + t.tiket_belum_selesai + ' resep belum selesai di farmasi. Harga obat masih bisa berubah.</p>' : '')
      + (L ? '<div class="pk-dua"><button type="button" class="utama" data-cetak="struk">Cetak struk</button><button type="button" data-cetak="a4">Cetak invoice</button></div>' : '') + '</section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Tindakan dan administrasi</h2></div>'
      + (t.jasa.length ? t.jasa.map(function (b) {
        var isi = '<span><b>' + esc(b.billing_item) + '</b><small>' + b.billing_qty + ' x ' + rp(b.billing_price) + (b.billing_discount ? ', diskon ' + rp(b.billing_discount) : '') + (gabung([b.billing_category, b.billing_notes]) ? '<br>' + esc(gabung([b.billing_category, b.billing_notes])) : '') + '</small></span><em>' + rp(b.subtotal) + '</em>';
        return L ? '<div class="pd-baris">' + isi + '</div>' : '<button type="button" class="pd-baris" data-jasa="' + b.id_billing + '">' + isi + MS.ikon('panah') + '</button>';
      }).join('') : MD.kosong('Belum ada tindakan.'))
      + (L ? '' : '<button type="button" class="kl-tambah" id="sTambah">' + MS.ikon('tambah') + 'Tambah tindakan</button>') + '</section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Obat dan BMHP</h2></div>' + (t.obat.length ? t.obat.map(function (o) {
        var h = '';
        if (o.id_tiket !== tiket) { tiket = o.id_tiket; ke++; h = '<p class="ks-tiket">' + esc(gabung([o.tiket || 'Resep ' + ke, String(o.tiket_dibuat || '').slice(11, 16), TIKET[o.status_tiket]])) + '</p>'; }
        return h + '<div class="pd-baris"><span><b>' + esc(o.nama) + '</b><small>' + o.qty + (o.satuan ? ' ' + esc(o.satuan) : '') + ' x ' + rp(o.harga) + (o.racikan ? '<br>Racikan: ' + esc(o.racikan) : '') + '</small></span><em>' + rp(o.subtotal) + '</em></div>';
      }).join('') : MD.kosong('Tidak ada resep untuk kunjungan ini.')) + '</section>'
      + (L ? '' : '<div class="pk-kaki"><button type="button" class="m-btn pm-btn" id="sBayar"><span class="m-spin"></span><span class="t">' + (t.total > 0 ? 'Bayar ' + rp(t.total) : 'Tandai lunas tanpa tagihan') + '</span></button></div>');
    $('kIsi').querySelectorAll('[data-cetak]').forEach(function (b) { b.onclick = function () { cetak(b.getAttribute('data-cetak')); }; });
    if (L) return;
    $('kIsi').querySelectorAll('[data-jasa]').forEach(function (b) { b.onclick = function () { ubah(t.jasa.filter(function (x) { return x.id_billing === +b.getAttribute('data-jasa'); })[0]); }; });
    $('sTambah').onclick = tambah; $('sBayar').onclick = mulaiBayar;
  }
  function cetak(format) { if (K) ML.cetak('../module/print/struk_billing?cetak=0&format=' + format + '&no=' + encodeURIComponent(K.no) + '&rm=' + encodeURIComponent(K.k.nomor_rm || ''), format === 'struk' ? 'Struk pembayaran' : 'Invoice', format === 'struk' ? 380 : 860); }
  function pilihCetak() {
    var isi = ML.buka('Cetak', '<div class="pl-aksi"><button type="button" data-c="struk">' + MS.ikon('tagihan', 'ik', 'duotone') + '<span>Struk<small>Untuk printer thermal</small></span></button><button type="button" data-c="a4">' + MS.ikon('dokumen', 'ik', 'duotone') + '<span>Invoice A4<small>Rincian lengkap, bisa disimpan sebagai PDF</small></span></button></div>');
    isi.querySelectorAll('[data-c]').forEach(function (b) { b.onclick = function () { cetak(b.getAttribute('data-c')); }; });
  }

  // ---------- tindakan ----------
  function beres(h) { MS.toast(h.pesan, 'ok'); ML.tutup(); rinci(K.no); }
  function hitungSub(F, harga) {
    MS.alertHapus(F.querySelector('[data-alert]'));
    var d = ML.nilai(F), q = parseInt(d.qty, 10) || 0, n = (harga === undefined ? d.harga : harga) * q;
    F.querySelector('[data-sub]').textContent = rp(Math.max(0, n - d.diskon));
    return n;
  }
  function cekIsian(F, harga) {
    var d = ML.nilai(F), n = hitungSub(F, harga);
    if (!/^[1-9]\d{0,4}$/.test(d.qty)) return ML.salah(F, 'qty', 'Jumlah harus angka bulat, minimal 1.');
    if (d.diskon > n) return ML.salah(F, 'diskon', 'Diskon tidak boleh melebihi ' + rp(n) + '.');
    return true;
  }
  var SUB = '<div class="ks-kembali"><span>Subtotal</span><b data-sub>Rp 0</b></div>';
  function tambah() {
    var no = K.no;
    (TARIF ? Promise.resolve(true) : minta(V + 'tindakan?tarif=1').then(function (j) { if (j.status === 'success') { TARIF = j.data; return true; } MS.toast(j.message || 'Daftar tindakan gagal dimuat.', 'err'); })).then(function (ok) {
      if (!ok || !K || K.no !== no) return;
      if (!TARIF.length) { TARIF = null; return MS.tanya({ judul: 'Belum ada tarif aktif', isi: 'Tarif tindakan diatur admin klinik di master tarif.', jenis: 'awas', ya: 'Mengerti', tidak: null }); }
      var isi = ML.buka('Pilih tindakan', '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari tindakan</span><input type="search" id="tCari" placeholder="Cari tindakan" autocomplete="off"></label><div class="ks-pilih" id="tDaftar"></div>');
      function isiDaftar() {
        var q = $('tCari').value.trim().toLowerCase(), a = TARIF.filter(function (x) { return x.nama.toLowerCase().indexOf(q) >= 0; });
        $('tDaftar').innerHTML = a.length ? a.slice(0, 60).map(function (x) { return '<button type="button" class="pd-baris" data-i="' + TARIF.indexOf(x) + '"><span><b>' + esc(x.nama) + '</b></span><em>' + rp(x.harga) + '</em></button>'; }).join('') + (a.length > 60 ? '<p class="pk-ket">' + (a.length - 60) + ' lainnya. Ketik nama untuk mempersempit.</p>' : '') : MD.kosong('Tidak ada tindakan yang cocok.');
      }
      $('tCari').oninput = isiDaftar;
      $('tCari').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } };
      $('tDaftar').onclick = function (e) { var b = e.target.closest('[data-i]'); if (b) isiTambah(TARIF[+b.getAttribute('data-i')]); };
      isiDaftar();
    });
  }
  function isiTambah(x) {
    var F = ML.el;
    ML.buka('Tambah tindakan', '<div class="pd-baris" style="margin-top:6px"><span><b>' + esc(x.nama) + '</b><small>' + rp(x.harga) + '</small></span><button type="button" class="pa-aktifkan" data-ganti>Ganti</button></div>'
      + ML.dua(ML.isian('Jumlah', 'qty', '1', { mode: 'numeric', maks: 5, wajib: 1 }), ML.isian('Diskon (Rp)', 'diskon', '', { uang: 1, isi: '0', maks: 13 })) + ML.pilihan('Kategori', 'kategori', 'Tindakan', ['Tindakan', 'Konsultasi', 'Obat/BMHP/Alkes', 'Lainnya'].map(function (k) { return [k, k]; }))
      + ML.area('Catatan', 'catatan', '', { maks: 2000 }) + SUB + ML.peringatan() + ML.tombol('Tambahkan'), function () {
        if (!cekIsian(F, x.harga)) return;
        var d = ML.nilai(F); d.nomor_visit = K.no; d.item = x.nama;
        ML.proses(F, function () { return kirim(V + 'tindakan', { data: d }); }, beres);
      }).querySelector('[data-ganti]').onclick = tambah;
    F.querySelectorAll('[name=qty],[name=diskon]').forEach(function (e) { e.addEventListener('input', function () { hitungSub(F, x.harga); }); });
    hitungSub(F, x.harga);
  }
  function ubah(b) {
    var F = ML.el, isi = ML.buka('Ubah tindakan', '<p class="pk-ket" style="font-size:14px;color:var(--pm-tua);font-weight:600">' + esc(b.billing_item) + '</p>' + ML.isian('Harga (Rp)', 'harga', b.billing_price, { uang: 1, isi: '0', maks: 13 })
      + ML.dua(ML.isian('Jumlah', 'qty', b.billing_qty, { mode: 'numeric', maks: 5, wajib: 1 }), ML.isian('Diskon (Rp)', 'diskon', b.billing_discount, { uang: 1, isi: '0', maks: 13 })) + ML.area('Catatan', 'catatan', b.billing_notes || '', { maks: 2000 })
      + SUB + ML.peringatan() + ML.tombol('Simpan') + '<button type="button" class="pk-hapus" data-hapus>Hapus tindakan</button>', function () {
        if (!cekIsian(F)) return;
        var d = ML.nilai(F); d.id = b.id_billing;
        ML.proses(F, function () { return kirim(V + 'tindakan', { cara: 'PUT', data: d }); }, beres);
      }, true);
    F.querySelectorAll('[name=harga],[name=qty],[name=diskon]').forEach(function (e) { e.addEventListener('input', function () { hitungSub(F); }); });
    hitungSub(F);
    isi.querySelector('[data-hapus]').onclick = function () {
      MS.tanya({ judul: 'Hapus tindakan?', isi: b.billing_item + ', ' + rp(b.subtotal), jenis: 'awas', ya: 'Hapus', bahaya: true }).then(function (ya) {
        if (ya) kirim(V + 'tindakan?id=' + b.id_billing, { cara: 'DELETE' }).then(function (h) { if (h.ok) beres(h); else MS.toast(h.pesan, 'err'); });
      });
    };
  }

  // ==================== pembayaran ====================
  function mulaiBayar() {
    var t = K.t, no = K.no;
    if (!t.total) {
      return MS.tanya({ judul: 'Tandai lunas?', isi: 'Kunjungan ini tidak punya tagihan.', jenis: 'awas', ya: 'Tandai lunas' }).then(function (ya) {
        if (!ya || !K || K.no !== no) return;
        MS.tombolMuat($('sBayar'), true, 'Menyimpan…');
        kirimBayar('AUTO', 0, 0).then(function (h) { MS.toast(h.ok ? 'Kunjungan ditandai lunas.' : h.pesan, h.ok ? 'ok' : 'err'); if (K && K.no === no && location.search.indexOf('bayar=') < 0) rinci(no); });
      });
    }
    (t.tiket_belum_selesai ? MS.tanya({ judul: 'Resep belum selesai', isi: t.tiket_belum_selesai + ' resep belum selesai di farmasi, jadi harga obat masih bisa berubah. Lanjutkan pembayaran?', jenis: 'awas', ya: 'Lanjutkan' }) : Promise.resolve(true)).then(function (ya) { if (ya) R.ke('no=' + encodeURIComponent(no) + '&bayar=1'); });
  }
  function kirimBayar(metode, uang, total) { return kirim(V + 'bayar.php', { json: { id_visit: K.no, metode_bayar: metode, bayar: uang, total: total } }); }
  function cepat(t) {
    var a = [t];
    [5000, 10000, 20000, 50000, 100000].forEach(function (p) { var v = Math.ceil(t / p) * p; if (a.indexOf(v) < 0) a.push(v); });
    return a.sort(function (x, y) { return x - y; }).slice(0, 5);
  }
  function bayar(no, pesan) {
    var id = ++urut;
    // tagihan selalu diambil ulang supaya kasir tidak menagih angka lama
    kepala('Pembayaran', K && K.no === no ? K.k.patient_name : ''); $('kIsi').innerHTML = MD.rangka(2);
    ambil(no).then(function (j) {
      if (id !== urut) return;
      if (j.status !== 'success') return gagal(j.message, function () { bayar(no); });
      if (K.k.lunas || !K.t.total) { MS.toast(K.k.lunas ? 'Kunjungan ini sudah lunas.' : 'Kunjungan ini tidak punya tagihan.'); return R.selesai(); }
      gambarBayar(pesan);
    });
  }
  function gambarBayar(pesan) {
    var t = K.t.total, no = K.no, metode = 'Tunai';
    kepala('Pembayaran', K.k.patient_name); document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate><section class="ph-panel"><div class="ks-total"><span>Total tagihan</span><b>' + rp(t) + '</b></div></section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Metode bayar</h2></div><div class="ks-metode" id="bMetode" role="group" aria-label="Metode bayar">' + ['Tunai', 'Transfer', 'QRIS', 'Lainnya'].map(function (m) { return '<button type="button" data-m="' + m + '">' + m + '</button>'; }).join('') + '</div>'
      + '<div id="bTunai">' + ML.isian('Uang diterima', 'uang', '', { uang: 1, isi: '0', maks: 13, atr: 'enterkeyhint="done"' }) + '<div class="ks-cepat" id="bCepat">' + cepat(t).map(function (v) { return '<button type="button" data-v="' + v + '">' + (v === t ? 'Uang pas' : rp(v)) + '</button>'; }).join('') + '</div><div class="ks-kembali" id="bSisa" role="status"><span>Kembalian</span><b>Rp 0</b></div></div>'
      + '<p class="pk-ket" id="bNon" hidden>Dicatat sebesar total tagihan. Pastikan uang sudah masuk sebelum disimpan.</p></section>' + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Simpan pembayaran') + '</div></form>';
    var F = $('kForm'), U = F.querySelector('[name=uang]'); U.classList.add('ks-terima');
    if (pesan) MS.alertSet(F.querySelector('[data-alert]'), 'err', pesan);
    function sisa() {
      var u = ML.angka(U.value), w = $('bSisa'); w.className = 'ks-kembali' + (!u ? '' : u < t ? ' kurang' : ' cukup');
      w.innerHTML = '<span>' + (u && u < t ? 'Kurang' : 'Kembalian') + '</span><b>' + rp(u ? Math.abs(u - t) : 0) + '</b>';
    }
    function pilih(m) {
      metode = m; MS.alertHapus(F.querySelector('[data-alert]'));
      $('bMetode').querySelectorAll('button').forEach(function (b) { var a = b.getAttribute('data-m') === m; b.classList.toggle('aktif', a); b.setAttribute('aria-pressed', a); });
      $('bTunai').hidden = m !== 'Tunai'; $('bNon').hidden = m === 'Tunai';
    }
    $('bMetode').onclick = function (e) { var b = e.target.closest('[data-m]'); if (b) { pilih(b.getAttribute('data-m')); R.kotor(); } };
    $('bCepat').onclick = function (e) { var b = e.target.closest('[data-v]'); if (b) { U.value = ML.uang(b.getAttribute('data-v')); U.classList.remove('salah'); MS.alertHapus(F.querySelector('[data-alert]')); sisa(); R.kotor(); } };
    U.addEventListener('input', function () { MS.alertHapus(F.querySelector('[data-alert]')); setTimeout(sisa); R.kotor(); });
    pilih('Tunai'); if (pesan) MS.alertSet(F.querySelector('[data-alert]'), 'err', pesan);
    var tanya = false;
    F.addEventListener('submit', function (e) {
      e.preventDefault();
      if (tanya || F.querySelector('[type=submit]').disabled) return;
      var u = metode === 'Tunai' ? ML.angka(U.value) : t, m = metode;
      if (u < t) return ML.salah(F, 'uang', u ? 'Uang diterima kurang ' + rp(t - u) + '.' : 'Isi uang yang diterima dari pasien.');
      if (u > t + 1e8) return ML.salah(F, 'uang', 'Jumlah uang diterima tidak wajar. Periksa lagi.');
      U.blur(); tanya = true;
      MS.tanya({ judul: 'Simpan pembayaran?', isi: m + ', ' + rp(t) + (u > t ? '. Kembalian ' + rp(u - t) + '.' : '.') + ' Pembayaran yang sudah disimpan tidak bisa diubah.', jenis: 'awas', ya: 'Simpan', tidak: 'Periksa lagi' }).then(function (ya) {
        tanya = false; if (!ya) return;
        ML.proses(F, function () {
          return kirimBayar(m, u, t).then(function (h) {
            if (h.ok) return h;
            // gagal atau koneksi putus: cek dulu keadaan sebenarnya di server supaya tidak ditagih dua kali
            return ambil(no).then(function (j) {
              if (j.status !== 'success') return { ok: false, pesan: h.pesan + (h.data.galat ? ' Periksa status tagihan ini sebelum mencoba lagi.' : '') };
              if (K.k.lunas) return { ok: true, sudah: true };
              if (K.t.total !== t) return { ok: true, berubah: 'Tagihan berubah dari ' + rp(t) + ' menjadi ' + rp(K.t.total) + '. Periksa lagi sebelum menerima pembayaran.' };
              return { ok: false, pesan: h.pesan };
            });
          });
        }, function (h) {
          if (h.berubah) { if (K.t.total) gambarBayar(h.berubah); else R.selesai(); return; }
          var d = h.sudah ? { nomor_transaksi: K.k.nomor_transaksi, kembalian: K.k.amount_changes } : h.data;
          R.selesai();
          MS.tanya({ judul: h.sudah ? 'Kunjungan ini sudah lunas' : 'Pembayaran berhasil', jenis: h.sudah ? 'awas' : 'ok', html: (d.kembalian > 0 ? '<b style="display:block;font-size:22px;color:var(--pm-tua)">Kembalian ' + rp(d.kembalian) + '</b>' : '') + 'No. transaksi ' + esc(d.nomor_transaksi || '-'), ya: 'Cetak struk', tidak: 'Tutup' }).then(function (ya) { if (ya && K && K.no === no) cetak('struk'); });
        });
      });
    });
  }

  // ==================== mulai ====================
  var luarHalaman = false; try { luarHalaman = document.referrer && new URL(document.referrer).pathname !== location.pathname && /\/mobile\//.test(document.referrer); } catch (e) {}
  R = ML.rute({
    gambar: function (q) {
      var no = q.get('no') || '';
      document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat');
      $('kLogo').hidden = !!no; $('kKembali').hidden = !no;
      if (!no) return daftar();
      if (q.get('bayar')) return bayar(no);
      rinci(no);
    },
    induk: function (q) { return q.get('bayar') ? 'no=' + encodeURIComponent(q.get('no')) : ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali');
  // dibuka dari halaman Tagihan: kembali ke sana, bukan ke daftar kasir
  $('kKembali').onclick = function () { if (luarHalaman && !(history.state && history.state.dalam) && !/bayar=/.test(location.search)) history.back(); else R.kembali(); };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('kasir').then(function (u) {
    if (!u) { gagal('Tidak ada koneksi internet.', function () { location.reload(); }); return; }
    user = u;
    if (!u.kelola || !u.kelola.kasir) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke kasir. Hubungi admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    R.mulai();
  });
})();
