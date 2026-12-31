<?php
/**
 * Lini produk per faskes (setting_clinic.lini_produk: klinik | praktik | gigi | puskesmas | kecantikan | hewan) — lihat utility/liniProduk.php.
 * Hanya superadmin/administrator (module/administrator/master-faskes).
 *
 *   GET  semua=1                          -> {status, data: {id_customer: 'klinik'|'praktik'}}
 *   POST id_customer=.., lini=klinik|praktik -> simpan (hanya mengganti menu; tidak membuat/menghapus data)
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function lpBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

requireRole(['superadmin', 'administrator']);
$idc = (int) ($_POST['id_customer'] ?? 0);
session_write_close();

lpSiapkanKolom($koneksi);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
   $data = [];
   $r = $koneksi->query("SELECT id_customer, lini_produk FROM setting_clinic");
   if ($r) while ($row = $r->fetch_assoc()) $data[(string) $row['id_customer']] = lpNormal($row['lini_produk']);
   lpBalas(['status' => 'success', 'data' => $data, 'daftar' => LP_DAFTAR]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') lpBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
if ($idc <= 0) lpBalas(['status' => 'error', 'message' => 'Faskes tidak valid'], 422);

$lini = (string) ($_POST['lini'] ?? '');
if (!isset(LP_DAFTAR[$lini])) lpBalas(['status' => 'error', 'message' => 'Lini produk tidak valid'], 422);

$lama = lpBaca($koneksi, $idc);
if ($lama === null) lpBalas(['status' => 'error', 'message' => 'Profil faskes belum dibuat.'], 404);

$st = $koneksi->prepare("UPDATE setting_clinic SET lini_produk = ? WHERE id_customer = ?");
$st->bind_param('si', $lini, $idc);
$ok = $st->execute();
$st->close();
if (!$ok || lpBaca($koneksi, $idc) !== $lini) lpBalas(['status' => 'error', 'message' => 'Gagal menyimpan lini produk.'], 500);

if ($lini !== $lama) {
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'setting_clinic', 'id' => $idc, 'label' => 'Lini produk'],
      'Lini produk diubah ke ' . LP_DAFTAR[$lini], ['lini_produk' => $lama], ['lini_produk' => $lini], $idc);
}
lpBalas(['status' => 'success', 'lini' => $lini]);
