<?php
/**
 * Tagihan langganan MediSafe milik klinik yang sedang login (module/admin/tagihan_langganan). Hanya admin klinik.
 *  GET  aksi=daftar               -> tagihan (terbit, lunas, batal; draft tidak ditampilkan) + gateway aktif + transaksi
 *  POST aksi=bayar  id            -> buat / pakai ulang transaksi di gateway pilihan superadmin -> { url }
 *  POST aksi=cek    order_id      -> tanya status ke gateway; lunas -> tagihan ikut lunas
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/paymentGateway.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireRole(['admin']);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$oleh = (string) ($_SESSION['username'] ?? '');
session_write_close();

function tkBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}
if ($idc <= 0) tkBalas(['success' => false, 'message' => 'Session tidak valid'], 401);

$aksi = (string) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['aksi'] ?? '') : ($_GET['aksi'] ?? 'daftar'));

try {
   $s = pgSetting($koneksi);
   if ($aksi === 'daftar') {
      $tagihan = kkBaris($koneksi, "SELECT id, nomor, periode_mulai, periode_akhir, uraian, jumlah, diskon, ppn_persen, ppn, total, tanggal, jatuh_tempo,
            status, tanggal_lunas, metode_bayar
         FROM tagihan_langganan WHERE id_customer = ? AND status IN ('terbit', 'lunas', 'batal') ORDER BY FIELD(status, 'terbit', 'lunas', 'batal'), tanggal DESC, id DESC", 'i', [$idc]);
      $trx = kkBaris($koneksi, "SELECT id_tagihan, gateway, order_id, jumlah, status, metode, url, created_at, dibayar_at, kedaluwarsa_at
         FROM pg_transaksi WHERE id_customer = ? ORDER BY id DESC LIMIT 300", 'i', [$idc]);
      $per = [];
      foreach ($trx as $x) {
         // URL bayar hanya untuk transaksi yang masih berlaku
         if ($x['status'] !== 'pending' || ($x['kedaluwarsa_at'] && strtotime($x['kedaluwarsa_at']) < time())) $x['url'] = null;
         $per[(int) $x['id_tagihan']][] = $x;
      }
      foreach ($tagihan as &$t) $t['transaksi'] = $per[(int) $t['id']] ?? [];
      unset($t);
      $ks = kkSetting($koneksi);
      tkBalas(['success' => true, 'tagihan' => $tagihan, 'status_trx' => PG_STATUS,
         'gateway' => pgSiap($s) ? ['kode' => $s['pg_aktif'], 'nama' => PG_GATEWAY[$s['pg_aktif']], 'sandbox' => $s['pg_mode'] !== 'production'] : null,
         'rekening' => $ks['tagihan_rekening'] ?? '', 'catatan' => $ks['tagihan_catatan'] ?? '']);
   }

   if ($aksi === 'bayar') {
      $kembali = pgUrlDasar() . '/module/admin/tagihan_langganan';
      $trx = pgBayar($koneksi, (int) ($_POST['id'] ?? 0), $idc, $kembali, $oleh);
      tkBalas(['success' => true, 'url' => $trx['url'], 'order_id' => $trx['order_id']]);
   }

   if ($aksi === 'cek') {
      $trx = pgTransaksi($koneksi, 'order_id', (string) ($_POST['order_id'] ?? ''));
      if (!$trx || (int) $trx['id_customer'] !== $idc) tkBalas(['success' => false, 'message' => 'Transaksi tidak ditemukan'], 404);
      if ($trx['status'] === 'pending') {
         $trx = pgSelesaikan($koneksi, $trx, pgStatusGateway($koneksi, $trx), 'cek admin klinik ' . $oleh);
      }
      tkBalas(['success' => true, 'status' => $trx['status'], 'label' => PG_STATUS[$trx['status']], 'metode' => $trx['metode']]);
   }

   tkBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
} catch (InvalidArgumentException $e) {
   tkBalas(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[tagihanKlinikController] ' . $e->getMessage());
   tkBalas(['success' => false, 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan pada server'], 500);
}
