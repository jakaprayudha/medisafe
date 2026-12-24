<?php
/**
 * Webhook invoice Xendit untuk pembayaran tagihan langganan (utility/paymentGateway.php).
 * Daftarkan URL ini di Xendit Dashboard > Settings > Webhooks > "Invoices paid":
 *   https://<domain>/controller/command/webhook-xendit.php
 * Folder controller/command tidak memeriksa sesi; keaslian dicek dengan header X-CALLBACK-TOKEN = Webhook Verification
 * Token, lalu status tetap ditanyakan ulang ke API Xendit (isi notifikasi tidak dipercaya begitu saja).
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
$token = (string) ($_SERVER['HTTP_X_CALLBACK_TOKEN'] ?? '');
if ($s['pg_xendit_token'] === '' || $token === '' || !hash_equals($s['pg_xendit_token'], $token)) whBalas(403, 'Token tidak valid');

$j = json_decode((string) file_get_contents('php://input'), true);
$orderId = is_array($j) ? (string) ($j['external_id'] ?? '') : '';
if ($orderId === '') whBalas(200, 'Diabaikan: tanpa external_id');
$trx = pgTransaksi($koneksi, 'order_id', $orderId);
if (!$trx || $trx['gateway'] !== 'xendit') whBalas(200, 'Diabaikan: transaksi tidak dikenal'); // 200 supaya Xendit tidak mengulang terus
try {
   $trx = pgSelesaikan($koneksi, $trx, pgStatusGateway($koneksi, $trx), 'webhook xendit');
   whBalas(200, 'OK: ' . $trx['status']);
} catch (Throwable $e) {
   error_log('[webhook-xendit] ' . $orderId . ': ' . $e->getMessage());
   whBalas(500, 'Gagal diproses, coba lagi');   // Xendit mengirim ulang
}
