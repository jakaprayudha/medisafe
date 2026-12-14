<?php
/**
 * Status koneksi BPJS (PCare & Antrean Online). Lihat utility/bpjsStatus.php.
 *   GET  aksi=status   -> status tersimpan / diperiksa ulang bila lebih dari 5 menit (indikator navbar)
 *   POST aksi=cek      -> periksa sekarang (dibatasi sekali per 30 detik per faskes)
 *   GET  aksi=riwayat  -> 100 pemeriksaan terakhir + ringkasan 24 jam
 * Semua role yang login di faskes boleh melihat; kredensial tidak pernah dikirim ke browser.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/bpjsStatus.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function bscJawab(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

if (empty($_SESSION['uid_user'])) bscJawab(['success' => false, 'message' => 'Session tidak valid / expired'], 401);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$oleh = (string) (($_SESSION['fullname'] ?? '') ?: ($_SESSION['username'] ?? ''));
session_write_close(); // pemeriksaan bisa beberapa detik: jangan menahan halaman lain
if ($idc <= 0) bscJawab(['success' => true, 'dipakai' => false, 'alasan' => 'tanpa_faskes']);
bsSiapTabel($koneksi);

$aksi = (string) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['aksi'] ?? '') : ($_GET['aksi'] ?? 'status'));

switch ($aksi) {
   case 'status':
      bscJawab(['success' => true] + bsStatus($koneksi, $idc, false));

   case 'cek': {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') bscJawab(['success' => false, 'message' => 'Metode tidak diizinkan'], 405);
      $st = $koneksi->prepare("SELECT MIN(TIMESTAMPDIFF(SECOND, dicek_at, NOW())) FROM bpjs_status WHERE id_customer = ?");
      $st->bind_param('i', $idc);
      $st->execute();
      $umur = $st->get_result()->fetch_row()[0];
      $st->close();
      $paksa = $umur === null || (int) $umur >= 30;
      bscJawab(['success' => true, 'diperiksa_ulang' => $paksa] + bsStatus($koneksi, $idc, $paksa, $oleh));
   }

   case 'riwayat': {
      $st = $koneksi->prepare("SELECT layanan, status, kode, pesan, ms, oleh, dicek_at FROM bpjs_status_log WHERE id_customer = ? ORDER BY id DESC LIMIT 100");
      $st->bind_param('i', $idc);
      $st->execute();
      $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      $st = $koneksi->prepare("SELECT layanan, COUNT(*) n, SUM(status = 'error') gagal, ROUND(AVG(CASE WHEN status <> 'error' THEN ms END)) rata_ms
         FROM bpjs_status_log WHERE id_customer = ? AND dicek_at >= NOW() - INTERVAL 1 DAY GROUP BY layanan");
      $st->bind_param('i', $idc);
      $st->execute();
      $ring = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      bscJawab(['success' => true, 'data' => $rows, 'ringkasan_24jam' => $ring]);
   }

   default:
      bscJawab(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
}
