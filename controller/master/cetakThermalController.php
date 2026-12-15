<?php
/**
 * Lebar kertas struk thermal faskes (module/admin/setting_faskes). Hanya admin klinik.
 *   GET               -> {lebar: 75|80}
 *   POST lebar=75|80  -> simpan
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/cetakThermal.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json');

function ctBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d);
   exit;
}

requireRole(['admin', 'superadmin', 'administrator']);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
if ($idc <= 0) ctBalas(['status' => 'error', 'message' => 'Session tidak valid / expired'], 401);

thermalSiapkan($koneksi);
$lama = thermalLebar($koneksi, $idc);

if ($_SERVER['REQUEST_METHOD'] === 'GET') ctBalas(['status' => 'success', 'lebar' => $lama]);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ctBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);

$lebar = (int) ($_POST['lebar'] ?? 0);
if (!in_array($lebar, THERMAL_LEBAR, true)) ctBalas(['status' => 'error', 'message' => 'Lebar kertas harus 75 atau 80 mm'], 422);

$st = $koneksi->prepare("UPDATE setting_clinic SET lebar_struk = ? WHERE id_customer = ?");
if (!$st) {
   error_log('[cetakThermal] ' . $koneksi->error);
   ctBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
}
$st->bind_param('ii', $lebar, $idc);
$ok = $st->execute();
$st->close();
// baca ulang: baris faskes belum ada / kolom gagal dibuat -> jangan lapor berhasil
if (!$ok || thermalLebar($koneksi, $idc) !== $lebar) ctBalas(['status' => 'error', 'message' => 'Tidak tersimpan. Pastikan profil faskes sudah dibuat.'], 500);

if ($lebar !== $lama) {
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'setting_clinic', 'id' => $idc, 'label' => 'Lebar kertas struk'],
      "Lebar kertas struk thermal diganti {$lama}mm ke {$lebar}mm", ['lebar_struk' => $lama], ['lebar_struk' => $lebar]);
}
ctBalas(['status' => 'success', 'lebar' => $lebar]);
