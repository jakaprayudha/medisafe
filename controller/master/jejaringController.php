<?php
/**
 * Unit jejaring Puskesmas (Pustu, Posyandu, Polindes, ...) — lihat utility/puskesmas.php. Hanya admin faskes produk Puskesmas.
 *  GET                         -> {data: [unit...], poli: [nama poli], jenis: [...]}
 *  POST aksi=simpan id(0=baru) jenis nama desa alamat penanggung_jawab telepon poli aktif
 *  POST aksi=hapus id
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/puskesmas.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pjBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) pjBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if ($peran !== 'admin') pjBalas(['status' => 'error', 'message' => 'Hanya admin faskes yang bisa mengatur unit jejaring.'], 403);
lpWajibPuskesmasJson($koneksi, $idc);

try {
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      pjBalas(['status' => 'success', 'data' => pjDaftar($koneksi, $idc), 'poli' => pjPoli($koneksi, $idc), 'jenis' => PJ_JENIS]);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') pjBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   $aksi = (string) ($_POST['aksi'] ?? '');
   $ringkas = fn(?array $u) => $u ? array_intersect_key($u, array_flip(['jenis', 'nama', 'desa', 'alamat', 'penanggung_jawab', 'telepon', 'poli', 'aktif'])) : null;
   if ($aksi === 'simpan') {
      $id = (int) ($_POST['id'] ?? 0);
      $lama = $id > 0 ? pjAmbil($koneksi, $idc, $id) : null;
      $id = pjSimpan($koneksi, $idc, $_POST, $oleh);
      $baru = pjAmbil($koneksi, $idc, $id);
      logAktivitas($koneksi, 'master', $lama ? 'ubah' : 'tambah', ['tipe' => 'pkm_jejaring', 'id' => $id, 'label' => $baru['jenis'] . ' ' . $baru['nama']],
         $lama ? 'Unit jejaring diubah' : 'Unit jejaring ditambahkan', $ringkas($lama), $ringkas($baru));
      pjBalas(['status' => 'success', 'message' => $lama ? 'Unit diperbarui' : 'Unit ditambahkan', 'data' => pjDaftar($koneksi, $idc)]);
   }
   if ($aksi === 'hapus') {
      $id = (int) ($_POST['id'] ?? 0);
      $lama = pjAmbil($koneksi, $idc, $id);
      if (!$lama) pjBalas(['status' => 'error', 'message' => 'Unit tidak ditemukan.'], 404);
      pjHapus($koneksi, $idc, $id);
      logAktivitas($koneksi, 'master', 'hapus', ['tipe' => 'pkm_jejaring', 'id' => $id, 'label' => $lama['jenis'] . ' ' . $lama['nama']], 'Unit jejaring dihapus', $ringkas($lama), null);
      pjBalas(['status' => 'success', 'message' => 'Unit dihapus. Data kunjungan polinya tidak ikut terhapus.', 'data' => pjDaftar($koneksi, $idc)]);
   }
   pjBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[jejaring] ' . $e->getMessage());
   pjBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   pjBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[jejaring] ' . $e->getMessage());
   pjBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
