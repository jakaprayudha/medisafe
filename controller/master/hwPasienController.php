<?php
/**
 * Pemilik & hewan + pengingat vaksin Klinik Hewan — lihat utility/hewan.php.
 *  GET  aksi=daftar cari                    -> pemilik + hewannya (maks 100 pemilik)
 *  GET  aksi=vaksin hari=0..90              -> vaksin yang jatuh tempo (60 hari lalu s/d hari ke depan) + nama klinik
 *  POST aksi=simpan_pemilik id(0=baru) nama telepon alamat nik email catatan
 *  POST aksi=hapus_pemilik id               -> hanya bila tidak punya hewan
 *  POST aksi=simpan_hewan id_patient(''=baru) id_pemilik nama spesies jk(J|B) tgl_lahir | umur_tahun umur_bulan, ras warna steril
 *       microchip tanda_khusus alergi status(hidup|meninggal) tgl_meninggal  -> hewan baru = pasien baru (nomor RM)
 *  POST aksi=hapus_hewan id_patient         -> hanya bila belum pernah berkunjung
 * Peran: admin, receptionis, dokter, perawat, bidan. Hanya faskes produk Klinik Hewan (403 BUKAN_KLINIK_HEWAN).
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/hewan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function hpBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) hpBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if (!in_array($peran, ['admin', 'receptionis', 'dokter', 'perawat', 'bidan'], true)) hpBalas(['status' => 'error', 'message' => 'Peran Anda tidak boleh mengelola data pemilik & hewan.'], 403);
lpWajibHewanJson($koneksi, $idc);

try {
   hwSiapkan($koneksi);
   $aksi = (string) ($_REQUEST['aksi'] ?? '');
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($aksi === 'daftar') {
         hpBalas(['status' => 'success', 'data' => hwDaftar($koneksi, $idc, (string) ($_GET['cari'] ?? '')), 'opsi' => ['spesies' => HW_SPESIES]]);
      }
      if ($aksi === 'vaksin') {
         $hari = filter_var($_GET['hari'] ?? 14, FILTER_VALIDATE_INT);
         if ($hari === false || $hari < 0 || $hari > 90) hpBalas(['status' => 'error', 'message' => 'Rentang hari harus 0–90.'], 422);
         $klinik = hwQ($koneksi, "SELECT clinic_name FROM setting_clinic WHERE id_customer = ? LIMIT 1", 's', [(string) $idc])[0]['clinic_name'] ?? '';
         hpBalas(['status' => 'success', 'data' => hwPengingatVaksin($koneksi, $idc, $hari), 'klinik' => (string) $klinik]);
      }
      hpBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') hpBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   $log = fn(string $a, string $tipe, $id, string $label, string $ket, ?array $lama, ?array $baru) =>
      logAktivitas($koneksi, 'pasien', $a, ['tipe' => $tipe, 'id' => $id, 'label' => $label], $ket, $lama, $baru);
   $rPemilik = fn(?array $p) => $p ? array_intersect_key($p, array_flip(['nama', 'telepon', 'alamat', 'nik', 'email', 'catatan'])) : null;
   $rHewan = fn(?array $h) => $h ? array_intersect_key($h, array_flip(['nama', 'id_pemilik', 'spesies', 'ras', 'warna', 'steril', 'microchip', 'tanda_khusus', 'alergi', 'status', 'tgl_meninggal', 'patient_gender', 'patient_datebirth'])) : null;

   switch ($aksi) {
      case 'simpan_pemilik':
         $id = (int) ($_POST['id'] ?? 0);
         $lama = $id > 0 ? hwPemilikAmbil($koneksi, $idc, $id) : null;
         $id = hwPemilikSimpan($koneksi, $idc, $_POST, $oleh);
         $baru = hwPemilikAmbil($koneksi, $idc, $id);
         $log($lama ? 'ubah' : 'tambah', 'hw_pemilik', $id, $baru['nama'], $lama ? 'Data pemilik hewan diubah' : 'Pemilik hewan ditambahkan', $rPemilik($lama), $rPemilik($baru));
         hpBalas(['status' => 'success', 'message' => $lama ? 'Data pemilik diperbarui' : 'Pemilik ditambahkan', 'id' => $id]);
      case 'hapus_pemilik':
         $p = hwPemilikHapus($koneksi, $idc, (int) ($_POST['id'] ?? 0));
         $log('hapus', 'hw_pemilik', (int) $p['id'], $p['nama'], 'Pemilik hewan dihapus', $rPemilik($p), null);
         hpBalas(['status' => 'success', 'message' => 'Pemilik dihapus']);
      case 'simpan_hewan':
         $h = hwHewanSimpan($koneksi, $idc, $_POST, $oleh);
         $baru = hwHewanAmbil($koneksi, $idc, $h['id_patient']);
         $log($h['baru'] ? 'tambah' : 'ubah', 'hw_hewan', $h['id_patient'], $h['nomor_rm'] . ' · ' . $baru['nama'],
            $h['baru'] ? 'Hewan baru (pasien baru) ditambahkan' : 'Data hewan diubah', $rHewan($h['lama']), $rHewan($baru));
         hpBalas(['status' => 'success', 'message' => $h['baru'] ? 'Hewan ditambahkan dengan RM ' . $h['nomor_rm'] : 'Data hewan diperbarui',
            'id_patient' => $h['id_patient'], 'nomor_rm' => $h['nomor_rm']]);
      case 'hapus_hewan':
         $h = hwHewanHapus($koneksi, $idc, trim((string) ($_POST['id_patient'] ?? '')));
         $log('hapus', 'hw_hewan', $h['id_patient'], $h['nomor_rm'] . ' · ' . $h['nama'], 'Hewan (pasien tanpa kunjungan) dihapus', $rHewan($h), null);
         hpBalas(['status' => 'success', 'message' => 'Hewan dihapus']);
   }
   hpBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[hwPasien] ' . $e->getMessage());
   hpBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   hpBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[hwPasien] ' . $e->getMessage());
   hpBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
