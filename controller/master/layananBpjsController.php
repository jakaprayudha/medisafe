<?php
/**
 * Saklar layanan BPJS per faskes (setting_clinic.layanan_bpjs) — lihat utility/layananBpjs.php.
 *   Admin klinik (module/admin/setting_faskes): hanya faskes sendiri.
 *   Superadmin/administrator (module/administrator/master-faskes): faskes mana pun lewat id_customer.
 *
 *   GET  [id_customer]          -> {status, aktif, punya_profil, ada_pcare, ada_antrol}
 *   GET  semua=1 (superadmin)   -> {status, data: {id_customer: 0|1}}
 *   POST aktif=0|1 [id_customer] -> simpan
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/layananBpjs.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function lbBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

requireRole(['admin', 'superadmin', 'administrator']);
$super = in_array($_SESSION['roles'] ?? '', ['superadmin', 'administrator'], true);
$idcSesi = (int) ($_SESSION['id_customer'] ?? 0);
$minta = (int) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id_customer'] ?? 0) : ($_GET['id_customer'] ?? 0));
// admin klinik selalu faskes sendiri; superadmin boleh memilih faskes
$idc = $super && $minta > 0 ? $minta : $idcSesi;
session_write_close();

bpjsSiapkanKolom($koneksi);

function lbAdaBaris(mysqli $k, string $tabel, int $idc): bool
{
   try {
      $st = $k->prepare("SELECT 1 FROM `$tabel` WHERE id_customer = ? LIMIT 1");
      if (!$st) return false;
      $st->bind_param('i', $idc);
      $st->execute();
      $ada = (bool) $st->get_result()->fetch_row();
      $st->close();
      return $ada;
   } catch (Throwable $e) {
      return false;
   }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
   if (($_GET['semua'] ?? '') === '1') {
      if (!$super) lbBalas(['status' => 'error', 'message' => 'Akses ditolak'], 403);
      $data = [];
      $r = $koneksi->query("SELECT id_customer, layanan_bpjs FROM setting_clinic");
      if ($r) while ($row = $r->fetch_assoc()) $data[(string) $row['id_customer']] = (int) ($row['layanan_bpjs'] ?? 1);
      lbBalas(['status' => 'success', 'data' => $data]);
   }
   if ($idc <= 0) lbBalas(['status' => 'error', 'message' => 'Session tidak valid / expired'], 401);
   $nilai = bpjsBacaSaklar($koneksi, $idc);
   lbBalas([
      'status' => 'success',
      'aktif' => $nilai === null ? 1 : $nilai,
      'punya_profil' => $nilai !== null,
      'ada_pcare' => lbAdaBaris($koneksi, 'setting_pcare', $idc),
      'ada_antrol' => lbAdaBaris($koneksi, 'setting_antrol', $idc),
   ]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') lbBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
if ($idc <= 0) lbBalas(['status' => 'error', 'message' => 'Faskes tidak valid'], 422);

$aktif = (string) ($_POST['aktif'] ?? '');
if ($aktif !== '0' && $aktif !== '1') lbBalas(['status' => 'error', 'message' => 'Nilai layanan BPJS tidak valid'], 422);
$aktif = (int) $aktif;

$lama = bpjsBacaSaklar($koneksi, $idc);
if ($lama === null) lbBalas(['status' => 'error', 'message' => 'Profil faskes belum dibuat. Simpan profil faskes terlebih dahulu.'], 404);

$st = $koneksi->prepare("UPDATE setting_clinic SET layanan_bpjs = ? WHERE id_customer = ?");
if (!$st) lbBalas(['status' => 'error', 'message' => 'Gagal menyimpan'], 500);
$st->bind_param('ii', $aktif, $idc);
$ok = $st->execute();
$st->close();
if (!$ok || bpjsBacaSaklar($koneksi, $idc) !== $aktif) {
   error_log("[layananBpjs] idc=$idc minta=$aktif err=" . $koneksi->error);
   lbBalas(['status' => 'error', 'message' => 'Gagal menyimpan layanan BPJS.'], 500);
}

if ($aktif !== $lama) {
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'setting_clinic', 'id' => $idc, 'label' => 'Layanan BPJS'],
      $aktif ? 'Layanan BPJS diaktifkan (klinik rekanan BPJS)' : 'Layanan BPJS dinonaktifkan (klinik umum)',
      ['layanan_bpjs' => $lama], ['layanan_bpjs' => $aktif], $idc);
}
lbBalas(['status' => 'success', 'aktif' => $aktif]);
