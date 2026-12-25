<?php
/**
 * Kandang & penitipan Klinik Hewan — lihat utility/hewan.php. Check-in dilakukan dari RME Hewan (per kunjungan).
 *  GET  aksi=papan                          -> semua kandang + hewan yang sedang menempati
 *  GET  aksi=riwayat bulan=YYYY-MM          -> penitipan yang masuk bulan itu + ringkasan (jumlah, malam, nilai ditagih)
 *  POST aksi=simpan_kandang id nama ukuran tarif_malam keterangan aktif   (admin)
 *  POST aksi=hapus_kandang id               -> hanya kandang tanpa riwayat (admin)
 *  POST aksi=checkout id tanggal_keluar tagih(1|0)  -> tarif × malam masuk tagihan kunjungan check-in
 *  POST aksi=batal id                       -> batalkan check-in tanpa tagihan
 * Peran: admin, dokter, perawat, bidan, receptionis, kasir. Hanya faskes produk Klinik Hewan (403 BUKAN_KLINIK_HEWAN).
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/hewan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function htBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) htBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if (!in_array($peran, ['admin', 'dokter', 'perawat', 'bidan', 'receptionis', 'kasir'], true)) htBalas(['status' => 'error', 'message' => 'Peran Anda tidak boleh membuka penitipan hewan.'], 403);
lpWajibHewanJson($koneksi, $idc);

try {
   hwSiapkan($koneksi);
   $aksi = (string) ($_REQUEST['aksi'] ?? '');
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($aksi === 'papan') htBalas(['status' => 'success', 'data' => hwKandangDaftar($koneksi, $idc), 'admin' => $peran === 'admin', 'opsi' => ['ukuran' => HW_UKURAN, 'jenis' => HW_INAP_JENIS]]);
      if ($aksi === 'riwayat') {
         try {
            htBalas(['status' => 'success'] + hwInapRiwayat($koneksi, $idc, (string) ($_GET['bulan'] ?? date('Y-m'))));
         } catch (InvalidArgumentException $e) {
            htBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
         }
      }
      htBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') htBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   $rK = fn(?array $k) => $k ? array_intersect_key($k, array_flip(['nama', 'ukuran', 'tarif_malam', 'keterangan', 'aktif'])) : null;
   $logInap = fn(string $a, array $i, string $ket, ?array $lama, ?array $baru) =>
      logAktivitas($koneksi, 'klinis', $a, ['tipe' => 'hw_inap', 'id' => (int) $i['id'], 'label' => HW_INAP_JENIS[$i['jenis']] . ' ' . ($i['kandang'] ?? ''), 'visit_ID' => $i['visit_ID']], $ket, $lama, $baru);

   switch ($aksi) {
      case 'simpan_kandang':
      case 'hapus_kandang':
         if ($peran !== 'admin') htBalas(['status' => 'error', 'message' => 'Hanya admin faskes yang bisa mengatur kandang.'], 403);
         if ($aksi === 'hapus_kandang') {
            $kd = hwKandangHapus($koneksi, $idc, (int) ($_POST['id'] ?? 0));
            logAktivitas($koneksi, 'master', 'hapus', ['tipe' => 'hw_kandang', 'id' => (int) $kd['id'], 'label' => $kd['nama']], 'Kandang dihapus', $rK($kd), null);
            htBalas(['status' => 'success', 'message' => 'Kandang dihapus', 'data' => hwKandangDaftar($koneksi, $idc)]);
         }
         $id = (int) ($_POST['id'] ?? 0);
         $lama = $id > 0 ? hwKandangAmbil($koneksi, $idc, $id) : null;
         $id = hwKandangSimpan($koneksi, $idc, $_POST);
         $baru = hwKandangAmbil($koneksi, $idc, $id);
         logAktivitas($koneksi, 'master', $lama ? 'ubah' : 'tambah', ['tipe' => 'hw_kandang', 'id' => $id, 'label' => $baru['nama']], $lama ? 'Kandang diubah' : 'Kandang ditambahkan', $rK($lama), $rK($baru));
         htBalas(['status' => 'success', 'message' => $lama ? 'Kandang diperbarui' : 'Kandang ditambahkan', 'data' => hwKandangDaftar($koneksi, $idc)]);
      case 'checkout':
         $h = hwCheckOut($koneksi, $idc, (int) ($_POST['id'] ?? 0), (string) ($_POST['tanggal_keluar'] ?? ''), ($_POST['tagih'] ?? '1') !== '0', $oleh);
         if ($h['id_billing']) logTagihan($koneksi, 'tambah', $h['id_billing'], (string) $h['inap']['visit_ID'], null, $h['billing'], 'Penitipan hewan');
         $logInap('ubah', $h['inap'], 'Check-out ' . $h['malam'] . ' malam' . ($h['id_billing'] ? ', masuk tagihan' : ($h['total'] > 0 ? ', tanpa tagihan' : '')), ['status' => 'inap'], ['status' => 'selesai', 'malam' => $h['malam'], 'total' => $h['total'], 'ditagih' => (bool) $h['id_billing']]);
         htBalas(['status' => 'success', 'message' => 'Check-out ' . $h['malam'] . ' malam' . ($h['id_billing'] ? ' · Rp' . number_format($h['total'], 0, ',', '.') . ' masuk tagihan kunjungan' : ''), 'data' => hwKandangDaftar($koneksi, $idc)]);
      case 'batal':
         $i = hwBatalInap($koneksi, $idc, (int) ($_POST['id'] ?? 0), $oleh);
         $logInap('ubah', $i, 'Check-in dibatalkan', ['status' => 'inap'], ['status' => 'batal']);
         htBalas(['status' => 'success', 'message' => 'Check-in dibatalkan', 'data' => hwKandangDaftar($koneksi, $idc)]);
   }
   htBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[hwPenitipan] ' . $e->getMessage());
   htBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   htBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[hwPenitipan] ' . $e->getMessage());
   htBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
