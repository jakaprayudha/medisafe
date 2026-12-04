<?php
/**
 * QR TTE (PNG) untuk tanda tangan petugas yang diisi JavaScript pada cetakan model 2 (lihat utility/cetakModel2.php).
 *   ?d=<kode dokumen>&f=<berkas tanda tangan di uploads/ttd_faskes>
 *   &h=s|p -> potongan HTML kartu TTE (s = kartu, p = kolom paraf) alih-alih PNG
 * Wajib login; dokumen harus milik faskes sesi dan berkas harus milik pengguna faskes itu.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/cetakTte.php';
require_once __DIR__ . '/../admin/print/qr_local.php';
mysqli_report(MYSQLI_REPORT_OFF);

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$login = !empty($_SESSION['uid_user']);
session_write_close();

function tqGagal(int $c): void
{
   http_response_code($c);
   header('Content-Type: image/gif');
   echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'); // 1x1 transparan
   exit;
}

if (!$login || $idc <= 0) tqGagal(401);
$kode = tteKodeBersih((string) ($_GET['d'] ?? ''));
$berkas = basename((string) ($_GET['f'] ?? ''));
if ($kode === '' || $berkas === '' || $berkas === '.' || $berkas === '..') tqGagal(400);

tteSiapkan($koneksi);
$st = $koneksi->prepare("SELECT id_dokumen, kode FROM cetak_dokumen WHERE kode = ? AND id_customer = ? AND dibuat_pada >= NOW() - INTERVAL 1 DAY LIMIT 1");
if (!$st) tqGagal(500);
$st->bind_param('si', $kode, $idc);
$st->execute();
$dok = $st->get_result()->fetch_assoc();
$st->close();
if (!$dok) tqGagal(404);

tteKonteksMulai($koneksi, ['id' => (int) $dok['id_dokumen'], 'kode' => $dok['kode']], $idc);
$p = tteDariBerkas($berkas);
if (!$p) tqGagal(404);
$h = (string) ($_GET['h'] ?? '');
if ($h === 's' || $h === 'p') {
   header('Content-Type: text/html; charset=UTF-8');
   header('Cache-Control: private, max-age=3600');
   echo $h === 'p' ? tteStempelParaf($p) : tteStempelSedang($p);
   exit;
}
$uri = qrDataUri($p['url'], 180);
if ($uri === '') tqGagal(500);

header('Content-Type: image/png');
header('Cache-Control: private, max-age=3600');
echo base64_decode(substr($uri, strpos($uri, ',') + 1));
