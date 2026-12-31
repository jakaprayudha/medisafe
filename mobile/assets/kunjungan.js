// Kunjungan mobile: daftar registrasi poliklinik per status dan rincian (?no=<visit_ID>) dengan seluruh tindakannya. API dan aturan sama dengan module/admin/registrasi di web.
(function () {
  var $ = MK.$, esc = MS.esc, S = '../controller/admisi/services/', user, A, R, urut = 0, C = { t: 'hari', s: 'belum', q: '', n: 40 }, LIST = [], K, admin;
  var ST = { 0: ['Menunggu', ''], 1: ['Pemeriksaan', ''], 2: ['Dipanggil', ''], 3: ['Dilayani', 'hijau'], 4: ['Selesai', 'hijau'], 10: ['Belum check-in', ''], 99: ['Batal', 'merah'] };
  var SUMBER = { MobileJKN: 'Mobile JKN', JKNSehat: 'JKN Sehat', JKNOnsite: 'JKN Onsite' };
  var TAB = [['belum', 'Menunggu', 1], ['checkin', 'Belum check-in'], ['selesai', 'Selesai'], ['batal', 'Batal'], ['sehat', 'Kunjungan sehat'], ['sehatbatal', 'Sehat batal']];
  function status(s) { return ST[s] || ['Menunggu', '']; }
  function sumber(k) { return SUMBER[k.created_user] || 'Onsite'; }

  // ==================== daftar ====================
  function daftar() {
    MK.kepala('Kunjungan', user.klinik, ['segarkan', 'Muat ulang', muat]);
    $('kIsi').innerHTML = '<div class="pd-periode" role="group" aria-label="Periode">' + [['hari', 'Hari ini'], ['kemarin', 'Kemarin'], ['besok', 'Besok'], ['7', '7 hari'], ['30', '30 hari']].map(function (x) { return '<button type="button" data-t="' + x[0] + '" class="' + (C.t === x[0] ? 'aktif' : '') + '" aria-pressed="' + (C.t === x[0]) + '">' + x[1] + '</button>'; }).join('') + '</div>'
      + '<div class="kl-status tiga" id="gStatus"></div><label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari kunjungan</span><input type="search" id="gCari" placeholder="Nama, no. RM, poli, atau dokter" autocomplete="off" value="' + esc(C.q) + '"></label><div id="gIsi">' + MD.rangka(3) + '</div>'
      + '<a class="kl-tambah" href="pendaftaran">' + MS.ikon('tambah') + 'Daftarkan pasien</a>';
    $('kIsi').querySelectorAll('[data-t]').forEach(function (b) { b.onclick = function () { C.t = b.getAttribute('data-t'); C.n = 40; $('kIsi').querySelectorAll('[data-t]').forEach(function (x) { x.classList.toggle('aktif', x === b); x.setAttribute('aria-pressed', x === b); }); muat(); }; });
    $('gCari').oninput = function () { C.q = this.value; C.n = 40; gambarList(); };
    tab({}); muat();
  }
  function rentang() {
    var h = MD.hariIni(); if (C.t === 'kemarin') { h = MD.geser(h, -1); return [h, h]; } if (C.t === 'besok') { h = MD.geser(h, 1); return [h, h]; }
    return C.t === 'hari' ? [h, h] : [MD.geser(h, 1 - C.t), h];
  }
  function tab(h) {
    var ada = TAB.filter(function (x) { return x[0].indexOf('sehat') || A.bpjs || h[x[0]]; });
    if (!A.bpjs && !h.checkin) ada = ada.filter(function (x) { return x[0] !== 'checkin'; });
    $('gStatus').innerHTML = MK.status(ada.map(function (x) { return [x[0], x[1], h[x[0]], x[2]]; }), C.s);
    $('gStatus').querySelectorAll('[data-s]').forEach(function (b) { b.onclick = function () { C.s = b.getAttribute('data-s'); C.n = 40; muat(); }; });
  }
  function muat() {
    var id = ++urut, r = rentang(), el = $('gIsi'); if (!el) return;
    el.classList.add('memuat');
    MK.minta('../controller/visit/registrasiController?' + new URLSearchParams({ v: 2, tab: C.s, fromDate: r[0], toDate: r[1] })).then(function (j) {
      if (id !== urut || !$('gIsi')) return;
      el.classList.remove('memuat');
      if (j.status !== 'success') return MK.gagal(j.message, muat, el);
      LIST = j.data; tab(j.hitung); $('kSub').textContent = MK.jam(); gambarList();
    });
  }
  function gambarList() {
    var q = C.q.trim().toLowerCase(), el = $('gIsi'), satuHari = rentang()[0] === rentang()[1], a = LIST.filter(function (r) { return !q || [r.patient_name, r.patient_name_pcare, r.nomor_rm, r.id_poli, r.id_doctor, r.visit_antrian, r.patient_bpjs].join(' ').toLowerCase().indexOf(q) >= 0; });
    if (!a.length) { el.innerHTML = MK.kosong('pasien', q ? 'Tidak ada kunjungan yang cocok.' : 'Tidak ada kunjungan pada status dan periode ini.'); return; }
    el.innerHTML = '<p class="pl-jumlah">' + MD.ang(a.length) + ' kunjungan</p><div class="pl-baris">' + a.slice(0, C.n).map(function (r) {
      return '<button type="button" class="kl-minta" data-no="' + esc(r.visit_ID) + '"><span><b>' + esc(r.patient_name || r.patient_name_pcare || 'Tanpa nama') + '</b><em>' + esc(r.visit_antrian || '-') + '</em></span><small>'
        + esc(MK.gabung([r.id_poli, r.id_doctor])) + '<br>' + esc(MK.gabung([satuHari ? 'Pukul ' + String(r.visit_time || '-').slice(0, 5) : MK.kapan(r.visit_date, r.visit_time), r.provider_name, +r.id_provider === 1 ? sumber(r) : ''])) + '</small>'
        + (C.s === 'belum' && !r.tekanan_darah ? '<small class="rs-status">Tanda vital belum diisi</small>' : '') + '</button>';
    }).join('') + '</div>' + (a.length > C.n ? '<button type="button" class="pl-lagi" id="gLagi">Tampilkan lebih banyak</button>' : '');
    el.querySelectorAll('[data-no]').forEach(function (b) { b.onclick = function () { R.ke('no=' + encodeURIComponent(b.getAttribute('data-no'))); }; });
    if ($('gLagi')) $('gLagi').onclick = function () { C.n += 40; gambarList(); };
  }

  // ==================== rincian ====================
  function rincian(no) {
    var id = ++urut;
    if (!K || K.visit_ID !== no) { K = null; MK.kepala('Kunjungan'); $('kIsi').innerHTML = MD.rangka(2); }
    MK.minta('kunjungan_data.php?no=' + encodeURIComponent(no)).then(function (j) {
      if (id !== urut) return;
      if (!j.ok) { if (j.kode === 404) $('kIsi').innerHTML = MK.kosong('cari', 'Kunjungan tidak ditemukan di klinik ini.'); else MK.gagal(j.pesan || j.message, function () { rincian(no); }); return; }
      K = j.kunjungan; gambar();
    });
  }
  function lagi() { rincian(K.visit_ID); }
  function gambar() {
    var s = K.visit_status, t = status(s), kunci = (s === 3 || s === 4) && !admin, batal = s === 99, v = [['Tekanan darah', K.sistole ? K.sistole + '/' + (K.diastole || '-') : '', 'mmHg'], ['Nadi', K.nadi, '/mnt'], ['Suhu', K.suhu, '°C'], ['Respirasi', K.respirasi, '/mnt'], ['Saturasi', K.saturasi, '%'], ['Berat', K.berat_badan, 'kg'], ['Tinggi', K.tinggi_badan, 'cm'], ['Lingkar perut', K.lingkar_perut, 'cm']].filter(function (x) { return x[1] && +x[1] !== 0; });
    var baris = function (id, judul, ket, merah) { return '<button type="button" class="pd-baris gj-aksi" id="' + id + '"><span><b' + (merah ? ' style="color:#b42335"' : '') + '>' + judul + '</b>' + (ket ? '<small>' + ket + '</small>' : '') + '</span>' + MS.ikon('panah') + '</button>'; };
    MK.kepala('Kunjungan', MK.kapan(K.visit_date, K.visit_time));
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0">' + MK.kartu(K.nama, [MK.gabung([K.nomor_rm ? MS.rm(K.nomor_rm) : '', K.patient_gender, MK.umur(K.patient_datebirth)]), K.patient_phone ? 'HP ' + K.patient_phone : ''])
      + MK.kolom([['Status', t[0]], ['No. antrean', K.visit_antrian || '-'], ['Poli', K.id_poli || '-'], ['Dokter', K.id_doctor || '-'], ['Penjamin', MK.gabung([K.provider_name || '-', +K.id_provider === 1 ? sumber(K) : ''])]])
      + '<div class="pk-dua">' + (s === 10 ? '<button type="button" class="utama" id="aCek">Check-in</button>' : '') + (K.visit_antrian && !batal ? '<button type="button" id="aTiket">Cetak tiket</button>' : '') + (batal ? '<button type="button" class="utama" id="aAktif">Aktifkan kembali</button>' : '') + '</div></section>'
      + MD.panel('Keluhan dan tanda vital', '<p class="gj-keluhan">' + (esc(K.anamnesa) || 'Keluhan belum diisi.') + '</p>' + (v.length ? '<div class="pr-vital">' + v.map(function (x) { return '<div><small>' + x[0] + '</small><b>' + esc(String(x[1]).replace('.', ',')) + '</b><i>' + x[2] + '</i></div>'; }).join('') + '</div>' : '<p class="pd-kosong">Tanda vital belum diisi.</p>'), batal ? '' : '<button type="button" class="pk-teks" id="aVital">' + (v.length ? 'Ubah' : 'Isi') + '</button>')
      + MD.panel('Tindakan', (batal || kunci ? '' : baris('aDokter', 'Ganti dokter', esc(K.id_doctor || '')) + baris('aWaktu', 'Ubah waktu kunjungan', esc(MK.kapan(K.visit_date, K.visit_time))))
        + (batal ? '' : baris('aDinkes', 'Kirim ke Dinas Kesehatan', 'Data kunjungan ke aplikasi Dinkes'))
        + (user.kelola.pasien && K.id_patient ? '<a class="pd-baris" href="pasien?pt=' + esc(K.id_patient) + '"><span><b>Data pasien</b><small>Identitas dan riwayat</small></span>' + MS.ikon('panah') + '</a>' : '')
        + (batal || kunci ? '' : baris('aBatal', 'Batalkan pendaftaran', '', true)))
      + (kunci ? '<p class="pk-ket">Pasien sudah dilayani. Dokter, waktu, dan pembatalan hanya bisa diubah admin.</p>' : '');
    var on = function (id, f) { if ($(id)) $(id).onclick = f; };
    on('aCek', checkin); on('aVital', vital); on('aDokter', dokter); on('aWaktu', waktu); on('aBatal', batalkan); on('aAktif', aktifkan); on('aDinkes', dinkes);
    on('aTiket', function () { MK.tiket({ no: K.visit_antrian, nama: K.nama, poli: K.id_poli, dokter: K.id_doctor, layanan: 'Pendaftaran Poliklinik' }); });
  }
  function beres(h) { MS.toast(h.pesan || 'Tersimpan.', 'ok'); ML.tutup(); lagi(); }

  function checkin() {
    var b = this;
    MS.tanya({ judul: 'Check-in pasien?', isi: (K.nama || 'Pasien') + ' masuk ke antrean ' + (K.id_poli || 'poli') + '.', ya: 'Check-in' }).then(function (ya) {
      if (!ya) return; b.disabled = true;
      MK.kirim(S + 'chackin.php', { data: { visit: K.visit_ID } }).then(function (h) { b.disabled = false; if (h.ok) beres(h); else MS.toast(h.pesan || 'Gagal check-in.', 'err'); });
    });
  }
  function vital() {
    var n = function (l, k, v, s) { return ML.isian(l, k, +v ? String(v).replace('.', ',') : '', { mode: 'decimal', isi: s, maks: 6 }); };
    ML.buka('Keluhan dan tanda vital', ML.area('Keluhan', 'keluhan', K.anamnesa || '', { baris: 3 }) + ML.dua(n('Sistole', 'sistole', K.sistole, 'mmHg'), n('Diastole', 'diastole', K.diastole, 'mmHg')) + ML.dua(n('Nadi', 'nadi', K.nadi, 'per menit'), n('Respirasi', 'respirasi', K.respirasi, 'per menit')) + ML.dua(n('Suhu', 'suhu', K.suhu, '°C'), n('Saturasi', 'saturasi', K.saturasi, '%'))
      + ML.dua(n('Tinggi badan', 'tinggi', K.tinggi_badan, 'cm'), n('Berat badan', 'berat', K.berat_badan, 'kg')) + n('Lingkar perut', 'lingkar_perut', K.lingkar_perut, 'cm') + ML.peringatan() + ML.tombol('Simpan'), function (F) {
      var v = ML.nilai(F), d = { id_visit: K.id_visit };
      Object.keys(v).forEach(function (k) { d[k] = k === 'keluhan' ? v[k] : v[k].replace(',', '.'); });
      if (!d.sistole !== !d.diastole) return ML.salah(F, d.sistole ? 'diastole' : 'sistole', 'Sistole dan diastole diisi berpasangan.');
      ML.proses(F, function () { return MK.kirim('../controller/visit/saveScreening.php', { json: d }); }, function () { beres({ pesan: 'Tanda vital tersimpan.' }); });
    }, true);
  }
  function dokter() {
    ML.buka('Ganti dokter', MD.rangka(1));
    MK.minta('../module/admin/get_dokter_bpjs.php').then(function (j) {
      if (!ML.terbuka()) return;
      var d = (j.data || []).filter(function (x) { return x.nmDokter !== K.id_doctor; });
      if (!d.length) { $('lLembarIsi').innerHTML = '<p class="pd-kosong">' + esc(j.success ? 'Tidak ada dokter lain yang aktif.' : j.message || 'Dokter gagal dimuat.') + '</p>'; return; }
      // dokter yang biasa di poli yang sama lebih dulu
      d.sort(function (a, b) { return (b.poli_list.indexOf(K.id_poli) >= 0) - (a.poli_list.indexOf(K.id_poli) >= 0); });
      ML.buka('Ganti dokter', '<p class="pk-ket" style="margin-top:0">Saat ini: ' + esc(K.id_doctor || '-') + '</p><div class="pdf-dokter gj-dokter">' + d.map(function (x) { return '<label><input type="radio" name="doctor_new" value="' + esc(x.kdDokter) + '"><span><b>' + esc(x.nmDokter) + '</b><small>' + esc(MK.gabung([x.nmPoli, x.menunggu ? x.menunggu + ' pasien menunggu' : 'tidak ada antrean'])) + '</small></span></label>'; }).join('') + '</div>' + ML.peringatan() + ML.tombol('Ganti dokter'), function (F) {
        var v = ML.nilai(F); if (!v.doctor_new) return ML.salah(F, '', 'Pilih dokter tujuan.');
        ML.proses(F, function () { return MK.kirim('../module/admin/serviceRescheduleDoctor.php', { data: { visit_id: K.id_visit, doctor_new: v.doctor_new } }); }, beres);
      });
    });
  }
  function waktu() {
    var h = MD.hariIni(), a = MD.geser(h, -7), b = MD.geser(h, 90);
    ML.buka('Ubah waktu kunjungan', ML.isian('Tanggal', 'visit_date', String(K.visit_date).slice(0, 10), { tipe: 'date', wajib: 1, atr: 'min="' + a + '" max="' + b + '"' }) + ML.isian('Jam', 'visit_time', String(K.visit_time || '').slice(0, 5), { tipe: 'time', wajib: 1 }) + ML.peringatan() + ML.tombol('Simpan'), function (F) {
      var v = ML.nilai(F);
      if (!v.visit_date || v.visit_date < a || v.visit_date > b) return ML.salah(F, 'visit_date', 'Tanggal antara 7 hari ke belakang dan 90 hari ke depan.');
      if (!v.visit_time) return ML.salah(F, 'visit_time', 'Isi jam kunjungan.');
      ML.proses(F, function () { return MK.kirim('../controller/visit/updateVisitTime.php', { json: { visit_ID: K.visit_ID, id_patient: K.id_patient, visit_date: v.visit_date, visit_time: v.visit_time } }); }, function () { beres({ pesan: 'Waktu kunjungan diubah.' }); });
    }, true);
  }
  function batalkan() {
    var b = this; b.disabled = true;
    MK.minta(S + 'cekBatalPendaftaran.php', { data: { novisit: K.visit_ID } }).then(function (j) {
      b.disabled = false;
      if (!j.success) return MS.toast(j.message || 'Gagal memeriksa kunjungan.', 'err');
      if (j.sudah_batal) { MS.toast('Kunjungan sudah dibatalkan.', 'ok'); return lagi(); }
      var k = j.klinis, bpjs = +K.id_provider === 1;
      ML.buka('Batalkan pendaftaran', '<p class="pk-ket" style="margin-top:0">' + esc(MK.gabung([K.nama, K.id_poli, K.visit_antrian ? 'antrean ' + K.visit_antrian : ''])) + (bpjs ? '. Pendaftaran di BPJS ikut dibatalkan.' : '') + '</p>'
        + (k.butuh_konfirmasi ? '<div class="pk-awas"><b>Kunjungan ini sudah punya data pemeriksaan:</b><br>' + k.rincian.map(esc).join('<br>') + '</div>' + ML.saklar('Tetap batalkan', '_yakin', false, 'Sudah dikoordinasikan dengan dokter atau perawat') : '')
        + ML.area('Alasan pembatalan', 'alasan', '', { wajib: 1, baris: 3, isi: 'Minimal 10 karakter', maks: 500 }) + ML.peringatan() + ML.tombol('Batalkan pendaftaran'), function (F) {
        var v = ML.nilai(F), d = { novisit: K.visit_ID, alasan: v.alasan, provider: K.id_provider || '', konfirmasi_klinis: k.butuh_konfirmasi ? 1 : 0 }, awas = '';
        if (k.butuh_konfirmasi && !v._yakin) return ML.salah(F, '', 'Aktifkan "Tetap batalkan" untuk melanjutkan.');
        if (v.alasan.length < 10) return ML.salah(F, 'alasan', 'Alasan minimal 10 karakter.');
        ML.proses(F, function () {
          return (bpjs ? MK.kirim('../controller/wsbpjs/batalAntrian.php', { data: d }) : Promise.resolve({ ok: true })).then(function (h) {
            if (!h.ok) return h; awas = (h.data && h.data.peringatan) || '';
            return MK.kirim(S + 'deletePendaftaran.php', { data: d });
          });
        }, function (h) {
          awas = MK.gabung([awas, h.data.peringatan], ' '); beres({ pesan: 'Pendaftaran dibatalkan.' });
          if (awas) MS.tanya({ judul: 'Periksa di BPJS', isi: awas, jenis: 'awas', ya: 'Mengerti', tidak: null });
        });
      }, true);
    });
  }
  function aktifkan() {
    ML.buka('Aktifkan kembali', '<p class="pk-ket" style="margin-top:0">Kunjungan kembali aktif di Medisafe.' + (+K.id_provider === 1 ? ' Pendaftaran di BPJS tidak dibuat ulang.' : '') + '</p>' + ML.area('Alasan', 'alasan', '', { wajib: 1, baris: 3, isi: 'Minimal 10 karakter', maks: 500 }) + ML.peringatan() + ML.tombol('Aktifkan kembali'), function (F) {
      var v = ML.nilai(F); if (v.alasan.length < 10) return ML.salah(F, 'alasan', 'Alasan minimal 10 karakter.');
      ML.proses(F, function () { return MK.kirim(S + 'aktifkanKembaliPendaftaran.php', { data: { novisit: K.visit_ID, alasan: v.alasan } }); }, beres);
    }, true);
  }
  function dinkes() {
    var b = this;
    function jalan(aksi) {
      b.disabled = true; MS.toast(aksi === 'kirim' ? 'Mengirim ke Dinkes…' : 'Mengecek status…');
      MK.minta('../controller/visit/dinkesKirimController', { data: { aksi: aksi, visit: K.visit_ID } }).then(function (j) {
        b.disabled = false; var h = j.hasil || {}, ok = j.status === 'success' && !/gagal|error/i.test(h.status || '');
        MS.tanya({ judul: aksi === 'cek' ? 'Status di Dinkes' : ok ? 'Hasil pengiriman' : 'Belum terkirim', isi: h.message || j.message || 'Tidak ada keterangan dari server.', jenis: ok ? '' : 'awas', ya: 'Tutup', tidak: null });
      });
    }
    ML.buka('Dinas Kesehatan', '<p class="pk-ket" style="margin-top:0">Data kunjungan ' + esc(K.nama) + ' dikirim ke aplikasi Dinas Kesehatan.</p><button type="button" class="m-btn pm-btn" id="kDk">Kirim data</button><button type="button" class="pk-tombol" id="cDk">Cek status pengiriman</button>');
    $('kDk').onclick = function () { ML.tutup(); jalan('kirim'); }; $('cDk').onclick = function () { ML.tutup(); jalan('cek'); };
  }

  R = MK.mulai({
    menu: 'kunjungan', tolak: 'Akun Anda tidak punya akses ke daftar kunjungan. Hubungi admin klinik.', izin: function (u) { return u.kelola && u.kelola.daftar && !u.kelola.daftar.kios && u.kelola.daftar; },
    gambar: function (q, u, a) { user = u; A = a; admin = ['admin', 'superadmin', 'administrator'].indexOf(u.role) >= 0; urut++; if (q.get('no')) rincian(q.get('no')); else { K = null; daftar(); } }
  });
})();
