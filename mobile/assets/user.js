// User mobile (admin): daftar akun, tambah/ubah, hak akses menu, status, hapus. API & aturan sama dengan module/admin/user.php di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
  var API = '../controller/master/userController.php';
  var ROLE = { admin: 'Admin', superadmin: 'Superadmin', administrator: 'Administrator', dokter: 'Dokter', perawat: 'Perawat', bidan: 'Bidan', receptionis: 'Pendaftaran', kasir: 'Kasir', apoteker: 'Apoteker', analislab: 'Analis Lab', hrd: 'HRD', console: 'Console Antrean' };
  var STAF = ['perawat', 'bidan', 'receptionis', 'kasir', 'apoteker', 'analislab', 'hrd', 'console'];
  var EKSTRA = ['no_hp', 'email', 'nik', 'nip', 'jenis_kelamin', 'tgl_lahir', 'jabatan', 'no_str', 'no_sip', 'alamat'];
  var peran = function (r) { return ROLE[r] || r || '-'; };

  function balik(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); } return j.galat ? { status: 'error', message: j.pesan } : j; }
  function api(q) { return MS.minta(API + (q ? '?' + q : '')).then(balik); }
  function kirim(cara, q, d) { return MS.minta(API + (q ? '?' + q : ''), { cara: cara, data: d || {} }).then(balik).then(function (j) { return { ok: j.status === 'success', pesan: j.message, kolom: j.field }; }); }
  function menuUser(s) { try { var a = JSON.parse(s); return Array.isArray(a) ? a : []; } catch (e) { return []; } }
  function masalah(r) {
    var a = [], d = r.dokter;
    if (d && d.status === 'beda') a.push('Kode dokter milik ' + d.nama);
    if (d && d.status === 'kode') a.push('Kode dokter tidak dikenal');
    if (d && d.status === 'putus') a.push('Belum terhubung ke master dokter');
    if (r.username_dobel > 0) a.push('Username dipakai akun lain');
    return a;
  }

  var user = null, R, urut = 0, DATA = [], f = { r: '', s: '', q: '' }, KATALOG = null;
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || ' ';
    var b = $('kAksi'); b.hidden = !aksi;
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang) { $('kIsi').innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); $('kIsi').querySelector('[data-ulang]').onclick = ulang; }

  // ==================== daftar ====================
  var STATUS = [['', 'Semua status'], ['1', 'Aktif'], ['0', 'Nonaktif'], ['cek', 'Perlu perhatian'], ['ttd', 'Belum ada tanda tangan']];
  function daftar() {
    var id = ++urut, el = $('kIsi');
    kepala('User', user.klinik, ['tambah', 'Tambah user', tambah]);
    if (DATA.length) { gambar(); el.classList.add('memuat'); } else el.innerHTML = MD.rangka(2);
    api().then(function (j) {
      if (id !== urut) return;
      el.classList.remove('memuat');
      if (j.status !== 'success') return gagal(j.message, daftar);
      DATA = j.data || []; gambar();
    });
  }
  function gambar() {
    var aktif = DATA.filter(function (r) { return r.status == 1; }), dok = DATA.filter(function (r) { return r.roles === 'dokter'; }), cek = DATA.filter(function (r) { return masalah(r).length; }).length;
    var n = {}; DATA.forEach(function (r) { var k = r.roles === 'superadmin' ? 'admin' : r.roles; n[k] = (n[k] || 0) + 1; });
    if (f.r && !n[f.r]) f.r = '';
    var urutan = Object.keys(ROLE).filter(function (k) { return n[k]; }).concat(Object.keys(n).filter(function (k) { return !ROLE[k]; }));
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="ph-angka" style="margin-top:0">' + [[aktif.length, 'User aktif'], [dok.length, 'Dokter'], [aktif.filter(function (r) { return !r.ttd; }).length, 'Belum ada TTD']].map(function (x) { return '<div><b>' + x[0] + '</b><span>' + x[1] + '</span></div>'; }).join('') + '</div></section>'
      + (cek ? '<button type="button" class="pk-awas" id="uCek" style="width:100%;border:0;text-align:left">' + cek + ' akun perlu diperbaiki. Ketuk untuk melihat.</button>' : '')
      + '<div id="uChip" class="pd-periode" role="group" aria-label="Peran" style="margin-top:14px">' + [['', 'Semua ' + DATA.length]].concat(urutan.map(function (k) { return [k, peran(k) + ' ' + n[k]]; })).map(function (x) { return '<button type="button" data-r="' + esc(x[0]) + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="uCari" placeholder="Cari nama, username, atau no. HP" autocomplete="off" enterkeyhint="search" value="' + esc(f.q) + '"></label>'
      + ML.pilihan('Status', 'uStatus', f.s, STATUS) + '<div id="uDaftar"></div><p class="pk-ket">Untuk petugas yang sudah berhenti, nonaktifkan akunnya. Bila dihapus, namanya di riwayat pasien bisa ikut hilang.</p>';
    if (cek) $('uCek').onclick = function () { f.r = ''; f.s = 'cek'; f.q = ''; gambar(); };
    $('uChip').onclick = function (e) { var b = e.target.closest('[data-r]'); if (b) { f.r = b.getAttribute('data-r'); hasil(); } };
    $('uCari').oninput = function () { f.q = this.value; hasil(); };
    $('kIsi').querySelector('[name=uStatus]').onchange = function () { f.s = this.value; hasil(); };
    hasil();
  }
  function hasil() {
    $('uChip').querySelectorAll('button').forEach(function (b) { var a = b.getAttribute('data-r') === f.r; b.classList.toggle('aktif', a); b.setAttribute('aria-pressed', a); });
    var kata = f.q.trim().toLowerCase().split(/\s+/), r = DATA.filter(function (x) {
      if (f.r && (f.r === 'admin' ? ['admin', 'superadmin'].indexOf(x.roles) < 0 : x.roles !== f.r)) return false;
      if ((f.s === '0' || f.s === '1') && String(x.status) !== f.s) return false;
      if ((f.s === 'cek' && !masalah(x).length) || (f.s === 'ttd' && x.ttd)) return false;
      var t = [x.fullname, x.username, x.no_hp, x.email, x.nik, x.nip, x.jabatan].join(' ').toLowerCase();
      return kata.every(function (w) { return t.indexOf(w) >= 0; });
    });
    $('uDaftar').innerHTML = !r.length ? '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon('cari') + '<p>Tidak ada user yang cocok.</p></div>' : '<p class="pl-jumlah">' + r.length + ' user</p><div class="pl-baris">' + r.map(function (x) {
      var m = masalah(x);
      return '<button type="button" class="pd-baris' + (x.status == 1 ? '' : ' pk-mati') + '" data-id="' + x.id_user + '"><span><b>' + esc(x.fullname || '-') + (x.is_self ? ' (Anda)' : '') + '</b><small>' + esc(x.username || '-') + (x.jabatan ? ', ' + esc(x.jabatan) : '') + (m.length ? '<br><span style="color:#8a6100">' + esc(m.join('. ')) + '</span>' : '') + '</small></span><em style="font-weight:600;color:' + (x.status == 1 ? '#4a5a6b' : '#b83737') + '">' + (x.status == 1 ? esc(peran(x.roles)) : 'Nonaktif') + '</em></button>';
    }).join('') + '</div>';
    $('uDaftar').querySelectorAll('[data-id]').forEach(function (b) { b.onclick = function () { rinci(DATA.filter(function (x) { return String(x.id_user) === b.getAttribute('data-id'); })[0]); }; });
  }
  function tambah() {
    var isi = ML.buka('Tambah user', '<div class="pl-aksi"><button type="button" data-t="baru">' + MS.ikon('pengguna', 'ik', 'duotone') + '<span>Petugas<small>Perawat, bidan, pendaftaran, kasir, apoteker, lab, HRD, console</small></span></button><button type="button" data-t="dokter">' + MS.ikon('stetoskop', 'ik', 'duotone') + '<span>Akses dokter<small>Dipilih dari master dokter aktif</small></span></button></div>');
    isi.querySelectorAll('[data-t]').forEach(function (b) { b.onclick = function () { R.ke('id=' + b.getAttribute('data-t')); }; });
  }
  function rinci(x) {
    var m = masalah(x), kunci = x.terkunci || x.is_self, aktif = x.status == 1;
    var d = [['Username', x.username], ['Peran', peran(x.roles)], ['Status', aktif ? 'Aktif' : 'Nonaktif'], ['Jabatan', x.jabatan], ['No. HP', x.no_hp], ['Email', x.email], ['Kode dokter', x.dokter && x.dokter.kode], ['Tanda tangan', x.ttd ? 'Sudah ada' : 'Belum ada'],
      ['Menu', x.akses_menu ? menuUser(x.akses_menu).length + ' menu dipilih' : ''], ['Login biometrik', x.biometrik ? 'Aktif di ' + x.biometrik + ' HP' : ''], ['Dibuat', x.created_at ? MD.tgl(String(x.created_at).slice(0, 10)) : '']];
    var isi = ML.buka(x.fullname || x.username, (m.length ? '<p class="pk-awas">' + m.map(esc).join('<br>') + '. Ubah data akun ini lalu simpan untuk memperbaikinya.</p>' : '') + '<dl class="pl-rinci">' + d.filter(function (y) { return y[1]; }).map(function (y) { return '<div><dt>' + y[0] + '</dt><dd>' + esc(y[1]) + '</dd></div>'; }).join('') + '</dl>'
      + (x.terkunci ? '<p class="pk-ket">Akun admin hanya bisa diubah oleh pemiliknya.</p>' : '<button type="button" class="m-btn pm-btn" data-ubah>Ubah data atau password</button>')
      + (x.biometrik && !x.terkunci ? '<div class="pk-dua"><button type="button" data-bio>Cabut login biometrik</button></div>' : '')
      + (kunci ? '' : '<div class="pk-dua"><button type="button" data-status>' + (aktif ? 'Nonaktifkan' : 'Aktifkan') + '</button><button type="button" class="merah" data-hapus>Hapus</button></div>'));
    var b = function (s, fn) { var e = isi.querySelector(s); if (e) e.onclick = fn; };
    b('[data-ubah]', function () { R.ke('id=' + x.id_user); });
    b('[data-status]', function () {
      if (!aktif) return ubahStatus(x, 1);
      MS.tanya({ judul: 'Nonaktifkan ' + x.fullname + '?', isi: 'User ini tidak bisa login lagi sampai diaktifkan kembali.', jenis: 'awas', ya: 'Nonaktifkan', bahaya: true }).then(function (ya) { if (ya) ubahStatus(x, 0); });
    });
    b('[data-bio]', function () {
      MS.tanya({ judul: 'Cabut login biometrik?', isi: x.fullname + ' harus masuk dengan password di semua HP, lalu bisa mengaktifkannya lagi. Bila HP hilang, ganti juga passwordnya.', jenis: 'awas', ya: 'Cabut', bahaya: true }).then(function (ya) {
        if (ya) kirim('PUT', 'cabut_biometrik=1', { id_user: x.id_user }).then(selesai);
      });
    });
    b('[data-hapus]', function () {
      MS.tanya({ judul: 'Hapus ' + x.fullname + '?', isi: 'Akun ' + x.username + ' dihapus permanen dan namanya di riwayat pasien bisa ikut hilang. Bila petugas sudah berhenti, sebaiknya dinonaktifkan saja.', jenis: 'awas', ya: 'Hapus permanen', bahaya: true }).then(function (ya) {
        if (ya) kirim('DELETE', 'id=' + encodeURIComponent(x.id_user)).then(selesai);
      });
    });
  }
  function selesai(h) { MS.toast(h.pesan || (h.ok ? 'Tersimpan.' : 'Gagal menyimpan.'), h.ok ? 'ok' : 'err'); if (h.ok) { ML.tutup(); daftar(); } }
  function ubahStatus(x, s) { kirim('PUT', 'toggle_status=1', { id_user: x.id_user, status: s }).then(selesai); }

  // ==================== formulir ====================
  var SYARAT = [['Minimal 8 karakter', function (v) { return v.length >= 8; }], ['Huruf besar dan kecil', function (v) { return /[a-z]/.test(v) && /[A-Z]/.test(v); }], ['Angka', function (v) { return /\d/.test(v); }], ['Karakter khusus (*#$!&)', function (v) { return /[^A-Za-z0-9]/.test(v); }]];
  function sandiAcak() {
    var set = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '*#$!&@'], semua = set.join('');
    var acak = function (n) { var a = new Uint32Array(1); crypto.getRandomValues(a); return a[0] % n; }, p = set.map(function (s) { return s[acak(s.length)]; });
    while (p.length < 10) p.push(semua[acak(semua.length)]);
    for (var i = p.length - 1; i > 0; i--) { var j = acak(i + 1), t = p[i]; p[i] = p[j]; p[j] = t; }
    return p.join('');
  }
  function saranUsername(n) { return String(n || '').toLowerCase().replace(/^(drg|dr)\.?\s*/i, '').replace(/,.*$/, '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '.').replace(/^\.+|\.+$/g, '').slice(0, 30); }

  function formulir(id) {
    var baru = !/^\d+$/.test(id), no = ++urut;
    kepala(baru ? (id === 'dokter' ? 'Akses dokter' : 'Tambah user') : 'Ubah user', user.klinik);
    $('kIsi').innerHTML = MD.rangka(2);
    var satu = baru ? Promise.resolve({ status: 'success', data: null }) : api('id=' + id);
    satu.then(function (j) {
      if (no !== urut) return;
      if (j.status !== 'success') return gagal(j.message, function () { formulir(id); });
      var u = j.data, dokter = u ? u.roles === 'dokter' : id === 'dokter';
      return Promise.all([dokter ? api('dokter=1') : null, KATALOG ? null : api('menu=1')]).then(function (h) {
        if (no !== urut) return;
        if (h[0] && h[0].status !== 'success') return gagal(h[0].message, function () { formulir(id); });
        if (h[1] && h[1].status === 'success') KATALOG = h[1].data;
        gambarForm(u, dokter, h[0] ? h[0].data : []);
      });
    });
  }
  function gambarForm(u, dokter, dok) {
    var v = function (k) { return u && u[k] != null ? u[k] : ''; }, I = ML.isian, idDok = u && u.dokter ? u.dokter.id_doctor : '';
    document.body.classList.add('isi-form');
    if (u && u.is_self) kepala('Ubah akun saya', user.klinik);
    var pesanDok = u && u.dokter && { beda: 'Kode dokter di akun ini milik ' + u.dokter.nama + '. Pastikan dokter di bawah sudah benar lalu simpan.', kode: 'Kode dokter di akun ini tidak ada di master dokter. Pilih dokter yang benar lalu simpan.', putus: 'Akun ini belum terhubung ke master dokter. Pilih dokternya lalu simpan.' }[u.dokter.status];
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>'
      + MD.panel(u ? 'Peran ' + esc(peran(u.roles)) : 'Peran', (u ? '<p class="pk-ket" style="margin-top:4px">Peran tidak bisa diubah. Buat akun baru bila petugas pindah bagian.</p>' : dokter ? '' : '<div class="pk-pil">' + STAF.map(function (r, i) { return '<label><input type="radio" name="roles" value="' + r + '"' + (i ? '' : ' checked') + '><span>' + peran(r) + '</span></label>'; }).join('') + '</div>')
        + (dokter ? (pesanDok ? '<p class="pk-awas">' + esc(pesanDok) + '</p>' : '') + ML.pilihan('Dokter', 'id_doctor', idDok, [['', 'Pilih dokter']].concat(dok.map(function (d) { var pakai = d.punya_akun && !u; return [d.id_doctor, d.doctor_name + (d.doctor_code ? ' (' + d.doctor_code + ')' : ' (tanpa kode)') + (pakai ? ', sudah punya akun' : ''), pakai]; })), { ket: dok.length ? 'Diambil dari master dokter aktif.' : 'Belum ada dokter aktif di Master Dokter.' })
          : '<div data-b="orang">' + I('Nama lengkap', 'fullname', v('fullname'), { maks: 100, wajib: 1 }) + '</div>') + '<p class="pk-ket" id="uConsole" hidden>Akun untuk perangkat ambil antrean. Cukup username dan password.</p>')
      + MD.panel('Akun login', I('Username', 'username', v('username'), { maks: 50, wajib: 1, atr: 'autocapitalize="none" spellcheck="false"', ket: '3 sampai 50 karakter tanpa spasi. Harus berbeda dari semua akun Medisafe lain.' })
        + I(u ? 'Password baru' : 'Password', 'password', '', { tipe: 'password', auto: 'new-password', wajib: !u, ket: u ? 'Kosongkan bila tidak diganti.' : '' }) + '<div class="pk-dua"><button type="button" id="uLihat">Tampilkan</button><button type="button" id="uAcak">Buat acak</button></div><ul class="pa-syarat" id="uSyarat">' + SYARAT.map(function (s) { return '<li>' + s[0] + '</li>'; }).join('') + '</ul>')
      + '<div data-b="orang">' + MD.panel('Data tambahan', '<p class="pk-ket" style="margin-top:4px">Boleh dikosongkan.</p>' + ML.dua(I('No. HP / WhatsApp', 'no_hp', v('no_hp'), { maks: 20, tipe: 'tel' }), I('Jabatan', 'jabatan', v('jabatan'), { maks: 100 })) + I('Email', 'email', v('email'), { maks: 100, tipe: 'email' }) + I('NIK', 'nik', v('nik'), { maks: 16, mode: 'numeric', isi: '16 digit' })
        + ML.dua(I('NIP atau no. pegawai', 'nip', v('nip'), { maks: 30 }), ML.pilihan('Jenis kelamin', 'jenis_kelamin', v('jenis_kelamin'), [['', '-'], ['L', 'Laki-laki'], ['P', 'Perempuan']])) + I('Tanggal lahir', 'tgl_lahir', v('tgl_lahir'), { tipe: 'date' }) + ML.dua(I('No. STR', 'no_str', v('no_str'), { maks: 50 }), I('No. SIP / SIK', 'no_sip', v('no_sip'), { maks: 50 })) + ML.area('Alamat', 'alamat', v('alamat'), { maks: 255 })) + '</div>'
      + '<div id="uAkses"></div>' + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Simpan') + '</div></form>';

    var F = $('kForm'), pw = F.querySelector('[name=password]'), un = F.querySelector('[name=username]');
    F.addEventListener('input', R.kotor); F.addEventListener('change', R.kotor);
    function role() { return u ? u.roles : dokter ? 'dokter' : F.querySelector('[name=roles]:checked').value; }
    function cekPw() { F.querySelectorAll('#uSyarat li').forEach(function (li, i) { li.classList.toggle('ok', SYARAT[i][1](pw.value)); }); return SYARAT.every(function (s) { return s[1](pw.value); }); }
    function lihat(ya) { pw.type = ya ? 'text' : 'password'; $('uLihat').textContent = ya ? 'Sembunyikan' : 'Tampilkan'; }
    pw.addEventListener('input', cekPw);
    $('uLihat').onclick = function () { lihat(pw.type === 'password'); };
    $('uAcak').onclick = function () { pw.value = sandiAcak(); lihat(true); cekPw(); R.kotor(); };
    if (dokter && !u) F.querySelector('[name=id_doctor]').addEventListener('change', function () { var o = this.value; var d = dok.filter(function (x) { return String(x.id_doctor) === o; })[0]; if (d && !un.value) un.value = saranUsername(d.doctor_name); });

    // hak akses menu: null = ikut bawaan peran. Tidak tampil (admin/console/katalog gagal) = tidak dikirim, pilihan lama tetap.
    var K = null;
    function akses(pilih) {
      K = KATALOG && KATALOG[role()] || null;
      if (!K) { $('uAkses').innerHTML = ''; return; }
      var label = {}; K.grup.forEach(function (g) { g.menu.forEach(function (m) { label[m.hal] = m.label; }); });
      $('uAkses').innerHTML = MD.panel('Hak akses menu', ML.saklar('Pilih menu sendiri', 'am_pilih', !!pilih, 'Bila mati, mengikuti menu bawaan ' + peran(role()) + ': ' + esc(K.bawaan.filter(function (h) { return label[h]; }).map(function (h) { return label[h]; }).join(', ')) + '.')
        + '<div id="amIsi"><div class="ph-judul" style="margin-top:10px"><span class="pd-ket" id="amJumlah"></span><button type="button" class="pk-teks" id="amReset">Sesuai bawaan</button></div>' + K.grup.map(function (g) {
          return '<div class="pk-grup"><h4>' + esc(g.grup) + '</h4><div class="pk-centang" style="margin-top:2px">' + g.menu.map(function (m) { return '<label><input type="checkbox" data-am value="' + esc(m.hal) + '"' + (K.wajib.indexOf(m.hal) >= 0 ? ' disabled' : '') + '><span>' + esc(m.label) + '</span></label>'; }).join('') + '</div></div>';
        }).join('') + '</div>');
      var sw = F.querySelector('[name=am_pilih]'), hitung = function () { $('amJumlah').textContent = dipilih().length + ' menu dipilih'; }, isi = function (a) { F.querySelectorAll('[data-am]').forEach(function (x) { x.checked = x.disabled || a.indexOf(x.value) >= 0; }); hitung(); };
      sw.onchange = function () { $('amIsi').hidden = !sw.checked; }; $('amIsi').hidden = !sw.checked;
      $('amIsi').addEventListener('change', hitung); $('amReset').onclick = function () { isi(K.bawaan); R.kotor(); };
      isi(pilih || K.bawaan);
    }
    function dipilih() { return [].map.call(F.querySelectorAll('[data-am]:checked'), function (x) { return x.value; }); }
    function aturPeran() { var c = role() === 'console'; F.querySelectorAll('[data-b=orang]').forEach(function (x) { x.hidden = c; }); $('uConsole').hidden = !c; }
    F.querySelectorAll('[name=roles]').forEach(function (r) { r.addEventListener('change', function () { aturPeran(); akses(null); }); });
    aturPeran(); akses(u && u.akses_menu ? menuUser(u.akses_menu) : null); cekPw();

    F.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = ML.nilai(F), c = role() === 'console', S = function (n, p) { return ML.salah(F, n, p); };
      if (dokter && !u && !d.id_doctor) return S('id_doctor', 'Pilih dokter dulu.');
      if (!dokter && !c && !d.fullname) return S('fullname', 'Nama lengkap wajib diisi.');
      if ((!u || d.username.toLowerCase() !== String(u.username || '').toLowerCase()) && !/^[A-Za-z0-9._@-]{3,50}$/.test(d.username)) return S('username', 'Username 3 sampai 50 karakter: huruf, angka, titik, garis bawah, @, atau tanda minus, tanpa spasi.');
      if ((!u || pw.value) && !cekPw()) return S('password', 'Password belum memenuhi semua syarat.');
      if (!c) {
        if (d.no_hp && !/^(\+?62|0)[0-9\s().-]{8,18}$/.test(d.no_hp)) return S('no_hp', 'No. HP tidak valid. Contoh: 081234567890.');
        if (d.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) return S('email', 'Format email tidak valid.');
        if (d.nik && !/^\d{16}$/.test(d.nik)) return S('nik', 'NIK harus 16 digit angka.');
      }
      if (K && d.am_pilih && !dipilih().length) return S('', 'Pilih minimal satu menu, atau matikan "Pilih menu sendiri".');
      var k = { username: d.username };
      if (K) k.akses_menu = d.am_pilih ? JSON.stringify(dipilih()) : '';
      if (u) k.id_user = u.id_user; else k.roles = role();
      if (!c) EKSTRA.forEach(function (n) { k[n] = d[n]; });
      if (pw.value) k.password = pw.value;
      if (dokter) { if (d.id_doctor) k.id_doctor = d.id_doctor; } else if (!c) k.fullname = d.fullname;
      ML.proses(F, function () { return kirim(u ? 'PUT' : 'POST', u ? 'id=' + u.id_user : '', k); }, function (h) { MS.toast(h.pesan, 'ok'); R.selesai(); });
    });
  }

  // ==================== mulai ====================
  R = ML.rute({
    gambar: function (q) {
      var id = q.get('id') || '', form = /^(baru|dokter|\d+)$/.test(id);
      document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat');
      $('kLogo').hidden = form; $('kKembali').hidden = !form;
      if (form) formulir(id); else daftar();
    },
    induk: function () { return ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali'); $('kKembali').onclick = R.kembali;
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('user').then(function (u) {
    if (!u) { gagal('Tidak ada koneksi internet.', function () { location.reload(); }); return; }
    user = u;
    if (!u.kelola || !u.kelola.user) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke manajemen user.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    R.mulai();
  });
})();
