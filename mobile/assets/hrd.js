// HRD mobile: ringkasan, pegawai, jadwal, absensi, rekap, cuti, gaji, pengaturan. API & aturan sama dengan module/admin/hrd_*.php di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc, tgl = MD.tgl, rp = MD.rp, ang = MD.ang;
  var API = '../controller/hrd/hrdController.php';
  var JENIS = { cuti_tahunan: 'Cuti tahunan', cuti_khusus: 'Cuti khusus', izin: 'Izin', sakit: 'Sakit' };
  var ABSEN = { hadir: 'Hadir', izin: 'Izin', sakit: 'Sakit', cuti: 'Cuti', alpa: 'Alpa', libur: 'Libur' };
  var KERJA = { tetap: 'Tetap', kontrak: 'Kontrak', honorer: 'Honorer', magang: 'Magang/PKL', mitra: 'Mitra' };
  var CUTI = { diajukan: ['Menunggu', 'kuning'], disetujui: ['Disetujui', 'hijau'], ditolak: ['Ditolak', 'merah'], dibatalkan: ['Dibatalkan', ''] };
  var HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'], BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  // ---------- pembantu ----------
  function masukLagi(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); } return j; }
  function rapikan(j) { masukLagi(j); return j.galat ? { success: false, message: j.pesan } : j; }
  function api(d) { return MS.minta(API + '?' + new URLSearchParams(d)).then(rapikan); }
  function kirim(d) { return MS.minta(API, { data: d }).then(rapikan).then(function (h) { return { ok: !!h.success, pesan: h.message, data: h }; }); }
  function pasangan(o) { return Object.keys(o).map(function (k) { return [k, o[k]]; }); }
  function gab() { return [].slice.call(arguments).filter(function (x) { return x != null && x !== ''; }).join(', '); }
  function jam(s) { return s ? String(s).slice(11, 16) || String(s).slice(0, 5) : ''; }
  function jamShift(s) { return s.jam_masuk.slice(0, 5) + '–' + s.jam_pulang.slice(0, 5); }
  function namaBulan(b) { return BULAN[+b.slice(5) - 1] + ' ' + b.slice(0, 4); }
  function bulanGeser(b, n) { var d = new Date(b + '-01T00:00:00Z'); d.setUTCMonth(d.getUTCMonth() + n); return d.toISOString().slice(0, 7); }
  function hariKe(t) { return new Date(t + 'T00:00:00Z').getUTCDay(); }
  function durasi(m) { m = +m || 0; return Math.floor(m / 60) + ' jam ' + (m % 60) + ' menit'; }
  function meter(m) { return m >= 1000 ? ang(m / 1000) + ' km' : m + ' m'; }
  function warna(w) { return /^#[0-9a-f]{6}$/i.test(w) ? w : '#5d87ff'; }
  function jmlHari(b) { return new Date(Date.UTC(+b.slice(0, 4), +b.slice(5), 0)).getUTCDate(); }
  function cocok(q, teks) { teks = teks.toLowerCase(); return q.trim().toLowerCase().split(/\s+/).every(function (w) { return teks.indexOf(w) >= 0; }); }
  function kosong(ikon, t) { return '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(ikon) + '<p>' + t + '</p></div>'; }
  function baris(atr, judul, ket, kanan, kelas) { return '<button type="button" class="pd-baris ' + (kelas || '') + '" ' + atr + '><span><b>' + esc(judul) + '</b>' + (ket ? '<small>' + ket + '</small>' : '') + '</span>' + (kanan || '') + '</button>'; }
  function em(t, k) { return '<em class="' + (k || '') + '">' + t + '</em>'; }
  function chip(atr, isi, aktif) { return '<div class="pd-periode" role="group">' + isi.map(function (x) { return '<button type="button" ' + atr + '="' + x[0] + '" class="' + (x[0] === aktif ? 'aktif' : '') + '" aria-pressed="' + (x[0] === aktif) + '">' + x[1] + '</button>'; }).join('') + '</div>'; }
  function cariHtml(isi, v) { return '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="kCari" placeholder="' + isi + '" autocomplete="off" enterkeyhint="search" value="' + esc(v) + '"></label>'; }
  function pasangCari(ubah) { $('kCari').addEventListener('input', function () { ubah(this.value); }); }
  function geser(tipe, nilai, label, saat) {   // ‹ tanggal/bulan ›
    return { html: '<div class="pk-geser"><button type="button" data-g="-1" aria-label="Sebelumnya">' + MS.ikon('kembali') + '</button><label><span>' + label + '</span><input type="' + tipe + '" value="' + nilai + '" aria-label="Pilih ' + (tipe === 'date' ? 'tanggal' : 'bulan') + '"></label><button type="button" data-g="1" aria-label="Berikutnya">' + MS.ikon('panah') + '</button></div>',
      pasang: function () {
        var w = document.querySelector('.pk-geser'), i = w.querySelector('input');
        i.onclick = function () { try { i.showPicker(); } catch (e) {} };
        i.onchange = function () { if (i.value) saat(i.value); };
        w.querySelectorAll('[data-g]').forEach(function (b) { b.onclick = function () { var n = +b.getAttribute('data-g'); saat(tipe === 'date' ? MD.geser(nilai, n) : bulanGeser(nilai, n)); }; });
      } };
  }
  function tekan(sel, fn) { $('kIsi').querySelectorAll(sel).forEach(function (b) { b.onclick = function () { fn(b.getAttribute(sel.replace(/^.*\[([a-z-]+)\]$/, '$1')), b); }; }); }
  function tanyaHapus(judul, isi, ya) { return MS.tanya({ judul: judul, isi: isi, jenis: 'awas', ya: ya || 'Hapus', bahaya: true }); }
  function lakukan(d, lalu) { kirim(d).then(function (h) { MS.toast(h.pesan || (h.ok ? 'Tersimpan.' : 'Gagal.'), h.ok ? 'ok' : 'err'); if (h.ok) lalu(h.data); }); }

  // ---------- kerangka tampilan ----------
  var user = null, urut = 0, R;
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul;
    $('kJudul').textContent = judul; $('kSub').textContent = sub || ' ';
    var b = $('kAksi'); b.hidden = !aksi;
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  // ambil data lalu gambar; jawaban lama diabaikan bila tampilan sudah berganti
  function muat(d, gambar) {
    var id = ++urut, el = $('kIsi');
    if (el.innerHTML && el.getAttribute('data-m') === d.aksi) el.classList.add('memuat'); else el.innerHTML = MD.rangka(2);
    el.setAttribute('data-m', d.aksi);
    return api(d).then(function (j) {
      if (id !== urut) return;
      el.classList.remove('memuat');
      if (!j.success) { el.innerHTML = MD.galat(j.message || 'Data gagal dimuat.', 'x'); el.querySelector('[data-ulang]').onclick = function () { el.innerHTML = ''; muat(d, gambar); }; return; }
      gambar(j);
    });
  }
  function form(isi, tombol, saat) {
    document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + isi + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol(tombol) + '</div></form>';
    var f = $('kForm');
    f.addEventListener('input', R.kotor); f.addEventListener('change', R.kotor);
    f.addEventListener('submit', function (e) { e.preventDefault(); saat(f); });
    return f;
  }

  // ==================== ringkasan ====================
  var MENU = [
    ['pegawai', 'pegawai', 'Data pegawai', 'Identitas, akun login, STR/SIP, dan gaji tetap'],
    ['jadwal', 'kalender', 'Jadwal shift', 'Atur shift per hari, per pegawai, atau massal'],
    ['absensi', 'jam', 'Absensi', 'Kehadiran harian, bukti foto dan lokasi, koreksi'],
    ['rekap', 'grafik', 'Rekap bulanan', 'Hadir, terlambat, izin, dan alpa tiap pegawai'],
    ['cuti', 'cuti', 'Cuti & izin', 'Persetujuan dan input pengajuan'],
    ['pengajuan', 'jam', 'Koreksi & lembur', 'Persetujuan koreksi absensi dan lembur'],
    ['gaji', 'tagihan', 'Penggajian', 'Draft, rincian, finalkan, dan slip gaji'],
    ['laporan', 'laporan', 'Laporan', 'PDF dan Excel: absensi, cuti, lembur, jadwal, gaji'],
    ['atur', 'lokasi', 'Pengaturan', 'Lokasi absen, jaringan, kuota cuti, tarif lembur']];
  function pusat() {
    kepala('HRD', user.klinik);
    muat({ aksi: 'ringkasan' }, function (j) {
      var h = MD.hariIni(), dok = j.dokumen_habis || [], lupa = j.lupa_pulang || [], tunggu = { cuti: j.cuti_menunggu, pengajuan: j.pengajuan_menunggu };
      $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="ph-judul"><h2>Hari ini</h2></div><div class="ph-angka">'
        + [[j.hadir_hari_ini, 'Hadir'], [j.jadwal_hari_ini, 'Terjadwal'], [j.pegawai_aktif, 'Pegawai aktif']].map(function (x) { return '<div><b>' + ang(x[0]) + '</b><span>' + x[1] + '</span></div>'; }).join('') + '</div>' + (+j.belum_absen || +j.telat_hari_ini ? '<p class="pd-ket" style="margin-top:12px">' + [+j.belum_absen && j.belum_absen + ' pegawai belum absen', +j.telat_hari_ini && j.telat_hari_ini + ' terlambat'].filter(Boolean).join(', ') + '.</p>' : '') + '</section>'
        + '<div class="pl-daftar" style="margin-top:14px">' + MENU.map(function (m) {
          return '<button type="button" data-m="' + m[0] + '">' + MS.ikon(m[1], 'ik', 'duotone') + '<span><b>' + esc(m[2]) + '</b><small>' + m[3] + '</small></span>' + (+tunggu[m[0]] ? '<em class="pk-lencana" aria-label="' + tunggu[m[0]] + ' menunggu">' + tunggu[m[0]] + '</em>' : '') + MS.ikon('panah') + '</button>';
        }).join('') + '</div>'
        + (lupa.length ? MD.panel('Belum absen pulang', '<p class="pd-ket">7 hari terakhir. Jam kerjanya belum terhitung.</p>' + lupa.map(function (x) { return baris('data-l="' + x.tanggal + '"', x.nama, tgl(x.tanggal) + ', masuk ' + jam(x.jam_masuk), em('Koreksi', 'kuning')); }).join('')) : '')
        + MD.panel('STR dan SIP', dok.length ? '<p class="pd-ket">Lewat masa berlaku atau habis dalam 60 hari.</p>' + dok.map(function (p) {
          var a = [['STR', p.str_berlaku], ['SIP', p.sip_berlaku]].filter(function (x) { return x[1] && x[1] <= MD.geser(h, 60); }), lewat = a.some(function (x) { return x[1] < h; });
          return baris('data-p="' + p.id + '"', p.nama, a.map(function (x) { return x[0] + ' ' + (x[1] < h ? 'habis ' : 'sampai ') + tgl(x[1]); }).join(', '), em(lewat ? 'Lewat' : 'Segera habis', lewat ? 'merah' : 'kuning'));
        }).join('') : MD.kosong('Tidak ada yang habis dalam 60 hari.'));
      tekan('.pl-daftar [data-m]', function (m) { R.ke('m=' + m); });
      tekan('[data-p]', function (id) { R.ke('m=pegawai&id=' + id); });
      tekan('[data-l]', function (t) { abs.t = t; abs.s = ''; abs.q = ''; R.ke('m=absensi'); });
    });
  }

  // ==================== pegawai ====================
  var peg = { q: '', a: '1', data: [] };
  function pegawai() {
    kepala('Data pegawai', user.klinik, ['tambah', 'Tambah pegawai', function () { R.ke('m=pegawai&id=baru'); }]);
    muat({ aksi: 'pegawai_list' }, function (j) {
      peg.data = j.data || [];
      $('kIsi').innerHTML = '<div id="kChip"></div>' + cariHtml('Cari nama, NIP, jabatan, unit', peg.q) + '<div id="kDaftar"></div>';
      pasangCari(function (v) { peg.q = v; daftar(); }); daftar();
    });
    function daftar() {
      var n = function (a) { return peg.data.filter(function (d) { return String(d.aktif) === a; }).length; }, h = MD.hariIni();
      $('kChip').innerHTML = chip('data-a', [['1', 'Aktif ' + n('1')], ['0', 'Nonaktif ' + n('0')], ['', 'Semua ' + peg.data.length]], peg.a);
      tekan('[data-a]', function (a) { peg.a = a; daftar(); });
      var r = peg.data.filter(function (d) { return (peg.a === '' || String(d.aktif) === peg.a) && cocok(peg.q, [d.nama, d.nip, d.jabatan, d.unit].join(' ')); });
      $('kDaftar').innerHTML = !r.length ? kosong('pegawai', peg.data.length ? 'Tidak ada pegawai yang cocok.' : 'Belum ada pegawai. Ketuk tombol tambah di kanan atas.')
        : '<p class="pl-jumlah">' + r.length + ' pegawai</p><div class="pl-baris">' + r.map(function (d) {
          var habis = [d.str_berlaku && d.str_berlaku < h && 'STR', d.sip_berlaku && d.sip_berlaku < h && 'SIP'].filter(Boolean).join(' dan ');
          return baris('data-p="' + d.id + '"', d.nama, esc(gab(d.jabatan, d.unit, KERJA[d.status_kerja] || d.status_kerja)) + '<br>' + (d.username ? 'Akun ' + esc(d.username) : 'Belum punya akun login') + (+d.aktif ? '' : ', nonaktif'), habis ? em(habis + ' habis', 'merah') : MS.ikon('panah'), +d.aktif ? '' : 'pk-mati');
        }).join('') + '</div>';
      tekan('#kDaftar [data-p]', function (id) { R.ke('m=pegawai&id=' + id); });
    }
  }
  function kompHtml(k) {
    k = k || {};
    return '<div class="pk-komp"><div><input data-kn maxlength="80" aria-label="Nama komponen" placeholder="Contoh: Tunjangan transport" value="' + esc(k.nama || '') + '"><button type="button" data-kx aria-label="Hapus baris">' + MS.ikon('tutup') + '</button></div><div><select data-kj aria-label="Jenis"><option value="tunjangan">Tunjangan</option><option value="potongan"' + (k.jenis === 'potongan' ? ' selected' : '') + '>Potongan</option></select><input data-kv data-uang inputmode="numeric" aria-label="Nominal" placeholder="Rp" value="' + ML.uang(k.nominal) + '"></div></div>';
  }
  function kompPasang(w, ubah) {
    w.addEventListener('click', function (e) {
      var b = e.target.closest('[data-kx],[data-ktambah]'); if (!b) return;
      if (b.hasAttribute('data-kx')) b.closest('.pk-komp').remove();
      else { b.insertAdjacentHTML('beforebegin', kompHtml()); b.previousElementSibling.querySelector('[data-kn]').focus(); }
      w.dispatchEvent(new Event('input', { bubbles: true })); if (ubah) ubah();
    });
  }
  function kompNilai(w) { return [].map.call(w.querySelectorAll('.pk-komp'), function (x) { return { jenis: x.querySelector('[data-kj]').value, nama: x.querySelector('[data-kn]').value.trim(), nominal: ML.angka(x.querySelector('[data-kv]').value) }; }); }
  function kompSalah(a) { return a.some(function (k) { return !k.nama && k.nominal; }) ? 'Isi nama untuk setiap tunjangan atau potongan.' : ''; }

  function pegawaiForm(id) {
    var baru = id === 'baru', no = ++urut;
    kepala(baru ? 'Tambah pegawai' : 'Ubah pegawai', user.klinik);
    $('kIsi').innerHTML = MD.rangka(2); $('kIsi').removeAttribute('data-m');
    Promise.all([baru ? api({ aksi: 'setting_get' }) : api({ aksi: 'pegawai_get', id: id }), api({ aksi: 'akun_list', id_pegawai: baru ? 0 : id }), api({ aksi: 'pegawai_list' })]).then(function (h) {
      if (no !== urut) return;
      var g = h.filter(function (x) { return !x.success; })[0];
      if (g) { $('kIsi').innerHTML = MD.galat(g.message, 'x'); $('kIsi').querySelector('[data-ulang]').onclick = function () { pegawaiForm(id); }; return; }
      var p = baru ? { kuota_cuti: h[0].data.kuota_cuti, aktif: 1, status_kerja: 'tetap', komponen: [] } : h[0].data, v = function (k) { return p[k] == null ? '' : p[k]; };
      var unik = function (k) { var a = {}; h[2].data.forEach(function (d) { if (d[k]) a[d[k]] = 1; }); return Object.keys(a).sort().map(function (x) { return '<option value="' + esc(x) + '">'; }).join(''); };
      var I = ML.isian;
      var f = form(MD.panel('Identitas', I('Nama lengkap', 'nama', v('nama'), { maks: 120, wajib: 1 }) + ML.dua(ML.pilihan('Jenis kelamin', 'jk', v('jk'), [['', '-'], ['L', 'Laki-laki'], ['P', 'Perempuan']]), I('No. HP', 'telp', v('telp'), { maks: 30, tipe: 'tel' }))
          + I('NIK', 'nik', v('nik'), { maks: 16, mode: 'numeric', isi: '16 digit' }) + ML.dua(I('Tempat lahir', 'tempat_lahir', v('tempat_lahir'), { maks: 80 }), I('Tanggal lahir', 'tgl_lahir', v('tgl_lahir'), { tipe: 'date' }))
          + I('Email', 'email', v('email'), { maks: 120, tipe: 'email' }) + ML.area('Alamat', 'alamat', v('alamat'), { maks: 255 }))
        + MD.panel('Kepegawaian', I('NIP atau no. pegawai', 'nip', v('nip'), { maks: 40 }) + ML.dua(I('Jabatan', 'jabatan', v('jabatan'), { maks: 80, daftar: 'dlJabatan' }), I('Unit', 'unit', v('unit'), { maks: 80, daftar: 'dlUnit' }))
          + ML.dua(ML.pilihan('Status kerja', 'status_kerja', v('status_kerja'), pasangan(KERJA)), I('Kuota cuti (hari)', 'kuota_cuti', v('kuota_cuti'), { tipe: 'number', atr: 'min="0" max="60"' }))
          + ML.dua(I('Tanggal masuk', 'tgl_masuk', v('tgl_masuk'), { tipe: 'date' }), I('Tanggal keluar', 'tgl_keluar', v('tgl_keluar'), { tipe: 'date' }))
          + ML.pilihan('Akun login', 'id_user', v('id_user'), [['', 'Tidak ditautkan']].concat(h[1].data.map(function (u) { return [u.id_user, (u.fullname || u.username) + ' (' + u.username + ', ' + u.roles + ')']; })), { ket: 'Tautkan agar pegawai bisa absen dan mengajukan cuti sendiri.' })
          + ML.saklar('Pegawai aktif', 'aktif', +p.aktif === 1))
        + MD.panel('STR dan SIP', ML.dua(I('No. STR', 'no_str', v('no_str'), { maks: 60 }), I('Berlaku sampai', 'str_berlaku', v('str_berlaku'), { tipe: 'date' })) + ML.dua(I('No. SIP', 'no_sip', v('no_sip'), { maks: 60 }), I('Berlaku sampai', 'sip_berlaku', v('sip_berlaku'), { tipe: 'date' })) + '<p class="pk-ket">STR seumur hidup: kosongkan tanggal berlakunya.</p>')
        + MD.panel('Gaji', I('Gaji pokok per bulan (Rp)', 'gaji_pokok', v('gaji_pokok'), { uang: 1 }) + ML.dua(I('Bank', 'bank', v('bank'), { maks: 60 }), I('No. rekening', 'no_rekening', v('no_rekening'), { maks: 40, mode: 'numeric' }))
          + '<h3 class="pk-sub">Tunjangan dan potongan tetap</h3><p class="pk-ket" style="margin-top:4px">Masuk otomatis ke draft gaji tiap bulan.</p><div id="kKomp">' + (p.komponen || []).map(kompHtml).join('') + '<button type="button" class="pk-tombol" data-ktambah>Tambah baris</button></div>')
        + '<datalist id="dlJabatan">' + unik('jabatan') + '</datalist><datalist id="dlUnit">' + unik('unit') + '</datalist>' + (baru ? '' : '<button type="button" class="pk-hapus" id="kHapus">Hapus pegawai</button>'),
      'Simpan', function (f) {
        var d = ML.nilai(f), k = kompNilai(f), ks = kompSalah(k);
        if (!d.nama) return ML.salah(f, 'nama', 'Nama pegawai wajib diisi.');
        if (d.nik && !/^\d{16}$/.test(d.nik)) return ML.salah(f, 'nik', 'NIK harus 16 digit angka.');
        if (d.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) return ML.salah(f, 'email', 'Format email tidak valid.');
        if (ks) return ML.salah(f, '', ks);
        d.aksi = 'pegawai_simpan'; d.id = baru ? '' : id; d.aktif = d.aktif ? '1' : '0'; d.komponen = JSON.stringify(k.filter(function (x) { return x.nama; }));
        ML.proses(f, function () { return kirim(d); }, function (r) { MS.toast(r.pesan, 'ok'); R.selesai(); });
      });
      kompPasang($('kKomp'));
      if (!baru) $('kHapus').onclick = function () {
        tanyaHapus('Hapus ' + p.nama + '?', 'Hanya bisa bila belum ada riwayat absensi, cuti, atau gaji. Selain itu, matikan "Pegawai aktif" saja.').then(function (ya) { if (ya) lakukan({ aksi: 'pegawai_hapus', id: id }, R.selesai); });
      };
    });
  }

  // ==================== absensi harian ====================
  var abs = { t: '', q: '', s: '', data: [] };
  function statusAbsen(r) {
    if (r.status) return [ABSEN[r.status] || r.status, { hadir: 'hijau', alpa: 'merah', sakit: 'kuning', izin: 'kuning' }[r.status] || ''];
    if (r.cuti) return [JENIS[r.cuti], 'kuning'];
    return r.shift ? ['Belum absen', 'merah'] : +r.libur ? ['Libur', ''] : ['Tanpa jadwal', ''];
  }
  function catatanBukti(b) {   // sama dengan catatanBukti() di module/admin/hrd_absensi.php
    var c = [];
    if (b.dalam_area !== null && !+b.dalam_area) c.push('Di luar area klinik (' + meter(+b.jarak) + ')');
    if (b.lat === null) c.push('Tanpa lokasi');
    if (!+b.ada_foto) c.push('Tanpa foto'); else if (b.wajah !== null && !+b.wajah) c.push('Wajah tidak terdeteksi');
    if (b.perangkat_bersama) c.push('HP sama dengan ' + b.perangkat_bersama);
    if (+b.perangkat_baru) c.push('Perangkat baru');
    return c;
  }
  function bukti(r) { return ['masuk', 'pulang'].map(function (t) { return r.bukti && r.bukti[t]; }).filter(Boolean); }
  var KELOMPOK = [['', 'Semua', function () { return true; }], ['hadir', 'Hadir', function (r) { return r.status === 'hadir'; }], ['telat', 'Terlambat', function (r) { return +r.telat_menit > 0; }],
    ['belum', 'Belum absen', function (r) { return r.shift && !r.status && !r.cuti; }], ['cuti', 'Cuti atau izin', function (r) { return r.cuti || ['izin', 'sakit', 'cuti'].indexOf(r.status) >= 0; }],
    ['cek', 'Perlu dicek', function (r) { return bukti(r).some(function (b) { return catatanBukti(b).length; }); }]];
  function absensi() {
    abs.t = abs.t || MD.hariIni();
    kepala('Absensi', user.klinik);
    muat({ aksi: 'absensi_harian', tanggal: abs.t }, function (j) {
      abs.data = j.data || [];
      var g = geser('date', abs.t, HARI[hariKe(abs.t)] + ', ' + tgl(abs.t) + (abs.t === MD.hariIni() ? ' (hari ini)' : ''), function (t) { abs.t = t; absensi(); });
      $('kIsi').innerHTML = g.html + '<div id="kChip" style="margin-top:12px"></div>' + cariHtml('Cari pegawai atau unit', abs.q) + '<div id="kDaftar"></div>';
      g.pasang(); pasangCari(function (v) { abs.q = v; daftar(); }); daftar();
    });
    function daftar() {
      $('kChip').innerHTML = chip('data-s', KELOMPOK.map(function (k) { return [k[0], k[1] + ' ' + abs.data.filter(k[2]).length]; }), abs.s);
      tekan('[data-s]', function (s) { abs.s = s; var x = $('kChip').firstChild.scrollLeft; daftar(); $('kChip').firstChild.scrollLeft = x; });
      var saring = KELOMPOK.filter(function (k) { return k[0] === abs.s; })[0][2], r = abs.data.filter(function (x) { return saring(x) && cocok(abs.q, gab(x.nama, x.jabatan, x.unit)); });
      $('kDaftar').innerHTML = !r.length ? kosong('jam', abs.data.length ? 'Tidak ada pegawai pada pilihan ini.' : 'Belum ada pegawai aktif.') : '<p class="pl-jumlah">' + r.length + ' pegawai</p><div class="pl-baris">' + r.map(function (x) {
        var s = statusAbsen(x), c = bukti(x).reduce(function (a, b) { return a.concat(catatanBukti(b)); }, []);
        var w = x.jam_masuk ? 'Masuk ' + jam(x.jam_masuk) + (x.jam_pulang ? ', pulang ' + jam(x.jam_pulang) : '') : '';
        return baris('data-i="' + abs.data.indexOf(x) + '"', x.nama, [x.shift ? esc(x.shift) + ' ' + x.shift_masuk.slice(0, 5) + '–' + x.shift_pulang.slice(0, 5) : esc(gab(x.jabatan, x.unit)), w, c.length ? '<span style="color:#8a6100">' + esc(c[0]) + (c.length > 1 ? ' dan ' + (c.length - 1) + ' lainnya' : '') + '</span>' : ''].filter(Boolean).join('<br>'),
          em(s[0] + (+x.telat_menit ? '<br><small style="font-weight:500">telat ' + x.telat_menit + ' mnt</small>' : ''), +x.telat_menit ? 'kuning' : s[1]));
      }).join('') + '</div>';
      tekan('[data-i]', function (i) { bukaAbsen(abs.data[+i]); });
    }
  }
  function bukaAbsen(r) {
    var foto = !r.bukti ? '' : '<div class="pk-bukti">' + ['masuk', 'pulang'].map(function (t) {
      var b = r.bukti[t]; if (!b) return '<figure><div class="tanpa">Belum ada bukti</div><figcaption><b>Absen ' + t + '</b></figcaption></figure>';
      return '<figure>' + (+b.ada_foto ? '<img src="' + API + '?aksi=absensi_foto&id=' + (+b.id) + '" alt="Foto absen ' + t + '">' : '<div class="tanpa">Tanpa foto</div>') + '<figcaption><b>Absen ' + t + ' ' + jam(t === 'masuk' ? r.jam_masuk : r.jam_pulang) + '</b>'
        + [b.jarak === null ? '' : meter(+b.jarak) + ' dari klinik', b.lat === null ? '' : '<a target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + encodeURIComponent(b.lat + ',' + b.lng) + '">Lihat di peta</a>', esc(b.perangkat || ''), b.ip ? 'IP ' + esc(b.ip) : ''].filter(Boolean).join('<br>') + '</figcaption></figure>';
    }).join('') + '</div>';
    var c = bukti(r).reduce(function (a, b) { return a.concat(catatanBukti(b)); }, []).filter(function (x, i, a) { return a.indexOf(x) === i; });
    var st = r.status || (r.cuti ? (r.cuti === 'izin' || r.cuti === 'sakit' ? r.cuti : 'cuti') : 'hadir');
    ML.buka(r.nama, '<p class="pk-ket" style="margin-top:4px">' + esc(gab(tgl(abs.t), r.shift ? r.shift + ' ' + r.shift_masuk.slice(0, 5) + '–' + r.shift_pulang.slice(0, 5) : 'tanpa shift', +r.telat_menit ? 'terlambat ' + r.telat_menit + ' menit' : '')) + '</p>' + foto + (c.length ? '<p class="pk-awas">' + c.map(esc).join('<br>') + '</p>' : '')
      + '<h3 class="pk-sub">' + (r.id ? 'Koreksi absensi' : 'Isi absensi') + '</h3>' + ML.pilihan('Status', 'status', st, pasangan(ABSEN))
      + '<div id="aJam">' + ML.dua(ML.isian('Jam masuk', 'jam_masuk', jam(r.jam_masuk), { tipe: 'time' }), ML.isian('Jam pulang', 'jam_pulang', jam(r.jam_pulang), { tipe: 'time' })) + '<p class="pk-ket" style="margin-top:6px">Jam pulang lebih kecil dari jam masuk berarti pulang keesokan harinya.</p></div>'
      + ML.isian('Keterangan', 'keterangan', r.keterangan || '', { maks: 255, isi: 'Contoh: lupa absen, dikoreksi HRD' }) + (r.diubah_oleh ? '<p class="pk-ket">Terakhir diubah ' + esc(r.diubah_oleh) + '.</p>' : '')
      + ML.peringatan() + ML.tombol('Simpan') + (r.id ? '<button type="button" class="pk-hapus" id="aHapus">Hapus absensi</button>' : ''),
    function (f) {
      var d = ML.nilai(f);
      if (d.status === 'hadir' && !d.jam_masuk) return ML.salah(f, 'jam_masuk', 'Jam masuk wajib diisi untuk status hadir.');
      d.aksi = 'absensi_simpan'; d.id_pegawai = r.id_pegawai; d.tanggal = abs.t;
      ML.proses(f, function () { return kirim(d); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); absensi(); });
    }, true);
    var s = ML.el.querySelector('[name=status]'), atur = function () { $('aJam').hidden = s.value !== 'hadir'; };
    s.addEventListener('change', atur); atur();
    if (r.id) $('aHapus').onclick = function () { tanyaHapus('Hapus absensi ini?', r.nama + ', ' + tgl(abs.t) + '. Foto dan lokasi absennya ikut terhapus.').then(function (ya) { if (ya) lakukan({ aksi: 'absensi_hapus', id: r.id }, function () { ML.tutup(); absensi(); }); }); };
  }

  // ==================== rekap bulanan ====================
  var rek = { b: '', q: '', data: [] };
  function rekap() {
    rek.b = rek.b || MD.hariIni().slice(0, 7);
    kepala('Rekap bulanan', user.klinik, ['unduh', 'Unduh PDF atau Excel', function () { ML.laporan('Rekap ' + namaBulan(rek.b), { jenis: 'rekap', bulan: rek.b }); }]);
    rek.data = [];
    muat({ aksi: 'rekap', bulan: rek.b }, function (j) {
      rek.data = j.data || [];
      var tot = function (k) { return rek.data.reduce(function (a, r) { return a + (+r[k] || 0); }, 0); }, g = geser('month', rek.b, namaBulan(rek.b), function (b) { rek.b = b; rekap(); });
      $('kIsi').innerHTML = g.html + '<section class="ph-panel pd-angka">' + [['Hadir', tot('hadir'), 'dari ' + ang(tot('jadwal')) + ' hari berjadwal'], ['Terlambat', tot('telat_kali'), ang(tot('telat_menit')) + ' menit'], ['Izin, sakit, cuti', tot('izin') + tot('sakit') + tot('cuti'), 'hari'], ['Alpa', tot('alpa'), 'hari']].map(function (x) { return '<div><span>' + x[0] + '</span><b>' + ang(x[1]) + '</b><small>' + x[2] + '</small></div>'; }).join('') + '</section>'
        + cariHtml('Cari pegawai atau unit', rek.q) + '<div id="kDaftar"></div><p class="pk-ket">Alpa adalah hari berjadwal yang sudah lewat tanpa absensi dan tanpa cuti yang disetujui.</p>';
      g.pasang(); pasangCari(function (v) { rek.q = v; daftar(); }); daftar();
    });
    function daftar() {
      var r = rek.data.filter(function (x) { return cocok(rek.q, gab(x.nama, x.jabatan, x.unit)); });
      $('kDaftar').innerHTML = !r.length ? kosong('pegawai', 'Tidak ada pegawai.') : '<div class="pl-baris" style="margin-top:14px">' + r.map(function (x) {
        var k = [+x.telat_kali && 'telat ' + x.telat_kali + ' kali', +x.izin && 'izin ' + x.izin, +x.sakit && 'sakit ' + x.sakit, +x.cuti && 'cuti ' + x.cuti, +x.lupa_pulang && x.lupa_pulang + ' tanpa pulang', +x.lembur_menit && 'lembur ' + ML.lamaAju(x.lembur_menit)].filter(Boolean).join(', ');
        return baris('data-i="' + rek.data.indexOf(x) + '"', x.nama + (+x.aktif ? '' : ' (nonaktif)'), esc(gab(x.jabatan, x.unit)) + (k ? '<br>' + k : ''), em(x.hadir + ' hadir' + (+x.alpa ? '<br><small style="font-weight:500">' + x.alpa + ' alpa</small>' : ''), +x.alpa ? 'merah' : ''));
      }).join('') + '</div>';
      tekan('[data-i]', function (i) {
        var x = rek.data[+i];
        ML.buka(x.nama, '<dl class="pl-rinci">' + [['Bulan', namaBulan(rek.b)], ['Jabatan', gab(x.jabatan, x.unit)], ['Hari berjadwal', x.jadwal], ['Hadir', x.hadir], ['Terlambat', x.telat_kali + ' kali, ' + x.telat_menit + ' menit'], ['Izin', x.izin], ['Sakit', x.sakit], ['Cuti', x.cuti], ['Alpa', x.alpa], ['Tanpa absen pulang', +x.lupa_pulang ? x.lupa_pulang + ' hari' : ''], ['Jam kerja', durasi(x.menit_kerja)], ['Lembur', +x.lembur_menit ? durasi(x.lembur_menit) : '']].filter(function (y) { return y[1] !== ''; }).map(function (y) { return '<div><dt>' + y[0] + '</dt><dd>' + esc(y[1]) + '</dd></div>'; }).join('') + '</dl><button type="button" class="pk-tombol" id="rRinci">Unduh rincian per tanggal</button>');
        $('rRinci').onclick = function () { ML.laporan('Rincian ' + x.nama, { jenis: 'rincian', id_pegawai: x.id, dari: rek.b + '-01', sampai: rek.b + '-' + MD.dua(jmlHari(rek.b)) }); };
      });
    }
  }

  // ==================== jadwal shift ====================
  var jd = { b: '', t: '', cara: 'hari', p: '', q: '', d: null, peta: {}, cuti: {} };
  function shift(id) { return jd.d.shift.filter(function (s) { return String(s.id) === String(id); })[0]; }
  function isiShift(p, t) {
    var v = jd.peta[p + '|' + t], c = jd.cuti[p + '|' + t], s = v && v !== 'L' && shift(v);
    if (c && !v) return '<em class="pk-shift cuti">' + (c === 'sakit' ? 'Sakit' : c === 'izin' ? 'Izin' : 'Cuti') + '</em>';
    if (v === 'L') return '<em class="pk-shift">Libur</em>';
    return s ? '<em class="pk-shift isi" style="background:' + warna(s.warna) + '">' + esc(s.kode) + (c ? '*' : '') + '</em>' : '<em class="pk-shift kosong">–</em>';
  }
  function jadwal(diam) {
    var h = MD.hariIni();
    jd.b = jd.b || h.slice(0, 7);
    if (jd.t.slice(0, 7) !== jd.b) jd.t = jd.b === h.slice(0, 7) ? h : jd.b + '-01';
    kepala('Jadwal shift', user.klinik, ['jam', 'Master shift', function () { R.ke('m=shift'); }]);
    muat({ aksi: 'jadwal_get', bulan: jd.b }, function (j) {
      jd.d = j; jd.peta = {}; jd.cuti = {};
      j.jadwal.forEach(function (x) { jd.peta[x.id_pegawai + '|' + x.tanggal] = x.id_shift === null ? 'L' : String(x.id_shift); });
      j.cuti.forEach(function (c) { for (var t = c.tgl_mulai < jd.b + '-01' ? jd.b + '-01' : c.tgl_mulai; t <= c.tgl_selesai && t.slice(0, 7) === jd.b; t = MD.geser(t, 1)) jd.cuti[c.id_pegawai + '|' + t] = c.jenis; });
      var g = geser('month', jd.b, namaBulan(jd.b), function (b) { jd.b = b; jadwal(); });
      $('kIsi').innerHTML = g.html + '<div class="pl-tab" role="tablist">' + [['hari', 'Per hari'], ['pegawai', 'Per pegawai']].map(function (x) { return '<button type="button" role="tab" data-c="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div><div id="jIsi"></div>'
        + '<div class="pk-dua"><button type="button" id="jMassal">Isi massal</button><button type="button" id="jShift">Master shift</button></div>';
      g.pasang();
      $('jMassal').onclick = function () { R.ke('m=massal'); }; $('jShift').onclick = function () { R.ke('m=shift'); };
      tekan('[data-c]', function (c) { jd.cara = c; isi(); });
      isi();
    });
    function isi() {
      $('kIsi').querySelectorAll('[data-c]').forEach(function (b) { var a = b.getAttribute('data-c') === jd.cara; b.classList.toggle('aktif', a); b.setAttribute('aria-selected', a); });
      if (!jd.d.pegawai.length) { $('jIsi').innerHTML = kosong('pegawai', 'Belum ada pegawai aktif. Tambahkan dulu di Data pegawai.'); return; }
      if (jd.cara === 'hari') perHari(); else perPegawai();
    }
    function perHari() {
      var a = []; for (var i = 1; i <= jmlHari(jd.b); i++) a.push(jd.b + '-' + MD.dua(i));
      $('jIsi').innerHTML = '<div class="pk-hari">' + a.map(function (t) { var d = hariKe(t); return '<button type="button" data-t="' + t + '" class="' + (d ? '' : 'minggu') + (t === jd.t ? ' aktif' : '') + '" aria-pressed="' + (t === jd.t) + '"><small>' + HARI[d] + '</small>' + (+t.slice(8)) + '</button>'; }).join('') + '</div>' + cariHtml('Cari pegawai atau unit', jd.q) + '<div id="kDaftar"></div>';
      var w = document.querySelector('.pk-hari'), x = w.querySelector('.aktif'); w.scrollLeft = x.offsetLeft - w.offsetLeft - (w.clientWidth - x.offsetWidth) / 2;
      tekan('[data-t]', function (t, b) { w.querySelector('.aktif').classList.remove('aktif'); b.classList.add('aktif'); jd.t = t; daftar(); });
      pasangCari(function (v) { jd.q = v; daftar(); }); daftar();
      function daftar() {
        var r = jd.d.pegawai.filter(function (p) { return cocok(jd.q, gab(p.nama, p.jabatan, p.unit)); });
        $('kDaftar').innerHTML = !r.length ? kosong('cari', 'Tidak ada pegawai yang cocok.') : '<div class="pl-baris" style="margin-top:14px">' + r.map(function (p) {
          var s = shift(jd.peta[p.id + '|' + jd.t]);
          return baris('data-p="' + p.id + '"', p.nama, esc(gab(p.jabatan, p.unit)) + (s ? '<br>' + esc(s.nama) + ' ' + jamShift(s) : ''), isiShift(p.id, jd.t));
        }).join('') + '</div>';
        tekan('#kDaftar [data-p]', function (id) { pilihShift(id, jd.t, daftar); });
      }
    }
    function perPegawai() {
      if (!jd.d.pegawai.some(function (p) { return String(p.id) === jd.p; })) jd.p = String(jd.d.pegawai[0].id);
      $('jIsi').innerHTML = ML.pilihan('Pegawai', 'p', jd.p, jd.d.pegawai.map(function (p) { return [p.id, p.nama + (p.jabatan ? ' (' + p.jabatan + ')' : '')]; })) + '<div id="kDaftar"></div>';
      $('jIsi').querySelector('select').onchange = function () { jd.p = this.value; kalender(); };
      kalender();
      function kalender() {
        var h = '', awal = (hariKe(jd.b + '-01') + 6) % 7, i;
        for (i = 1; i <= 7; i++) h += '<small>' + HARI[i % 7] + '</small>';
        for (i = 0; i < awal; i++) h += '<span></span>';
        for (i = 1; i <= jmlHari(jd.b); i++) { var t = jd.b + '-' + MD.dua(i); h += '<button type="button" data-t="' + t + '" class="' + (t === MD.hariIni() ? 'ini' : '') + '">' + i + isiShift(jd.p, t) + '</button>'; }
        $('kDaftar').innerHTML = '<div class="pk-kalender">' + h + '</div>';
        tekan('#kDaftar [data-t]', function (t) { pilihShift(jd.p, t, kalender); });
      }
    }
  }
  function pilihShift(p, t, lalu) {
    var o = jd.d.pegawai.filter(function (x) { return String(x.id) === String(p); })[0], aktif = jd.d.shift.filter(function (s) { return +s.aktif; }), kini = jd.peta[p + '|' + t], c = jd.cuti[p + '|' + t];
    var isi = ML.buka(o.nama, '<p class="pk-ket" style="margin-top:4px">' + HARI[hariKe(t)] + ', ' + tgl(t) + (c ? '. ' + JENIS[c] + ' disetujui.' : '') + '</p>' + (aktif.length ? '' : '<p class="pk-awas">Belum ada shift aktif. Buat dulu di Master shift.</p>') + '<div class="pl-aksi">' + aktif.map(function (s) {
      return '<button type="button" data-v="' + s.id + '"><i class="pk-warna" style="font-style:normal;background:' + warna(s.warna) + '">' + esc(s.kode) + '</i><span style="flex:1">' + esc(s.nama) + '<small>' + jamShift(s) + '</small></span>' + (kini === String(s.id) ? MS.ikon('cek') : '') + '</button>';
    }).join('') + '<button type="button" data-v="L"><i class="pk-warna" style="font-style:normal;background:#eef2f6;color:#4a5a6b">L</i><span style="flex:1">Libur</span>' + (kini === 'L' ? MS.ikon('cek') : '') + '</button>' + (kini ? '<button type="button" data-v="" style="color:#b83737">Kosongkan jadwal</button>' : '') + '</div>');
    isi.querySelectorAll('[data-v]').forEach(function (b) {
      b.onclick = function () {
        var v = b.getAttribute('data-v'); isi.classList.add('memuat');
        kirim({ aksi: 'jadwal_simpan', id_pegawai: p, tanggal: t, id_shift: v }).then(function (h) {
          isi.classList.remove('memuat');
          if (!h.ok) return MS.toast(h.pesan || 'Jadwal gagal disimpan.', 'err');
          if (v) jd.peta[p + '|' + t] = v; else delete jd.peta[p + '|' + t];
          ML.tutup(); if ($('kDaftar')) lalu();
        });
      };
    });
  }

  function masterShift() {
    kepala('Master shift', user.klinik, ['tambah', 'Tambah shift', function () { ubahShift({}); }]);
    muat({ aksi: 'shift_list' }, function (j) {
      $('kIsi').innerHTML = j.data.length ? '<div class="pl-baris">' + j.data.map(function (s, i) {
        return baris('data-i="' + i + '"', s.nama, jamShift(s) + (s.jam_pulang < s.jam_masuk ? ' (malam)' : '') + ', toleransi ' + (+s.toleransi) + ' menit' + (+s.aktif ? '' : ', nonaktif'), '<i class="pk-warna" style="font-style:normal;background:' + warna(s.warna) + '">' + esc(s.kode) + '</i>', +s.aktif ? '' : 'pk-mati');
      }).join('') + '</div>' : kosong('jam', 'Belum ada shift. Contoh: Pagi 07:00–14:00, Siang 14:00–21:00, Malam 21:00–07:00.');
      tekan('[data-i]', function (i) { ubahShift(j.data[+i]); });
    });
  }
  function ubahShift(s) {
    ML.buka(s.id ? 'Ubah shift' : 'Tambah shift', ML.dua(ML.isian('Nama', 'nama', s.nama || '', { maks: 40, isi: 'Pagi' }), ML.isian('Kode', 'kode', s.kode || '', { maks: 5, isi: 'P', atr: 'autocapitalize="characters"' }))
      + ML.dua(ML.isian('Jam masuk', 'jam_masuk', jam(s.jam_masuk), { tipe: 'time' }), ML.isian('Jam pulang', 'jam_pulang', jam(s.jam_pulang), { tipe: 'time' })) + '<p class="pk-ket" style="margin-top:6px">Jam pulang lebih kecil dari jam masuk berarti shift malam.</p>'
      + ML.dua(ML.isian('Toleransi (menit)', 'toleransi', s.id ? s.toleransi : 10, { tipe: 'number', atr: 'min="0" max="240"' }), ML.isian('Warna', 'warna', warna(s.warna), { tipe: 'color', atr: 'style="padding:6px"' })) + ML.saklar('Shift aktif', 'aktif', !s.id || +s.aktif === 1)
      + ML.peringatan() + ML.tombol('Simpan') + (s.id ? '<button type="button" class="pk-hapus" id="sHapus">Hapus shift</button>' : ''), function (f) {
      var d = ML.nilai(f), kurang = ['nama', 'kode', 'jam_masuk', 'jam_pulang'].filter(function (k) { return !d[k]; })[0];
      if (kurang) return ML.salah(f, kurang, 'Nama, kode, jam masuk, dan jam pulang wajib diisi.');
      d.aksi = 'shift_simpan'; d.id = s.id || ''; d.aktif = d.aktif ? '1' : '0';
      ML.proses(f, function () { return kirim(d); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); masterShift(); });
    }, true);
    if (s.id) $('sHapus').onclick = function () { tanyaHapus('Hapus shift ' + s.nama + '?', 'Shift yang sudah dipakai di jadwal tidak bisa dihapus, cukup dinonaktifkan.').then(function (ya) { if (ya) lakukan({ aksi: 'shift_hapus', id: s.id }, function () { ML.tutup(); masterShift(); }); }); };
  }

  function massal() {
    var b = jd.b || MD.hariIni().slice(0, 7);
    kepala('Isi jadwal massal', namaBulan(b));
    muat({ aksi: 'jadwal_get', bulan: b }, function (j) {
      if (!j.pegawai.length) { $('kIsi').innerHTML = kosong('pegawai', 'Belum ada pegawai aktif.'); return; }
      var f = form('<section class="ph-panel"><div class="ph-judul"><h2>Jadwal</h2></div>' + ML.pilihan('Isi dengan', 'id_shift', '', j.shift.filter(function (s) { return +s.aktif; }).map(function (s) { return [s.id, s.nama + ' ' + jamShift(s)]; }).concat([['L', 'Libur'], ['', 'Kosongkan jadwal']]))
        + ML.dua(ML.isian('Dari tanggal', 'tgl_mulai', b + '-01', { tipe: 'date' }), ML.isian('Sampai tanggal', 'tgl_selesai', b + '-' + MD.dua(jmlHari(b)), { tipe: 'date' })) + '<div class="pk-pil">' + [1, 2, 3, 4, 5, 6, 0].map(function (i) { return '<label><input type="checkbox" data-h value="' + i + '" checked><span>' + HARI[i] + '</span></label>'; }).join('') + '</div></section>'
        + '<section class="ph-panel"><div class="ph-judul"><h2>Pegawai</h2><button type="button" class="pk-teks" id="mSemua">Pilih semua</button></div><div class="pk-centang">' + j.pegawai.map(function (p) { return '<label><input type="checkbox" data-pg value="' + p.id + '"><span>' + esc(p.nama) + '<small>' + esc(gab(p.jabatan, p.unit)) + '</small></span></label>'; }).join('') + '</div></section>',
      'Terapkan', function (f) {
        var d = ML.nilai(f), ambil = function (s) { return [].map.call(f.querySelectorAll(s + ':checked'), function (x) { return +x.value; }); }, pg = ambil('[data-pg]'), h = ambil('[data-h]');
        if (!d.tgl_mulai || !d.tgl_selesai || d.tgl_selesai < d.tgl_mulai) return ML.salah(f, 'tgl_mulai', 'Rentang tanggal tidak valid.');
        if (MD.lama(d.tgl_mulai, d.tgl_selesai) > 62) return ML.salah(f, 'tgl_selesai', 'Rentang paling lama 62 hari.');
        if (!h.length) return ML.salah(f, '', 'Pilih minimal satu hari.');
        if (!pg.length) return ML.salah(f, '', 'Pilih minimal satu pegawai.');
        MS.tanya({ judul: d.id_shift ? 'Terapkan jadwal?' : 'Kosongkan jadwal?', isi: pg.length + ' pegawai, ' + MD.jarak(d.tgl_mulai, d.tgl_selesai) + '. Jadwal yang sudah ada pada tanggal itu akan ' + (d.id_shift ? 'ditimpa.' : 'dihapus.'), jenis: 'awas', ya: d.id_shift ? 'Terapkan' : 'Kosongkan', bahaya: !d.id_shift }).then(function (ya) {
          if (!ya) return;
          d.aksi = 'jadwal_massal'; d.pegawai = JSON.stringify(pg); d.hari = JSON.stringify(h);
          ML.proses(f, function () { return kirim(d); }, function (r) { MS.toast(r.pesan, 'ok'); jd.b = d.tgl_mulai.slice(0, 7); R.selesai(); });
        });
      });
      var s = f.querySelector('[name=id_shift]'); s.selectedIndex = 0;
      $('mSemua').onclick = function () { var a = f.querySelectorAll('[data-pg]'), semua = [].every.call(a, function (x) { return x.checked; }); a.forEach(function (x) { x.checked = !semua; }); this.textContent = semua ? 'Pilih semua' : 'Kosongkan'; R.kotor(); };
    });
  }

  // ==================== cuti & izin ====================
  var ct = { s: 'diajukan' };
  function cuti() {
    var pg = [];
    kepala('Cuti & izin', user.klinik, ['tambah', 'Input untuk pegawai', function () { if (pg.length) input(); else MS.toast('Belum ada pegawai aktif.', 'err'); }]);
    muat({ aksi: 'cuti_list', status: ct.s }, function (j) {
      pg = j.pegawai || [];
      $('kIsi').innerHTML = chip('data-s', [['diajukan', 'Menunggu'], ['disetujui', 'Disetujui'], ['ditolak', 'Ditolak'], ['', 'Semua']], ct.s)
        + (j.data.length ? j.data.map(function (c, i) {
          var s = CUTI[c.status] || [c.status, ''];
          return '<section class="ph-panel pk-cuti"><div class="ph-judul"><b>' + esc(c.nama) + '</b>' + '<span class="pd-baris" style="padding:0">' + em(s[0], s[1]) + '</span></div>'
            + '<p>' + esc(JENIS[c.jenis] || c.jenis) + ', ' + c.hari + ' hari<br>' + MD.jarak(c.tgl_mulai, c.tgl_selesai) + (c.jenis === 'cuti_tahunan' ? '<br>Sisa cuti ' + c.sisa_cuti + ' dari ' + c.kuota_cuti + ' hari' : '') + '</p>' + (c.alasan ? '<p>' + esc(c.alasan) + '</p>' : '')
            + (c.diputuskan_oleh ? '<p class="pd-ket">Diputuskan ' + esc(c.diputuskan_oleh) + (c.catatan ? ': ' + esc(c.catatan) : '') + '</p>' : '')
            + (c.status === 'diajukan' ? '<div class="pq-aksi"><button type="button" class="pq-tolak" data-t="' + i + '">Tolak</button><button type="button" class="pq-setuju" data-y="' + i + '">Setujui</button></div>' : c.status === 'disetujui' ? '<button type="button" class="pk-hapus" style="margin-top:4px" data-k="' + i + '">Batalkan cuti ini</button>' : '') + '</section>';
        }).join('') : kosong('cuti', 'Tidak ada pengajuan.')) + '<p class="pk-ket">Jumlah hari dihitung per hari kalender, termasuk akhir pekan.</p>';
      tekan('[data-s]', function (s) { ct.s = s; cuti(); });
      tekan('[data-y]', function (i) { putus(j.data[+i], 'disetujui'); }); tekan('[data-t]', function (i) { putus(j.data[+i], 'ditolak'); }); tekan('[data-k]', function (i) { cabut(j.data[+i], 'cuti_cabut', JENIS[j.data[+i].jenis] + ' ' + MD.jarak(j.data[+i].tgl_mulai, j.data[+i].tgl_selesai), 'Kuota cutinya dikembalikan dan tanggalnya dihitung sebagai hari kerja lagi.', cuti); });
    });
    function putus(c, k) {
      var tolak = k === 'ditolak';
      ML.buka(tolak ? 'Tolak pengajuan' : 'Setujui pengajuan', '<p class="pq-tolak-nama">' + esc(c.nama) + ', ' + esc(JENIS[c.jenis]) + ' ' + MD.jarak(c.tgl_mulai, c.tgl_selesai) + '</p>' + ML.area(tolak ? 'Alasan penolakan' : 'Catatan (opsional)', 'catatan', '', { maks: 255, wajib: tolak }) + ML.peringatan() + ML.tombol(tolak ? 'Tolak' : 'Setujui'), function (f) {
        var v = ML.nilai(f).catatan;
        if (tolak && !v) return ML.salah(f, 'catatan', 'Isi alasan penolakan.');
        ML.proses(f, function () { return kirim({ aksi: 'cuti_putus', id: c.id, keputusan: k, catatan: v }); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); cuti(); });
      });
    }
    function input() {
      ML.buka('Input cuti atau izin', ML.pilihan('Pegawai', 'id_pegawai', '', [['', 'Pilih pegawai']].concat(pg.map(function (p) { return [p.id, p.nama]; }))) + ML.pilihan('Jenis', 'jenis', '', pasangan(JENIS)) + ML.dua(ML.isian('Mulai', 'tgl_mulai', '', { tipe: 'date' }), ML.isian('Selesai', 'tgl_selesai', '', { tipe: 'date' }))
        + ML.area('Alasan', 'alasan', '', { maks: 500 }) + '<p class="pk-ket">Masuk sebagai pengajuan, lalu setujui dari daftar.</p>' + ML.peringatan() + ML.tombol('Simpan'), function (f) {
        var d = ML.nilai(f);
        if (!d.id_pegawai) return ML.salah(f, 'id_pegawai', 'Pilih pegawai.');
        if (!d.tgl_mulai || !d.tgl_selesai || d.tgl_selesai < d.tgl_mulai) return ML.salah(f, 'tgl_mulai', 'Tanggal mulai atau selesai tidak valid.');
        if (!d.alasan) return ML.salah(f, 'alasan', 'Alasan wajib diisi.');
        d.aksi = 'cuti_ajukan';
        ML.proses(f, function () { return kirim(d); }, function () { ML.tutup(); MS.toast('Pengajuan dicatat.', 'ok'); ct.s = 'diajukan'; cuti(); });
      }, true);
    }
  }

  // batalkan cuti/lembur yang sudah disetujui (alasan wajib)
  function cabut(c, aksi, apa, akibat, lalu) {
    ML.buka('Batalkan ' + (aksi === 'cuti_cabut' ? 'cuti' : 'lembur'), '<p class="pq-tolak-nama">' + esc(c.nama) + ', ' + esc(apa) + '</p><p class="pk-ket" style="margin-top:4px">' + akibat + '</p>' + ML.area('Alasan pembatalan', 'catatan', '', { maks: 255, wajib: 1 }) + ML.peringatan() + ML.tombol('Batalkan'), function (f) {
      var v = ML.nilai(f).catatan;
      if (!v) return ML.salah(f, 'catatan', 'Isi alasan pembatalan.');
      ML.proses(f, function () { return kirim({ aksi: aksi, id: c.id, catatan: v }); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); lalu(); });
    });
  }

  // ==================== koreksi absensi & lembur ====================
  var pj = { s: 'diajukan', j: '' };
  function pengajuan() {
    var pg = [];
    kepala('Koreksi & lembur', user.klinik, ['tambah', 'Input lembur pegawai', function () {
      if (!pg.length) return MS.toast('Belum ada pegawai aktif.', 'err');
      ML.ajukan({ jenis: 'lembur', kunci: true, pegawai: pg.map(function (p) { return [p.id, p.nama]; }), kirim: kirim, lalu: function () { pj.s = 'diajukan'; pengajuan(); } });
    }]);
    muat({ aksi: 'pengajuan_list', status: pj.s, jenis: pj.j }, function (j) {
      pg = j.pegawai || [];
      $('kIsi').innerHTML = chip('data-s', [['diajukan', 'Menunggu'], ['disetujui', 'Disetujui'], ['ditolak', 'Ditolak'], ['', 'Semua']], pj.s) + '<div style="margin-top:8px">' + chip('data-j', [['', 'Koreksi dan lembur'], ['koreksi', 'Koreksi'], ['lembur', 'Lembur']], pj.j) + '</div>'
        + (j.data.length ? j.data.map(function (g, i) {
          var s = CUTI[g.status] || [g.status, ''], catat = !g.absen_status ? 'belum ada' : g.absen_masuk ? jam(g.absen_masuk) + ' sampai ' + (jam(g.absen_pulang) || 'belum pulang') : ABSEN[g.absen_status];
          return '<section class="ph-panel pk-cuti"><div class="ph-judul"><b>' + esc(g.nama) + '</b><span class="pd-baris" style="padding:0">' + em(s[0], s[1]) + '</span></div>'
            + '<p>' + ML.AJU[g.jenis] + ', ' + HARI[hariKe(g.tanggal)] + ' ' + tgl(g.tanggal) + '<br><b>' + ML.isiAju(g) + '</b>' + (g.jenis === 'koreksi' && g.status === 'diajukan' ? '<br>Tercatat sekarang: ' + esc(catat) : '') + '</p>' + (g.alasan ? '<p>' + esc(g.alasan) + '</p>' : '')
            + (g.diputuskan_oleh ? '<p class="pd-ket">Diputuskan ' + esc(g.diputuskan_oleh) + (g.catatan ? ': ' + esc(g.catatan) : '') + '</p>' : '')
            + (g.status === 'diajukan' ? '<div class="pq-aksi"><button type="button" class="pq-tolak" data-t="' + i + '">Tolak</button><button type="button" class="pq-setuju" data-y="' + i + '">Setujui</button></div>' : g.status === 'disetujui' && g.jenis === 'lembur' ? '<button type="button" class="pk-hapus" style="margin-top:4px" data-k="' + i + '">Batalkan lembur ini</button>' : '') + '</section>';
        }).join('') : kosong('setuju', 'Tidak ada pengajuan.'));
      tekan('[data-s]', function (s) { pj.s = s; pengajuan(); }); tekan('[data-j]', function (x) { pj.j = x; pengajuan(); });
      tekan('[data-y]', function (i) { putus(j.data[+i], 'disetujui'); }); tekan('[data-t]', function (i) { putus(j.data[+i], 'ditolak'); });
      tekan('[data-k]', function (i) { cabut(j.data[+i], 'pengajuan_cabut', tgl(j.data[+i].tanggal) + ', ' + ML.isiAju(j.data[+i]), 'Lembur ini tidak lagi dihitung di rekap dan draft gaji berikutnya.', pengajuan); });
    });
    function putus(g, k) {
      var tolak = k === 'ditolak';
      ML.buka(tolak ? 'Tolak pengajuan' : 'Setujui pengajuan', '<p class="pq-tolak-nama">' + esc(g.nama) + ', ' + ML.AJU[g.jenis].toLowerCase() + ' ' + tgl(g.tanggal) + ', ' + ML.isiAju(g) + '</p>' + (!tolak && g.jenis === 'koreksi' ? '<p class="pk-ket" style="margin-top:4px">Absensi pegawai langsung diubah setelah disetujui.</p>' : '')
        + ML.area(tolak ? 'Alasan penolakan' : 'Catatan (opsional)', 'catatan', '', { maks: 255, wajib: tolak }) + ML.peringatan() + ML.tombol(tolak ? 'Tolak' : 'Setujui'), function (f) {
        var v = ML.nilai(f).catatan;
        if (tolak && !v) return ML.salah(f, 'catatan', 'Isi alasan penolakan.');
        ML.proses(f, function () { return kirim({ aksi: 'pengajuan_putus', id: g.id, keputusan: k, catatan: v }); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); pengajuan(); });
      });
    }
  }

  // ==================== laporan PDF & Excel ====================
  var LAPOR = [['rekap', 'grafik', 'Rekap absensi bulanan', 'Hadir, telat, izin, alpa, jam kerja, lembur', 'bulan', 1], ['rincian', 'jam', 'Rincian absensi', 'Jam masuk dan pulang per tanggal', 'rentang', 1], ['cuti', 'cuti', 'Cuti dan izin', 'Semua pengajuan dan keputusannya', 'rentang', 1],
    ['lembur', 'catatan', 'Lembur', 'Jam, lama, dan status persetujuan', 'rentang', 1], ['jadwal', 'kalender', 'Jadwal shift', 'Jadwal sebulan semua pegawai aktif', 'bulan', 0], ['pegawai', 'pegawai', 'Daftar pegawai', 'Jabatan dan masa berlaku STR/SIP', '', 0], ['gaji', 'tagihan', 'Rekap penggajian', 'Pokok, tunjangan, potongan, gaji bersih', 'gaji', 0]];
  function laporan() {
    kepala('Laporan HRD', user.klinik); urut++;
    $('kIsi').innerHTML = '<div class="pl-daftar">' + LAPOR.map(function (l, i) { return '<button type="button" data-l="' + i + '">' + MS.ikon(l[1], 'ik', 'duotone') + '<span><b>' + l[2] + '</b><small>' + l[3] + '</small></span>' + MS.ikon('panah') + '</button>'; }).join('') + '</div>';
    tekan('[data-l]', function (i, b) {
      var l = LAPOR[+i], h = MD.hariIni();
      if (!l[4]) return ML.laporan(l[2], { jenis: l[0] });
      if (b.disabled) return; b.disabled = true;
      Promise.all([l[5] ? api({ aksi: 'pegawai_list' }) : { success: true, data: [] }, l[4] === 'gaji' ? api({ aksi: 'gaji_list' }) : { success: true, data: [] }]).then(function (d) {
        b.disabled = false;
        var g = d.filter(function (x) { return !x.success; })[0]; if (g) return MS.toast(g.message || 'Data gagal dimuat.', 'err');
        if (l[4] === 'gaji' && !d[1].data.length) return MS.toast('Belum ada penggajian.', 'err');
        ML.buka(l[2], (l[4] === 'bulan' ? ML.isian('Bulan', 'bulan', h.slice(0, 7), { tipe: 'month' }) : l[4] === 'gaji' ? ML.pilihan('Periode', 'id', '', d[1].data.map(function (x) { return [x.id, namaBulan(x.periode) + (x.status === 'final' ? '' : ' (draft)')]; }))
          : ML.dua(ML.isian('Dari', 'dari', h.slice(0, 8) + '01', { tipe: 'date' }), ML.isian('Sampai', 'sampai', h, { tipe: 'date' })))
          + (l[5] ? ML.pilihan('Pegawai', 'id_pegawai', '', [['', 'Semua pegawai']].concat(d[0].data.map(function (p) { return [p.id, p.nama + (+p.aktif ? '' : ' (nonaktif)')]; }))) : '') + ML.peringatan() + ML.tombol('Lanjut'), function (f) {
          var v = ML.nilai(f);
          if (l[4] === 'bulan' && !v.bulan) return ML.salah(f, 'bulan', 'Pilih bulannya.');
          if (l[4] === 'rentang' && (!v.dari || !v.sampai || v.sampai < v.dari)) return ML.salah(f, 'dari', 'Rentang tanggal tidak valid.');
          if (l[4] === 'rentang' && MD.lama(v.dari, v.sampai) > 92) return ML.salah(f, 'sampai', 'Rentang paling lama 92 hari.');
          v.jenis = l[0]; ML.laporan(l[2], v);
        });
      });
    });
  }

  // ==================== penggajian ====================
  function gaji() {
    kepala('Penggajian', user.klinik, ['tambah', 'Buat draft', buat]);
    muat({ aksi: 'gaji_list' }, function (j) {
      $('kIsi').innerHTML = j.data.length ? '<div class="pl-baris">' + j.data.map(function (g) { return baris('data-g="' + g.id + '"', namaBulan(g.periode), g.jumlah + ' pegawai, ' + rp(g.total), em(g.status === 'final' ? 'Final' : 'Draft', g.status === 'final' ? 'hijau' : 'kuning')); }).join('') + '</div>'
        : kosong('tagihan', 'Belum ada penggajian. Ketuk tombol tambah untuk membuat draft bulan ini.');
      tekan('[data-g]', function (id) { R.ke('m=gaji&id=' + id); });
    });
    function buat() {
      ML.buka('Buat draft gaji', ML.isian('Bulan', 'periode', MD.hariIni().slice(0, 7), { tipe: 'month' }) + '<p class="pk-ket">Diisi dari gaji pokok, tunjangan dan potongan tetap, serta rekap absensi bulan itu.</p>' + ML.peringatan() + ML.tombol('Buat draft'), function (f) {
        var p = ML.nilai(f).periode;
        if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(p)) return ML.salah(f, 'periode', 'Pilih bulan penggajian.');
        ML.proses(f, function () { return kirim({ aksi: 'gaji_buat', periode: p }); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); R.ke('m=gaji&id=' + h.data.id); });
      });
    }
  }
  function gajiDetail(id) {
    kepala('Penggajian', user.klinik);
    muat({ aksi: 'gaji_get', id: id }, function (j) {
      var g = j.gaji, d = j.detail, draft = g.status === 'draft', tot = function (k) { return d.reduce(function (a, x) { return a + (+x[k] || 0); }, 0); };
      kepala('Gaji ' + namaBulan(g.periode), draft ? 'Draft dibuat ' + (g.dibuat_oleh || '-') : 'Final oleh ' + (g.final_oleh || '-') + ', ' + tgl(String(g.final_at).slice(0, 10)), ['unduh', 'Unduh atau cetak', unduh]);
      $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><p class="pd-ket">Total gaji bersih</p><div class="pd-utama"><b style="font-size:30px">' + rp(tot('gaji_bersih')) + '</b></div><p class="pd-ket">' + d.length + ' pegawai. Pokok ' + rp(tot('gaji_pokok')) + ', tunjangan ' + rp(tot('total_tunjangan')) + ', potongan ' + rp(tot('total_potongan')) + '.</p></section>'
        + '<div class="pl-baris" style="margin-top:14px">' + d.map(function (x, i) { var h = x.kehadiran; return baris('data-i="' + i + '"', x.nama, esc(x.jabatan || '') + (x.jabatan ? '<br>' : '') + (h.hadir || 0) + ' dari ' + (h.jadwal || 0) + ' hari hadir' + (+h.alpa ? ', alpa ' + h.alpa : ''), em(rp(x.gaji_bersih), +x.gaji_bersih < 0 ? 'merah' : '')); }).join('') + '</div>'
        + (draft ? '<div class="pk-dua"><button type="button" class="merah" id="gHapus">Hapus draft</button><button type="button" class="utama" id="gFinal">Finalkan</button></div><p class="pk-ket">Setelah final, angka tidak bisa diubah dan slip bisa dilihat pegawai.</p>' : '');
      tekan('[data-i]', function (i) { if (draft) ubah(d[+i]); else rinci(d[+i]); });
      if (draft) {
        $('gFinal').onclick = function () { MS.tanya({ judul: 'Finalkan gaji ' + namaBulan(g.periode) + '?', isi: d.length + ' pegawai, total ' + rp(tot('gaji_bersih')) + '. Setelah final, angka tidak bisa diubah dan slip bisa dilihat pegawai.', jenis: 'awas', ya: 'Finalkan' }).then(function (ya) { if (ya) lakukan({ aksi: 'gaji_final', id: id }, function () { gajiDetail(id); }); }); };
        $('gHapus').onclick = function () { tanyaHapus('Hapus draft ini?', 'Perubahan pada draft ikut hilang. Draft bisa dibuat ulang dari data pegawai terbaru.').then(function (ya) { if (ya) lakukan({ aksi: 'gaji_hapus', id: id }, R.selesai); }); };
      }
      function unduh() {
        var isi = ML.buka('Unduh gaji', '<div class="pl-aksi"><button type="button" data-x="rekap">' + MS.ikon('unduh') + '<span>PDF atau Excel<small>Rekap semua pegawai beserta rekening</small></span></button><button type="button" data-x="slip">' + MS.ikon('cetak') + '<span>Cetak atau simpan PDF<small>Slip semua pegawai</small></span></button></div>');
        isi.querySelector('[data-x=rekap]').onclick = function () { ML.laporan('Rekap gaji ' + namaBulan(g.periode), { jenis: 'gaji', id: id }); };
        isi.querySelector('[data-x=slip]').onclick = function () { ML.cetak('../module/admin/hrd_slip?gaji=' + encodeURIComponent(id), 'Slip gaji ' + namaBulan(g.periode)); };
      }
      function hadir(x) { var h = x.kehadiran || {}; return (h.hadir || 0) + ' dari ' + (h.jadwal || 0) + ' hari berjadwal, telat ' + (h.telat_kali || 0) + ' kali (' + (h.telat_menit || 0) + ' menit), izin ' + (h.izin || 0) + ', sakit ' + (h.sakit || 0) + ', cuti ' + (h.cuti || 0) + ', alpa ' + (h.alpa || 0) + (+h.lembur_menit ? ', lembur ' + ML.lamaAju(h.lembur_menit) : ''); }
      function slip(x) { $('gSlip').onclick = function () { ML.cetak('../module/admin/hrd_slip?id=' + encodeURIComponent(x.id), 'Slip ' + x.nama); }; }
      function rinci(x) {
        ML.buka(x.nama, '<dl class="pl-rinci">' + [['Gaji pokok', rp(x.gaji_pokok)]].concat(x.rincian.map(function (k) { return [k.nama, (k.jenis === 'potongan' ? '−' : '') + rp(k.nominal)]; }), [['Gaji bersih', rp(x.gaji_bersih)], ['Kehadiran', hadir(x)], ['Rekening', gab(x.bank, x.no_rekening)]]).filter(function (y) { return y[1]; }).map(function (y) { return '<div><dt>' + esc(y[0]) + '</dt><dd>' + esc(y[1]) + '</dd></div>'; }).join('') + '</dl><button type="button" class="pk-tombol" id="gSlip">Lihat slip gaji</button>');
        slip(x);
      }
      function ubah(x) {
        var isi = ML.buka(x.nama, '<p class="pk-ket" style="margin-top:4px">Hadir ' + hadir(x) + '.</p>' + ML.isian('Gaji pokok (Rp)', 'gaji_pokok', x.gaji_pokok, { uang: 1 }) + '<h3 class="pk-sub">Tunjangan dan potongan bulan ini</h3><div id="gKomp">' + x.rincian.map(kompHtml).join('') + '<button type="button" class="pk-tombol" data-ktambah>Tambah baris</button></div>'
          + '<div class="pk-bersih"><span>Gaji bersih</span><b id="gBersih"></b></div>' + ML.peringatan() + ML.tombol('Simpan') + '<button type="button" class="pk-tombol" id="gSlip">Lihat slip gaji (draft)</button>', function (f) {
          var k = kompNilai(f), s = kompSalah(k);
          if (s) return ML.salah(f, '', s);
          ML.proses(f, function () { return kirim({ aksi: 'gaji_detail_simpan', id: x.id, gaji_pokok: ML.nilai(f).gaji_pokok, rincian: JSON.stringify(k.filter(function (y) { return y.nama; })) }); }, function (h) { ML.tutup(); MS.toast(h.pesan, 'ok'); gajiDetail(id); });
        }, true);
        function hitung() { var b = $('gBersih'); if (!b) return; var n = kompNilai(isi).reduce(function (a, k) { return a + (k.jenis === 'potongan' ? -k.nominal : k.nominal); }, ML.angka(isi.querySelector('[name=gaji_pokok]').value)); b.textContent = rp(n); b.classList.toggle('minus', n < 0); }
        isi.oninput = isi.onchange = hitung; kompPasang($('gKomp'), hitung); hitung(); slip(x);
      }
    });
  }

  // ==================== pengaturan absensi ====================
  function atur() {
    kepala('Pengaturan HRD', user.klinik);
    muat({ aksi: 'setting_get' }, function (j) {
      var l = j.lokasi, sendiri = l.sumber === 'hrd', ss = l.satusehat;
      var f = form(MD.panel('Lokasi klinik', ML.dua(ML.isian('Latitude', 'lat', sendiri ? l.lat : '', { mode: 'text' }), ML.isian('Longitude', 'lng', sendiri ? l.lng : '', { mode: 'text' })) + '<p class="pk-ket" id="tInfo"></p>'
          + '<div class="pk-dua"><button type="button" id="tSini">Pakai lokasi saya</button><button type="button" id="tPeta">Lihat di peta</button></div>' + ML.isian('Radius absen (meter)', 'radius', l.radius, { tipe: 'number', atr: 'min="20" max="5000"' })
          + ML.saklar('Wajib foto wajah', 'wajib_foto', l.wajib_foto, 'Untuk absen dari aplikasi mobile.') + ML.saklar('Tolak absen di luar radius', 'tolak_luar', l.tolak_luar, 'Bila mati, absen tetap diterima dan ditandai. Bila nyala, absen lewat web ikut ditolak karena tidak mengirim lokasi.'))
        + MD.panel('Batas jaringan', ML.area('IP yang boleh absen', 'ip_absen', j.data.ip_absen, { baris: 3, maks: 1000, isi: 'Kosongkan bila boleh dari mana saja', ket: 'Satu IP per baris, boleh pola seperti 192.168.1.*. IP Anda sekarang ' + esc(j.ip_anda) + '.' }) + '<button type="button" class="pk-teks" id="tIp">Pakai IP ini</button>')
        + MD.panel('Cuti', ML.isian('Kuota cuti tahunan bawaan (hari)', 'kuota_cuti', j.data.kuota_cuti, { tipe: 'number', atr: 'min="0" max="60"', ket: 'Untuk pegawai baru. Kuota tiap pegawai diubah di Data pegawai.' }))
        + MD.panel('Lembur dan potongan', '<p class="pk-ket" style="margin-top:0">Masuk otomatis ke draft gaji yang dibuat setelah ini. Kosongkan bila tidak dihitung.</p>' + ML.isian('Upah lembur per jam (Rp)', 'upah_lembur_jam', j.gaji.upah_lembur_jam, { uang: 1 })
          + ML.dua(ML.isian('Potong per alpa (Rp)', 'potongan_alpa_hari', j.gaji.potongan_alpa_hari, { uang: 1 }), ML.isian('Potong per menit telat', 'potongan_telat_menit', j.gaji.potongan_telat_menit, { uang: 1 }))),
      'Simpan pengaturan', function (f) {
        var d = ML.nilai(f);
        if (!(+d.radius >= 20 && +d.radius <= 5000)) return ML.salah(f, 'radius', 'Radius harus antara 20 dan 5000 meter.');
        if (d.kuota_cuti === '') return ML.salah(f, 'kuota_cuti', 'Isi kuota cuti, 0 bila tidak ada.');
        d.aksi = 'setting_simpan';
        ML.proses(f, function () { return kirim(d); }, function (h) { MS.toast(h.pesan, 'ok'); R.selesai(); });
      });
      var lat = f.querySelector('[name=lat]'), lng = f.querySelector('[name=lng]'), ip = f.querySelector('[name=ip_absen]');
      function titik() { return lat.value.trim() && lng.value.trim() ? lat.value.trim() + ',' + lng.value.trim() : ss ? ss.lat + ',' + ss.lng : ''; }
      function info() { $('tInfo').textContent = lat.value.trim() && lng.value.trim() ? 'Memakai titik yang diisi di sini.' : ss ? 'Dikosongkan berarti memakai koordinat Satu Sehat (' + ss.lat + ', ' + ss.lng + ').' : 'Koordinat klinik belum ada, jadi jarak absen belum bisa dihitung.'; $('tPeta').disabled = !titik(); }
      lat.addEventListener('input', info); lng.addEventListener('input', info); info();
      $('tPeta').onclick = function () { window.open('https://www.google.com/maps?q=' + encodeURIComponent(titik()), '_blank', 'noopener'); };
      $('tIp').onclick = function () { if (ip.value.split(/[\s,;]+/).indexOf(j.ip_anda) < 0) { ip.value = (ip.value.trim() + '\n' + j.ip_anda).trim(); R.kotor(); } };
      $('tSini').onclick = function () {
        var b = this; if (!navigator.geolocation) return MS.toast('HP ini tidak mendukung lokasi.', 'err');
        b.disabled = true; b.textContent = 'Mencari lokasi…';
        var beres = function () { b.disabled = false; b.textContent = 'Pakai lokasi saya'; };
        navigator.geolocation.getCurrentPosition(function (p) {
          beres(); lat.value = p.coords.latitude.toFixed(7); lng.value = p.coords.longitude.toFixed(7); info(); R.kotor();
          var a = Math.round(p.coords.accuracy); MS.toast(a > 50 ? 'Akurasi ±' + a + ' m. Periksa titiknya di peta.' : 'Lokasi terisi, akurasi ±' + a + ' m.', a > 50 ? 'err' : 'ok');
        }, function () { beres(); MS.toast('Lokasi tidak terbaca. Aktifkan GPS dan izin lokasi.', 'err'); }, { enableHighAccuracy: true, timeout: 15000 });
      };
    });
  }

  // ==================== mulai ====================
  var LIHAT = { pegawai: pegawai, absensi: absensi, rekap: rekap, jadwal: jadwal, shift: masterShift, massal: massal, cuti: cuti, pengajuan: pengajuan, laporan: laporan, gaji: gaji, atur: atur };
  R = ML.rute({
    gambar: function (q) {
      var m = q.get('m') || '', id = q.get('id');
      document.body.classList.remove('isi-form');
      $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat');
      $('kLogo').hidden = !!LIHAT[m]; $('kKembali').hidden = !LIHAT[m];
      if (m === 'pegawai' && /^(baru|\d+)$/.test(id || '')) return pegawaiForm(id);
      if (m === 'gaji' && /^\d+$/.test(id || '')) return gajiDetail(id);
      (LIHAT[m] || pusat)();
    },
    induk: function (q) { var m = q.get('m'); return q.get('id') ? 'm=' + m : m === 'shift' || m === 'massal' ? 'm=jadwal' : ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali'); $('kKembali').onclick = R.kembali;
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('hrd').then(function (u) {
    if (!u) { $('kIsi').innerHTML = MD.galat('Tidak ada koneksi internet.', 'x'); $('kIsi').querySelector('button').onclick = function () { location.reload(); }; return; }
    user = u;
    if (!u.kelola || !u.kelola.hrd) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke HRD.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    R.mulai();
  });
})();
