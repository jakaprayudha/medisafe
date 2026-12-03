<?php
/**
 * Logo Pemda di kop formulir cetak (module/admin/setting_faskes). Hanya admin klinik.
 *   GET                         -> {logo: src|null, tampil: 0|1, bawaan: bool}
 *   POST aksi=upload  + logo    -> unggah logo Pemda (jpg/png/webp, maks 2 MB)
 *   POST aksi=tampil  + tampil  -> 1 tampilkan / 0 sembunyikan di cetakan
 *   POST aksi=hapus             -> hapus logo (kop tanpa logo Pemda)
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/logoPemda.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json');

function lpBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d);
   exit;
}

requireRole(['admin', 'superadmin', 'administrator']);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
if ($idc <= 0) lpBalas(['status' => 'error', 'message' => 'Session tidak valid / expired'], 401);

logoPemdaSiapkan($koneksi);

function lpAmbil(mysqli $k, int $idc): ?array
{
   $st = $k->prepare("SELECT id, logo_pemda, tampil_logo_pemda FROM setting_clinic WHERE id_customer = ? LIMIT 1");
   if (!$st) return null;
   $st->bind_param('i', $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

function lpSimpan(mysqli $k, int $idc, string $kolom, $nilai): bool
{
   $st = $k->prepare("UPDATE setting_clinic SET `$kolom` = ? WHERE id_customer = ?");
   if (!$st) return false;
   $t = is_int($nilai) ? 'ii' : 'si';
   $st->bind_param($t, $nilai, $idc);
   $ok = $st->execute();
   $st->close();
   return $ok;
}

$lama = lpAmbil($koneksi, $idc);
if (!$lama) lpBalas(['status' => 'error', 'message' => 'Profil faskes belum dibuat. Simpan profil faskes terlebih dahulu.'], 404);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
   // src relatif ke root (halaman setting memakai <base href="../../">)
   $src = trim((string) $lama['logo_pemda']) !== '' ? logoPemdaSrc(['logo_pemda' => $lama['logo_pemda']]) : null;
   lpBalas(['status' => 'success', 'logo' => $src, 'tampil' => (int) $lama['tampil_logo_pemda'],
      'bawaan' => $lama['logo_pemda'] === LOGO_PEMDA_BAWAAN]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') lpBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);

$aksi = (string) ($_POST['aksi'] ?? '');
$ref = ['tipe' => 'setting_clinic', 'id' => $lama['id'], 'label' => 'Logo Pemda'];

if ($aksi === 'tampil') {
   $tampil = ((string) ($_POST['tampil'] ?? '1')) === '0' ? 0 : 1;
   if (!lpSimpan($koneksi, $idc, 'tampil_logo_pemda', $tampil)) lpBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
   if ($tampil !== (int) $lama['tampil_logo_pemda']) {
      logAktivitas($koneksi, 'pengaturan', 'ubah', $ref, $tampil ? 'Logo Pemda ditampilkan di cetakan' : 'Logo Pemda disembunyikan dari cetakan',
         ['tampil_logo_pemda' => (int) $lama['tampil_logo_pemda']], ['tampil_logo_pemda' => $tampil]);
   }
   lpBalas(['status' => 'success', 'tampil' => $tampil]);
}

if ($aksi === 'hapus') {
   if (!lpSimpan($koneksi, $idc, 'logo_pemda', '')) lpBalas(['status' => 'error', 'message' => 'Gagal menghapus'], 500);
   logAktivitas($koneksi, 'pengaturan', 'hapus', $ref, 'Logo Pemda dihapus', ['logo_pemda' => $lama['logo_pemda']], ['logo_pemda' => '']);
   lpBalas(['status' => 'success']);
}

if ($aksi === 'upload') {
   $f = $_FILES['logo'] ?? null;
   if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) lpBalas(['status' => 'error', 'message' => 'Pilih berkas logo terlebih dahulu.'], 422);
   if ($f['size'] > 2 * 1024 * 1024) lpBalas(['status' => 'error', 'message' => 'Ukuran logo maksimal 2 MB.'], 422);
   $jenis = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
   $info = @getimagesize($f['tmp_name']);
   $ext = $info ? ($jenis[$info['mime']] ?? null) : null;
   if (!$ext) lpBalas(['status' => 'error', 'message' => 'Logo harus berupa gambar PNG, JPG, atau WEBP.'], 422);

   $nama = 'logo_pemda_' . $idc . '_' . time() . '.' . $ext;
   $tujuan = dirname(__DIR__, 2) . '/uploads/' . $nama;
   if (!move_uploaded_file($f['tmp_name'], $tujuan)) lpBalas(['status' => 'error', 'message' => 'Logo gagal disimpan di server.'], 500);
   if (!lpSimpan($koneksi, $idc, 'logo_pemda', $nama)) {
      @unlink($tujuan);
      lpBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
   }
   logAktivitas($koneksi, 'pengaturan', 'upload_file', $ref, 'Logo Pemda diganti', ['logo_pemda' => $lama['logo_pemda']], ['logo_pemda' => $nama]);
   lpBalas(['status' => 'success', 'logo' => 'uploads/' . rawurlencode($nama)]);
}

lpBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
