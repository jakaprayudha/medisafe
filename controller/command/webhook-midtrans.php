<?php
/**
 * HTTP notification Midtrans untuk pembayaran tagihan langganan (utility/paymentGateway.php).
 * Isi di Midtrans Dashboard > Settings > Payment > Notification URL:
 *   https://<domain>/controller/command/webhook-midtrans.php
 * Folder controller/command tidak memeriksa sesi; keaslian dicek dengan signature_key
 * (SHA512 order_id + status_code + gross_amount + server key), lalu status tetap ditanyakan ulang ke API Midtrans.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/paymentGateway.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function whBalas(int $c, string $pesan): void
{
   http_response_code($c);
   echo json_encode(['message' => $pesan]);
   exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') whBalas(405, 'Method tidak diizinkan');
$s = pgSetting($koneksi);
if ($s['pg_midtrans_server'] === '') whBalas(403, 'Midtrans belum dikonfigurasi');
$j = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($j)) whBalas(400, 'Isi tidak valid');
$orderId = (string) ($j['order_id'] ?? '');
$tanda = hash('sha512', $orderId . (string) ($j['status_code'] ?? '') . (string) ($j['gross_amount'] ?? '') . $s['pg_midtrans_server']);
if (!hash_equals($tanda, (string) ($j['signature_key'] ?? ''))) whBalas(403, 'Signature tidak valid');

$trx = pgTransaksi($koneksi, 'order_id', $orderId);
if (!$trx || $trx['gateway'] !== 'midtrans') whBalas(200, 'Diabaikan: transaksi tidak dikenal');
try {
   $trx = pgSelesaikan($koneksi, $trx, pgStatusGateway($koneksi, $trx), 'webhook midtrans');
   whBalas(200, 'OK: ' . $trx['status']);
} catch (Throwable $e) {
   error_log('[webhook-midtrans] ' . $orderId . ': ' . $e->getMessage());
   whBalas(500, 'Gagal diproses, coba lagi');
}
