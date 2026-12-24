<?php
/**
 * Pengaturan payment gateway tagihan langganan (module/administrator/payment-gateway). Hanya superadmin/administrator.
 *  GET  aksi=setting                     -> pengaturan (tanpa kunci rahasia) + URL webhook + transaksi terakhir
 *  POST aksi=simpan  pg_aktif pg_mode pg_kedaluwarsa_jam [pg_xendit_secret pg_xendit_token pg_midtrans_server] [hapus[]=kunci]
 *  POST aksi=uji     gateway=xendit|midtrans -> cek kunci API ke gateway
 *  POST aksi=cek     id                     -> tanya ulang status satu transaksi ke gateway
 * Kunci rahasia hanya diganti bila diisi; kosong = tetap.
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/paymentGateway.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireRole(['superadmin', 'administrator']);
$oleh = (string) ($_SESSION['username'] ?? 'superadmin');
session_write_close();

function pgcBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$aksi = (string) ($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['aksi'] ?? '') : ($_GET['aksi'] ?? 'setting'));

try {
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      $s = pgSetting($koneksi);
      $dasar = pgUrlDasar();
      $trx = kkBaris($koneksi, "SELECT p.id, p.id_tagihan, p.gateway, p.mode, p.order_id, p.jumlah, p.status, p.metode, p.created_at, p.dibayar_at, p.kedaluwarsa_at,
            p.catatan, p.dibuat_oleh, t.nomor,
            (SELECT sc.clinic_name FROM setting_clinic sc WHERE sc.id_customer = p.id_customer AND sc.status != 99 ORDER BY sc.id LIMIT 1) clinic_name
         FROM pg_transaksi p LEFT JOIN tagihan_langganan t ON t.id = p.id_tagihan
         ORDER BY p.id DESC LIMIT 200");
      pgcBalas(['success' => true, 'setting' => pgSettingAman($s), 'siap' => pgSiap($s), 'gateway' => PG_GATEWAY, 'status' => PG_STATUS,
         'webhook' => ['xendit' => $dasar . '/controller/command/webhook-xendit.php', 'midtrans' => $dasar . '/controller/command/webhook-midtrans.php'],
         'transaksi' => $trx]);
   }

   if ($aksi === 'simpan') {
      $lama = pgSetting($koneksi);
      $baru = [];
      $aktif = (string) ($_POST['pg_aktif'] ?? '');
      if ($aktif !== '' && !isset(PG_GATEWAY[$aktif])) pgcBalas(['success' => false, 'message' => 'Pilihan gateway tidak valid'], 422);
      $mode = (string) ($_POST['pg_mode'] ?? 'sandbox');
      if (!in_array($mode, ['sandbox', 'production'], true)) pgcBalas(['success' => false, 'message' => 'Mode tidak valid'], 422);
      $jam = (int) ($_POST['pg_kedaluwarsa_jam'] ?? 24);
      if ($jam < 1 || $jam > 168) pgcBalas(['success' => false, 'message' => 'Batas waktu bayar 1–168 jam'], 422);
      $baru = ['pg_aktif' => $aktif, 'pg_mode' => $mode, 'pg_kedaluwarsa_jam' => (string) $jam];
      foreach (PG_RAHASIA as $r) {
         $v = trim((string) ($_POST[$r] ?? ''));
         if ($v !== '') {
            if (strlen($v) > 300 || preg_match('/\s/', $v)) pgcBalas(['success' => false, 'message' => 'Format kunci tidak valid'], 422);
            $baru[$r] = $v;
         }
      }
      foreach ((array) ($_POST['hapus'] ?? []) as $h) if (in_array($h, PG_RAHASIA, true)) $baru[$h] = '';
      $cek = array_merge($lama, $baru);
      if ($aktif !== '' && !pgSiap($cek)) {
         pgcBalas(['success' => false, 'message' => $aktif === 'xendit' ? 'Isi Secret Key dan Webhook Verification Token Xendit dulu.' : 'Isi Server Key Midtrans dulu.'], 422);
      }
      pgSimpan($koneksi, $baru);
      $ringkas = fn($s) => ['gateway' => $s['pg_aktif'] ?: 'nonaktif', 'mode' => $s['pg_mode'], 'kedaluwarsa_jam' => $s['pg_kedaluwarsa_jam'],
         'kunci_diganti' => implode(',', array_keys(array_intersect_key($baru, array_flip(PG_RAHASIA))))];
      logAktivitas($koneksi, 'pengaturan', 'payment_gateway', ['tipe' => 'setting', 'label' => 'Payment gateway'], 'Pengaturan payment gateway diubah',
         $ringkas($lama) + ['kunci_diganti' => ''], $ringkas($cek), 0);
      $s = pgSetting($koneksi);
      pgcBalas(['success' => true, 'message' => 'Pengaturan disimpan', 'setting' => pgSettingAman($s), 'siap' => pgSiap($s)]);
   }

   if ($aksi === 'uji') {
      $s = pgSetting($koneksi);
      $gw = (string) ($_POST['gateway'] ?? $s['pg_aktif']);
      if ($gw === 'xendit') {
         if ($s['pg_xendit_secret'] === '') pgcBalas(['success' => false, 'message' => 'Secret Key Xendit belum diisi']);
         [$kode, $j] = pgHttp('GET', 'https://api.xendit.co/balance', $s['pg_xendit_secret']);
         if ($kode === 401) pgcBalas(['success' => false, 'message' => 'Secret Key Xendit ditolak (tidak valid).']);
         $mode = str_starts_with($s['pg_xendit_secret'], 'xnd_production_') ? 'production' : (str_starts_with($s['pg_xendit_secret'], 'xnd_development_') ? 'sandbox' : '');
         $beda = $mode !== '' && $mode !== $s['pg_mode'] ? ' Perhatian: kunci ini kunci ' . $mode . ', sedangkan mode yang dipilih ' . $s['pg_mode'] . '.' : '';
         pgcBalas(['success' => true, 'message' => 'Kunci Xendit diterima' . ($kode === 403 ? ' (kunci tidak punya izin membaca saldo, tidak masalah untuk invoice).' : '.') . $beda]);
      }
      if ($gw === 'midtrans') {
         if ($s['pg_midtrans_server'] === '') pgcBalas(['success' => false, 'message' => 'Server Key Midtrans belum diisi']);
         [$kode, $j] = pgHttp('GET', pgUrlMidtrans($s['pg_mode'], false) . 'uji-koneksi-medisafe/status', $s['pg_midtrans_server']);
         $sc = (string) ($j['status_code'] ?? $kode);
         if ($sc === '401') pgcBalas(['success' => false, 'message' => 'Server Key Midtrans ditolak untuk mode ' . $s['pg_mode'] . '. Pastikan kunci dan mode (sandbox/production) cocok.']);
         if ($sc === '404') pgcBalas(['success' => true, 'message' => 'Server Key Midtrans diterima (mode ' . $s['pg_mode'] . ').']);
         pgcBalas(['success' => false, 'message' => 'Jawaban Midtrans tidak terduga: ' . ($j['status_message'] ?? ('HTTP ' . $kode))]);
      }
      pgcBalas(['success' => false, 'message' => 'Pilih gateway yang akan diuji'], 422);
   }

   if ($aksi === 'cek') {
      $trx = pgTransaksi($koneksi, 'id', (int) ($_POST['id'] ?? 0));
      if (!$trx) pgcBalas(['success' => false, 'message' => 'Transaksi tidak ditemukan'], 404);
      $g = pgStatusGateway($koneksi, $trx);
      $trx = pgSelesaikan($koneksi, $trx, $g, 'cek superadmin ' . $oleh);
      pgcBalas(['success' => true, 'message' => 'Status: ' . PG_STATUS[$trx['status']], 'transaksi' => $trx]);
   }

   pgcBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
} catch (Throwable $e) {
   error_log('[paymentGatewayController] ' . $e->getMessage());
   pgcBalas(['success' => false, 'message' => $e instanceof RuntimeException ? $e->getMessage() : 'Terjadi kesalahan pada server'], 500);
}
