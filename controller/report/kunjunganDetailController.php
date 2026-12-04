<?php
/**
 * Data halaman module/admin/rpt_kunjungan_detail (laporan detail kunjungan).
 * GET ?from=Y-m-d&to=Y-m-d[&status=selesai|proses|batal][&poli=..][&dokter=..][&penjamin=id]
 */
require '../../database/connect.php';
require __DIR__ . '/kunjunganDetailService.php';
header('Content-Type: application/json; charset=utf-8');
if (!ini_get('zlib.output_compression')) @ob_start('ob_gzhandler');

function balas(int $kode, array $isi): void
{
   http_response_code($kode);
   echo json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') balas(405, ['status' => 'error', 'message' => 'Method tidak diizinkan.']);
$idc = (string) ($_SESSION['id_customer'] ?? '');
session_write_close();
if ($idc === '') balas(401, ['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.']);

try {
   $p = kdParams($_GET);
} catch (InvalidArgumentException $e) {
   balas(422, ['status' => 'error', 'message' => $e->getMessage()]);
}
try {
   @set_time_limit(120);
   $rows = kdData($koneksi, $idc, $p);
   $total = count($rows);
   $ringkasan = kdRingkasan($rows);
   // halaman menampilkan maksimal 5.000 kunjungan terbaru; Excel tetap lengkap
   if ($total > 5000) $rows = array_slice($rows, -5000);
   balas(200, [
      'status' => 'success',
      'periode' => $p,
      'ringkasan' => $ringkasan,
      'data' => $rows,
      'data_total' => $total,
      'opsi' => ($_GET['opsi'] ?? '') === '1' ? kdOpsi($koneksi, $idc) : null,
   ]);
} catch (Throwable $e) {
   error_log('[report/kunjunganDetailController] ' . $e->getMessage());
   balas(500, ['status' => 'error', 'message' => 'Gagal memuat laporan detail kunjungan.']);
}
