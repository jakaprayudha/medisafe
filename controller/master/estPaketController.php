<?php
/**
 * Paket treatment Klinik Kecantikan (admin) — lihat utility/kecantikan.php.
 *  GET  aksi=paket                          -> master paket
 *  GET  aksi=pasien cari status             -> paket yang dibeli pasien (aktif|habis|kadaluarsa|batal)
 *  GET  aksi=terapis bulan=YYYY-MM          -> rekap sesi paket & treatment per terapis
 *  POST aksi=simpan id(0=baru) nama jumlah_sesi harga masa_hari keterangan aktif
 *  POST aksi=hapus id                       -> hanya paket yang belum pernah dijual
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/kecantikan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function epBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) epBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if ($peran !== 'admin') epBalas(['status' => 'error', 'message' => 'Hanya admin faskes yang bisa mengatur paket treatment.'], 403);
lpWajibKecantikanJson($koneksi, $idc);

try {
   $aksi = (string) ($_REQUEST['aksi'] ?? '');
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($aksi === 'paket') epBalas(['status' => 'success', 'data' => ksPaketDaftar($koneksi, $idc)]);
      if ($aksi === 'pasien') {
         $status = (string) ($_GET['status'] ?? '');
         if (!in_array($status, ['', 'aktif', 'habis', 'kadaluarsa', 'batal'], true)) epBalas(['status' => 'error', 'message' => 'Status tidak valid.'], 422);
         epBalas(['status' => 'success', 'data' => ksPaketSemua($koneksi, $idc, (string) ($_GET['cari'] ?? ''), $status)]);
      }
      if ($aksi === 'terapis') {
         try {
            epBalas(['status' => 'success', 'data' => ksRekapTerapis($koneksi, $idc, (string) ($_GET['bulan'] ?? date('Y-m')))]);
         } catch (InvalidArgumentException $e) {
            epBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
         }
      }
      epBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') epBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   $ringkas = fn(?array $p) => $p ? array_intersect_key($p, array_flip(['nama', 'jumlah_sesi', 'harga', 'masa_hari', 'keterangan', 'aktif'])) : null;
   if ($aksi === 'simpan') {
      $id = (int) ($_POST['id'] ?? 0);
      $lama = $id > 0 ? ksPaketAmbil($koneksi, $idc, $id) : null;
      $id = ksPaketSimpan($koneksi, $idc, $_POST, $oleh);
      $baru = ksPaketAmbil($koneksi, $idc, $id);
      logAktivitas($koneksi, 'master', $lama ? 'ubah' : 'tambah', ['tipe' => 'est_paket', 'id' => $id, 'label' => $baru['nama']],
         $lama ? 'Paket treatment diubah' : 'Paket treatment ditambahkan', $ringkas($lama), $ringkas($baru));
      epBalas(['status' => 'success', 'message' => $lama ? 'Paket diperbarui' : 'Paket ditambahkan', 'data' => ksPaketDaftar($koneksi, $idc)]);
   }
   if ($aksi === 'hapus') {
      $id = (int) ($_POST['id'] ?? 0);
      $lama = ksPaketAmbil($koneksi, $idc, $id);
      ksPaketHapus($koneksi, $idc, $id);
      logAktivitas($koneksi, 'master', 'hapus', ['tipe' => 'est_paket', 'id' => $id, 'label' => $lama['nama']], 'Paket treatment dihapus', $ringkas($lama), null);
      epBalas(['status' => 'success', 'message' => 'Paket dihapus', 'data' => ksPaketDaftar($koneksi, $idc)]);
   }
   epBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[estPaket] ' . $e->getMessage());
   epBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   epBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[estPaket] ' . $e->getMessage());
   epBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
