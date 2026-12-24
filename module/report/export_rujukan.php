<?php
/** Export Excel laporan rujukan keluar: Ringkasan + Data rujukan. */
require_once '../../database/connect.php';
require_once '../../controller/report/rujukanService.php';
require_once '../../controller/report/xlsxRingan.php';

$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if (!$idc) {
   http_response_code(403);
   exit('Session tidak ditemukan. Silakan login ulang.');
}
try {
   $p = rjrParams($_GET);
} catch (InvalidArgumentException $e) {
   http_response_code(422);
   exit($e->getMessage());
}
@set_time_limit(300);

$rows = rjrRows($koneksi, $idc, $p);
$r = rjrRingkasan($rows, $p, rjrKunjungan($koneksi, $idc, $p));
$klinik = apKlinik($koneksi, $idc);
$periode = apTglIndo($p['from']) . ($p['from'] !== $p['to'] ? ' s/d ' . apTglIndo($p['to']) : '');
$tot = max(1, $r['total']);

$x = new XlsxRingan();
$x->sheet('Ringkasan', [40, 14, 10]);
$x->row([['v' => 'LAPORAN RUJUKAN KELUAR — ' . mb_strtoupper($klinik['nama']), 's' => 3]]);
$x->row([['v' => 'Periode kunjungan: ' . $periode, 's' => 4]]);
$x->row([['v' => 'Filter: ' . rjrLabelFilter($p) . ' · Dibuat ' . date('d-m-Y H:i'), 's' => 4]]);
$x->kosong();
$x->row(['Indikator', 'Nilai'], 1);
$x->row(['Jumlah rujukan keluar', ['v' => $r['total'], 's' => 6]]);
$x->row(['Jumlah pasien dirujuk', ['v' => $r['pasien'], 's' => 6]]);
$x->row(['Jumlah kunjungan (tidak batal)', ['v' => $r['kunjungan'], 's' => 6]]);
$x->row(['Rasio rujukan (rujukan ÷ kunjungan)', $r['rasio'] === null ? '-' : ['v' => $r['rasio'] / 100, 's' => 2]]);
$x->row(['Rujukan dengan faskes tujuan tercatat', ['v' => $r['tujuan_tercatat'], 's' => 6]]);

$blok = function (string $judul, array $data) use ($x, $tot) {
   $x->kosong();
   $x->row([$judul, 'Jumlah', '%'], 1);
   if (!$data) $x->row([['v' => 'Tidak ada data', 's' => 4]]);
   foreach ($data as $d) $x->row([$d['nama'], ['v' => $d['jumlah'], 's' => 6], ['v' => $d['jumlah'] / $tot, 's' => 2]]);
};
$blok('Jenis rujukan', $r['jenis']);
$blok('Faskes tujuan', $r['faskes']);
$blok('Spesialis / sub spesialis', $r['spesialis']);
$blok('Diagnosis teratas', $r['diagnosa']);
$blok('Dokter perujuk', $r['dokter']);
$blok('Poli asal', $r['poli']);

$x->sheet('Data Rujukan', [6, 11, 7, 28, 12, 16, 5, 6, 16, 24, 26, 30, 12, 24, 13, 10, 30, 30, 16, 22]);
$x->freezeHeader();
$x->autoFilter(20);
$x->row(['No', 'Tanggal', 'Jam', 'Nama Pasien', 'No. RM', 'No. BPJS', 'L/P', 'Umur', 'Poli', 'Dokter', 'Jenis Rujukan', 'Faskes Tujuan', 'Kode PPK',
   'Spesialis', 'Rencana Berkunjung', 'Kode Diagnosa', 'Diagnosa', 'Catatan', 'Jenis Bayar', 'No. Kunjungan'], 1);
foreach ($rows as $i => $d) {
   $x->row([$i + 1, $d['tanggal'], $d['jam'], $d['nama'], ['v' => $d['rm'], 't' => 'str', 's' => 5], ['v' => $d['noKartu'], 't' => 'str', 's' => 5],
      $d['gender'], $d['umur'] ?? '', $d['poli'], $d['dokter'], $d['jenis_label'], $d['tujuan'], ['v' => $d['kdppk'], 't' => 'str', 's' => 5],
      $d['spesialis'], $d['rencana'] ?? '', $d['diag_kode'], $d['diag_nama'], $d['catatan'], $d['bayar'], ['v' => $d['no_kunjungan'], 't' => 'str', 's' => 5]], 5);
}

setcookie('rj_unduh', preg_replace('/[^a-z0-9]/', '', (string) ($_GET['token'] ?? '')), ['path' => '/', 'samesite' => 'Lax']);
$x->kirim('laporan_rujukan_' . $p['from'] . '_' . $p['to'] . '.xlsx');
exit;
