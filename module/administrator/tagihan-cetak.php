<?php
/**
 * Cetak / unduh invoice langganan. ?id=<tagihan_langganan.id>[&pdf=1]
 * Hanya superadmin/administrator.
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/tagihanLangganan.php';
require_once __DIR__ . '/../../utility/auditAkses.php';
@session_start();
$peran = (string) ($_SESSION['roles'] ?? '');
$login = isset($_SESSION['uid_user']);
$idcSesi = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();

function tgTolak(int $kode, string $pesan): void
{
   http_response_code($kode);
   header('Content-Type: text/html; charset=utf-8');
   echo '<!doctype html><meta charset="utf-8"><title>Invoice</title><div style="font-family:Arial,sans-serif;color:#555;text-align:center;padding:60px 20px">' . htmlspecialchars($pesan) . '</div>';
   exit;
}

if (!$login) tgTolak(401, 'Sesi berakhir. Silakan login kembali.');
$adminKlinik = $peran === 'admin' && $idcSesi > 0; // admin klinik: hanya invoice kliniknya sendiri yang sudah terbit (module/admin/tagihan_langganan)
if (!$adminKlinik && !in_array($peran, ['superadmin', 'administrator'], true)) tgTolak(403, 'Anda tidak memiliki akses ke invoice.');
mysqli_report(MYSQLI_REPORT_OFF);
$t = tgAda($koneksi, (int) ($_GET['id'] ?? 0));
if (!$t || ($adminKlinik && ((int) $t['id_customer'] !== $idcSesi || $t['status'] === 'draft'))) tgTolak(404, 'Invoice tidak ditemukan.');
$s = kkSetting($koneksi);
$kl = tgKlinik($koneksi, (int) $t['id_customer']) ?? ['clinic_name' => $t['clinic_name']];
header('Cache-Control: private, no-store');

if (!empty($_GET['pdf'])) {
   $pdf = tgPdf($t, $kl, $s);
   if (!$pdf) tgTolak(500, 'Gagal membuat PDF.');
   auditCatat($koneksi, 'lihat', 'module/administrator/tagihan-cetak.php', (int) $t['id_customer'], 'Unduh PDF ' . $t['nomor'], 'id=' . $t['id'] . '&pdf=1', AUDIT_JEDA_LIHAT);
   header('Content-Type: application/pdf');
   header('Content-Disposition: ' . (!empty($_GET['unduh']) ? 'attachment' : 'inline') . '; filename="' . tgNamaBerkas($t) . '"');
   header('Content-Length: ' . strlen($pdf));
   echo $pdf;
   exit;
}

auditCatat($koneksi, 'lihat', 'module/administrator/tagihan-cetak.php', (int) $t['id_customer'], 'Cetak ' . $t['nomor'], 'id=' . $t['id'], AUDIT_JEDA_LIHAT);
$html = tgHtml($t, $kl, $s);
$bar = '<div class="no-print" style="position:sticky;top:0;background:#f8fafc;border-bottom:1px solid #e5e7eb;padding:10px;text-align:center;font-family:Arial,sans-serif">
   <button onclick="window.print()" style="padding:6px 14px;border:0;border-radius:6px;background:#4f46e5;color:#fff;cursor:pointer">Cetak</button>
   <a href="?id=' . (int) $t['id'] . '&pdf=1&unduh=1" style="margin-left:8px;padding:6px 14px;border-radius:6px;background:#e2e8f0;color:#111;text-decoration:none">Unduh PDF</a></div>
   <div style="max-width:800px;margin:20px auto;padding:0 20px">';
echo str_replace(['</style>', '<body>', '</body>'], ['@media print { .no-print { display: none !important; } } </style>', '<body>' . $bar, '</div></body>'], $html);
