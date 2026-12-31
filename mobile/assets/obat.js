// Stok obat mobile: daftar, kartu stok, penerimaan, stok dasar, ubah & tambah obat. API & aturan sama dengan module/admin/pharmacy, pharmacy_details, pharmacy_stock di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc, rp = MD.rp, ang = MD.ang;
  var MASTER = '../controller/master/pharmacyController', DET = '../controller/master/pharmacyDetailsController', STK = '../controller/pharmacy/pharmacyStockController.php', SIMPAN = 'ms_obat', user = null, R, urut = 0;
  var GOL = ['Bebas', 'Bebas Terbatas', 'Keras', 'Psikotropika', 'Narkotika'], KAT = ['Obat', 'BMHP', 'Alkes'], JENIS = ['Generik', 'Paten', 'Non-Generik'], SEDIA = ['Tablet', 'Kapsul', 'Sirup', 'Krim/Salep', 'Injeksi', 'Tetes'], UNIT = ['Tablet', 'Kapsul', 'Botol', 'Tube', 'Ampul', 'Vial', 'Pcs'];
  var ST = { habis: ['Habis', 'merah'], minimum: ['Menipis', 'kuning'], maximum: ['Di atas maksimum', ''], normal: ['', ''] };

  function balik(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); } return j.galat ? { status: 'error', galat: true, kode: j.kode, message: j.pesan } : j; }
  function minta(url, o) { return MS.minta(url, o).then(balik); }
  function kirim(url, o) { return minta(url, o).then(function (j) { return { ok: j.status === 'success' || j.status === true || j.success === true, pesan: j.message, data: j }; }); }
  function gabung(a, p) { return a.filter(Boolean).join(p || ', '); }
  function isi(v) { return /[\p{L}\p{N}]/u.test(String(v == null ? '' : v)) ? String(v).trim() : ''; }
  function tgl(t) { t = String(t || '').slice(0, 10); return /^\d{4}-\d\d-\d\d$/.test(t) && t > '1900' ? MD.tgl(t) : ''; }
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || '\u00a0';
    var b = $('kAksi'); b.hidden = !aksi; b.classList.remove('ada');
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang) { document.body.classList.remove('isi-form'); $('kIsi').innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = ulang; }
  function nama(r) { return isi(r.pharmacy_name_generic) || isi(r.pharmacy_name_trade) || 'Tanpa nama'; }
  function dagang(r) { var t = isi(r.pharmacy_name_trade); return t && t.toLowerCase() !== nama(r).toLowerCase() ? t : ''; }
  function opsi(a, kini, kosong) { var o = a.map(function (x) { return [x, x]; }); if (kini && a.indexOf(kini) < 0) o.unshift([kini, kini]); return (kosong ? [['', kosong]] : []).concat(o); }
  function saran(id, a) { return '<datalist id="' + id + '">' + a.map(function (x) { return '<option value="' + x + '">'; }).join('') + '</datalist>'; }

  // ==================== daftar ====================
  var AWAL = { st: '', kat: '', gol: '', sumber: '', q: '' }, f = Object.assign({}, AWAL), DATA = null, STOK = null, stokGagal = false, batas = 60, posisi = 0;
  try { Object.assign(f, JSON.parse(sessionStorage.getItem(SIMPAN) || '{}')); } catch (e) {}
  function ingat() { try { sessionStorage.setItem(SIMPAN, JSON.stringify(f)); } catch (e) {} }
  function daftar() {
    kepala('Stok obat', user.klinik, ['saring', 'Saring obat', saring]);
    $('kIsi').innerHTML = '<div class="kl-status tiga" id="sStatus" style="margin-top:0" role="group" aria-label="Saring stok"></div>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari obat</span><input type="search" id="sCari" placeholder="Nama generik, dagang, atau kode" autocomplete="off" enterkeyhint="search" value="' + esc(f.q) + '"></label>'
      + '<button type="button" class="kl-tambah" id="sBaru">' + MS.ikon('tambah') + 'Tambah obat</button><div id="sDaftar"></div><p class="pq-waktu" id="sWaktu"></p>';
    $('sCari').oninput = function () { f.q = this.value; batas = 60; ingat(); tampil(); };
    $('sBaru').onclick = function () { posisi = scrollY; R.ke('baru=1'); };
    var y = posisi; posisi = 0;
    if (DATA && y) requestAnimationFrame(function () { scrollTo(0, y); });
    muatDaftar();
  }
  function muatDaftar() {
    var id = ++urut;
    if (DATA) { tampil(); $('sDaftar').classList.add('memuat'); } else $('sDaftar').innerHTML = MD.rangka(2);
    // jumlah stok dihitung dari seluruh resep, bisa lebih lama dari daftar: tampil menyusul
    minta('farmasi_data.php?stok=1').then(function (j) { if (j.ok) STOK = j.stok; stokGagal = !j.ok; if (id === urut && $('sDaftar')) tampil(); });
    minta(MASTER).then(function (j) {
      if (id !== urut || !$('sDaftar')) return;
      $('sDaftar').classList.remove('memuat');
      if (j.status !== 'success') {
        if (DATA) { $('sWaktu').textContent = 'Gagal memperbarui. ' + (j.message || ''); return; }
        $('sDaftar').innerHTML = MD.galat(j.message || 'Daftar obat gagal dimuat.', 'x'); $('sDaftar').querySelector('[data-ulang]').onclick = muatDaftar; return;
      }
      DATA = (j.data || []).sort(function (a, b) { return nama(a).localeCompare(nama(b), 'id'); }); tampil();
      $('sWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    });
  }
  function mati(r) { return String(r.pharmacy_status) === '0'; }
  function stokOf(r) { return STOK && STOK[r.id_pharmacy]; }
  function kelas(r) { var s = stokOf(r); return !s ? '' : s[1] === 'habis' ? 'habis' : s[1] === 'minimum' ? 'tipis' : 'ada'; }
  function cocok(r) {
    if (f.kat && isi(r.pharmacy_category) !== f.kat) return false;
    if (f.gol && (f.gol === '-' ? isi(r.pharmcy_golongan) : f.gol === 'resep' ? !/^(keras|psikotropika|narkotika)$/i.test(isi(r.pharmcy_golongan)) : isi(r.pharmcy_golongan) !== f.gol)) return false;
    if (f.sumber && r.sumber !== f.sumber) return false;
    var t = [r.pharmacy_name_generic, r.pharmacy_name_trade, r.pharmacy_code, r.pharmacy_number, r.pharmacy_sub_category].join(' ').toLowerCase();
    return f.q.trim().toLowerCase().split(/\s+/).every(function (w) { return t.indexOf(w) >= 0; });
  }
  function tampil() {
    var ada = !!(f.kat || f.gol || f.sumber);
    $('kAksi').classList.toggle('ada', ada);
    if (!DATA) return;
    var lolos = DATA.filter(cocok);
    $('sStatus').innerHTML = [['habis', 'Habis'], ['tipis', 'Menipis'], ['ada', 'Tersedia']].map(function (x) {
      var a = f.st === x[0], n = lolos.filter(function (r) { return kelas(r) === x[0]; }).length;
      return '<button type="button" data-s="' + x[0] + '" aria-pressed="' + a + '" class="' + (a ? 'aktif' : '') + (x[0] === 'habis' && STOK && n ? ' perlu' : '') + '"' + (STOK ? '' : ' disabled') + '><b>' + (STOK ? ang(n) : '–') + '</b><span>' + x[1] + '</span></button>';
    }).join('');
    $('sStatus').querySelectorAll('button').forEach(function (b) { b.onclick = function () { var s = b.getAttribute('data-s'); f.st = f.st === s ? '' : s; batas = 60; ingat(); tampil(); }; });
    var r = f.st && STOK ? lolos.filter(function (x) { return kelas(x) === f.st; }) : lolos, saringan = f.q || ada || (f.st && STOK);
    if (!r.length) {
      $('sDaftar').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(saringan ? 'cari' : 'stok') + '<p>' + (saringan ? 'Tidak ada obat yang cocok dengan pencarian atau saringan.' : 'Belum ada obat di klinik ini.') + '</p>' + (saringan ? '<button type="button" class="pa-aktifkan" id="sHapus">Hapus saringan</button>' : '') + '</div>';
      if (saringan) $('sHapus').onclick = function () { f = Object.assign({}, AWAL); $('sCari').value = ''; ingat(); tampil(); };
      return;
    }
    $('sDaftar').innerHTML = '<p class="pl-jumlah">' + ang(r.length) + ' obat' + (stokGagal && !STOK ? '. Jumlah stok gagal dimuat' : '') + '</p><div class="pl-baris">' + r.slice(0, batas).map(function (x) {
      var s = stokOf(x), t = s && ST[s[1]] || ST.normal;
      return '<button type="button" class="pd-baris rs-obat" data-no="' + x.id_pharmacy + '"><span><b>' + esc(nama(x)) + '</b><small>' + esc(gabung([dagang(x), isi(x.pharmacy_sub_category), isi(x.pharmcy_golongan)])) + '</small>' + (t[0] ? '<small class="rs-status" style="font-weight:600;color:' + (t[1] === 'merah' ? '#b83737' : t[1] ? '#8a6100' : 'inherit') + '">' + t[0] + '</small>' : '') + '</span>'
        + '<em class="' + (s && s[0] <= 0 ? 'merah' : '') + '">' + (s ? ang(s[0]) + '<i>' + esc(s[2]) + '</i>' : mati(x) ? '<i>Nonaktif</i>' : STOK || stokGagal ? '–' : '…') + '</em></button>';
    }).join('') + '</div>' + (r.length > batas ? '<button type="button" class="pl-lagi" id="sLagi">Tampilkan ' + Math.min(60, r.length - batas) + ' lagi</button>' : '');
    $('sDaftar').querySelectorAll('[data-no]').forEach(function (b) { b.onclick = function () { posisi = scrollY; R.ke('no=' + b.getAttribute('data-no')); }; });
    if ($('sLagi')) $('sLagi').onclick = function () { batas += 60; tampil(); };
  }
  function saring() {
    var el = ML.buka('Saring obat', ML.pilihan('Kategori', 'kat', f.kat, opsi(KAT, f.kat, 'Semua')) + ML.pilihan('Golongan', 'gol', f.gol, [['', 'Semua'], ['resep', 'Perlu resep (keras ke atas)']].concat(GOL.map(function (x) { return [x, x]; }), [['-', 'Belum diisi']]))
      + ML.pilihan('Sumber', 'sumber', f.sumber, [['', 'Semua'], ['faskes', 'Ditambahkan klinik'], ['global', 'Master bawaan']]) + ML.tombol('Terapkan') + '<button type="button" class="pk-tombol" data-kosong>Hapus semua saringan</button>', function (F) { Object.assign(f, ML.nilai(F)); batas = 60; ingat(); ML.tutup(); tampil(); });
    el.querySelector('[data-kosong]').onclick = function () { f = Object.assign({}, AWAL); batas = 60; $('sCari').value = ''; ingat(); ML.tutup(); tampil(); };
  }

  // ==================== rincian & kartu stok ====================
  // GANTI: obat master bawaan yang baru diubah disalin server menjadi obat klinik dengan id baru
  var K = null, GANTI = {}, per = { p: 'bulan', dari: '', sampai: '' }, tab = 'kartu', nKartu = 30;   // K = { no, o: master, s: stok, k: kartu, t: penerimaan }
  function catatGanti(lama, baru) { if (baru) GANTI[lama] = String(baru); }
  function rentang() {
    var h = MD.hariIni();
    if (per.p === 'lalu') { var b = MD.geser(h.slice(0, 8) + '01', -1); return [b.slice(0, 8) + '01', b]; }
    return per.p === 'pilih' && per.dari ? [per.dari, per.sampai] : per.p === 'hari' ? [h, h] : [h.slice(0, 8) + '01', h];
  }
  function rinci(no) {
    var id = ++urut, el = $('kIsi'), ada = K && K.no === no, r = rentang(), q = '&id_pharmacy=' + encodeURIComponent(no) + '&fromDate=' + r[0] + '&toDate=' + r[1];
    kepala('Rincian obat', ada ? nama(K.o) : '');
    if (ada) { gambarRinci(); el.classList.add('memuat'); } else { K = null; tab = 'kartu'; el.innerHTML = MD.rangka(2); }
    return Promise.all([minta(DET + '?no=' + encodeURIComponent(no)), minta(STK + '?action=detail' + q), minta(STK + '?action=kartu' + q), minta(STK + '?action=penerimaan' + q)]).then(function (h) {
      if (id !== urut) return;
      el.classList.remove('memuat');
      if (!h[0].success) { if (h[0].kode === 404) { K = null; el.innerHTML = '<div class="pq-kosong">' + MS.ikon('cari') + '<p>Obat tidak ditemukan di klinik ini.</p></div>'; $('kAksi').hidden = true; return; } return gagal(h[0].message, function () { rinci(no); }); }
      var ok = h[1].status === true && h[2].status === true && h[3].status === true;
      K = { no: no, o: h[0].data, s: ok ? h[1].data : null, k: ok ? h[2].data : [], t: ok ? h[3].data : [], pesan: ok ? '' : mati(h[0].data) ? 'Obat nonaktif. Aktifkan lagi lewat Ubah data untuk melihat dan mencatat stok.' : h[1].message || h[2].message || h[3].message || 'Stok gagal dimuat.' };
      gambarRinci();
    });
  }
  function dl(a) { a = a.filter(function (x) { return x[1]; }); return a.length ? '<dl class="ks-rinci">' + a.map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl>' : MD.kosong('Belum diisi.'); }
  function gambarRinci() {
    var o = K.o, s = K.s, r = rentang(), sat = s && s.satuan || isi(o.pharmacy_unit) || '', st = s && ST[s.status_code] || ST.normal, no = K.no;
    kepala('Rincian obat', nama(o), ['lainnya', 'Menu obat', menu]);
    document.body.classList.toggle('isi-form', !!s);
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="kl-atas"><h2>' + esc(nama(o)) + '</h2>' + (mati(o) ? '<em>Nonaktif</em>' : st[0] ? '<em class="' + st[1] + '">' + st[0] + '</em>' : '') + '</div><p class="kl-ket">' + esc(gabung([dagang(o), isi(o.pharmacy_sub_category), isi(o.pharmcy_golongan)])) + '</p>'
      + (s ? '<div class="ks-total" style="margin-top:12px"><span>Stok saat ini</span><b>' + ang(s.stok_saat_ini) + ' <small style="font-size:15px;font-weight:500;letter-spacing:0">' + esc(sat) + '</small></b></div>'
        + dl([['Stok minimum', +s.stok_min ? ang(s.stok_min) : 'Belum diatur'], ['Stok maksimum', +s.stok_max ? ang(s.stok_max) : ''], ['Harga jual', +o.pharmacy_sale ? rp(o.pharmacy_sale) : 'Belum diisi'], ['Harga beli', +s.pharmacy_price_buy ? rp(s.pharmacy_price_buy) : '']])
        : '<p class="pk-awas">' + esc(K.pesan) + '</p>' + (mati(o) ? '' : '<button type="button" class="pk-tombol" id="oUlang">Coba lagi</button>'))
      + '<div class="pk-dua"><button type="button" id="oUbah">Ubah data</button><button type="button" id="oDasar"' + (s ? '' : ' disabled') + '>Stok dasar</button></div></section>'
      + (s ? '<div class="pd-periode" id="oPeriode" style="margin-top:18px" role="group" aria-label="Periode stok">' + [['bulan', 'Bulan ini'], ['lalu', 'Bulan lalu'], ['hari', 'Hari ini'], ['pilih', per.p === 'pilih' ? MD.jarak(r[0], r[1]) : 'Pilih tanggal']].map(function (x) { return '<button type="button" data-p="' + x[0] + '" class="' + (per.p === x[0] ? 'aktif' : '') + '" aria-pressed="' + (per.p === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>'
        + '<section class="ph-panel"><div class="ph-judul"><h2>Pergerakan stok</h2></div><div class="ob-stok"><div><span>Awal</span><b>' + ang(s.stok_awal) + '</b></div><div class="masuk"><span>Masuk</span><b>' + (+s.stok_masuk ? '+' : '') + ang(s.stok_masuk) + '</b></div><div class="keluar"><span>Keluar</span><b>' + (+s.stok_keluar ? '−' : '') + ang(s.stok_keluar) + '</b></div><div><span>Akhir</span><b>' + ang(s.stok_akhir) + '</b></div></div>'
        + '<p class="pk-ket">' + esc(MD.jarak(r[0], r[1])) + (+s.nilai_stok ? '. Nilai stok akhir ' + rp(s.nilai_stok) + ' dari harga beli' : '') + '.</p></section>'
        + '<div class="pl-tab" id="oTab" role="tablist"><button type="button" role="tab" data-t="kartu">Kartu stok</button><button type="button" role="tab" data-t="terima">Penerimaan</button></div><div id="oIsi"></div>' : '')
      + '<section class="ph-panel"><div class="ph-judul"><h2>Data obat</h2></div>' + dl([['Kategori', isi(o.pharmacy_category)], ['Jenis', isi(o.pharmcy_jenis_drugs)], ['Bentuk sediaan', isi(o.pharmacy_bentuk_sediaan)], ['Dosis', isi(o.pharmacy_dosis)], ['Satuan', isi(o.pharmacy_unit)], ['Kemasan', isi(o.pharmacy_kemasan)], ['Supplier', isi(o.pharmacy_supplier)], ['Pabrik', isi(o.pharmacy_factory)], ['Kode BPJS', isi(o.pharmacy_code)], ['Nomor obat', isi(o.pharmacy_number)], ['Keterangan', isi(o.pharmacy_description)]])
      + (o.sumber === 'global' ? '<p class="pk-ket">Obat master bawaan. Saat diubah, obat ini disalin menjadi obat klinik Anda.</p>' : '') + '</section>'
      + (s ? '<div class="pk-kaki"><button type="button" class="m-btn pm-btn" id="oTerima"><span class="t">Catat penerimaan</span></button></div>' : '');
    if ($('oUlang')) $('oUlang').onclick = function () { rinci(no); };
    $('oUbah').onclick = function () { R.ke('no=' + no + '&ubah=1'); };
    $('oDasar').onclick = dasar;
    if (!s) return;
    $('oTerima').onclick = function () { R.ke('no=' + no + '&terima=1'); };
    $('oPeriode').onclick = function (e) {
      var b = e.target.closest('[data-p]'); if (!b) return;
      if (b.getAttribute('data-p') === 'pilih') return pilihTanggal();
      per.p = b.getAttribute('data-p'); nKartu = 30; rinci(no);
    };
    $('oTab').onclick = function (e) { var b = e.target.closest('[data-t]'); if (b) { tab = b.getAttribute('data-t'); nKartu = 30; gambarTab(); } };
    gambarTab();
  }
  function pilihTanggal() {
    var r = rentang(), h = MD.hariIni();
    ML.buka('Pilih tanggal', ML.dua(ML.isian('Dari', 'dari', r[0], { tipe: 'date', atr: 'max="' + h + '"' }), ML.isian('Sampai', 'sampai', r[1], { tipe: 'date', atr: 'max="' + h + '"' })) + ML.peringatan() + ML.tombol('Tampilkan'), function (F) {
      var d = ML.nilai(F);
      if (!d.dari || !d.sampai) return ML.salah(F, d.dari ? 'sampai' : 'dari', 'Isi kedua tanggal.');
      if (d.sampai < d.dari) return ML.salah(F, 'sampai', 'Tanggal sampai tidak boleh sebelum tanggal dari.');
      per = { p: 'pilih', dari: d.dari, sampai: d.sampai }; nKartu = 30; ML.tutup(); rinci(K.no);
    });
  }
  function kedaluwarsa(t) {
    if (!tgl(t)) return '';
    var h = MD.hariIni(), dekat = t <= MD.geser(h, 90);
    return '<span style="' + (dekat ? 'font-weight:600;color:' + (t < h ? '#b83737' : '#8a6100') : '') + '">' + (t < h ? 'Kedaluwarsa ' : 'Exp ') + esc(tgl(t)) + '</span>';
  }
  function gambarTab() {
    $('oTab').querySelectorAll('button').forEach(function (b) { var a = b.getAttribute('data-t') === tab; b.classList.toggle('aktif', a); b.setAttribute('aria-selected', a); });
    // terbaru di atas; saldo sudah dihitung server berurutan dari stok awal periode
    var a = (tab === 'kartu' ? K.k.slice().reverse() : K.t), sat = K.s.satuan || '';
    $('oIsi').innerHTML = '<section class="ph-panel">' + (a.length ? a.slice(0, nKartu).map(function (x) {
      if (tab === 'kartu') {
        var m = x.jenis === 'masuk';
        return '<div class="pd-baris"><span><b>' + esc(m ? (isi(x.keterangan) || 'Penerimaan') : isi(x.keterangan) || x.referensi) + '</b><small>' + esc(gabung([tgl(x.waktu) + (m ? '' : ' ' + String(x.waktu).slice(11, 16)), m ? (isi(x.keterangan) ? 'penerimaan' : '') : isi(x.keterangan) ? x.referensi : ''])) + '</small></span><em class="' + (m ? 'masuk' : 'keluar') + '">' + (m ? '+' + ang(x.masuk) : '−' + ang(x.keluar)) + '<i class="ob-saldo">sisa ' + ang(x.saldo) + '</i></em></div>';
      }
      return '<button type="button" class="pd-baris" data-pn="' + x.id_penerimaan + '"><span><b>' + esc(isi(x.supplier) || (isi(x.nomor_faktur) ? 'Faktur ' + x.nomor_faktur : 'Penerimaan')) + '</b><small>' + esc(gabung([tgl(x.tanggal), isi(x.supplier) && isi(x.nomor_faktur) ? 'faktur ' + x.nomor_faktur : '', isi(x.batch) ? 'batch ' + x.batch : ''])) + (tgl(x.expired) ? '<br>' + kedaluwarsa(x.expired) : '') + '</small></span><em class="masuk">+' + ang(x.jumlah) + '</em>' + MS.ikon('panah') + '</button>';
    }).join('') + (a.length > nKartu ? '<button type="button" class="pk-tombol" id="oLagi">Tampilkan lebih banyak</button>' : '') : MD.kosong(tab === 'kartu' ? 'Tidak ada obat masuk atau keluar pada periode ini.' : 'Belum ada penerimaan pada periode ini.')) + '</section>';
    if ($('oLagi')) $('oLagi').onclick = function () { nKartu += 60; gambarTab(); };
    $('oIsi').querySelectorAll('[data-pn]').forEach(function (b) { b.onclick = function () { lihatTerima(K.t.filter(function (x) { return String(x.id_penerimaan) === b.getAttribute('data-pn'); })[0], sat); }; });
  }
  function lihatTerima(x, sat) {
    ML.buka('Penerimaan', dl([['Tanggal', tgl(x.tanggal)], ['Jumlah', gabung([ang(x.jumlah), sat], ' ')], ['Harga beli', +x.harga_beli ? rp(x.harga_beli) : ''], ['Total', +x.harga_beli ? rp(x.harga_beli * x.jumlah) : ''], ['Supplier', isi(x.supplier)], ['No. faktur', isi(x.nomor_faktur)], ['Batch', isi(x.batch)], ['Kedaluwarsa', tgl(x.expired)], ['Keterangan', isi(x.keterangan)], ['Dicatat oleh', isi(x.created_by)]])
      + '<button type="button" class="pk-hapus" data-hapus>Hapus penerimaan</button>').querySelector('[data-hapus]').onclick = function () {
      MS.tanya({ judul: 'Hapus penerimaan?', isi: 'Stok berkurang ' + ang(x.jumlah) + ' ' + sat + '.', jenis: 'awas', ya: 'Hapus', bahaya: true }).then(function (ya) {
        if (ya) kirim(STK + '?id_penerimaan=' + x.id_penerimaan, { cara: 'DELETE' }).then(function (h) { MS.toast(h.ok ? 'Penerimaan dihapus.' : h.pesan || 'Gagal menghapus.', h.ok ? 'ok' : 'err'); if (h.ok) { ML.tutup(); if (K) rinci(K.no); } });
      });
    };
  }
  function pindah(no, h) { catatGanti(no, h.data.new_id); STOK = null; }
  function dasar() {
    var no = K.no;
    ML.buka('Stok dasar', '<p class="pk-ket">Angka awal di master obat, misalnya hasil stok opname. Semua penerimaan dan resep dihitung dari angka ini.</p>' + ML.isian('Jumlah' + (K.s.satuan ? ' (' + esc(K.s.satuan) + ')' : ''), 'stock_awal', K.s.stok_dasar, { mode: 'numeric', maks: 9, wajib: 1 }) + '<p class="pk-ket" id="oSisa"></p>' + ML.peringatan() + ML.tombol('Simpan'), function (F) {
      var v = ML.nilai(F).stock_awal;
      if (!/^\d+$/.test(v)) return ML.salah(F, 'stock_awal', 'Isi angka 0 atau lebih.');
      ML.proses(F, function () { return kirim(STK, { data: { action: 'stock_awal', id_pharmacy: no, stock_awal: v } }); }, function (h) { MS.toast('Stok dasar disimpan.', 'ok'); pindah(no, h); ML.tutup(); buka(no); });
    }, true);
    var I = ML.el.querySelector('[name=stock_awal]'), tulis = function () { $('oSisa').textContent = /^\d+$/.test(I.value) ? 'Stok saat ini menjadi ' + ang(K.s.stok_saat_ini - K.s.stok_dasar + +I.value) + '.' : ''; };
    I.addEventListener('input', tulis); tulis();
  }
  function menu() {
    var no = K.no, o = K.o;
    ML.buka(nama(o), '<div class="pl-aksi"><button type="button" data-a="ubah">' + MS.ikon('catatan', 'ik', 'duotone') + '<span>Ubah data<small>Nama, harga, batas stok, supplier</small></span></button><button type="button" data-a="hapus">' + MS.ikon('silang', 'ik', 'duotone') + '<span>Hapus dari daftar<small>Riwayat resep dan stok tetap tersimpan</small></span></button></div>').onclick = function (e) {
      var b = e.target.closest('[data-a]'); if (!b) return;
      if (b.getAttribute('data-a') === 'ubah') { ML.tutup(); return R.ke('no=' + no + '&ubah=1'); }
      MS.tanya({ judul: 'Hapus obat dari daftar?', isi: nama(o) + ' tidak lagi tampil di klinik ini.', jenis: 'awas', ya: 'Hapus', bahaya: true }).then(function (ya) {
        if (ya) kirim(MASTER + '?id=' + encodeURIComponent(no), { cara: 'DELETE' }).then(function (h) { MS.toast(h.ok ? 'Obat dihapus dari daftar.' : h.pesan || 'Obat gagal dihapus.', h.ok ? 'ok' : 'err'); if (h.ok) { ML.tutup(); DATA = null; K = null; R.selesai(); } });
      });
    };
  }

  // ==================== formulir ====================
  function buka(no) { no = GANTI[no] || no; if (GANTI[K && K.no]) K = null; if (new URLSearchParams(location.search).get('no') !== no) history.replaceState(history.state, '', location.pathname + '?no=' + no); rinci(no); }
  function butuh(no, lanjut) {   // data obat untuk formulir yang dibuka langsung dari tautan
    var id = ++urut;
    if (K && K.no === no && K.o) return lanjut(K.o);
    $('kIsi').innerHTML = MD.rangka(2);
    minta(DET + '?no=' + encodeURIComponent(no)).then(function (j) { if (id !== urut) return; if (!j.success) return gagal(j.message, function () { butuh(no, lanjut); }); lanjut(j.data); });
  }
  var MARGIN = null;
  function persen(kat) { return MARGIN ? MARGIN[/^\s*(bmhp|alkes|alat)/i.test(kat || '') ? 'bmhp' : 'obat'] : null; }
  function muatMargin() { return MARGIN ? Promise.resolve() : minta('farmasi_data.php?margin=1').then(function (j) { if (j.ok) MARGIN = j.margin; }); }
  function bersih(F) { F.addEventListener('input', function () { MS.alertHapus(F.querySelector('[data-alert]')); R.kotor(); }); F.addEventListener('change', function () { R.kotor(); }); }

  function terima(no) {
    kepala('Catat penerimaan', K ? nama(K.o) : '');
    butuh(no, function (o) {
      var sat = isi(o.pharmacy_unit) || '', h = MD.hariIni();
      kepala('Catat penerimaan', nama(o)); document.body.classList.add('isi-form');
      $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate><section class="ph-panel" style="margin-top:0">' + ML.dua(ML.isian('Jumlah' + (sat ? ' (' + esc(sat) + ')' : ''), 'jumlah', '', { mode: 'numeric', maks: 9, wajib: 1 }), ML.isian('Tanggal terima', 'tanggal', h, { tipe: 'date', wajib: 1, atr: 'max="' + h + '"' }))
        + ML.isian('Harga beli per ' + (sat ? esc(sat.toLowerCase()) : 'satuan') + ' (Rp)', 'harga_beli', '', { uang: 1, isi: '0', maks: 13 }) + '<p class="pk-ket" id="tMargin" hidden></p><div class="ks-kembali"><span>Total harga</span><b id="tTotal">Rp 0</b></div></section>'
        + '<section class="ph-panel">' + ML.isian('Supplier', 'supplier', isi(o.pharmacy_supplier), { maks: 255 }) + ML.isian('No. faktur', 'nomor_faktur', '', { maks: 255 }) + ML.dua(ML.isian('Batch', 'batch', '', { maks: 255 }), ML.isian('Kedaluwarsa', 'expired', '', { tipe: 'date' })) + ML.area('Keterangan', 'keterangan', '', { maks: 2000 }) + '</section>' + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Simpan penerimaan') + '</div></form>';
      var F = $('kForm'); bersih(F);
      function hitung() {
        var d = ML.nilai(F), p = persen(o.pharmacy_category), n = d.harga_beli * (p ? 1 + p / 100 : 1);
        $('tTotal').textContent = rp(d.harga_beli * (parseInt(d.jumlah, 10) || 0));
        $('tMargin').hidden = !(p && d.harga_beli); if (p) $('tMargin').textContent = 'Harga jual ikut diperbarui menjadi ' + rp(bulat(n)) + ' (margin ' + p + '%).';
      }
      F.addEventListener('input', function () { setTimeout(hitung); }); muatMargin().then(hitung);
      F.addEventListener('submit', function (e) {
        e.preventDefault();
        var d = ML.nilai(F);
        if (!/^[1-9]\d*$/.test(d.jumlah)) return ML.salah(F, 'jumlah', 'Jumlah harus angka bulat lebih dari 0.');
        if (!d.tanggal || d.tanggal > h) return ML.salah(F, 'tanggal', d.tanggal ? 'Tanggal terima tidak boleh setelah hari ini.' : 'Isi tanggal terima.');
        (d.expired && d.expired <= d.tanggal ? MS.tanya({ judul: 'Periksa tanggal kedaluwarsa', isi: 'Tanggal kedaluwarsa tidak lebih dari tanggal terima. Tetap simpan?', jenis: 'awas', ya: 'Tetap simpan', tidak: 'Periksa lagi' }) : Promise.resolve(true)).then(function (ya) {
          if (!ya) return;
          d.action = 'penerimaan'; d.id_pharmacy = no;
          ML.proses(F, function () { return kirim(STK, { data: d }); }, function (r) { MS.toast(r.data.harga_jual ? 'Penerimaan disimpan. Harga jual menjadi ' + rp(r.data.harga_jual) + '.' : 'Penerimaan disimpan.', 'ok'); per.p = d.tanggal >= h.slice(0, 8) + '01' ? 'bulan' : per.p; tab = 'terima'; pindah(no, r); R.selesai(); });
        });
      });
    });
  }
  // pembulatan harga jual sama dengan hargaJualMargin() di server
  function bulat(n) { n = Math.round(n * 1e6) / 1e6; var k = n < 1000 ? 10 : 100; return Math.ceil(n / k) * k; }

  function ubah(no) {
    kepala('Ubah obat', K ? nama(K.o) : '');
    butuh(no, function (o) {
      kepala('Ubah obat', nama(o)); document.body.classList.add('isi-form');
      var v = function (k) { return o[k] == null ? '' : o[k]; };
      $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + saran('dSedia', SEDIA) + saran('dUnit', UNIT)
        + (o.sumber === 'global' ? '<p class="pk-awas" style="margin-top:0">Obat master bawaan. Saat disimpan, obat ini disalin menjadi obat klinik Anda.</p>' : '')
        + '<section class="ph-panel"><div class="ph-judul"><h2>Identitas</h2></div>' + ML.isian('Nama generik', 'pharmacy_name_generic', v('pharmacy_name_generic'), { maks: 255, wajib: 1 }) + ML.isian('Nama dagang', 'pharmacy_name_trade', v('pharmacy_name_trade'), { maks: 255 })
        + ML.dua(ML.pilihan('Kategori', 'pharmacy_category', v('pharmacy_category'), opsi(KAT, v('pharmacy_category'), 'Pilih'), { wajib: 1 }), ML.pilihan('Golongan', 'pharmcy_golongan', v('pharmcy_golongan'), opsi(GOL, v('pharmcy_golongan'), 'Pilih')))
        + ML.dua(ML.pilihan('Jenis', 'pharmcy_jenis_drugs', v('pharmcy_jenis_drugs'), opsi(JENIS, v('pharmcy_jenis_drugs'), 'Pilih')), ML.isian('Sub kategori', 'pharmacy_sub_category', v('pharmacy_sub_category'), { daftar: 'dSedia', maks: 100 }))
        + ML.dua(ML.isian('Satuan terkecil', 'pharmacy_unit', v('pharmacy_unit'), { daftar: 'dUnit', maks: 50 }), ML.isian('Dosis', 'pharmacy_dosis', v('pharmacy_dosis'), { maks: 100, isi: '500 mg' })) + ML.isian('Bentuk sediaan', 'pharmacy_bentuk_sediaan', v('pharmacy_bentuk_sediaan'), { maks: 100, isi: 'Tablet salut' }) + ML.isian('Kemasan', 'pharmacy_kemasan', v('pharmacy_kemasan'), { maks: 100, isi: 'Box 10 strip x 10 tablet' }) + ML.isian('Kode obat BPJS', 'pharmacy_code', v('pharmacy_code'), { maks: 50 }) + '</section>'
        + '<section class="ph-panel"><div class="ph-judul"><h2>Harga dan stok</h2></div>' + ML.dua(ML.isian('Harga beli (Rp)', 'pharmacy_buy', v('pharmacy_buy'), { uang: 1, isi: '0', maks: 13 }), ML.isian('Harga jual (Rp)', 'pharmacy_sale', v('pharmacy_sale'), { uang: 1, isi: '0', maks: 13 })) + '<p class="pk-ket" id="uMargin" hidden></p>'
        + ML.dua(ML.isian('Stok minimum', 'stok_min', v('stok_min'), { mode: 'numeric', maks: 9 }), ML.isian('Stok maksimum', 'stok_max', v('stok_max'), { mode: 'numeric', maks: 9 })) + ML.pilihan('Status', 'pharmacy_status', mati(o) ? '0' : '1', [['1', 'Aktif'], ['0', 'Nonaktif, tidak bisa diresepkan']]) + '</section>'
        + '<section class="ph-panel"><div class="ph-judul"><h2>Pemasok dan lainnya</h2></div>' + ML.isian('Supplier atau PBF', 'pharmacy_supplier', v('pharmacy_supplier'), { maks: 255 }) + ML.isian('Pabrik', 'pharmacy_factory', v('pharmacy_factory'), { maks: 255 }) + ML.isian('Kode e-katalog', 'pharmacy_code_catalog', v('pharmacy_code_catalog'), { maks: 100 }) + ML.dua(ML.isian('Fornas', 'fornas', v('fornas'), { maks: 100 }), ML.isian('Formularium RS', 'formularium_rs', v('formularium_rs'), { maks: 100 })) + ML.area('Keterangan', 'pharmacy_description', v('pharmacy_description'), { maks: 2000 }) + '</section>'
        + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Simpan') + '</div></form>';
      var F = $('kForm'), J = F.querySelector('[name=pharmacy_sale]'), awal = ML.nilai(F); bersih(F);
      function margin() {   // margin aktif: harga jual dihitung dari harga beli, server menghitung ulang saat simpan
        var d = ML.nilai(F), p = persen(d.pharmacy_category), kunci = !!(p && d.pharmacy_buy);
        J.readOnly = kunci; if (kunci) J.value = ML.uang(bulat(d.pharmacy_buy * (1 + p / 100)));
        $('uMargin').hidden = !p; if (p) $('uMargin').textContent = kunci ? 'Harga jual otomatis dari harga beli ditambah margin ' + p + '%.' : 'Isi harga beli agar harga jual dihitung dari margin ' + p + '%.';
      }
      F.addEventListener('input', function () { setTimeout(margin); }); F.addEventListener('change', margin); muatMargin().then(margin);
      F.addEventListener('submit', function (e) {
        e.preventDefault();
        var d = ML.nilai(F), beda = {}, ada = false;
        if (!d.pharmacy_name_generic) return ML.salah(F, 'pharmacy_name_generic', 'Isi nama generik.');
        if (!d.pharmacy_category) return ML.salah(F, 'pharmacy_category', 'Pilih kategori.');
        if (d.stok_min && !/^\d+$/.test(d.stok_min)) return ML.salah(F, 'stok_min', 'Stok minimum harus angka bulat.');
        if (d.stok_max && !/^\d+$/.test(d.stok_max)) return ML.salah(F, 'stok_max', 'Stok maksimum harus angka bulat.');
        if (+d.stok_max && +d.stok_min > +d.stok_max) return ML.salah(F, 'stok_min', 'Stok minimum tidak boleh lebih besar dari stok maksimum.');
        Object.keys(d).forEach(function (k) { if (String(d[k]) !== String(awal[k])) { beda[k] = d[k]; ada = true; } });
        if (!ada) { MS.toast('Tidak ada yang diubah.'); return R.selesai(); }
        beda._method = 'PUT'; beda.id_pharmacy = no;
        ML.proses(F, function () { return kirim(DET, { data: beda }); }, function (r) { MS.toast('Data obat disimpan.', 'ok'); pindah(no, r); R.selesai(); });
      });
    });
  }

  function baru() {
    var bpjs = user.kelola.obat.bpjs, kode = '';
    kepala('Tambah obat', user.klinik); document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + saran('dSedia', SEDIA) + '<section class="ph-panel" style="margin-top:0">' + ML.isian('Nama generik', 'pharmacy_name_generic', '', { maks: 255, wajib: 1, isi: 'Paracetamol 500 mg' })
      + (bpjs ? '<p class="pk-ket" id="bKode" hidden></p><button type="button" class="pk-tombol" id="bBpjs">Ambil dari daftar obat BPJS</button>' : '') + ML.isian('Nama dagang', 'pharmacy_name_trade', '', { maks: 255, wajib: 1, ket: 'Isi tanda - bila tidak ada.' })
      + ML.pilihan('Kategori', 'pharmacy_category', '', opsi(KAT, '', 'Pilih'), { wajib: 1 }) + ML.pilihan('Golongan', 'pharmcy_golongan', '', opsi(GOL, '', 'Pilih'), { wajib: 1 }) + ML.pilihan('Jenis', 'pharmcy_jenis_drugs', '', opsi(JENIS, '', 'Pilih'), { wajib: 1 })
      + ML.isian('Sub kategori', 'pharmacy_sub_category', '', { daftar: 'dSedia', maks: 100, isi: 'Tablet, Sirup' }) + '<p class="pk-ket">Harga, satuan, dan stok diisi setelah obat tersimpan.</p></section>' + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Tambahkan') + '</div></form>';
    var F = $('kForm'), N = F.querySelector('[name=pharmacy_name_generic]'); bersih(F);
    function setKode(k) { kode = k; if (bpjs) { $('bKode').hidden = !k; $('bKode').textContent = k ? 'Kode obat BPJS ' + k : ''; } }
    N.addEventListener('input', function () { setKode(''); });
    if (bpjs) $('bBpjs').onclick = function () {
      var jam, ke = 0;
      ML.buka('Daftar obat BPJS', '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari obat BPJS</span><input type="search" id="tCari" placeholder="Ketik minimal 3 huruf" autocomplete="off"></label><div class="ks-pilih" id="tDaftar"></div>');
      $('tCari').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } };
      $('tCari').oninput = function () {
        clearTimeout(jam); var q = this.value.trim(), id = ++ke;
        if (q.length < 3) { $('tDaftar').innerHTML = ''; return; }
        jam = setTimeout(function () {
          $('tDaftar').innerHTML = MD.kosong('Mencari…');
          minta('../controller/admisi/services/getObat.php?keyword=' + encodeURIComponent(q)).then(function (j) {
            if (id !== ke || !$('tDaftar')) return;
            var a = j.data || [];
            $('tDaftar').innerHTML = a.length ? a.map(function (x) { return '<button type="button" class="pd-baris" data-k="' + esc(x.kdObat) + '"><span><b>' + esc(x.nmObat) + '</b><small>' + esc(x.kdObat) + '</small></span></button>'; }).join('') : MD.kosong(j.success === false || j.galat ? esc(j.message || 'Daftar obat BPJS gagal dimuat.') : 'Obat tidak ditemukan.');
            $('tDaftar').onclick = function (e) { var b = e.target.closest('[data-k]'); if (!b) return; N.value = b.querySelector('b').textContent; N.classList.remove('salah'); setKode(b.getAttribute('data-k')); R.kotor(); ML.tutup(); };
          });
        }, 350);
      };
    };
    F.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = ML.nilai(F), w = [['pharmacy_name_generic', 'Isi nama generik.'], ['pharmacy_name_trade', 'Isi nama dagang, atau tanda - bila tidak ada.'], ['pharmacy_category', 'Pilih kategori.'], ['pharmcy_golongan', 'Pilih golongan.'], ['pharmcy_jenis_drugs', 'Pilih jenis.']].filter(function (x) { return !d[x[0]]; })[0];
      if (w) return ML.salah(F, w[0], w[1]);
      d.pharmacy_code = kode;
      ML.proses(F, function () { return kirim(MASTER, { data: d }); }, function () { MS.toast('Obat ditambahkan.', 'ok'); DATA = STOK = null; f = Object.assign({}, AWAL, { q: d.pharmacy_name_generic }); ingat(); R.selesai(); });
    });
  }

  // ==================== mulai ====================
  var luarHalaman = false; try { luarHalaman = document.referrer && new URL(document.referrer).pathname !== location.pathname && /\/mobile\//.test(document.referrer); } catch (e) {}
  R = ML.rute({
    gambar: function (q) {
      var no = q.get('no') || '', dalam = no || q.get('baru');
      document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat');
      $('kKembali').hidden = false; $('kLogo').hidden = true;
      if (q.get('baru')) return baru();
      if (!dalam) return daftar();
      if (q.get('terima')) return terima(no);
      if (q.get('ubah')) return ubah(no);
      buka(no);
    },
    induk: function (q) { return q.get('terima') || q.get('ubah') ? 'no=' + encodeURIComponent(q.get('no')) : ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali');
  $('kKembali').onclick = function () {
    if (location.search) return R.kembali();
    if (luarHalaman) history.back(); else location.href = 'home';
  };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('obat').then(function (u) {
    if (!u) { gagal('Tidak ada koneksi internet.', function () { location.reload(); }); return; }
    user = u;
    if (!u.kelola || !u.kelola.obat) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke stok obat. Hubungi admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    R.mulai();
  });
})();
