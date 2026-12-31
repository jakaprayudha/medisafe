<?php
/**
 * Jenis klinik per faskes (setting_clinic.jenis_klinik: pratama | utama) — lihat utility/jenisKlinik.php.
 * Hanya superadmin/administrator (module/administrator/master-faskes).
 *
 *   GET  semua=1                      -> {status, data: {id_customer: 'pratama'|'utama'}}
 *   GET  id_customer=..               -> {status, jenis, punya_profil}
 *   POST id_customer=.., jenis=pratama|utama -> simpan
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/jenisKlinik.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function jkBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

requireRole(['superadmin', 'administrator']);
$idc = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id_customer'] ?? 0) : ($_GET['id_customer'] ?? 0));
session_write_close();

jkSiapkanKolom($koneksi);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
   if (($_GET['semua'] ?? '') === '1') {
      $data = [];
      $r = $koneksi->query("SELECT id_customer, jenis_klinik FROM setting_clinic");
      if ($r) while ($row = $r->fetch_assoc()) $data[(string) $row['id_customer']] = $row['jenis_klinik'] === JK_UTAMA ? JK_UTAMA : JK_PRATAMA;
      jkBalas(['status' => 'success', 'data' => $data]);
   }
   if ($idc <= 0) jkBalas(['status' => 'error', 'message' => 'Faskes tidak valid'], 422);
   $jenis = jkBaca($koneksi, $idc);
   jkBalas(['status' => 'success', 'jenis' => $jenis ?? JK_PRATAMA, 'punya_profil' => $jenis !== null]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jkBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
if ($idc <= 0) jkBalas(['status' => 'error', 'message' => 'Faskes tidak valid'], 422);

$jenis = (string) ($_POST['jenis'] ?? '');
if (!in_array($jenis, [JK_PRATAMA, JK_UTAMA], true)) jkBalas(['status' => 'error', 'message' => 'Jenis klinik tidak valid'], 422);

$lama = jkBaca($koneksi, $idc);
if ($lama === null) jkBalas(['status' => 'error', 'message' => 'Profil faskes belum dibuat. Simpan profil faskes terlebih dahulu.'], 404);

$st = $koneksi->prepare("UPDATE setting_clinic SET jenis_klinik = ? WHERE id_customer = ?");
if (!$st) jkBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
$st->bind_param('si', $jenis, $idc);
$ok = $st->execute();
$st->close();
if (!$ok || jkBaca($koneksi, $idc) !== $jenis) {
   error_log("[jenisKlinik] idc=$idc minta=$jenis err=" . $koneksi->error);
   jkBalas(['status' => 'error', 'message' => 'Gagal menyimpan jenis klinik.'], 500);
}

if ($jenis !== $lama) {
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'setting_clinic', 'id' => $idc, 'label' => 'Jenis klinik'],
      $jenis === JK_UTAMA ? 'Jenis klinik diubah ke Klinik Utama (RME Anestesi & Operasi aktif)' : 'Jenis klinik diubah ke Klinik Pratama (RME Anestesi & Operasi disembunyikan)',
      ['jenis_klinik' => $lama], ['jenis_klinik' => $jenis], $idc);
}
jkBalas(['status' => 'success', 'jenis' => $jenis]);
