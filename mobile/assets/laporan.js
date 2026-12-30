// Laporan mobile: pusat laporan + tampilan tiap laporan. Data, Excel & cetak dari endpoint yang sama dengan laporan web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
  var ang = MD.ang, rp = MD.rp, rpP = MD.rpP, pc = MD.pc, tgl = MD.tgl, batang = MD.batang, panel = MD.panel, kosong = MD.kosong, BLN = MD.BLN;
  var BIRU = '#51ade5', ABU = '#9aa8b6', BATAS = 40;
  var CT = '../controller/report/', RP = '../module/report/';

  // ---------- pembantu definisi laporan ----------
  function objek(j) { return (j.data || []).map(function (b) { var o = {}; j.kolom.forEach(function (k, i) { o[k] = b[i]; }); return o; }); }
  function teks(a) { return (a || []).filter(function (x) { return x && x !== '-'; }).map(function (x) { return [x, x]; }); }
  function prov(a) { return (a || []).map(function (x) { return [x.id_provider != null ? x.id_provider : x.id, x.provider_name || x.nama]; }); }
  function gab() { return [].slice.call(arguments).filter(function (x) { return x != null && x !== '' && x !== '-'; }).join(', '); }
  function wkt(t, j) { return (t ? tgl(t) : '') + (j ? ' ' + String(j).slice(0, 5) : ''); }
  function jk(g) { return g === 'L' ? 'Laki-laki' : g === 'P' ? 'Perempuan' : ''; }
  // blok batang: [{nama, jumlah}] -> baris; uang: tampilkan rupiah
  function blok(judul, a, o) {
    o = o || {}; a = a || [];
    var k = o.k || 'jumlah', maks = Math.max.apply(null, a.map(function (x) { return +x[k] || 0; }).concat([1])), tot = o.total || a.reduce(function (s, x) { return s + (+x[k] || 0); }, 0);
    return panel(judul, (o.ket ? '<p class="pd-ket">' + o.ket + '</p>' : '') + MD.daftarBatang(a.map(function (x) {
      return batang(o.nama ? o.nama(x) : x.nama, +x[k] || 0, maks, o.uang ? rpP(x[k]) : ang(x[k]), o.kecil ? o.kecil(x) : pc(+x[k] || 0, tot));
    }), o.pesan || 'Tidak ada data pada periode ini.'));
  }
  function hitung(rows, k) {
    var n = {};
    rows.forEach(function (x) { var v = x[k] || 'Tidak diisi'; n[v] = (n[v] || 0) + 1; });
    return Object.keys(n).map(function (v) { return { nama: v, jumlah: n[v] }; }).sort(function (a, b) { return b.jumlah - a.jumlah; });
  }
  function jumlah(a, k) { return a.reduce(function (s, x) { return s + (+x[k] || 0); }, 0); }
  function tren(a, v, w, t) { return (a || []).map(function (x) { return { t: x[t || 't'], v: typeof v === 'function' ? v(x) : +x[v] || 0, w: w ? +x[w] || 0 : 0 }; }); }
  var KELAMIN = [['pria', 'Laki-laki'], ['wanita', 'Perempuan']];
  var RESEP = { 0: ['Draf dokter', ''], 1: ['Menunggu', 'kuning'], 2: ['Disiapkan', 'kuning'], 3: ['Selesai', 'hijau'] };
  var ED = { kadaluarsa: ['Kedaluwarsa', 'merah'], kritis: ['≤ 30 hari', 'merah'], waspada: ['31–90 hari', 'kuning'], perhatian: ['91–180 hari', 'kuning'], aman: ['> 180 hari', 'hijau'], tanpa_ed: ['Tanpa tanggal', ''] };

  /*
   * Definisi laporan: nama, ket, ikon, grup, api, tglKunci [dari, sampai], maks (hari), awal (periode awal), tetap (parameter tetap)
   *  saring(j, rows)  -> [{ k, label, isi: [[nilai, teks]], semua: teks|null, lokal: fn(row, nilai) }]   lokal = disaring di HP seperti di web
   *  angka(j, rows)   -> [[label, nilai, keterangan]]        tren(j) -> { judul, v, w, uang, data: [{t, v, w}] }
   *  bagian(j, rows)  -> html panel                          rows(j) -> baris rincian
   *  item(x)          -> [judul, keterangan, kanan, kelas]   rinci(x, j) -> [[label, nilai]]      lanjut(x) -> { judul, url, baris(j) }
   *  excel: url+param cetak: [[label, url, param]]
   */
  var L = {
    kunjungan: {
      nama: 'Detail kunjungan', ket: 'Keluhan, tanda vital, diagnosa, dan obat', ikon: 'dokumen', grup: 'Pelayanan', api: CT + 'kunjunganDetailController.php', tetap: { opsi: 1 }, tglKunci: ['from', 'to'], maks: 31, awal: 'hari',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'status', label: 'Status', isi: [['selesai', 'Selesai'], ['proses', 'Dalam proses'], ['batal', 'Batal']], semua: 'Semua kecuali batal' }, { k: 'poli', label: 'Poli', isi: teks(o.poli) }, { k: 'dokter', label: 'Dokter', isi: teks(o.dokter) }, { k: 'penjamin', label: 'Penjamin', isi: prov(o.penjamin) }]; },
      angka: function (j) { var r = j.ringkasan; return [['Kunjungan', ang(r.kunjungan), ang(r.pasien) + ' pasien'], ['Peserta BPJS', ang(r.bpjs), pc(r.bpjs, r.kunjungan)], ['Diagnosa terisi', pc(r.diagnosa, r.kunjungan), ang(r.diagnosa) + ' kunjungan'], ['Tanda vital terisi', pc(r.ttv, r.kunjungan), ang(r.ttv) + ' kunjungan']]; },
      catatan: function (j) { return j.data_total > j.data.length ? 'Rincian dan grafik memuat ' + ang(j.data.length) + ' dari ' + ang(j.data_total) + ' kunjungan (yang terbaru). Excel berisi semuanya.' : ''; },
      bagian: function (j, r) { return blok('Per poli', hitung(r, 'poli')) + blok('Per dokter', hitung(r, 'dokter')) + blok('Penjamin', hitung(r, 'penjamin')); },
      rows: function (j) { return j.data.slice().reverse(); },
      item: function (x) { return [x.pasien, gab(wkt(x.tanggal, x.jam), x.poli, x.diagnosa.split('\n')[0]), x.status, /selesai/i.test(x.status) ? 'hijau' : /batal/i.test(x.status) ? 'merah' : 'kuning']; },
      rinci: function (x) {
        var ttv = [['TD', x.td], ['Nadi', x.nadi], ['Napas', x.rr], ['Suhu', x.suhu], ['SpO2', x.spo2], ['BB', x.bb], ['TB', x.tb], ['Lingkar perut', x.lp], ['IMT', x.imt]].filter(function (t) { return t[1]; }).map(function (t) { return t[0] + ' ' + t[1]; }).join('\n');
        return [['Waktu', wkt(x.tanggal, x.jam)], ['Status', x.status], ['Nomor RM', x.nomor_rm], ['Jenis kelamin, usia', gab(x.jk, x.usia)], ['Nomor BPJS', x.bpjs], ['Poli', x.poli], ['Dokter', x.dokter], ['Penjamin', x.penjamin], ['Jenis layanan', x.jenis], ['Keluhan', x.keluhan], ['Riwayat sekarang', x.rps], ['Riwayat dahulu', x.rpd], ['Alergi', x.alergi], ['Pemeriksaan fisik', x.pemeriksaan_fisik], ['Tanda vital', ttv], ['Diagnosa', x.diagnosa], ['Diagnosa sekunder', x.diagnosa_sekunder], ['Obat', x.obat], ['Terapi', x.terapi], ['Tindak lanjut', x.tindak_lanjut]];
      },
      excel: RP + 'export_kunjungan_detail.php'
    },
    appointment: {
      nama: 'Appointment', ket: 'Pendaftaran, status, dan jam ramai', ikon: 'kalender', grup: 'Pelayanan', api: CT + 'appointmentController.php', tglKunci: ['fromDate', 'toDate'], maks: 366, awal: 'hari',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'status', label: 'Status', isi: [['selesai', 'Selesai'], ['proses', 'Dalam proses'], ['booking', 'Belum check-in'], ['batal', 'Batal']] }, { k: 'poli', label: 'Poli', isi: teks(o.poli) }, { k: 'doctor', label: 'Dokter', isi: teks(o.dokter) }, { k: 'provider', label: 'Penjamin', isi: prov(o.provider) }, { k: 'gender', label: 'Jenis kelamin', isi: KELAMIN }]; },
      angka: function (j) { var r = j.ringkasan; return [['Appointment', ang(r.total), ang(r.pasien_unik) + ' pasien'], ['Selesai', ang(r.rate_selesai) + '%', ang(r.status.selesai) + ' kunjungan'], ['Batal', ang(r.status.batal), ang(r.rate_batal) + '% dari total'], ['Rata-rata per hari', ang(r.rata_hari), r.status.booking ? ang(r.status.booking) + ' belum check-in' : 'tanpa yang batal']]; },
      tren: function (j) { return { v: 'Appointment', w: 'Batal', data: tren(j.ringkasan.tren, function (x) { return x.selesai + x.proses + x.booking; }, 'batal') }; },
      bagian: function (j) { var r = j.ringkasan; return blok('Per poli', r.poli) + blok('Per dokter', r.dokter) + blok('Penjamin', r.bayar) + blok('Jam kunjungan', r.jam, { nama: function (x) { return MD.dua(x.jam) + '.00'; } }); },
      rows: objek,
      item: function (x) { return [x.nama || '-', gab(wkt(x.tanggal, x.jam), x.poli, x.dokter), x.status_label, { selesai: 'hijau', batal: 'merah' }[x.grup] || 'kuning']; },
      rinci: function (x) { return [['Waktu', wkt(x.tanggal, x.jam)], ['Status', x.status_label], ['Jenis kelamin', jk(x.gender)], ['NIK', x.nik], ['Nomor BPJS', x.noKartu], ['Poli', x.poli], ['Dokter', x.dokter], ['Penjamin', x.bayar]]; },
      excel: RP + 'export_appointment.php', cetak: [['Ringkasan', RP + 'print_appointment.php', { isi: 'ringkasan' }], ['Lengkap dengan daftar pasien', RP + 'print_appointment.php', { isi: 'lengkap' }]]
    },
    diagnosis: {
      nama: 'Diagnosis ICD-10', ket: 'Penyakit terbanyak dan daftar pasiennya', ikon: 'stetoskop', grup: 'Pelayanan', api: CT + 'topDiagnosisController.php', tglKunci: ['fromDate', 'toDate'], maks: 366, awal: 'bulan',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'jenis', label: 'Diagnosis dihitung', isi: [['semua', 'Utama dan sekunder']], semua: 'Utama saja' }, { k: 'poli', label: 'Poli', isi: teks(o.poli) }, { k: 'doctor', label: 'Dokter', isi: teks(o.dokter) }, { k: 'provider', label: 'Penjamin', isi: prov(o.provider) }, { k: 'gender', label: 'Jenis kelamin', isi: KELAMIN }]; },
      angka: function (j) { var r = j.ringkasan; return [['Terdiagnosis', ang(r.terdiagnosis), 'dari ' + ang(r.kunjungan) + ' kunjungan'], ['Tanpa diagnosis', ang(r.tanpa_diagnosis), ang(r.pct_tanpa) + '% kunjungan'], ['Jenis diagnosis', ang(r.kode_unik), 'kode berbeda'], ['Porsi 10 teratas', ang(r.pct_top10) + '%', ang(r.top10) + ' diagnosis']]; },
      bagian: function (j) { return blok('10 diagnosis teratas', j.data.slice(0, 10), { k: 'total_visits', nama: function (x) { return x.icd_code + ' ' + x.diagnosis_name; }, kecil: function (x) { return ang(x.pct) + '%'; } }) + blok('Kelompok penyakit', j.ringkasan.bab); },
      rows: function (j) { return j.data; },
      item: function (x) { return [x.icd_code + ' ' + x.diagnosis_name, ang(x.pasien) + ' pasien, ' + ang(x.laki) + ' laki-laki, ' + ang(x.perempuan) + ' perempuan', ang(x.total_visits), '']; },
      rinci: function (x) { return [['Peringkat', x.rank], ['Jumlah', ang(x.total_visits) + ' (' + ang(x.pct) + '%)'], ['Utama', ang(x.utama)], ['Sekunder', ang(x.sekunder)], ['Kelompok', x.bab_nama]]; },
      lanjut: function (x) { return { judul: 'Pasien', url: CT + 'topDiagnosisController.php', q: { action: 'patients', icd_code: x.icd_code }, baris: function (y) { return [y.patient_name, gab(tgl(y.visit_date), MS.rm(y.nomor_rm), y.poli, y.doctor_name), y.peran === 'Sekunder' ? 'Sekunder' : '', '']; } }; },
      excel: CT + 'topDiagnosisController.php', excelQ: { format: 'excel' }, cetak: [['10 diagnosis teratas', CT + 'topDiagnosisController.php', { format: 'print', isi: 'top10' }], ['Semua diagnosis', CT + 'topDiagnosisController.php', { format: 'print', isi: 'semua' }]]
    },
    prosedur: {
      nama: 'Tindakan', ket: 'Jumlah tindakan, pendapatan, dan fee dokter', ikon: 'tindakan', grup: 'Pelayanan', api: CT + 'prosedurController.php', tglKunci: ['fromDate', 'toDate'], maks: 366, awal: 'bulan',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'kategori', label: 'Kategori', isi: teks(o.kategori) }, { k: 'poli', label: 'Poli', isi: teks(o.poli) }, { k: 'doctor', label: 'Dokter', isi: teks(o.dokter) }, { k: 'provider', label: 'Penjamin', isi: prov(o.provider) }]; },
      angka: function (j) { var r = j.ringkasan; return [['Pendapatan', rpP(r.total), 'diskon ' + rpP(r.diskon)], ['Tindakan', ang(r.qty), ang(r.jenis) + ' jenis'], ['Fee dokter', rpP(r.fee_dokter), 'perawat dan admin ' + rpP(r.fee_perawat + r.fee_admin)], ['Kunjungan bertindakan', ang(r.kunjungan_tindakan), ang(r.pct_kunjungan) + '% dari kunjungan']]; },
      catatan: function (j) { var r = j.ringkasan; return r.tanpa_tarif ? ang(r.tanpa_tarif) + ' tindakan belum ada di master tarif, jadi fee-nya terhitung 0: ' + r.tanpa_tarif_item.join(', ') + '.' : ''; },
      tren: function (j) { return { v: 'Pendapatan', uang: true, data: tren(j.ringkasan.tren, 'total') }; },
      bagian: function (j) { var r = j.ringkasan; return blok('Tindakan terbanyak', r.items.slice(0, 15), { k: 'qty', nama: function (x) { return x.item; }, kecil: function (x) { return rpP(x.total); } })
        + blok('Per dokter', r.dokter, { k: 'total', uang: true, nama: function (x) { return x.dokter; }, kecil: function (x) { return 'fee ' + rpP(x.fee_dokter); } }) + blok('Kategori', r.kategori, { uang: true }) + blok('Penjamin', r.bayar, { uang: true }) + blok('Per poli', r.poli, { uang: true }); },
      rows: objek,
      item: function (x) { return [x.item, gab(wkt(x.tanggal, x.jam), x.nama, x.dokter), rp(x.total), '']; },
      rinci: function (x) { return [['Waktu', wkt(x.tanggal, x.jam)], ['Pasien', x.nama], ['Nomor RM', x.rm], ['Dokter', x.dokter], ['Poli', x.poli], ['Penjamin', x.bayar], ['Kategori', x.kategori], ['Jumlah', ang(x.qty)], ['Harga', rp(x.harga)], ['Diskon', x.diskon ? rp(x.diskon) : ''], ['Total', rp(x.total)], ['Fee dokter', rp(x.fee_dokter)], ['Fee perawat', rp(x.fee_perawat)], ['Fee admin', rp(x.fee_admin)]]; },
      excel: RP + 'export_prosedur.php', cetak: [['Ringkasan', CT + 'prosedurController.php', { format: 'print', isi: 'ringkasan' }], ['Rekap per tindakan dan dokter', CT + 'prosedurController.php', { format: 'print', isi: 'rekap' }], ['Lengkap dengan transaksi', CT + 'prosedurController.php', { format: 'print', isi: 'detail' }]]
    },
    ranap: {
      nama: 'Rawat inap', ket: 'Lama rawat, keterisian bed, dan pasien pulang', ikon: 'bed', grup: 'Pelayanan', api: CT + 'ranapController.php', tglKunci: ['fromDate', 'toDate'], maks: 366, awal: 'bulan',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'status', label: 'Status', isi: [['belum', 'Belum diperiksa'], ['dirawat', 'Dirawat'], ['pulang', 'Pulang']] }, { k: 'room', label: 'Kamar', isi: (o.kamar || []).map(function (x) { return [x.id_room, x.room_name]; }) }, { k: 'doctor', label: 'Dokter', isi: teks(o.dokter) }, { k: 'provider', label: 'Penjamin', isi: prov(o.provider) }]; },
      angka: function (j) { var r = j.ringkasan; return [['Pasien masuk', ang(r.total), ang(r.status.pulang) + ' sudah pulang'], ['Sedang dirawat', ang(r.sedang_dirawat), 'saat ini'], ['Rata-rata lama rawat', ang(r.alos) + ' hari', 'median ' + ang(r.los_median) + ' hari'], ['Keterisian bed', r.bor == null ? '–' : ang(r.bor) + '%', ang(r.bed) + ' bed']]; },
      tren: function (j) { return { v: 'Masuk', w: 'Pulang', data: tren(j.ringkasan.tren, 'masuk', 'pulang') }; },
      bagian: function (j) { var r = j.ringkasan; return blok('Kondisi pulang', r.kondisi) + blok('Lama rawat', r.los_bin) + blok('Kamar', r.kamar) + blok('Diagnosis terbanyak', r.diagnosa, { nama: function (x) { return x.kode + ' ' + x.nama; } }) + blok('Per dokter', r.dokter) + blok('Penjamin', r.bayar) + blok('Kelompok umur', r.umur, { nama: function (x) { return x.nama === '-' ? 'Tidak diketahui' : x.nama + ' tahun'; } }); },
      rows: objek,
      item: function (x) { return [x.nama || '-', gab('Masuk ' + tgl(x.masuk), x.kamar, x.dokter), { belum: 'Belum diperiksa', dirawat: 'Dirawat', pulang: 'Pulang' }[x.status] || x.status, x.status === 'pulang' ? 'hijau' : 'kuning']; },
      rinci: function (x) { return [['Masuk', wkt(x.masuk, x.jam)], ['Pulang', x.pulang ? wkt(x.pulang, x.jam_pulang) : 'Belum'], ['Lama rawat', x.los != null ? ang(x.los) + ' hari' : x.los_valid ? '' : 'Tanggal pulang tidak valid'], ['Nomor RM', x.rm], ['Jenis kelamin, usia', gab(jk(x.gender), x.umur != null ? x.umur + ' tahun' : '')], ['NIK', x.nik], ['Nomor BPJS', x.noKartu], ['Kamar', gab(x.kamar, x.bed)], ['Kelas', x.kelas], ['Dokter', x.dokter], ['Diagnosis', x.diagnosa], ['Penjamin', x.bayar], ['Catatan CPPT', ang(x.cppt)], ['Kondisi pulang', x.kondisi], ['Cara keluar', x.cara_keluar]]; },
      excel: RP + 'export_ranap.php', cetak: [['Ringkasan', RP + 'print_ranap.php', { isi: 'ringkasan' }], ['Lengkap dengan daftar pasien', RP + 'print_ranap.php', { isi: 'lengkap' }]]
    },
    rujukan: {
      nama: 'Rujukan', ket: 'Tujuan, spesialis, dan diagnosis rujukan', ikon: 'rs', grup: 'Pelayanan', api: CT + 'rujukanController.php', tglKunci: ['fromDate', 'toDate'], maks: 366, awal: 'bulan',
      saring: function (j) { var o = j.opsi || {}, n = o.jenis || {}; return [{ k: 'jenis', label: 'Jenis rujukan', isi: Object.keys(n).map(function (k) { return [k, n[k]]; }) }, { k: 'poli', label: 'Poli', isi: teks(o.poli) }, { k: 'doctor', label: 'Dokter', isi: teks(o.dokter) }]; },
      angka: function (j) { var r = j.ringkasan; return [['Rujukan', ang(r.total), ang(r.pasien) + ' pasien'], ['Rasio rujukan', r.rasio == null ? '–' : ang(r.rasio) + '%', 'dari ' + ang(r.kunjungan) + ' kunjungan']]; },
      catatan: function (j) { var r = j.ringkasan; return r.total && r.tujuan_tercatat < r.total ? ang(r.total - r.tujuan_tercatat) + ' rujukan belum mencatat faskes tujuan.' : ''; },
      tren: function (j) { return { v: 'Rujukan', data: tren(j.ringkasan.tren, 'n') }; },
      bagian: function (j) { var r = j.ringkasan; return blok('Jenis rujukan', r.jenis.filter(function (x) { return x.jumlah; })) + blok('Faskes tujuan', r.faskes) + blok('Spesialis', r.spesialis) + blok('Diagnosis', r.diagnosa) + blok('Per dokter', r.dokter) + blok('Per poli', r.poli); },
      rows: objek,
      item: function (x) { return [x.nama || '-', gab(tgl(x.tanggal), x.tujuan || 'tujuan belum dicatat', x.spesialis), x.diag_kode || '', '']; },
      rinci: function (x) { return [['Tanggal', wkt(x.tanggal, x.jam)], ['Jenis', x.jenis_label], ['Tujuan', x.tujuan || x.kdppk], ['Spesialis', x.spesialis], ['Rencana berkunjung', x.rencana && /^\d{4}-/.test(x.rencana) ? tgl(x.rencana) : x.rencana], ['Diagnosis', gab(x.diag_kode, x.diag_nama)], ['Nomor RM', x.rm], ['Jenis kelamin, usia', gab(jk(x.gender), x.umur != null && x.umur !== '' ? x.umur + ' tahun' : '')], ['Nomor BPJS', x.noKartu], ['Poli', x.poli], ['Dokter', x.dokter], ['Penjamin', x.bayar], ['Nomor kunjungan', x.no_kunjungan], ['Catatan', x.catatan]]; },
      excel: RP + 'export_rujukan.php'
    },
    lb1: {
      nama: 'LB1 Puskesmas', ket: 'Data kesakitan bulanan', ikon: 'grafik', grup: 'Pelayanan', api: CT + 'lb1Controller.php', bulanan: true,
      saring: function (j) { return [{ k: 'unit', label: 'Unit', isi: [['induk', 'Puskesmas induk']].concat((j.unit || []).map(function (u) { return [u.id, u.nama]; })), semua: 'Induk dan jejaring' }, { k: 'jenis', label: 'Diagnosis dihitung', isi: [['utama', 'Utama saja']], semua: 'Utama dan sekunder' }, { k: 'kelompok', label: 'Kelompok', isi: [['kategori', 'Kategori ICD (3 karakter)']], semua: 'Kode ICD-10' }]; },
      angka: function (j) { var r = j.ringkasan; return [['Diagnosis', ang(r.diagnosis), ang(r.kunjungan) + ' kunjungan'], ['Pasien', ang(r.pasien), 'pasien unik'], ['Kasus baru', ang(r.baru), pc(r.baru, r.diagnosis)], ['Kasus lama', ang(r.lama), pc(r.lama, r.diagnosis)]]; },
      catatan: function (j) { var r = j.ringkasan, a = []; if (r.tanpa_umur) a.push(ang(r.tanpa_umur) + ' kunjungan tanpa tanggal lahir'); if (r.tanpa_jk) a.push(ang(r.tanpa_jk) + ' kunjungan tanpa jenis kelamin'); return a.length ? a.join(' dan ') + ' tidak masuk kolom umur atau L/P.' : ''; },
      bagian: function (j) {
        var t = j.total.umur.map(function (u, i) { return { nama: j.umur[i], jumlah: u.L + u.P }; });
        return blok('Penyakit terbanyak', j.baris.slice().sort(function (a, b) { return b.jumlah - a.jumlah; }).slice(0, 15), { nama: function (x) { return x.kode + ' ' + (x.nama || ''); } }) + blok('Kasus baru menurut umur', t.filter(function (x) { return x.jumlah; }));
      },
      rows: function (j) { return j.baris; },
      item: function (x) { return [x.kode + ' ' + (x.nama || '(nama tidak ditemukan)'), ang(jml(x.baru)) + ' baru, ' + ang(jml(x.lama)) + ' lama', ang(x.jumlah), '']; },
      rinci: function (x, j) { return [['Total', ang(x.jumlah)], ['Kasus baru', 'Laki-laki ' + x.baru.L + ', perempuan ' + x.baru.P], ['Kasus lama', 'Laki-laki ' + x.lama.L + ', perempuan ' + x.lama.P], ['Kelompok', x.bab]].concat(x.umur.map(function (u, i) { return ['Umur ' + j.umur[i], u.L + u.P ? 'Laki-laki ' + u.L + ', perempuan ' + u.P : '']; })); },
      excel: CT + 'lb1Controller.php', excelQ: { format: 'excel' }, cetak: [['Formulir LB1', CT + 'lb1Controller.php', { format: 'print' }]]
    },
    resep: {
      nama: 'Pelayanan resep', ket: 'Status resep, obat terbanyak, dan nilainya', ikon: 'resep', grup: 'Farmasi', api: CT + 'resepController.php', tglKunci: ['from', 'to'], maks: 92, awal: 'hari',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'status', label: 'Status', isi: [['0', 'Draf dokter'], ['proses', 'Dalam proses'], ['1', 'Menunggu'], ['2', 'Disiapkan'], ['3', 'Selesai']] }, { k: 'jenis', label: 'Jenis resep', isi: teks((j.grup || {}).jenis ? j.grup.jenis.map(function (x) { return x.nama; }) : []) }, { k: 'penjamin', label: 'Penjamin', isi: prov(o.penjamin) }, { k: 'dokter', label: 'Dokter', isi: teks(o.dokter) }]; },
      angka: function (j) { var r = j.ringkasan; return [['Resep', ang(r.resep), ang(r.pasien) + ' pasien'], ['Selesai', ang(r.selesai), ang(r.proses) + ' dalam proses, ' + ang(r.draf) + ' draf'], ['Nilai obat', rpP(r.nilai), rpP(r.nilai_diserahkan) + ' sudah diserahkan'], ['Item per resep', ang(r.rata_item), 'rata-rata ' + rpP(r.rata_nilai)]]; },
      catatan: function (j) { return j.data_total > j.data.length ? 'Daftar memuat ' + ang(j.data.length) + ' resep terbaru dari ' + ang(j.data_total) + '. Excel berisi semuanya.' : ''; },
      tren: function (j) { return { v: 'Resep', data: tren(j.harian, 'resep', null, 'tanggal') }; },
      bagian: function (j) {
        var resep = { k: 'resep', kecil: function (x) { return rpP(x.nilai); } }, g = j.grup;
        return blok('Obat terbanyak', j.obat_qty, { k: 'qty', kecil: function (x) { return x.satuan || 'item'; } }) + blok('Nilai obat terbesar', j.obat_nilai, { k: 'nilai', uang: true, kecil: function (x) { return ang(x.qty) + ' ' + (x.satuan || 'item'); } })
          + blok('Status', g.status, resep) + blok('Per dokter', g.dokter, resep) + blok('Per poli', g.poli, resep) + blok('Penjamin', g.penjamin, resep) + blok('Jenis resep', g.jenis, resep);
      },
      rows: function (j) { return j.data.slice().reverse(); },
      item: function (x) { return [x.pasien, gab(wkt(x.tanggal, x.jam), x.nomor, x.dokter), x.status_label, (RESEP[x.status] || ['', ''])[1]]; },
      rinci: function (x) { return [['Nomor resep', x.nomor], ['Waktu', wkt(x.tanggal, x.jam)], ['Status', x.status_label], ['Nomor RM', x.nomor_rm], ['Dokter', x.dokter], ['Poli', x.poli], ['Penjamin', x.penjamin], ['Jenis', gab(x.jenis, x.racikan)], ['Jumlah', ang(x.item) + ' item, ' + ang(x.qty) + ' satuan'], ['Nilai', rp(x.nilai)]]; },
      excel: RP + 'export_resep.php', cetak: [['Rekap', RP + 'print_resep.php', { rincian: 0 }], ['Rekap dengan daftar resep', RP + 'print_resep.php', { rincian: 1 }]]
    },
    farmasi: {
      nama: 'Stok farmasi', ket: 'Stok masuk, keluar, akhir, dan nilainya', ikon: 'stok', grup: 'Farmasi', api: CT + 'farmasiController.php', tglKunci: ['fromDate', 'toDate'], maks: 366, awal: 'bulan',
      saring: function (j, r) { return [{ k: 'status', label: 'Status stok', isi: teks(['Habis', 'Di Bawah Minimum', 'Di Atas Maksimum', 'Normal']), lokal: function (x, v) { return x.status_stock === v; } }, { k: 'kategori', label: 'Kategori', isi: teks(hitung(r.filter(function (x) { return x.pharmacy_category; }), 'pharmacy_category').map(function (x) { return x.nama; }).sort()), lokal: function (x, v) { return String(x.pharmacy_category || '').trim() === v.trim(); } }]; },
      saringKet: 'Status dan kategori menyaring tab Rincian, Excel, dan cetak.',
      angka: function (j) { var r = j.ringkasan, d = j.dashboard; return [['Nilai stok', rpP(r.nilai_stok), ang(r.total_item) + ' obat'], ['Obat keluar', ang(r.stok_keluar), 'senilai ' + rpP(r.nilai_keluar)], ['Habis', ang(r.habis), ang(r.minimum) + ' di bawah minimum'], ['Stok masuk', ang(r.stok_masuk), 'penerimaan barang'], ['Segera habis', ang(d.kritis_jumlah), 'cukup kurang dari 7 hari'], ['Tidak bergerak', ang(d.mati), 'senilai ' + rpP(d.mati_nilai)]]; },
      catatan: function (j) { var d = j.dashboard, a = []; if (d.negatif) a.push(ang(d.negatif) + ' obat stoknya minus, periksa data penerimaannya'); if (d.ed_lewat) a.push(ang(d.ed_lewat) + ' batch sudah lewat kedaluwarsa'); return a.length ? a.join('. ') + '.' : ''; },
      tren: function (j) { return { v: 'Keluar', w: 'Masuk', data: tren(j.dashboard.tren, 'keluar', 'masuk') }; },
      bagian: function (j) {
        var d = j.dashboard;
        return blok('Obat keluar terbanyak', d.top_keluar, { k: 'keluar', kecil: function (x) { return x.satuan === '-' ? '' : x.satuan; } }) + blok('Nilai keluar terbesar', d.top_nilai, { k: 'nilai', uang: true, kecil: function (x) { return ang(x.keluar) + ' keluar'; } })
          + panel('Segera habis', d.kritis.length ? d.kritis.map(function (x) { return MD.baris(x.nama, 'Stok ' + ang(x.stok_akhir), ang(x.hari_stok) + ' hari lagi', x.hari_stok < 3 ? 'merah' : 'kuning'); }).join('') : kosong('Tidak ada obat yang segera habis.'))
          + blok('Kategori obat', d.kategori, { uang: true })
          + (d.mati_top.length ? panel('Stok tidak bergerak', d.mati_top.map(function (x) { return MD.baris(x.nama, 'Stok ' + ang(x.stok_akhir), rpP(x.nilai_stok)); }).join('')) : '');
      },
      rows: function (j) { return j.data; },
      item: function (x) { return [x.pharmacy_name_generic, gab('Masuk ' + ang(x.stok_masuk), 'keluar ' + ang(x.stok_keluar), x.status_stock === 'Normal' ? '' : x.status_stock.toLowerCase()), ang(x.stok_akhir) + ' ' + satuan(x.pharmacy_unit), x.status_code === 'habis' ? 'merah' : x.status_code === 'minimum' ? 'kuning' : '']; },
      rinci: function (x) { return [['Status', x.status_stock], ['Nama dagang', x.pharmacy_name_trade], ['Kode', x.pharmacy_code], ['Kategori', x.pharmacy_category], ['Satuan', x.pharmacy_unit], ['Stok awal', ang(x.stok_awal)], ['Masuk', ang(x.stok_masuk)], ['Keluar', ang(x.stok_keluar)], ['Stok akhir', ang(x.stok_akhir)], ['Stok saat ini', ang(x.stok_saat_ini)], ['Batas minimum', +x.stok_min ? ang(x.stok_min) : ''], ['Batas maksimum', +x.stok_max ? ang(x.stok_max) : ''], ['Cukup untuk', x.hari_stok != null ? ang(x.hari_stok) + ' hari' : ''], ['Nilai stok', rp(x.nilai_stok)], ['Nilai keluar', rp(x.nilai_keluar)]]; },
      excel: RP + 'export_farmasi.php', cetak: [['Laporan stok', RP + 'print_farmasi.php', {}]]
    },
    usage: {
      nama: 'Pemakaian obat pasien', ket: 'Obat yang dipakai dan siapa penerimanya', ikon: 'pil', grup: 'Farmasi', api: '../controller/pharmacy/pharmacyUsageController.php', tetap: { action: 'ranking' }, tambahan: { action: 'kelompok' }, tglKunci: ['from', 'to'], maks: 366, awal: 'bulan',
      angka: function (j) { var s = j.summary; return [['Nilai obat', rpP(s.nominal), rpP(s.nilai_per_resep) + ' per resep'], ['Obat keluar', ang(s.total_qty), ang(s.jml_obat) + ' jenis obat'], ['Resep', ang(s.jml_resep), ang(s.resep_per_hari) + ' per hari'], ['Kunjungan', ang(s.jml_kunjungan), ang(s.item_per_resep) + ' item per resep']]; },
      tren: function (j) { return { v: 'Obat keluar', data: tren(j.dashboard.tren, 'qty', null, 'nama') }; },
      bagian: function (j) {
        var t = j._tambahan, r = { k: 'resep', kecil: function (x) { return rpP(x.nominal); } };
        return blok('Obat terbanyak', j.data.slice(0, 15), { k: 'total_qty', nama: function (x) { return x.pharmacy_name_generic; }, kecil: function (x) { return satuan(x.pharmacy_unit); } }) + blok('Golongan obat', j.dashboard.golongan, { k: 'qty' })
          + (t ? blok('Resep per dokter', t.dokter, r) + blok('Resep per poli', t.poli, r) + blok('Layanan', t.layanan, r) : panel('Per dokter dan poli', kosong('Belum bisa dimuat. Muat ulang laporan ini.')));
      },
      rows: function (j) { return j.data; },
      item: function (x) { return [x.pharmacy_name_generic, ang(x.jml_kunjungan) + ' kunjungan, ' + rpP(x.nominal), ang(x.total_qty) + ' ' + satuan(x.pharmacy_unit), '']; },
      rinci: function (x) { return [['Peringkat', x.rank], ['Nama dagang', x.pharmacy_name_trade], ['Kategori', x.pharmacy_category], ['Golongan', x.pharmcy_golongan], ['Jumlah keluar', ang(x.total_qty) + ' ' + satuan(x.pharmacy_unit)], ['Kunjungan', ang(x.jml_kunjungan)], ['Nilai', rp(x.nominal)]]; },
      lanjut: function (x) { return x.id_pharmacy ? { judul: 'Penerima terbaru', url: '../controller/pharmacy/pharmacyUsageController.php', q: { action: 'list', id_pharmacy: x.id_pharmacy, start: 0, length: 100, summary: 1 }, total: function (j) { return j.summary ? +j.summary.n : 0; }, baris: function (y) { return [y.patient_name || '-', gab(tgl(String(y.tgl_resep).slice(0, 10)), y.signa, y.doctor_name), ang(y.qty) + ' ' + satuan(y.pharmacy_unit), '']; } } : null; },
      excel: '../controller/pharmacy/pharmacyUsageController.php', excelQ: { action: 'excel' }
    },
    expired: {
      nama: 'Obat kedaluwarsa', ket: 'Batch berisiko dan perkiraan kerugian', ikon: 'kedaluwarsa', grup: 'Farmasi', api: '../controller/pharmacy/pharmacyExpiredController.php', tanpaPeriode: true,
      saring: function () { return [{ k: 'status', label: 'Masa berlaku', isi: Object.keys(ED).map(function (k) { return [k, ED[k][0]]; }), lokal: function (x, v) { return x.status === v; } }]; },
      saringKet: 'Saringan ini berlaku untuk tab Rincian.',
      angka: function (j, r) { var s = j.ringkasan.status, d = s.kadaluarsa, k = s.kritis, w = s.waspada, buang = r.filter(function (x) { return +x.terbuang > 0; }); return [['Sudah kedaluwarsa', ang(d.batch), 'batch, senilai ' + rpP(d.nilai)], ['Kurang dari 30 hari', ang(k.batch), 'batch, senilai ' + rpP(k.nilai)], ['31–90 hari', ang(w.batch), 'batch, senilai ' + rpP(w.nilai)], ['Perkiraan terbuang', rpP(jumlah(buang, 'nilai_terbuang')), ang(buang.length) + ' batch tidak sempat terpakai']]; },
      catatan: function (j) { var n = j.ringkasan.obat_tanpa_batch; return n ? ang(n) + ' obat berstok belum punya data batch, jadi tanggal kedaluwarsanya tidak diketahui.' : ''; },
      bagian: function (j, r) {
        var buang = r.filter(function (x) { return +x.nilai_terbuang > 0; }).sort(function (a, b) { return b.nilai_terbuang - a.nilai_terbuang; }).slice(0, 15), s = j.ringkasan.status;
        return blok('Masa berlaku', Object.keys(ED).filter(function (k) { return s[k] && s[k].batch; }).map(function (k) { return { nama: ED[k][0], jumlah: s[k].batch, nilai: s[k].nilai }; }), { kecil: function (x) { return rpP(x.nilai); }, pesan: 'Belum ada batch yang masih berstok.' })
          + blok('Perkiraan kerugian terbesar', buang, { k: 'nilai_terbuang', uang: true, nama: function (x) { return x.obat; }, kecil: function (x) { return x.expired ? tgl(x.expired) : ''; }, pesan: 'Tidak ada obat yang diperkirakan terbuang.' });
      },
      rows: function (j) { return j.batches.filter(function (x) { return +x.sisa > 0; }).sort(function (a, b) { return (a.sisa_hari == null ? 1e9 : a.sisa_hari) - (b.sisa_hari == null ? 1e9 : b.sisa_hari); }); },
      item: function (x) { return [x.obat, gab('Batch ' + x.batch, 'sisa ' + ang(x.sisa) + ' ' + satuan(x.satuan)), x.expired ? tgl(x.expired) : 'Tanpa tanggal', (ED[x.status] || ['', ''])[1]]; },
      rinci: function (x) { return [['Kedaluwarsa', x.expired ? tgl(x.expired) : 'Tidak diisi'], ['Sisa waktu', x.sisa_hari == null ? '' : x.sisa_hari < 0 ? 'Lewat ' + ang(-x.sisa_hari) + ' hari' : ang(x.sisa_hari) + ' hari'], ['Nama dagang', x.dagang], ['Kategori', x.kategori], ['Batch', x.batch], ['Diterima', gab(x.diterima_tgl ? tgl(String(x.diterima_tgl).slice(0, 10)) : '', ang(x.diterima) + ' ' + satuan(x.satuan))], ['Perkiraan sisa', ang(x.sisa) + ' ' + satuan(x.satuan)], ['Nilai sisa', rp(x.nilai_sisa)], ['Perkiraan terbuang', +x.terbuang > 0 ? ang(x.terbuang) + ' (' + rp(x.nilai_terbuang) + ')' : ''], ['Supplier', x.supplier], ['Nomor faktur', x.faktur]]; },
      excel: '../controller/pharmacy/pharmacyExpiredController.php', excelQ: { format: 'excel' }, cetak: [['Batch berisiko', '../controller/pharmacy/pharmacyExpiredController.php', { format: 'print', isi: 'risiko' }], ['Semua batch', '../controller/pharmacy/pharmacyExpiredController.php', { format: 'print', isi: 'semua' }]]
    },
    kasir: {
      nama: 'Kasir', ket: 'Penerimaan, metode bayar, dan tagihan belum lunas', ikon: 'kasir', grup: 'Keuangan', api: CT + 'kasirController.php', tglKunci: ['from', 'to'], maks: 366, awal: 'hari',
      saring: function (j) { var o = j.opsi || {}; return [{ k: 'dasar', label: 'Berdasarkan', isi: [['kunjungan', 'Tanggal kunjungan']], semua: 'Tanggal bayar' }, { k: 'metode', label: 'Metode bayar', isi: teks(o.metode) }, { k: 'penjamin', label: 'Penjamin', isi: prov(o.penjamin) }, { k: 'poli', label: 'Poli', isi: teks((j.poli || []).map(function (x) { return x.nama; })) }]; },
      angka: function (j) { var r = j.ringkasan, b = j.belum_bayar; return [['Penerimaan', rpP(r.total), ang(r.transaksi) + ' transaksi'], ['Belum dibayar', rpP(b.total), ang(b.kunjungan) + ' kunjungan'], ['Tunai', rpP(r.tunai), 'non-tunai ' + rpP(r.non_tunai)], ['Rata-rata transaksi', rpP(r.rata), 'terbesar ' + rpP(r.terbesar)], ['Obat', rpP(r.obat), 'nilai rincian'], ['Tindakan', rpP(r.tindakan), 'nilai rincian']]; },
      tren: function (j) { return { v: 'Penerimaan', uang: true, data: tren(j.harian, 'total', null, 'tanggal') }; },
      bagian: function (j) { var o = { k: 'total', uang: true, kecil: function (x) { return ang(x.transaksi) + ' transaksi'; } }; return blok('Metode bayar', j.metode, o) + blok('Penjamin', j.penjamin, o) + blok('Per poli', j.poli, o); },
      rows: function (j) { return j.data.slice().reverse(); },
      item: function (x) { return [x.pasien, gab(tgl(x.tgl_bayar), x.metode, x.no_transaksi), rp(x.total), '']; },
      rinci: function (x) { return [['Nomor transaksi', x.no_transaksi], ['Tanggal bayar', tgl(x.tgl_bayar)], ['Tanggal kunjungan', tgl(x.tgl_kunjungan)], ['Nomor RM', x.nomor_rm], ['Poli', x.poli], ['Dokter', x.dokter], ['Penjamin', x.penjamin], ['Metode', x.metode], ['Obat', rp(x.obat)], ['Tindakan', rp(x.tindakan)], ['Total', rp(x.total)], ['Dibayar', rp(x.dibayar)], ['Kembalian', rp(x.kembalian)]]; },
      excel: RP + 'export_kasir.php', cetak: [['Rekap', RP + 'print_kasir.php', { rincian: 0 }], ['Rekap dengan daftar transaksi', RP + 'print_kasir.php', { rincian: 1 }]]
    }
  };
  function jml(o) { return (o.L || 0) + (o.P || 0) + (o.X || 0); }
  function satuan(s) { s = String(s || '').trim(); return /[a-z]/i.test(s) ? s : ''; }

  // ==================== keadaan ====================
  var user = null, boleh = [], aktif = '', def = null, f = null, data = null, rows = [], tab = 'ringkas', cari = '', tampil = BATAS, urut = 0, hariData = null;
  var simpanan = {};   // saringan terakhir tiap laporan selama aplikasi terbuka
  var PILIHAN = [['hari', 'Hari ini'], ['kemarin', 'Kemarin'], ['7', '7 hari'], ['30', '30 hari'], ['bulan', 'Bulan ini'], ['lalu', 'Bulan lalu'], ['tahun', 'Tahun ini']];
  function periode(k) { if (k === 'kemarin') { var x = MD.geser(MD.hariIni(), -1); return [x, x]; } return MD.periode(k); }
  function bulanGeser(b, n) { var d = new Date(b + '-01T00:00:00Z'); d.setUTCMonth(d.getUTCMonth() + n); return d.toISOString().slice(0, 7); }
  function namaBulan(b) { return BLN[+b.slice(5) - 1] + ' ' + b.slice(0, 4); }
  function terapkanPeriode() { var r = !def.tanpaPeriode && !def.bulanan && periode(f.k); if (r) { f.dari = r[0]; f.sampai = r[1]; } }
  function dariUrl() { var r = new URLSearchParams(location.search).get('r') || ''; return L[r] ? r : ''; }

  // parameter permintaan: periode + saringan server (+ saringan lokal untuk Excel/cetak bila untukFile)
  function param(tambah, untukFile) {
    var q = {}, s = def.saring && data ? def.saring(data, rows) : [];
    Object.keys(def.tetap || {}).forEach(function (k) { if (!untukFile) q[k] = def.tetap[k]; });
    if (def.bulanan) q.bulan = f.bulan;
    else if (!def.tanpaPeriode) { q[def.tglKunci[0]] = f.dari; q[def.tglKunci[1]] = f.sampai; }
    Object.keys(f.s).forEach(function (k) {
      var d = s.filter(function (x) { return x.k === k; })[0];
      if (f.s[k] !== '' && (untukFile || !(d && d.lokal))) q[k] = f.s[k];
    });
    Object.keys(tambah || {}).forEach(function (k) { q[k] = tambah[k]; });
    return new URLSearchParams(q).toString();
  }

  // ==================== pusat laporan ====================
  function pusat() {
    aktif = ''; def = data = null; urut++;
    document.title = 'Medisafe | Laporan';
    $('lJudul').textContent = 'Laporan';
    $('lSub').textContent = user.klinik || ' ';
    $('lKembali').hidden = $('lSaring').hidden = $('lUnduh').hidden = true; $('lLogo').hidden = false;
    if (!boleh.length) { $('lIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda belum punya akses laporan.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    var grup = {};
    boleh.forEach(function (k) { (grup[L[k].grup] = grup[L[k].grup] || []).push(k); });
    $('lIsi').innerHTML = (user.role === 'admin' ? '<div id="lHari"></div>' : '') + ['Pelayanan', 'Farmasi', 'Keuangan'].filter(function (g) { return grup[g]; }).map(function (g, i) {
      return '<h2 class="pb-seksi"' + (i || user.role === 'admin' ? '' : ' style="margin-top:0"') + '>' + g + '</h2><div class="pl-daftar">' + grup[g].map(function (k) {
        return '<button type="button" data-r="' + k + '">' + MS.ikon(L[k].ikon, 'ik', 'duotone') + '<span><b>' + L[k].nama + '</b><small>' + L[k].ket + '</small></span>' + MS.ikon('panah') + '</button>';
      }).join('') + '</div>';
    }).join('');
    if (user.role !== 'admin') return;
    function gambar() {
      if (!$('lHari') || !hariData) return;
      $('lHari').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="ph-judul"><h2>Hari ini</h2><a href="antrean">Rincian</a></div><div class="ph-angka">'
        + hariData.map(function (x) { return '<div><b' + (typeof x.nilai === 'string' ? ' class="uang"' : '') + '>' + esc(typeof x.nilai === 'string' ? x.nilai : ang(x.nilai)) + '</b><span>' + esc(x.label) + '</span></div>'; }).join('') + '</div></section>';
    }
    if (hariData) gambar(); else $('lHari').innerHTML = '<section class="ph-panel pd-kerangka" style="margin-top:0"><span class="m-skel" style="width:30%"></span><span class="m-skel" style="height:44px;margin-top:14px"></span></section>';
    MS.daftar().then(function (r) { if (r && r.ok && r.ringkas) { hariData = r.ringkas; gambar(); } else if (!hariData && $('lHari')) $('lHari').innerHTML = ''; });
  }

  // ==================== satu laporan ====================
  function bukaLaporan(k) {
    aktif = k; def = L[k]; data = null; rows = []; tab = 'ringkas'; cari = ''; tampil = BATAS;
    f = simpanan[k] || (simpanan[k] = { k: def.awal || '', dari: '', sampai: '', bulan: MD.hariIni().slice(0, 7), s: {} });
    document.title = 'Medisafe | ' + def.nama;
    $('lJudul').textContent = def.nama;
    $('lLogo').hidden = true; $('lKembali').hidden = false;
    if (boleh.indexOf(k) < 0) {
      $('lSub').textContent = ' '; $('lSaring').hidden = $('lUnduh').hidden = true;
      $('lIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke laporan ini.</p></div>'; return;
    }
    $('lSaring').hidden = !!def.tanpaPeriode && !def.saring; $('lUnduh').hidden = false;
    $('lIsi').innerHTML = '<div class="pd-periode" id="lPeriode" role="group" aria-label="Periode"></div><p class="pd-rentang" id="lRentang" aria-live="polite">&nbsp;</p>'
      + '<div class="pl-tab" role="tablist"><button type="button" role="tab" data-tab="ringkas">Ringkasan</button><button type="button" role="tab" data-tab="rinci">Rincian</button></div><div id="lBadan"></div>';
    scrollTo(0, 0);
    muat();
  }
  function gambarPeriode() {
    var w = $('lPeriode'), p;
    w.hidden = !!def.tanpaPeriode;
    if (def.bulanan) {
      var kini = MD.hariIni().slice(0, 7), a = [];
      for (var i = 0; i < 6; i++) a.push(bulanGeser(kini, -i));
      if (a.indexOf(f.bulan) < 0) a.push(f.bulan);
      p = a.map(function (b) { return [b, namaBulan(b), b === f.bulan]; });
    } else p = PILIHAN.filter(function (x) { return x[0] !== 'tahun' || def.maks >= 366; }).map(function (x) { return [x[0], x[1], x[0] === f.k]; }).concat(f.k === 'bebas' ? [['bebas', MD.jarak(f.dari, f.sampai), true]] : []);
    if (!def.tanpaPeriode) {
      w.innerHTML = p.map(function (x) { return '<button type="button" data-k="' + x[0] + '" class="' + (x[2] ? 'aktif' : '') + '" aria-pressed="' + x[2] + '">' + x[1] + '</button>'; }).join('');
      var t = w.querySelector('.aktif'); if (t) w.scrollLeft = t.offsetLeft - w.offsetLeft - (w.clientWidth - t.offsetWidth) / 2;
    }
    var n = Object.keys(f.s).filter(function (k) { return f.s[k] !== ''; });
    $('lSaring').classList.toggle('ada', !!n.length || f.k === 'bebas');
    var ket = [];
    if (data && def.saring) def.saring(data, rows).forEach(function (d) { if (f.s[d.k]) ket.push((d.isi.filter(function (x) { return String(x[0]) === f.s[d.k]; })[0] || [0, f.s[d.k]])[1]); });
    $('lRentang').textContent = (def.tanpaPeriode ? 'Posisi ' + tgl(MD.hariIni()) : def.bulanan ? namaBulan(f.bulan) : MD.jarak(f.dari, f.sampai)) + (ket.length ? '. Hanya ' + ket.join(', ') : '');
    $('lSub').textContent = user.klinik || ' ';
    document.querySelectorAll('.pl-tab button').forEach(function (b) { var a = b.getAttribute('data-tab') === tab; b.classList.toggle('aktif', a); b.setAttribute('aria-selected', a); });
  }
  function muat() {
    var id = ++urut, d = def;
    terapkanPeriode(); gambarPeriode();
    var el = $('lBadan');
    if (data) el.classList.add('memuat'); else el.innerHTML = MD.rangka(3);
    var ambil = MS.minta(d.api + '?' + param());
    // tambahan (mis. rekap per dokter) boleh gagal tanpa menggagalkan laporan
    var tambah = d.tambahan ? ambil.then(function () { return id === urut ? MS.minta(d.api + '?' + param(d.tambahan)) : null; }) : Promise.resolve(null);
    Promise.all([ambil, tambah]).then(function (h) {
      if (id !== urut) return;
      var j = h[0], ok = j && !j.galat && j.status === 'success', pesan = (j && (j.pesan || j.message)) || 'Gagal memuat laporan.';
      el.classList.remove('memuat');
      if (ok) {
        try {
          j._tambahan = h[1] && h[1].status === 'success' ? h[1] : null;
          rows = d.rows(j); data = j; tampil = BATAS;
          gambarPeriode(); gambarBadan();
        } catch (e) { ok = false; pesan = 'Data laporan tidak bisa ditampilkan.'; if (window.console) console.error(e); }
      }
      if (!ok) { data = null; rows = []; el.innerHTML = MD.galat(pesan, 'laporan'); }
    });
  }
  function gambarBadan() { if (tab === 'ringkas') gambarRingkas(); else gambarRinci(); }

  function gambarRingkas() {
    var t = def.tren && def.tren(data), catatan = def.catatan ? def.catatan(data) : '';
    var adaTren = t && t.data.length > 1;
    $('lBadan').innerHTML = '<section class="ph-panel pd-angka">' + def.angka(data, rows).map(function (x) { return '<div><span>' + x[0] + '</span><b>' + x[1] + '</b><small>' + (x[2] || '') + '</small></div>'; }).join('') + '</section>'
      + (catatan ? '<p class="pl-catatan">' + esc(catatan) + '</p>' : '')
      + (adaTren ? '<section class="ph-panel"><div class="ph-judul"><h2>' + (t.v) + '</h2></div><div class="pd-kanvas"><canvas id="gLap" role="img" aria-label="Grafik ' + t.v + '"></canvas></div><div class="pd-kunci" id="lKunci"></div></section>' : '')
      + def.bagian(data, rows);
    if (adaTren) gambarTren(t);
  }
  // kunci waktu dari server: tanggal (Y-m-d) atau bulan (Y-m). Lebih dari 31 titik harian diringkas per minggu / bulan.
  function gambarTren(t) {
    var bulan = t.data[0].t.length === 7, n = t.data.length, per = bulan || n <= 31 ? 1 : n <= 120 ? 7 : 0, k = [], peta = {};
    t.data.forEach(function (x, i) {
      var id = per ? Math.floor(i / per) : x.t.slice(0, 7);
      if (!(id in peta)) { peta[id] = k.length; k.push({ a: x.t, b: x.t, v: 0, w: 0 }); }
      var o = k[peta[id]]; o.b = x.t; o.v += x.v; o.w += x.w;
    });
    var perBulan = bulan || !per;
    $('lKunci').innerHTML = '<span><i></i>' + t.v + ' per ' + (perBulan ? 'bulan' : per === 7 ? 'minggu' : 'hari') + '</span>' + (t.w ? '<span><i class="garis"></i>' + t.w + '</span>' : '');
    var set = [{ type: 'bar', data: k.map(function (x) { return x.v; }), backgroundColor: BIRU, hoverBackgroundColor: '#2679ab', borderRadius: 4, maxBarThickness: 26, order: 2 }];
    if (t.w) set.push({ type: 'line', data: k.map(function (x) { return x.w; }), borderColor: ABU, backgroundColor: ABU, borderWidth: 2, borderDash: [5, 4], pointRadius: 0, pointHoverRadius: 4, cubicInterpolationMode: 'monotone', order: 1 });
    MD.gambar('gLap', function () {
      return { data: { labels: k.map(function (x) { var p = x.a.split('-'); return perBulan ? BLN[+p[1] - 1] : +p[2] + '/' + (+p[1]); }), datasets: set },
        options: MD.opsiGrafik(function (it) { var x = k[it[0].dataIndex]; return perBulan ? namaBulan(x.a.slice(0, 7)) : MD.jarak(x.a, x.b); },
          function (c) { return (c.datasetIndex ? t.w : t.v) + ': ' + (t.uang ? rp(c.raw) : ang(c.raw)); }, t.uang, Math.max.apply(null, k.map(function (x) { return Math.max(x.v, x.w); }))) };
    });
  }

  // ---------- tab rincian ----------
  function tersaring() {
    var r = rows, q = cari.trim().toLowerCase();
    (def.saring ? def.saring(data, rows) : []).forEach(function (d) { if (d.lokal && f.s[d.k]) r = r.filter(function (x) { return d.lokal(x, f.s[d.k]); }); });
    if (!q) return r;
    var kata = q.split(/\s+/);
    return r.filter(function (x) {
      var t = x._cari || (x._cari = Object.keys(x).map(function (k) { return typeof x[k] === 'string' || typeof x[k] === 'number' ? x[k] : ''; }).join(' ').toLowerCase());
      return kata.every(function (w) { return t.indexOf(w) >= 0; });
    });
  }
  function gambarRinci() {
    $('lBadan').innerHTML = '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="lCari" placeholder="Cari dalam laporan ini" autocomplete="off" enterkeyhint="search"></label><div id="lHasil"></div>';
    $('lCari').value = cari;
    var jeda;
    $('lCari').addEventListener('input', function () { clearTimeout(jeda); jeda = setTimeout(function () { if (!$('lCari')) return; cari = $('lCari').value; tampil = BATAS; gambarHasil(); }, 200); });
    gambarHasil();
  }
  var hasil = [];
  function gambarHasil() {
    hasil = tersaring();
    var n = hasil.length;
    $('lHasil').innerHTML = !n ? '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon('cari') + '<p>' + (cari ? 'Tidak ada yang cocok dengan "' + esc(cari) + '".' : 'Tidak ada data pada periode ini.') + '</p></div>'
      : '<p class="pl-jumlah">' + ang(n) + ' baris' + (n !== rows.length ? ' dari ' + ang(rows.length) : '') + '</p><div class="pl-baris">' + hasil.slice(0, tampil).map(barisHtml).join('') + '</div>'
      + (n > tampil ? '<button type="button" class="pl-lagi" data-lanjut>Tampilkan ' + ang(Math.min(BATAS, n - tampil)) + ' lagi</button>' : '');
  }
  function barisHtml(x, i) {
    var a = def.item(x);
    return '<button type="button" class="pd-baris" data-i="' + i + '"><span><b>' + esc(a[0]) + '</b>' + (a[1] ? '<small>' + esc(a[1]) + '</small>' : '') + '</span>' + (a[2] ? '<em class="' + a[3] + '">' + esc(a[2]) + '</em>' : '') + '</button>';
  }

  // ==================== lembar bawah (lembar.js) ====================
  var lembar = ML.el, buka = ML.buka, tutup = ML.tutup;

  function bukaSaring() {
    var s = def.saring && data ? def.saring(data, rows) : [], h = MD.hariIni();
    var html = def.tanpaPeriode ? '' : def.bulanan ? '<label class="pd-isian"><span>Bulan</span><input type="month" id="sBulan" max="' + h.slice(0, 7) + '" value="' + f.bulan + '"></label>'
      : '<div class="pd-dua"><label class="pd-isian"><span>Dari tanggal</span><input type="date" id="sDari" max="' + h + '" value="' + f.dari + '"></label><label class="pd-isian"><span>Sampai tanggal</span><input type="date" id="sSampai" max="' + h + '" value="' + f.sampai + '"></label></div>';
    html += s.map(function (d) {
      var v = f.s[d.k] || '', ada = d.isi.some(function (x) { return String(x[0]) === v; });
      return '<label class="pd-isian"><span>' + d.label + '</span><select data-s="' + d.k + '"><option value="">' + esc(d.semua || 'Semua') + '</option>' + (v && !ada ? '<option value="' + esc(v) + '" selected>' + esc(v) + '</option>' : '')
        + d.isi.map(function (x) { return '<option value="' + esc(x[0]) + '"' + (String(x[0]) === v ? ' selected' : '') + '>' + esc(x[1]) + '</option>'; }).join('') + '</select></label>';
    }).join('') + (def.saringKet ? '<p class="pd-ket" style="margin-top:12px">' + def.saringKet + '</p>' : '')
      + '<div class="m-alert" id="sAlert" role="alert"></div><div class="pd-aksi"><button type="button" class="pd-hapus" id="sHapus">Hapus saringan</button><button type="submit" class="m-btn pm-btn">Terapkan</button></div>';
    buka('Saring data', html, function () {
      if (def.bulanan) { var b = $('sBulan').value; if (!/^\d{4}-\d{2}$/.test(b) || b > h.slice(0, 7)) return MS.alertSet($('sAlert'), 'err', 'Pilih bulan sampai bulan ini.'); f.bulan = b; }
      else if (!def.tanpaPeriode) {
        var a = $('sDari').value, z = $('sSampai').value;
        var salah = !a || !z ? 'Isi kedua tanggal.' : z < a ? 'Tanggal akhir tidak boleh sebelum tanggal awal.' : z > h ? 'Tanggal akhir tidak boleh melewati hari ini.' : MD.lama(a, z) > def.maks ? 'Rentang laporan ini paling lama ' + def.maks + ' hari.' : '';
        if (salah) return MS.alertSet($('sAlert'), 'err', salah);
        if (a !== f.dari || z !== f.sampai) { f.k = 'bebas'; f.dari = a; f.sampai = z; }
      }
      lembar.querySelectorAll('[data-s]').forEach(function (x) { f.s[x.getAttribute('data-s')] = x.value; });
      tutup(); muat();
    });
    $('sHapus').onclick = function () { f.s = {}; f.k = def.awal || ''; f.bulan = h.slice(0, 7); tutup(); muat(); };
  }

  function bukaRinci(x) {
    var a = def.item(x), l = def.lanjut && def.lanjut(x), id = urut;
    buka(a[0], '<dl class="pl-rinci">' + def.rinci(x, data).filter(function (r) { return r[1] !== '' && r[1] != null && r[1] !== '-'; }).map(function (r) { return '<div><dt>' + r[0] + '</dt><dd>' + esc(r[1]) + '</dd></div>'; }).join('') + '</dl>'
      + (l ? '<h3 class="pd-subjudul">' + l.judul + '</h3><div id="lLanjut"><p class="pd-kosong">Memuat…</p></div>' : ''));
    if (!l) return;
    MS.minta(l.url + '?' + param(l.q)).then(function (j) {
      var el = $('lLanjut');
      if (!el || id !== urut || $('lLembarJudul').textContent !== a[0]) return;
      if (j.galat || j.status !== 'success') { el.innerHTML = kosong(esc(j.pesan || j.message || 'Daftar belum bisa dimuat.')); return; }
      var d = j.data || [], tot = l.total ? l.total(j) : d.length, n = Math.min(d.length, 100);
      el.innerHTML = d.length ? d.slice(0, 100).map(function (y) { var b = l.baris(y); return MD.baris(b[0], esc(b[1]), esc(b[2]), b[3]); }).join('') + (tot > n ? '<p class="pd-ket">Menampilkan ' + n + ' terbaru dari ' + ang(tot) + '.</p>' : '') : kosong('Tidak ada data.');
    });
  }

  // ==================== Excel & cetak ====================
  function bukaUnduh() {
    var c = def.cetak || [];
    buka('Unduh laporan', '<div class="pl-aksi"><button type="button" data-excel>' + MS.ikon('unduh') + '<span>Excel<small>Semua baris sesuai periode dan saringan</small></span></button>'
      + c.map(function (x, i) { return '<button type="button" data-cetak="' + i + '">' + MS.ikon('cetak') + '<span>Cetak atau simpan PDF<small>' + x[0] + '</small></span></button>'; }).join('') + '</div>');
  }
  function excel(btn) {
    var nama = def.nama, url = def.excel + '?' + param(def.excelQ, true);
    btn.disabled = true; btn.querySelector('small').textContent = 'Menyiapkan file…';
    fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } }).then(function (r) {
      if (!r.ok || !/spreadsheet|excel|octet-stream/i.test(r.headers.get('Content-Type') || '')) throw new Error('File Excel gagal dibuat. Coba periode yang lebih pendek.');
      var m = /filename="?([^";]+)/i.exec(r.headers.get('Content-Disposition') || '');
      return r.blob().then(function (b) { return new File([b], m ? m[1] : nama + '.xlsx', { type: b.type }); });
    }).then(function (file) {
      tutup();
      return ML.simpan(file, nama);
    }).catch(function (e) {
      btn.disabled = false; if (btn.querySelector('small')) btn.querySelector('small').textContent = 'Semua baris sesuai periode dan saringan';
      MS.toast(/Excel/.test(e.message) ? e.message : 'File tidak bisa diunduh. Periksa koneksi internet.', 'err');
    });
  }

  function cetak(c) { ML.cetak(c[1] + '?' + param(c[2], true), def.nama); }

  // ==================== ketukan & perpindahan ====================
  function rute() {
    if (ML.tutupCetak() && dariUrl() === aktif) return;
    var r = dariUrl(); tutup();
    if (r === aktif && (r === '' ? !!$('lIsi').innerHTML : data)) return;
    if (r) bukaLaporan(r); else pusat();
  }
  window.addEventListener('popstate', function () { if (user) rute(); });
  $('lKembali').onclick = function () {
    if (history.state && history.state.dariPusat) return history.back();
    history.replaceState(null, '', location.pathname); rute(); scrollTo(0, 0);
  };
  $('lSaring').onclick = bukaSaring;
  $('lUnduh').onclick = bukaUnduh;
  $('lIsi').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var v;
    if ((v = b.getAttribute('data-r'))) { history.pushState({ dariPusat: 1 }, '', location.pathname + '?r=' + v); return rute(); }
    if ((v = b.getAttribute('data-k')) && b.closest('#lPeriode')) { if (def.bulanan) { if (v === f.bulan) return; f.bulan = v; } else { if (v === f.k) return; f.k = v; } return muat(); }
    if ((v = b.getAttribute('data-tab'))) { if (v === tab) return; tab = v; gambarPeriode(); if (data) gambarBadan(); return; }
    if (b.hasAttribute('data-ulang')) return muat();
    if (b.hasAttribute('data-lanjut')) { tampil += BATAS; return gambarHasil(); }
    if (b.hasAttribute('data-i')) return bukaRinci(hasil[+b.getAttribute('data-i')]);
    if (b.hasAttribute('data-lagi')) { var s = b.previousElementSibling; s.hidden = !s.hidden; s.style.marginTop = '14px'; b.textContent = s.hidden ? 'Tampilkan ' + s.children.length + ' lainnya' : 'Ringkas'; }
  });
  $('lLembarIsi').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    if (b.hasAttribute('data-excel')) return excel(b);
    if (b.hasAttribute('data-cetak')) cetak(def.cetak[+b.getAttribute('data-cetak')]);
  });

  // ---------- mulai ----------
  $('lKembali').innerHTML = MS.ikon('kembali'); $('lSaring').innerHTML = MS.ikon('saring'); $('lUnduh').innerHTML = MS.ikon('unduh');
  $('lIsi').innerHTML = MD.rangka(3);
  MS.halaman('laporan').then(function (u) {
    if (!u) { $('lIsi').innerHTML = MD.galat('Tidak ada koneksi internet.', 'x'); $('lIsi').querySelector('button').onclick = function () { location.reload(); }; return; }
    user = u; boleh = (u.laporan || []).filter(function (k) { return L[k]; });
    var urutan = Object.keys(L); boleh.sort(function (a, b) { return urutan.indexOf(a) - urutan.indexOf(b); });
    $('lIsi').innerHTML = '';
    rute();
  });
})();
