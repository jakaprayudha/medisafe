<?php
/**
 * GET fromDate, toDate[, doctor, poli, jenis(vertikal|horizontal|aps|ranap|rme)]
 *  -> { status, kolom, data: [baris], ringkasan, opsi, filter }
 * Tanggal = tanggal kunjungan. Aturan rujukan: utility/rujukanPasien.php.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/rujukanService.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if (!$idc) {
   http_response_code(401);
   echo json_encode(['status' => 'error', 'message' => 'Session tidak ditemukan', 'data' => []]);
   exit;
}

try {
   $p = rjrParams($_GET);
   $rows = rjrRows($koneksi, $idc, $p);
   $r = rjrRingkasan($rows, $p, rjrKunjungan($koneksi, $idc, $p));
   $kolom = ['tanggal', 'jam', 'nama', 'rm', 'noKartu', 'gender', 'umur', 'poli', 'dokter', 'jenis', 'jenis_label', 'tujuan', 'kdppk', 'spesialis',
      'rencana', 'diag_kode', 'diag_nama', 'catatan', 'bayar', 'no_kunjungan'];
   $opsi = null;
   if (empty($_GET['tanpa_opsi'])) {
      $o = apOpsi($koneksi, $idc, ['from' => $p['from'], 'to' => $p['to']]);
      $opsi = ['dokter' => $o['dokter'], 'poli' => $o['poli'], 'jenis' => RJ_JENIS];
   }
   echo json_encode([
      'status' => 'success',
      'kolom' => $kolom,
      'data' => array_map(fn($x) => array_map(fn($c) => $x[$c], $kolom), $rows),
      'ringkasan' => $r,
      'opsi' => $opsi,
      'filter' => $p + ['label' => rjrLabelFilter($p)],
   ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (InvalidArgumentException $e) {
   http_response_code(422);
   echo json_encode(['status' => 'error', 'message' => $e->getMessage(), 'data' => []]);
} catch (Throwable $e) {
   error_log('[rujukanController] ' . $e->getMessage());
   http_response_code(500);
   echo json_encode(['status' => 'error', 'message' => 'Gagal memuat laporan rujukan.', 'data' => []]);
}
