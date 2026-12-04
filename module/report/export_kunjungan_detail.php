<?php
/**
 * Export Excel laporan detail kunjungan: satu baris per kunjungan (pasien, BPJS, anamnesa, tanda vital,
 * diagnosa, obat, terapi). Filter sama dengan module/admin/rpt_kunjungan_detail (controller/report/kunjunganDetailService.php).
 */
require_once '../../database/connect.php';
require_once '../../controller/report/kunjunganDetailService.php';
require_once '../../controller/report/xlsxRingan.php';

$idc = (string) ($_SESSION['id_customer'] ?? '');
session_write_close();
if ($idc === '') {
   http_response_code(403);
   exit('Session tidak ditemukan. Silakan login ulang.');
}
try {
   $p = kdParams($_GET);
} catch (InvalidArgumentException $e) {
   http_response_code(422);
   exit($e->getMessage());
}
if (!class_exists('ZipArchive')) {
   http_response_code(500);
   exit('Ekstensi PHP zip belum aktif di server.');
}
@set_time_limit(300);

$rows = kdData($koneksi, $idc, $p);
$periode = kdTglIndo($p['from']) . ($p['from'] !== $p['to'] ? ' s/d ' . kdTglIndo($p['to']) : '');
$filter = array_filter([
   $p['status'] !== '' ? 'status ' . $p['status'] : '',
   $p['poli'] !== '' ? 'poli ' . $p['poli'] : '',
   $p['dokter'] !== '' ? 'dokter ' . $p['dokter'] : '',
]);
if ($p['penjamin'] !== '') {
   foreach (kdOpsi($koneksi, $idc)['penjamin'] as $o) if ($o['id'] === $p['penjamin']) $filter[] = 'penjamin ' . $o['nama'];
}

$x = new XlsxRingan();
$kolom = [
   ['No', 5], ['Tanggal', 11], ['Jam', 6], ['No. kunjungan', 18], ['Nama pasien', 24], ['No. RM', 11], ['No. BPJS', 15], ['NIK', 18],
   ['JK', 4], ['Usia', 7], ['Alamat', 28], ['Poli', 14], ['Dokter', 22], ['Penjamin', 14], ['Status', 11],
   ['Keluhan / anamnesa', 34], ['Riwayat penyakit sekarang', 26], ['Riwayat penyakit dahulu', 22], ['Alergi', 16], ['Pemeriksaan fisik', 30],
   ['TD (mmHg)', 10], ['Nadi (x/mnt)', 8], ['RR (x/mnt)', 8], ['Suhu (°C)', 8], ['SpO2 (%)', 8], ['BB (kg)', 7], ['TB (cm)', 7], ['LP (cm)', 7], ['IMT', 14],
   ['Diagnosa utama (ICD-10)', 32], ['Diagnosa sekunder', 28], ['Terapi obat', 44], ['Terapi / tindakan', 30], ['Status pulang / tindak lanjut', 22],
];
$x->sheet('Detail Kunjungan', array_column($kolom, 1));
$x->row(array_column($kolom, 0), 1);
$x->freezeHeader();
$x->autoFilter(count($kolom));
$s = fn($v) => ['v' => $v, 't' => 'str', 's' => 8];
foreach ($rows as $i => $d) {
   $x->row([
      ['v' => $i + 1, 's' => 8], $s($d['tanggal']), $s($d['jam']), $s($d['visit_ID']), $s($d['pasien']), $s($d['nomor_rm']), $s($d['bpjs']), $s($d['nik']),
      $s($d['jk']), $s($d['usia']), $s($d['alamat']), $s($d['poli']), $s($d['dokter']), $s($d['penjamin']), $s($d['status']),
      $s($d['keluhan']), $s($d['rps']), $s($d['rpd']), $s($d['alergi']), $s($d['pemeriksaan_fisik']),
      $s($d['td']), $s($d['nadi']), $s($d['rr']), $s($d['suhu']), $s($d['spo2']), $s($d['bb']), $s($d['tb']), $s($d['lp']), $s($d['imt']),
      $s($d['diagnosa']), $s($d['diagnosa_sekunder']), $s($d['obat']), $s($d['terapi']), $s($d['tindak_lanjut']),
   ]);
}
$jumlah = count($rows);
unset($rows);

$x->sheet('Info', [34, 110]);
$x->row([['v' => 'LAPORAN DETAIL KUNJUNGAN — ' . mb_strtoupper(kdKlinik($koneksi, $idc)), 's' => 3]]);
$x->kosong();
foreach ([
   ['Periode (tanggal kunjungan)', $periode],
   ['Filter', $filter ? implode(' · ', $filter) : 'semua kunjungan (tanpa batal)'],
   ['Jumlah kunjungan', $jumlah],
   ['Dibuat', date('d-m-Y H:i')],
] as [$l, $v]) $x->row([['v' => $l, 's' => 7], ['v' => $v, 's' => 5]]);

// keterangan sumber data tiap kolom (query) & arti kode
$x->kosong();
$x->row([['v' => 'SUMBER DATA (QUERY)', 's' => 3]]);
$x->row(['Kolom', 'Sumber / keterangan'], 1);
foreach ([
   ['Periode', 'pasien_visit.visit_date BETWEEN tanggal dari–sampai, id_customer faskes login. Kunjungan batal (visit_status 99) tidak ikut kecuali filter status = Batal.'],
   ['Status', 'pasien_visit.visit_status: 4 Selesai · 1 Menunggu · 2 Dipanggil · 3 Dilayani · 10 Belum check-in · 99 Batal · lainnya Belum dilayani.'],
   ['Nama, No. RM, NIK, JK, tgl lahir, alamat', 'ms_patient (JOIN pasien_visit.id_patient).'],
   ['No. BPJS', 'pasien_visit.noKartu (kartu yang dipakai saat kunjungan); bila kosong ms_patient.patient_bpjs.'],
   ['Poli, Dokter, Penjamin', 'pasien_visit.id_poli, pasien_visit.id_doctor, ms_provider.provider_name (pasien_visit.id_provider).'],
   ['Keluhan / anamnesa', 'pasien_visit.anamnesa.'],
   ['Riwayat penyakit sekarang / dahulu, alergi', 'pasien_visit.riwayat_penyakit_sekarang, riwayat_penyakit_pribadi, alergi_obat (bila kosong riwayat_alergi).'],
   ['Pemeriksaan fisik', 'pasien_visit.pemeriksaan_fisik.'],
   ['Tanda vital', 'pasien_visit.tekanan_darah (bila kosong sistole/diastole), nadi, respirasi, suhu, saturasi, berat_badan, tinggi_badan, lingkar_perut, bmi + bmi_keterangan.'],
   ['Diagnosa utama / sekunder', 'Kode ICD-10 dari pasien_visit.diagnosa / diagnosa_sekunder, nama dari tabel icd_10.'],
   ['Terapi obat', 'permintaan_pharmacy (id_visit = no. kunjungan) + permintaan_pharmacy_details + ms_pharmacy: nama obat · qty satuan · signa; racikan dikelompokkan.'],
   ['Terapi / tindakan', 'visit_terapi + ms_therapi (terapi non-obat dari form pemeriksaan).'],
   ['Status pulang / tindak lanjut', 'Kode status pulang PCare yang dipilih dokter (pasien_visit.kondisi_keluar, bila kosong visit_out). Arti kode di bawah.'],
] as [$l, $v]) $x->row([['v' => $l, 's' => 8], ['v' => $v, 's' => 8]]);

$x->kosong();
$x->row(['Kode status pulang', 'Arti'], 1);
foreach (KD_STATUS_PULANG as $kode => $arti) $x->row([['v' => (string) $kode, 't' => 'str', 's' => 5], ['v' => $arti, 's' => 5]]);

setcookie('kd_unduh', preg_replace('/[^a-z0-9]/', '', (string) ($_GET['token'] ?? '')), ['path' => '/', 'samesite' => 'Lax']);
$x->kirim('detail_kunjungan_' . $p['from'] . ($p['from'] !== $p['to'] ? '_' . $p['to'] : '') . '.xlsx');
exit;
