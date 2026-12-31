// Faskes mobile (superadmin / administrator pusat): daftar, layanan BPJS, jenis klinik, lini produk, akun admin, dan faskes baru. API sama dengan module/administrator/master-faskes di web.
(function () {
  var $ = MK.$, esc = MS.esc, M = '../controller/master/', API = M + 'faskesController', user, R, urut = 0, D = null, C = { q: '', s: '', n: 30 }, LB = {}, JK = {}, LP = {};
  var LINI = [['klinik', 'Klinik', 'Menu admin lengkap. Poli, dokter, dan user diatur admin klinik.', 'Admin faskes ini akan memakai menu klinik lengkap.', 'Nama klinik'],
    ['praktik', 'Praktik Mandiri Dokter', 'Satu akun untuk dokter, menu ringkas. Poli, dokter, jadwal, dan akun login langsung dibuat.', 'Admin faskes ini akan memakai menu ringkas praktik mandiri.', 'Nama praktik'],
    ['gigi', 'Klinik Gigi', 'Menu lengkap dengan RME Gigi. Poli Gigi langsung dibuat.', 'RME poliklinik memakai RME Gigi; menu USG, persalinan, imunisasi, dan Dinkes balita disembunyikan.', 'Nama klinik gigi'],
    ['puskesmas', 'Puskesmas', 'Menu lengkap dengan Laporan LB1 dan Unit Jejaring. Poli Umum, Gigi, dan KIA langsung dibuat.', 'Admin mendapat menu Laporan LB1 dan Unit Jejaring; odontogram lama diganti RME Gigi.', 'Nama puskesmas'],
    ['kecantikan', 'Klinik Kecantikan', 'Menu lengkap dengan RME Estetika dan paket treatment. Poli Estetika langsung dibuat.', 'Admin mendapat menu paket treatment dan rekap terapis; RME poliklinik memakai RME Estetika.', 'Nama klinik kecantikan'],
    ['hewan', 'Klinik Hewan', 'Menu lengkap dengan RME Hewan, data pemilik, dan kandang. Poli Hewan langsung dibuat.', 'Admin mendapat menu pemilik dan hewan, pengingat vaksin, serta kandang. Pasien lama tetap tercatat sebagai pasien manusia.', 'Nama klinik hewan']];
  function lini(k) { return LINI.filter(function (x) { return x[0] === k; })[0] || LINI[0]; }
  function kontrak(r) {   // [kunci, teks, kelas]
    var a = String(r.contract_end || '').slice(0, 10), h = MD.hariIni(); if (!MK.tgl(a)) return ['belum', 'Belum ada kontrak', ''];
    var n = MD.lama(h, a) - 1; return n < 0 ? ['lewat', 'Kontrak berakhir ' + MK.tgl(a), 'merah'] : n <= 30 ? ['akan', 'Berakhir ' + (n ? n + ' hari lagi' : 'hari ini'), ''] : ['ok', 'Kontrak sampai ' + MK.tgl(a), 'hijau'];
  }
  function muat(lanjut) {
    var id = ++urut;
    Promise.all([MK.minta(API), MK.minta(M + 'layananBpjsController?semua=1'), MK.minta(M + 'jenisKlinikController?semua=1'), MK.minta(M + 'liniProdukController')]).then(function (j) {
      if (id !== urut) return;
      if (j[0].status !== 'success' && !Array.isArray(j[0].data)) return MK.gagal(j[0].message, function () { muat(lanjut); });
      D = j[0].data || []; LB = j[1].data || {}; JK = j[2].data || {}; LP = j[3].data || {}; lanjut();
    });
  }
  function perlu(lanjut) { if (D) return lanjut(); $('kIsi').innerHTML = MD.rangka(2); muat(lanjut); }

  // ==================== daftar ====================
  function daftar() {
    MK.kepala('Faskes', D.length + ' faskes', ['segarkan', 'Muat ulang', function () { D = null; perlu(daftar); }]);
    var n = { '': D.length, belum: 0, akan: 0, lewat: 0 }; D.forEach(function (r) { var k = kontrak(r)[0]; if (k in n) n[k]++; });
    $('kIsi').innerHTML = '<div class="kl-status" id="xStatus"></div><label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari faskes</span><input type="search" id="xCari" placeholder="Nama, kode PPK, atau admin" autocomplete="off" value="' + esc(C.q) + '"></label><div id="xIsi"></div>';
    function tab() {
      $('xStatus').innerHTML = MK.status([['', 'Semua', n['']], ['akan', 'Habis 30 hari', n.akan, 1], ['lewat', 'Berakhir', n.lewat, 1], ['belum', 'Tanpa kontrak', n.belum]], C.s);
      $('xStatus').querySelectorAll('[data-s]').forEach(function (b) { b.onclick = function () { C.s = b.getAttribute('data-s'); C.n = 30; tab(); isi(); }; });
    }
    $('xCari').oninput = function () { C.q = this.value; C.n = 30; isi(); };
    tab(); isi();
  }
  function isi() {
    var q = C.q.trim().toLowerCase(), a = D.filter(function (r) { return (!C.s || kontrak(r)[0] === C.s) && (!q || [r.clinic_name, r.kode_ppk, r.faskes_code, r.contract_number, r.fullname, r.username, r.pic_name].join(' ').toLowerCase().indexOf(q) >= 0); });
    $('xIsi').innerHTML = '<a class="kl-tambah" href="faskes?baru=1" id="xBaru">' + MS.ikon('tambah') + 'Faskes baru</a>' + (a.length ? '<div class="pl-baris" style="margin-top:14px">' + a.slice(0, C.n).map(function (r) {
      var k = kontrak(r);
      return '<button type="button" class="kl-minta" data-id="' + r.id + '"><span><b>' + esc(r.clinic_name || 'Tanpa nama') + '</b></span><small>' + esc(MK.gabung([lini(LP[r.id_customer])[1], LB[r.id_customer] === 0 ? 'klinik umum' : 'rekanan BPJS', r.kode_ppk || r.faskes_code])) + '<br>' + (r.username ? 'Admin ' + esc(r.fullname || r.username) : 'Belum ada akun admin') + '</small><small class="rs-status ' + k[2] + '">' + esc(k[1]) + '</small></button>';
    }).join('') + '</div>' : MK.kosong('faskes', 'Tidak ada faskes yang cocok.')) + (a.length > C.n ? '<button type="button" class="pl-lagi" id="xLagi">Tampilkan lebih banyak</button>' : '');
    $('xBaru').onclick = function (e) { e.preventDefault(); R.ke('baru=1'); };
    $('xIsi').querySelectorAll('[data-id]').forEach(function (b) { b.onclick = function () { R.ke('id=' + b.getAttribute('data-id')); }; });
    if ($('xLagi')) $('xLagi').onclick = function () { C.n += 30; isi(); };
  }

  // ==================== rincian ====================
  function rincian(id) {
    var r = D.filter(function (x) { return String(x.id) === id; })[0];
    if (!r) { MK.kepala('Faskes'); $('kIsi').innerHTML = MK.kosong('faskes', 'Faskes tidak ditemukan.'); return; }
    var c = r.id_customer, k = kontrak(r), umum = LB[c] === 0;
    MK.kepala('Rincian faskes', 'ID ' + c);
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0">' + MK.kartu(r.clinic_name, [k[1], r.kode_ppk || r.faskes_code ? 'Kode PPK ' + (r.kode_ppk || r.faskes_code) : '']) + '</section>'
      + MD.panel('Pengaturan', ML.saklar('Layanan BPJS', 'bpjs', !umum, 'Mati berarti klinik umum tanpa koneksi BPJS') + ML.pilihan('Jenis klinik', 'jenis', JK[c] || 'pratama', [['pratama', 'Klinik Pratama'], ['utama', 'Klinik Utama']]) + ML.pilihan('Lini produk', 'lini', LP[c] || 'klinik', LINI.map(function (x) { return [x[0], x[1]]; })))
      + MD.panel('Akun admin', r.username ? MK.kolom([['Nama', r.fullname || '-'], ['Username', r.username]]) : '<p class="pd-kosong">Belum ada akun admin untuk faskes ini.</p>', '<button type="button" class="pk-teks" id="xAdmin">' + (r.username ? 'Ubah' : 'Buat') + '</button>')
      + MD.panel('Kontrak', MK.kolom([['Nomor', r.contract_number || '-'], ['Mulai', MK.tgl(r.contract_start) || '-'], ['Berakhir', MK.tgl(r.contract_end) || '-'], ['Nilai', +r.contract_amount ? MD.rp(+r.contract_amount) : '-']]))
      + MD.panel('Penanggung jawab', MK.kolom([['Nama', r.pic_name || '-'], ['Telepon', r.pic_phone || '-'], ['Email', r.pic_email || '-'], ['Alamat', r.faskes_address || '-']]))
      + '<button type="button" class="pk-hapus" id="xHapus">Hapus faskes</button>';
    var el = function (n) { return $('kIsi').querySelector('[name=' + n + ']'); };
    function ubah(x, balik, tanya, api, data, simpan) {
      (tanya ? MS.tanya(tanya) : Promise.resolve(true)).then(function (ya) {
        if (!ya) return balik();
        x.disabled = true;
        MK.kirim(M + api, { data: Object.assign({ id_customer: c }, data) }).then(function (h) { x.disabled = false; if (h.ok) { simpan(); MS.toast('Tersimpan.', 'ok'); } else { balik(); MS.toast(h.pesan || 'Gagal menyimpan.', 'err'); } });
      });
    }
    el('bpjs').onchange = function () {
      var x = this, on = x.checked;
      ubah(x, function () { x.checked = !on; }, on ? null : { judul: 'Jadikan klinik umum?', isi: 'Semua koneksi BPJS (PCare, Antrean Online, i-Care, cek peserta) dimatikan untuk faskes ini. Data dan kredensial BPJS tidak dihapus.', jenis: 'awas', ya: 'Ya, ubah', tidak: 'Batal' }, 'layananBpjsController', { aktif: on ? 1 : 0 }, function () { LB[c] = on ? 1 : 0; });
    };
    el('jenis').onchange = function () {
      var x = this, v = x.value, lama = JK[c] || 'pratama', u = v === 'utama';
      ubah(x, function () { x.value = lama; }, { judul: u ? 'Jadikan Klinik Utama?' : 'Jadikan Klinik Pratama?', isi: u ? 'Menu RME Anestesi dan RME Operasi akan tampil di klinik ini.' : 'Menu RME Anestesi dan RME Operasi akan disembunyikan. Rekam yang sudah ada tidak dihapus.', ya: 'Ya, ubah', tidak: 'Batal' }, 'jenisKlinikController', { jenis: v }, function () { JK[c] = v; });
    };
    el('lini').onchange = function () {
      var x = this, v = x.value, lama = LP[c] || 'klinik', g = ['gigi', 'puskesmas'];
      ubah(x, function () { x.value = lama; }, { judul: 'Jadikan ' + lini(v)[1] + '?', isi: lini(v)[3] + (g.indexOf(lama) >= 0 && g.indexOf(v) < 0 ? ' RME Gigi disembunyikan, datanya tidak dihapus.' : '') + ' Tidak ada data yang dibuat atau dihapus.', ya: 'Ya, ubah', tidak: 'Batal' }, 'liniProdukController', { lini: v }, function () { LP[c] = v; });
    };
    $('xAdmin').onclick = function () { admin(r); };
    $('xHapus').onclick = function () {
      var b = this;
      MS.tanya({ judul: 'Hapus faskes?', isi: r.clinic_name + ' tidak lagi tampil di daftar faskes.', jenis: 'awas', bahaya: true, ya: 'Hapus', tidak: 'Batal' }).then(function (ya) {
        if (!ya) return; b.disabled = true;
        MK.kirim(API + '?id=' + r.id, { cara: 'DELETE' }).then(function (h) { b.disabled = false; if (!h.ok) return MS.toast(h.pesan || 'Gagal menghapus.', 'err'); D = null; MS.toast('Faskes dihapus.', 'ok'); R.selesai(); });
      });
    };
  }
  function admin(r) {
    var baru = !r.username;
    ML.buka(baru ? 'Buat akun admin' : 'Akun admin', ML.isian('Nama', 'nama', r.fullname || '', { wajib: 1, maks: 100 }) + ML.isian('Username', 'username', r.username || '', { wajib: 1, maks: 50, atr: 'autocapitalize="none" spellcheck="false"' }) + ML.isian('Password', 'password', '', { tipe: 'password', wajib: baru, auto: 'new-password', ket: baru ? '' : 'Kosongkan bila tidak diganti.' }) + ML.peringatan() + ML.tombol('Simpan'), function (F) {
      var v = ML.nilai(F); v.password = F.querySelector('[name=password]').value;
      if (!v.nama) return ML.salah(F, 'nama', 'Nama wajib diisi.'); if (!v.username) return ML.salah(F, 'username', 'Username wajib diisi.'); if (baru && !v.password) return ML.salah(F, 'password', 'Password wajib diisi.');
      ML.proses(F, function () { return MK.kirim(M + 'userAdminController.php', { data: { id_customer: r.id_customer, nama: v.nama, username: v.username, password: v.password } }); }, function (h) { r.fullname = v.nama; r.username = v.username; ML.tutup(); MS.toast(h.pesan || 'Tersimpan.', 'ok'); rincian(String(r.id)); });
    }, true);
  }

  // ==================== faskes baru ====================
  function baru() {
    var I = ML.isian;
    MK.kepala('Faskes baru'); document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + MD.panel('Faskes', ML.pilihan('Lini produk', 'lini_produk', 'klinik', LINI.map(function (x) { return [x[0], x[1]]; }), { ket: '<b id="xKet" style="font-weight:400"></b>' }) + I('<b id="xNama" style="font-weight:inherit"></b>', 'clinic_name', '', { wajib: 1, maks: 150 })
      + '<div class="pd-isian"><span>Layanan <i>wajib</i></span><div class="pk-pil" role="radiogroup" aria-label="Layanan"><label><input type="radio" name="layanan_bpjs" value="1"><span>Rekanan BPJS</span></label><label><input type="radio" name="layanan_bpjs" value="0"><span>Klinik umum</span></label></div></div>')
      + '<div id="xPraktik" hidden>' + MD.panel('Dokter dan jadwal', I('Nama dokter', 'nama_dokter', '', { wajib: 1, maks: 100 }) + I('No. HP dokter', 'hp_dokter', '', { tipe: 'tel', maks: 15 }) + I('Username', 'username', '', { wajib: 1, maks: 50, atr: 'autocapitalize="none" spellcheck="false"' }) + I('Password', 'password', '', { tipe: 'password', wajib: 1, auto: 'new-password' }) + ML.dua(I('Jam mulai', 'jam_mulai', '08:00', { tipe: 'time' }), I('Jam selesai', 'jam_selesai', '16:00', { tipe: 'time' }))) + '</div>'
      + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Simpan faskes') + '</div></form>';
    var F = $('kForm'), s = F.querySelector('[name=lini_produk]');
    function atur() { var x = lini(s.value); $('xKet').textContent = x[2]; $('xNama').textContent = x[4]; $('xPraktik').hidden = x[0] !== 'praktik'; }
    s.onchange = atur; atur(); F.addEventListener('input', R.kotor);
    F.onsubmit = function (e) {
      e.preventDefault(); var v = ML.nilai(F), d = { clinic_name: v.clinic_name, layanan_bpjs: v.layanan_bpjs, lini_produk: v.lini_produk };
      if (!v.clinic_name) return ML.salah(F, 'clinic_name', 'Nama faskes wajib diisi.'); if (v.layanan_bpjs == null) return ML.salah(F, '', 'Pilih rekanan BPJS atau klinik umum.');
      if (v.lini_produk === 'praktik') {
        v.password = F.querySelector('[name=password]').value;
        if (!v.nama_dokter) return ML.salah(F, 'nama_dokter', 'Nama dokter wajib diisi.'); if (!v.username) return ML.salah(F, 'username', 'Username wajib diisi.'); if (!v.password) return ML.salah(F, 'password', 'Password wajib diisi.');
        ['nama_dokter', 'hp_dokter', 'username', 'password', 'jam_mulai', 'jam_selesai'].forEach(function (n) { d[n] = v[n]; });
      }
      ML.proses(F, function () { return MK.kirim(API, { data: d }); }, function (h) {
        D = null; var p = h.data.praktik;
        MS.tanya({ judul: 'Faskes tersimpan', isi: (h.pesan || '') + (p && p.jadwal ? ' Jadwal praktik: ' + p.jadwal + '.' : ''), jenis: 'ok', ya: 'Selesai', tidak: null }).then(function () { R.selesai(); });
      });
    };
  }
  R = MK.mulai({
    menu: 'faskes', tolak: 'Halaman ini hanya untuk pengelola pusat Medisafe.', izin: function (u) { return u.kelola && u.kelola.faskes; },
    gambar: function (q, u) { user = u; if (q.get('baru')) return baru(); perlu(q.get('id') ? function () { rincian(q.get('id')); } : daftar); }
  });
})();
