<?php
/**
 * Produk & harga MediSafe (superadmin / administrator) — lihat utility/produkHarga.php.
 *  GET  aksi=daftar                         -> produk (lini) + jumlah faskes + paket harga
 *  POST aksi=simpan id(0=baru) lini nama_paket periode(bulan|tahun|sekali) harga keterangan aktif urutan
 *  POST aksi=hapus id
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/produkHarga.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function phBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

requireRole(['superadmin', 'administrator']);
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();

try {
   $aksi = (string) ($_REQUEST['aksi'] ?? 'daftar');
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($aksi === 'daftar') phBalas(['status' => 'success', 'data' => phProduk($koneksi), 'periode' => PH_PERIODE]);
      phBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') phBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   $ringkas = fn(?array $p) => $p ? ['produk' => phNama($p['lini']), 'nama_paket' => $p['nama_paket'], 'periode' => $p['periode'], 'harga' => (float) $p['harga'],
      'keterangan' => $p['keterangan'], 'aktif' => (int) $p['aktif'], 'urutan' => (int) $p['urutan']] : null;
   if ($aksi === 'simpan') {
      $id = (int) ($_POST['id'] ?? 0);
      $lama = $id > 0 ? phHargaAmbil($koneksi, $id) : null;
      $id = phHargaSimpan($koneksi, $_POST, $oleh);
      $baru = phHargaAmbil($koneksi, $id);
      logAktivitas($koneksi, 'pengaturan', $lama ? 'ubah' : 'tambah', ['tipe' => 'produk_harga', 'id' => $id, 'label' => phNama($baru['lini']) . ' · ' . $baru['nama_paket']],
         $lama ? 'Harga produk diubah' : 'Paket harga produk ditambahkan', $ringkas($lama), $ringkas($baru));
      phBalas(['status' => 'success', 'message' => $lama ? 'Harga diperbarui' : 'Paket harga ditambahkan', 'data' => phProduk($koneksi)]);
   }
   if ($aksi === 'hapus') {
      $p = phHargaHapus($koneksi, (int) ($_POST['id'] ?? 0));
      logAktivitas($koneksi, 'pengaturan', 'hapus', ['tipe' => 'produk_harga', 'id' => (int) $p['id'], 'label' => phNama($p['lini']) . ' · ' . $p['nama_paket']],
         'Paket harga produk dihapus', $ringkas($p), null);
      phBalas(['status' => 'success', 'message' => 'Paket harga dihapus', 'data' => phProduk($koneksi)]);
   }
   phBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[produk] ' . $e->getMessage());
   phBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   phBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[produk] ' . $e->getMessage());
   phBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
