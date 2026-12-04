<?php
/**
 * Model cetakan faskes (module/admin/setting_faskes). Hanya admin klinik.
 *   GET                 -> {model: 1|2, tersedia_v2: [nama dokumen yang sudah punya versi model 2]}
 *   POST model=1|2      -> simpan
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/modelCetakan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json');

function mcBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d);
   exit;
}

requireRole(['admin', 'superadmin', 'administrator']);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
if ($idc <= 0) mcBalas(['status' => 'error', 'message' => 'Session tidak valid / expired'], 401);

cetakSiapkan($koneksi);
$lama = cetakModel($koneksi, $idc);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
   mcBalas(['status' => 'success', 'model' => $lama, 'tersedia_v2' => cetakDaftarV2()]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') mcBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);

$model = (int) ($_POST['model'] ?? 0);
if (!in_array($model, [CETAK_MODEL_STANDAR, CETAK_MODEL_TTE], true)) mcBalas(['status' => 'error', 'message' => 'Model cetakan tidak valid'], 422);

$ada = $koneksi->prepare("SELECT 1 FROM setting_clinic WHERE id_customer = ? LIMIT 1");
$ada->bind_param('i', $idc);
$ada->execute();
if (!$ada->get_result()->fetch_row()) mcBalas(['status' => 'error', 'message' => 'Profil faskes belum dibuat. Simpan profil faskes terlebih dahulu.'], 404);
$ada->close();

$st = $koneksi->prepare("UPDATE setting_clinic SET model_cetakan = ? WHERE id_customer = ?");
if (!$st) mcBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
$st->bind_param('ii', $model, $idc);
$ok = $st->execute();
$st->close();
if (!$ok) mcBalas(['status' => 'error', 'message' => 'Gagal menyimpan: ' . $koneksi->error], 500);

// pastikan benar-benar tersimpan (dibaca ulang dari database)
$tersimpan = cetakModel($koneksi, $idc);
if ($tersimpan !== $model) {
   error_log("[modelCetakan] idc=$idc minta=$model tersimpan=$tersimpan err=" . $koneksi->error);
   mcBalas(['status' => 'error', 'message' => "Tidak tersimpan: database masih model $tersimpan. " . ($koneksi->error ?: 'Periksa kolom setting_clinic.model_cetakan.')], 500);
}

if ($model !== $lama) {
   $nama = [1 => 'Model 1 (Standar)', 2 => 'Model 2 (Modern + TTE)'];
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'setting_clinic', 'id' => $idc, 'label' => 'Model cetakan'],
      'Model cetakan diganti ke ' . $nama[$model], ['model_cetakan' => $lama], ['model_cetakan' => $model]);
}
mcBalas(['status' => 'success', 'model' => $model]);
