<?php
/**
 * Nyalakan / matikan fitur Racikan Anak per faskes (module/admin/setting_faskes). Hanya admin klinik.
 *   GET              -> {aktif: true|false}
 *   POST aktif=1|0   -> simpan
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/racikanAnak.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json');

function rasBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d);
   exit;
}

requireRole(['admin', 'superadmin', 'administrator']);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
if ($idc <= 0) rasBalas(['status' => 'error', 'message' => 'Session tidak valid / expired'], 401);

raSiapkanSetting($koneksi);
$lama = raAktif($koneksi, $idc);

if ($_SERVER['REQUEST_METHOD'] === 'GET') rasBalas(['status' => 'success', 'aktif' => $lama]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') rasBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);

$isi = (string) ($_POST['aktif'] ?? '');
if (!in_array($isi, ['0', '1'], true)) rasBalas(['status' => 'error', 'message' => 'Pilihan tidak valid'], 422);
$nilai = (int) $isi;

$st = $koneksi->prepare("UPDATE setting_clinic SET racikan_anak = ? WHERE id_customer = ?");
if (!$st) {
   error_log('[racikanAnakSetting] ' . $koneksi->error);
   rasBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
}
$st->bind_param('ii', $nilai, $idc);
$ok = $st->execute();
$st->close();
// baca ulang: baris faskes belum ada / kolom gagal dibuat -> jangan lapor berhasil
if (!$ok || raAktif($koneksi, $idc) !== (bool) $nilai) rasBalas(['status' => 'error', 'message' => 'Tidak tersimpan. Pastikan profil faskes sudah dibuat.'], 500);

if ((bool) $nilai !== $lama) {
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'setting_clinic', 'id' => $idc, 'label' => 'Racikan Anak'],
      'Fitur Racikan Anak ' . ($nilai ? 'diaktifkan' : 'dinonaktifkan'), ['racikan_anak' => (int) $lama], ['racikan_anak' => $nilai]);
}
rasBalas(['status' => 'success', 'aktif' => (bool) $nilai]);
