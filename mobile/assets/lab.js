// Lab mobile: daftar permintaan per kunjungan, rincian pemeriksaan, dan isian hasil. API & aturan sama dengan module/lab di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
  var DAFTAR = '../controller/lab/permintaanLabList', PERIKSA = '../controller/visit/penunjangLabRoles';
  var SIMPAN = 'ms_lab', user = null, R, urut = 0;

  function balik(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); } return j.galat ? { status: 'error', message: j.pesan } : j; }
  function minta(url, o) { return MS.minta(url, o).then(balik); }
  function kosongkah(v) { v = String(v == null ? '' : v).trim(); return v === '' || v === '-'; }
  function gabung(a, p) { return a.filter(Boolean).join(p || ', '); }
  function jam(t) { return String(t || '').slice(11, 16); }
  function tgl(t) { t = String(t || '').slice(0, 10); return /^\d{4}-\d\d-\d\d$/.test(t) && t > '1900' ? MD.tgl(t) : ''; }
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || ' ';
    var b = $('kAksi'); b.hidden = !aksi; b.classList.remove('ada');
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang) { $('kIsi').innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = ulang; }

  // ==================== daftar permintaan ====================
  var AWAL = { p: 'hari', dari: '', sampai: '', st: '', periksa: '', dokter: '', poli: '', bayar: '', q: '' }, f = Object.assign({}, AWAL), DATA = null, kunciData = '', tMuat = 0, sibuk = 0;
  // saringan diingat selama hari yang sama
  try { var s = JSON.parse(localStorage.getItem(SIMPAN) || 'null'); if (s && s.hari === MD.hariIni()) Object.assign(f, s.f); } catch (e) {}
  function ingat() { try { localStorage.setItem(SIMPAN, JSON.stringify({ hari: MD.hariIni(), f: Object.assign({}, f, { q: '' }) })); } catch (e) {} }
  function rentang() {
    var h = MD.hariIni();
    return f.p === 'kemarin' ? [MD.geser(h, -1), MD.geser(h, -1)] : f.p === 'pilih' && f.dari ? [f.dari, f.sampai] : MD.periode(f.p) || [h, h];
  }
  function menit(t) { var m = /^(\d{4}-\d\d-\d\d)[ T](\d\d:\d\d)/.exec(t || ''); return m ? Math.max(0, Math.round((Date.now() - new Date(m[1] + 'T' + m[2] + ':00+07:00')) / 6e4)) : null; }
  function durasi(m) { return m < 60 ? m + ' menit' : m < 1440 ? Math.floor(m / 60) + ' jam' + (m % 60 ? ' ' + m % 60 + ' mnt' : '') : Math.floor(m / 1440) + ' hari'; }
  function tertunda(r) { return r.status !== 'selesai' && String(r.created_at).slice(0, 10) < MD.hariIni(); }

  function daftar() {
    var r = rentang(), h = MD.hariIni();
    kepala('Permintaan lab', r[0] === h && r[1] === h ? user.klinik : MD.jarak(r[0], r[1]), ['saring', 'Saring permintaan', saring]);
    $('kIsi').innerHTML = '<div class="pd-periode" id="lPeriode" role="group" aria-label="Periode">' + [['hari', 'Hari ini'], ['kemarin', 'Kemarin'], ['7', '7 hari'], ['bulan', 'Bulan ini'], ['pilih', 'Pilih tanggal']].map(function (x) { return '<button type="button" data-p="' + x[0] + '" class="' + (f.p === x[0] ? 'aktif' : '') + '" aria-pressed="' + (f.p === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>'
      + '<div class="kl-status" id="lStatus" role="group" aria-label="Saring status"></div>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="lCari" placeholder="Cari nama, RM, atau pemeriksaan" autocomplete="off" enterkeyhint="search" value="' + esc(f.q) + '"></label>'
      + '<div id="lDaftar"></div><p class="pq-waktu" id="lWaktu"></p>';
    $('lPeriode').onclick = function (e) {
      var b = e.target.closest('[data-p]'); if (!b) return;
      if (b.getAttribute('data-p') === 'pilih') return pilihTanggal();
      f.p = b.getAttribute('data-p'); ingat(); daftar();
    };
    $('lCari').oninput = function () { f.q = this.value; tampil(); };
    muatDaftar();
  }
  function pilihTanggal() {
    var r = rentang(), h = MD.hariIni();
    ML.buka('Pilih tanggal', ML.dua(ML.isian('Dari', 'dari', r[0], { tipe: 'date', atr: 'max="' + h + '"' }), ML.isian('Sampai', 'sampai', r[1], { tipe: 'date', atr: 'max="' + h + '"' })) + '<p class="pk-ket">Paling lama 62 hari.</p>' + ML.peringatan() + ML.tombol('Tampilkan'), function (F) {
      var d = ML.nilai(F);
      if (!d.dari || !d.sampai) return ML.salah(F, d.dari ? 'sampai' : 'dari', 'Isi kedua tanggal.');
      if (d.sampai < d.dari) return ML.salah(F, 'sampai', 'Tanggal sampai tidak boleh sebelum tanggal dari.');
      if (MD.lama(d.dari, d.sampai) > 63) return ML.salah(F, 'dari', 'Rentang tanggal paling lama 62 hari.');
      f.p = 'pilih'; f.dari = d.dari; f.sampai = d.sampai; ingat(); ML.tutup(); daftar();
    });
  }
  function muatDaftar(diam) {
    var r = rentang(), kunci = r.join(), id = ++urut;
    if (!diam) { if (kunci !== kunciData) { DATA = null; $('lDaftar').innerHTML = MD.rangka(2); } else { tampil(); $('lDaftar').classList.add('memuat'); } }
    sibuk = id;
    return minta(DAFTAR + '?fromDate=' + r[0] + '&toDate=' + r[1]).then(function (j) {
      if (sibuk === id) sibuk = 0;
      if (id !== urut) return;
      $('lDaftar').classList.remove('memuat');
      if (j.status !== 'success') {
        if (diam || (DATA && kunci === kunciData)) { $('lWaktu').textContent = 'Gagal memperbarui. ' + (j.message || ''); return; }
        $('lDaftar').innerHTML = MD.galat(j.message || 'Permintaan lab gagal dimuat.', 'x'); $('lDaftar').querySelector('[data-ulang]').onclick = function () { muatDaftar(); };
        return;
      }
      DATA = j.data || []; kunciData = kunci; tMuat = Date.now(); tampil();
      $('lWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
    });
  }
  function cocok(r) {
    if (f.periksa && !r.pemeriksaan.some(function (p) { return p.nama === f.periksa; })) return false;
    if (f.dokter && String(r.id_doctor || '') !== f.dokter) return false;
    if (f.poli && String(r.id_poli || '') !== f.poli) return false;
    if (f.bayar && String(r.provider_name || '') !== f.bayar) return false;
    var t = [r.patient_name, r.nomor_rm, r.id_doctor, r.id_poli].concat(r.pemeriksaan.map(function (p) { return p.nama; })).join(' ').toLowerCase();
    return f.q.trim().toLowerCase().split(/\s+/).every(function (w) { return t.indexOf(w) >= 0; });
  }
  function tampil() {
    $('kAksi').classList.toggle('ada', !!(f.periksa || f.dokter || f.poli || f.bayar));
    if (!DATA) return;
    var lolos = DATA.filter(cocok), S = { belum: function (r) { return r.status === 'belum'; }, proses: function (r) { return r.status === 'proses'; }, tertunda: tertunda, selesai: function (r) { return r.status === 'selesai'; } };
    $('lStatus').innerHTML = [['belum', 'Belum'], ['proses', 'Sebagian'], ['tertunda', 'Tertunda'], ['selesai', 'Selesai']].map(function (x) {
      var n = lolos.filter(S[x[0]]).length, a = f.st === x[0];
      return '<button type="button" data-s="' + x[0] + '" aria-pressed="' + a + '" class="' + (a ? 'aktif' : '') + (x[0] === 'tertunda' && n ? ' perlu' : '') + '"><b>' + n + '</b><span>' + x[1] + '</span></button>';
    }).join('');
    $('lStatus').querySelectorAll('button').forEach(function (b) { b.onclick = function () { var s = b.getAttribute('data-s'); f.st = f.st === s ? '' : s; ingat(); tampil(); }; });
    var r = lolos.filter(f.st ? S[f.st] : function (x) { return x.status !== 'selesai'; });
    if (f.st === 'selesai') r.reverse();   // terbaru di atas; permintaan yang belum selesai urut dari yang paling lama menunggu
    var saringan = f.q || f.periksa || f.dokter || f.poli || f.bayar, ket = { '': 'belum selesai', belum: 'belum ada hasil', proses: 'sebagian ada hasil', tertunda: 'tertunda dari hari sebelumnya', selesai: 'selesai' }[f.st];
    if (!r.length) {
      var beres = !saringan && !f.st && DATA.length;
      $('lDaftar').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(saringan ? 'cari' : beres ? 'cekbulat' : 'lab') + '<p>' + (saringan ? 'Tidak ada permintaan yang cocok dengan pencarian atau saringan.' : beres ? 'Semua permintaan sudah ada hasilnya.' : DATA.length ? 'Tidak ada permintaan ' + ket + '.' : 'Belum ada permintaan lab pada periode ini.') + '</p>' + (saringan ? '<button type="button" class="pa-aktifkan" id="lHapus">Hapus saringan</button>' : '') + '</div>';
      if (saringan) $('lHapus').onclick = function () { f.q = f.periksa = f.dokter = f.poli = f.bayar = ''; $('lCari').value = ''; ingat(); tampil(); };
      return;
    }
    var batas = +$('lDaftar').getAttribute('data-n') || 40, h = MD.hariIni();
    $('lDaftar').innerHTML = '<p class="pl-jumlah">' + r.length + ' pasien ' + ket + '</p><div class="pl-baris">' + r.slice(0, batas).map(function (x) {
      var m = x.status === 'selesai' ? null : menit(x.created_at), hari = String(x.created_at).slice(0, 10);
      return '<button type="button" class="kl-minta" data-no="' + esc(x.visit_ID) + '"><span><b>' + esc(x.patient_name || 'Tanpa nama') + '</b><em class="' + (m !== null && m > 60 ? 'merah' : '') + '">' + (m === null ? jam(x.created_at) : durasi(m)) + '</em></span>'
        + '<small>' + esc(gabung([MS.rm(x.nomor_rm), x.patient_gender, x.umur != null ? x.umur + ' th' : '', String(x.id_provider) === '1' ? 'BPJS' : x.provider_name])) + '<br>' + esc(gabung([x.id_poli || x.source_hub, x.id_doctor, x.source_hub && x.source_hub !== 'Poliklinik' && x.id_poli ? x.source_hub : ''])) + '<br>Diminta ' + (hari === h ? 'pukul ' : MD.tgl(hari, hari.slice(0, 4) !== h.slice(0, 4)) + ' pukul ') + jam(x.created_at) + '</small>'
        + '<ul class="kl-uji">' + x.pemeriksaan.map(function (p) { return '<li>' + (p.status === 'lengkap' ? MS.ikon('cekbulat', 'ik', 'fill') : '<i></i>') + '<span>' + esc(p.nama) + '</span></li>'; }).join('') + '</ul></button>';
    }).join('') + '</div>' + (r.length > batas ? '<button type="button" class="pl-lagi" id="lLagi">Tampilkan ' + Math.min(40, r.length - batas) + ' lagi</button>' : '');
    $('lDaftar').querySelectorAll('[data-no]').forEach(function (b) { b.onclick = function () { R.ke('no=' + encodeURIComponent(b.getAttribute('data-no'))); }; });
    if ($('lLagi')) $('lLagi').onclick = function () { $('lDaftar').setAttribute('data-n', batas + 40); tampil(); };
  }
  function saring() {
    var D = DATA || [], unik = function (a, kini) {
      var o = {}; a.forEach(function (v) { if (v) o[v] = 1; }); if (kini) o[kini] = 1;
      return [['', 'Semua']].concat(Object.keys(o).sort(function (x, y) { return x.localeCompare(y, 'id'); }).map(function (v) { return [v, v]; }));
    };
    var isi = ML.buka('Saring permintaan', ML.pilihan('Pemeriksaan', 'periksa', f.periksa, unik([].concat.apply([], D.map(function (r) { return r.pemeriksaan.map(function (p) { return p.nama; }); })), f.periksa))
      + ML.pilihan('Dokter', 'dokter', f.dokter, unik(D.map(function (r) { return r.id_doctor; }), f.dokter)) + ML.pilihan('Poli', 'poli', f.poli, unik(D.map(function (r) { return r.id_poli; }), f.poli)) + ML.pilihan('Jenis bayar', 'bayar', f.bayar, unik(D.map(function (r) { return r.provider_name; }), f.bayar))
      + ML.tombol('Terapkan') + '<button type="button" class="pk-tombol" data-kosong>Hapus semua saringan</button>', function (F) { Object.assign(f, ML.nilai(F)); ingat(); ML.tutup(); tampil(); });
    isi.querySelector('[data-kosong]').onclick = function () { f = Object.assign({}, AWAL); ingat(); ML.tutup(); daftar(); };
  }
  // permintaan baru muncul sendiri: tiap 60 detik selama daftar terlihat dan rentangnya sampai hari ini
  function segar() {
    if (document.hidden || !user || location.search || !$('lDaftar') || ML.terbuka() || sibuk || rentang()[1] !== MD.hariIni() || Date.now() - tMuat < 15000) return;
    if (document.activeElement === $('lCari')) return;
    muatDaftar(true);
  }
  setInterval(segar, 60000);
  document.addEventListener('visibilitychange', segar);

  // ==================== rincian satu kunjungan ====================
  var K = null, sorot = 0, OPSI = null;   // K = { no, pasien, uji }
  function rinci(no) {
    var id = ++urut, el = $('kIsi'), ada = K && K.no === no;
    kepala('Pemeriksaan lab', ada && K.pasien ? K.pasien.nama : '', ['cetak', 'Cetak hasil', function () { cetak(no); }]);
    if (ada) { gambarRinci(); el.classList.add('memuat'); } else { K = null; el.innerHTML = MD.rangka(2); }
    return Promise.all([minta(PERIKSA + '?no=' + encodeURIComponent(no)), ada ? null : minta('../controller/master/getPatientCard.php?no=' + encodeURIComponent(no))]).then(function (h) {
      if (id !== urut) return;
      el.classList.remove('memuat');
      if (h[0].status !== 'success' || (h[1] && h[1].status !== 'success')) return gagal((h[0].status !== 'success' ? h[0] : h[1]).message, function () { rinci(no); });
      if (h[1] && !h[1].data) { $('kAksi').hidden = true; el.innerHTML = '<div class="pq-kosong">' + MS.ikon('cari') + '<p>Kunjungan tidak ditemukan di klinik ini.</p></div>'; return; }
      K = { no: no, uji: h[0].data || [], pasien: h[1] ? kartu(h[1].data) : K.pasien };
      kepala('Pemeriksaan lab', K.pasien.nama, ['cetak', 'Cetak hasil', function () { cetak(no); }]);
      gambarRinci();
      if (sorot) { var t = el.querySelector('[data-uji="' + sorot + '"]'); if (t && K.uji.length > 1) { t.classList.add('sorot'); t.scrollIntoView({ block: 'center' }); } sorot = 0; }
      return true;
    });
  }
  function umur(t) {
    var a = String(t || '').slice(0, 10), h = MD.hariIni(); if (!tgl(a) || a > h) return '';
    var b = (h.slice(0, 4) - a.slice(0, 4)) * 12 + (h.slice(5, 7) - a.slice(5, 7)) - (h.slice(8) < a.slice(8) ? 1 : 0);
    return b >= 12 ? Math.floor(b / 12) + ' th' : b + ' bln';
  }
  function kartu(d) {
    var hw = d.hewan || null, foto = [];
    if (d.patient_foto) foto.push('../uploads/patient/' + encodeURIComponent(d.patient_foto));
    if (d.face_image) foto.push('../uploads/faces/' + encodeURIComponent(String(d.face_image).split('/').pop()));
    return {
      id: d.id_patient, rm: String(d.nomor_rm || '').trim(), nama: String(d.patient_name_pcare || '').trim() || d.patient_name || 'Tanpa nama', foto: foto, alergi: hw ? hw.alergi : '',
      ket: gabung([MS.rm(d.nomor_rm), d.patient_gender, umur(d.patient_datebirth)]), layanan: gabung([d.provider_name, d.id_doctor]),
      rinci: (hw ? [['Pemilik', gabung([hw.pemilik, hw.telepon_pemilik])], ['Spesies', gabung([hw.spesies, hw.ras])]] : []).concat([['Tanggal lahir', tgl(d.patient_datebirth)], ['No. kunjungan', d.visit_ID], ['NIK', d.patient_nik], ['No. BPJS', d.patient_bpjs], ['No. HP', d.patient_phone], ['Alamat', d.patient_address], ['Prolanis', d.Sprolanis], ['PRB', d.SPRB]]).filter(function (x) { return !kosongkah(x[1]); })
    };
  }
  function gambarRinci() {
    var p = K.pasien, ada = K.uji.filter(function (u) { return u.isi > 0; }).length;
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="kl-pasien"><button type="button" class="pr-foto" id="lFoto" aria-label="Foto pasien">' + esc(p.nama.charAt(0).toUpperCase()) + '</button><div><b>' + esc(p.nama) + '</b><small>' + esc(p.ket) + '</small><small>' + esc(p.layanan) + '</small></div></div>'
      + (p.alergi ? '<p class="pr-alergi">' + MS.ikon('awas', 'ik', 'fill') + '<span><b>Alergi</b> ' + esc(p.alergi) + '</span></p>' : '')
      + '<details class="pr-rinci"><summary>Data pasien' + MS.ikon('bawah') + '</summary><dl>' + p.rinci.map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl>' + (user.kelola.pasien && p.id ? '<a class="pk-tombol" style="display:grid;place-items:center" href="pasien?pt=' + encodeURIComponent(p.id) + '">Buka riwayat pasien</a>' : '') + '</details></section>'
      + (K.uji.length ? '<p class="pl-jumlah" style="margin-top:18px">' + ada + ' dari ' + K.uji.length + ' pemeriksaan sudah ada hasil</p>' : '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon('lab') + '<p>Belum ada pemeriksaan lab untuk kunjungan ini.</p></div>')
      + K.uji.map(function (u) {
        var isi = u.isi > 0;
        return '<section class="ph-panel" style="margin-top:12px" data-uji="' + u.id_inspection + '"><div class="kl-atas"><h2>' + esc(u.inspection_name || '-') + '</h2><em class="' + (isi ? 'hijau' : '') + '">' + (isi ? 'Ada hasil' : 'Belum ada') + '</em></div>'
          + '<p class="kl-ket">' + (u.harus > 0 ? u.isi + ' dari ' + u.harus + ' parameter terisi' : isi ? u.isi + ' parameter terisi' : 'Tanpa parameter di master, hasil ditulis di catatan') + (u.terakhir ? ', ' + tgl(u.terakhir) + ' ' + jam(u.terakhir) : '') + '<br>' + esc(gabung([u.inspection_number, tgl(u.inspection_date), u.inspection_source])) + '</p>'
          + (kosongkah(u.inspection_note) ? '' : '<p class="kl-catatan">' + esc(u.inspection_note) + '</p>')
          + '<div class="pk-dua"><button type="button" class="' + (isi ? '' : 'utama') + '" data-hasil="' + u.id_inspection + '"' + (u.harus > 0 || isi ? '' : ' disabled') + '>' + (isi ? 'Lihat atau ubah hasil' : 'Isi hasil') + '</button><button type="button" data-ubah="' + u.id_inspection + '">Ubah data</button></div></section>';
      }).join('') + '<button type="button" class="kl-tambah" id="lTambah">' + MS.ikon('tambah') + 'Tambah pemeriksaan</button>';
    (function coba(i) {
      if (!p.foto[i]) return;
      var im = new Image(); im.alt = 'Foto ' + p.nama;
      im.onload = function () { var f = $('lFoto'); if (!f) return; f.textContent = ''; f.appendChild(im); f.onclick = function () { ML.buka(p.nama, '<img class="pr-foto-besar" style="margin-top:12px" alt="" src="' + esc(im.src) + '">'); }; };
      im.onerror = function () { coba(i + 1); };
      im.src = p.foto[i];
    })(0);
    $('kIsi').querySelectorAll('[data-hasil]').forEach(function (b) { b.onclick = function () { R.ke('no=' + encodeURIComponent(K.no) + '&hasil=' + b.getAttribute('data-hasil')); }; });
    $('kIsi').querySelectorAll('[data-ubah]').forEach(function (b) { b.onclick = function () { ubah(cari(b.getAttribute('data-ubah'))); }; });
    $('lTambah').onclick = function () { ubah(null); };
  }
  function cari(id) { return K.uji.filter(function (u) { return u.id_inspection === +id; })[0]; }
  function cetak(no) { if (K && K.no === no) ML.cetak('../module/admin/print/formulir_lab?no=' + encodeURIComponent(no) + '&rm=' + encodeURIComponent(K.pasien.rm), 'Hasil laboratorium'); }

  // tambah / ubah pemeriksaan
  function ubah(u) {
    (OPSI ? Promise.resolve() : minta(PERIKSA + '?opsi=1').then(function (j) { if (j.status === 'success') OPSI = j.data; })).then(function () {
      if (!K) return;
      var kunci = u && u.isi > 0;
      var isi = ML.buka(u ? 'Ubah pemeriksaan' : 'Tambah pemeriksaan', '<input type="hidden" name="id_inspection" value="' + (u ? u.id_inspection : '') + '"><input type="hidden" name="id_visit" value="' + esc(K.no) + '">'
        + ML.isian('Nama pemeriksaan', 'inspection_name', u ? u.inspection_name : '', { wajib: 1, maks: 255, isi: 'Ketik untuk mencari', daftar: 'lOpsi', atr: kunci ? 'readonly' : '', ket: kunci ? 'Hasil sudah diisi, jadi jenis pemeriksaan tidak bisa diganti.' : '<span id="lMaster">Pilih dari daftar supaya hasilnya bisa diisi per parameter.</span>' })
        + '<datalist id="lOpsi">' + (OPSI || []).map(function (o) { return '<option value="' + esc(o) + '">'; }).join('') + '</datalist>'
        + ML.dua(ML.isian('Tanggal', 'inspection_date', u ? String(u.inspection_date || '').slice(0, 10) || MD.hariIni() : MD.hariIni(), { tipe: 'date', wajib: 1 }), ML.isian('Sumber hasil', 'inspection_source', u ? u.inspection_source || 'Lab Klinik' : 'Lab Klinik', { maks: 255 }))
        + ML.area('Catatan', 'inspection_note', u ? u.inspection_note : '', { baris: 3, maks: 5000 }) + ML.peringatan() + ML.tombol(u ? 'Simpan' : 'Tambahkan') + (u ? '<button type="button" class="pk-hapus" data-hapus>Hapus pemeriksaan</button>' : ''), function (F) {
          var d = ML.nilai(F);
          if (!d.inspection_name) return ML.salah(F, 'inspection_name', 'Nama pemeriksaan wajib diisi.');
          if (!d.inspection_date) return ML.salah(F, 'inspection_date', 'Tanggal pemeriksaan wajib diisi.');
          ML.proses(F, function () { return kirim(PERIKSA, { data: d }); }, beres);
        }, true);
      var n = isi.querySelector('[name=inspection_name]');
      if (!kunci && OPSI) n.addEventListener('input', function () { var v = n.value.trim(); $('lMaster').textContent = !v || OPSI.indexOf(v) >= 0 ? 'Pilih dari daftar supaya hasilnya bisa diisi per parameter.' : 'Tidak ada di master lab. Hasilnya hanya bisa ditulis di catatan.'; });
      if (u) isi.querySelector('[data-hapus]').onclick = function () {
        MS.tanya({ judul: 'Hapus ' + u.inspection_name + '?', isi: u.isi > 0 ? u.isi + ' hasil yang sudah diisi ikut terhapus.' : 'Permintaan pemeriksaan ini dihapus dari kunjungan.', jenis: 'awas', ya: 'Hapus', bahaya: true }).then(function (ya) {
          if (ya) kirim(PERIKSA + '?id=' + u.id_inspection, { cara: 'DELETE' }).then(function (h) { if (h.ok) beres(h); else MS.toast(h.pesan, 'err'); });
        });
      };
    });
  }
  function kirim(url, o) { return minta(url, o).then(function (j) { return { ok: j.status === 'success', pesan: j.message }; }); }
  function beres(h) { MS.toast(h.pesan, 'ok'); ML.tutup(); kunciData = ''; rinci(K.no); }

  // ==================== isian hasil ====================
  var ANGKA = /^-?\d+([.,]\d+)?$/;
  function num(s) { s = String(s == null ? '' : s).trim(); return ANGKA.test(s) ? parseFloat(s.replace(',', '.')) : null; }
  function normal(x) {
    var a = kosongkah(x.minimum) ? '' : String(x.minimum).trim(), b = kosongkah(x.maksimum) || String(x.maksimum).trim() === '0' ? '' : String(x.maksimum).trim();
    return a && b ? (/\d/.test(b) && b.length < 15 && a.length < 15 ? a + ' sampai ' + b : a + '\n' + b) : a || b;
  }
  function luar(x, v) {
    var n = num(v), a = num(x.minimum), b = num(x.maksimum);
    return n === null ? '' : a !== null && n < a ? 'rendah' : b !== null && b !== 0 && n > b ? 'tinggi' : '';
  }
  function hasil(no, id) {
    var ini = ++urut;
    if (!K || K.no !== no) { return rinci(no).then(function (ok) { if (ok) hasil(no, id); }); }   // dibuka langsung dari tautan
    var u = cari(id);
    if (!u) return gagal('Pemeriksaan ini sudah tidak ada.', function () { K = null; hasil(no, id); });
    kepala(u.inspection_name, K.pasien.nama);
    $('kIsi').innerHTML = MD.rangka(2);
    minta('../controller/lab/getLabItem?kode=' + encodeURIComponent(u.inspection_name || '') + '&id_inspection=' + u.id_inspection).then(function (j) {
      if (ini !== urut) return;
      if (j.status !== 'success') return gagal(j.message, function () { hasil(no, id); });
      if (!j.data.length) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('lab') + '<p>Pemeriksaan ini tidak punya parameter di master laboratorium. Tulis hasilnya di catatan lewat tombol Ubah data.</p></div>'; return; }
      gambarHasil(u, j.data);
    });
  }
  function gambarHasil(u, D) {
    document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + (D.length > 8 ? '<label class="pl-cari" style="margin-top:0">' + MS.ikon('cari') + '<span class="pm-sr">Cari parameter</span><input type="search" id="hCari" placeholder="Cari parameter" autocomplete="off"></label>' : '')
      + '<section class="ph-panel" style="padding-top:6px;padding-bottom:6px;margin-top:' + (D.length > 8 ? 14 : 0) + 'px">' + D.map(function (x, i) {
        var v = x.hasil == null ? '' : x.hasil, sat = kosongkah(x.satuan) ? '' : String(x.satuan).trim(), n = normal(x), dalam = sat && sat.length <= 7;
        return '<div class="kl-param" data-i="' + i + '"><label><span><b>' + esc(x.assemen) + '</b><small>' + esc([n ? 'Normal ' + n : '', sat && !dalam ? 'Satuan ' + sat : '', kosongkah(x.catatan) ? '' : x.catatan].filter(Boolean).join('\n')) + '</small></span><span><span class="kl-nilai' + (dalam ? ' satuan' : '') + '"><input type="text" maxlength="255" autocomplete="off" enterkeyhint="next"' + (x.tipe_isian === 'numerik' ? ' inputmode="decimal" placeholder="Angka"' : '') + ' value="' + esc(v) + '">' + (dalam ? '<i>' + esc(sat) + '</i>' : '') + '</span><em class="kl-tanda" role="status"></em></span></label></div>';
      }).join('') + '</section>' + ML.peringatan() + '<div class="pk-kaki"><p class="kl-hitung" id="hHitung"></p>' + ML.tombol('Simpan hasil') + '</div></form>';
    var F = $('kForm'), B = [].map.call(F.querySelectorAll('.kl-param'), function (e, i) { return { e: e, x: D[i], i: e.querySelector('input'), awal: String(D[i].hasil == null ? '' : D[i].hasil).trim() }; });
    function cek(b) {
      var v = b.i.value.trim(), salah = b.x.tipe_isian === 'numerik' && v !== '' && !ANGKA.test(v), l = salah ? 'salah' : luar(b.x, v), t = b.e.querySelector('.kl-tanda');
      t.className = 'kl-tanda ' + l; t.textContent = { salah: 'Hanya angka, contoh 12,5', rendah: 'Di bawah normal', tinggi: 'Di atas normal' }[l] || '';
      b.i.classList.toggle('salah', salah);
      return !salah;
    }
    function berubah() { return B.filter(function (b) { return b.i.value.trim() !== b.awal; }); }
    function hitung() { var n = berubah().length; $('hHitung').textContent = B.filter(function (b) { return b.i.value.trim(); }).length + ' dari ' + B.length + ' terisi' + (n ? ', ' + n + ' belum disimpan' : ''); }
    B.forEach(function (b, n) {
      cek(b);
      b.i.addEventListener('input', function () { cek(b); hitung(); R.kotor(); });
      b.i.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        for (var k = n + 1; k < B.length; k++) if (!B[k].e.hidden) { B[k].i.focus(); B[k].i.select(); return; }
        b.i.blur();
      });
    });
    hitung();
    if ($('hCari')) {
      $('hCari').oninput = function () { var q = this.value.trim().toLowerCase(); B.forEach(function (b) { b.e.hidden = !!q && String(b.x.assemen || '').toLowerCase().indexOf(q) < 0; }); };
      $('hCari').onkeydown = function (e) { if (e.key === 'Enter') { e.preventDefault(); this.blur(); } };
    }
    F.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = berubah(), s = d.filter(function (b) { return !cek(b); })[0];
      if (s) { s.e.hidden = false; MS.alertSet(F.querySelector('[data-alert]'), 'err', s.x.assemen + ' hanya menerima angka, contoh 12,5.'); s.i.focus({ preventScroll: true }); s.i.scrollIntoView({ block: 'center' }); return; }
      if (!d.length) return MS.toast('Belum ada hasil yang diubah.');
      ML.proses(F, function () {
        return kirim('../controller/lab/saveResult.php', { json: { id_inspection: u.id_inspection, data: d.map(function (b) { return { id_item: String(b.x.id), hasil: b.i.value.trim() }; }) } });
      }, function () { MS.toast(d.length + ' hasil disimpan.', 'ok'); kunciData = ''; R.selesai(); });
    });
  }

  // ==================== mulai ====================
  var luarHalaman = false; try { luarHalaman = document.referrer && new URL(document.referrer).pathname !== location.pathname && /\/mobile\//.test(document.referrer); } catch (e) {}
  R = ML.rute({
    gambar: function (q) {
      var no = q.get('no') || '', h = q.get('hasil') || '';
      document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat');
      $('kLogo').hidden = !!no; $('kKembali').hidden = !no;
      if (!no) return daftar();
      if (/^\d+$/.test(h)) return hasil(no, h);
      rinci(no);
    },
    induk: function (q) { return q.get('hasil') ? 'no=' + encodeURIComponent(q.get('no')) : ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali');
  // dibuka dari Antrean / Pasien: kembali ke sana, bukan ke daftar lab
  $('kKembali').onclick = function () { if (luarHalaman && !(history.state && history.state.dalam) && !/hasil=/.test(location.search)) history.back(); else R.kembali(); };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('lab').then(function (u) {
    if (!u) { gagal('Tidak ada koneksi internet.', function () { location.reload(); }); return; }
    user = u;
    if (!u.kelola || !u.kelola.lab) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke permintaan lab. Hubungi admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    sorot = +new URLSearchParams(location.search).get('id') || 0;
    R.mulai();
  });
})();
