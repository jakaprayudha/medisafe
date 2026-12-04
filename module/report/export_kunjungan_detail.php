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
   ['Diagnosa utama (ICD-10)', 32], ['Diagnosa sekunder', 28], ['Terapi obat', 44], ['Terapi / tindakan', 30], ['Tindak lanjut', 18],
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

$x->sheet('Info', [28, 60]);
$x->row([['v' => 'LAPORAN DETAIL KUNJUNGAN — ' . mb_strtoupper(kdKlinik($koneksi, $idc)), 's' => 3]]);
$x->kosong();
foreach ([
   ['Periode (tanggal kunjungan)', $periode],
   ['Filter', $filter ? implode(' · ', $filter) : 'semua kunjungan (tanpa batal)'],
   ['Jumlah kunjungan', $jumlah],
   ['Dibuat', date('d-m-Y H:i')],
] as [$l, $v]) $x->row([['v' => $l, 's' => 7], ['v' => $v, 's' => 5]]);

setcookie('kd_unduh', preg_replace('/[^a-z0-9]/', '', (string) ($_GET['token'] ?? '')), ['path' => '/', 'samesite' => 'Lax']);
$x->kirim('detail_kunjungan_' . $p['from'] . ($p['from'] !== $p['to'] ? '_' . $p['to'] : '') . '.xlsx');
exit;
