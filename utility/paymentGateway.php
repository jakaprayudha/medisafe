<?php
/**
 * Pembayaran online tagihan langganan MediSafe (tagihan_langganan) lewat Xendit atau Midtrans.
 *
 *  - Superadmin memilih gateway aktif + kunci API di module/administrator/payment-gateway
 *    (disimpan di kk_setting, kunci pg_*; kunci rahasia tidak pernah dikirim ke browser).
 *  - Admin klinik membayar tagihan berstatus "terbit" di module/admin/tagihan_langganan: pgBayar() membuat
 *    invoice Xendit / transaksi Snap Midtrans dan mengembalikan URL halaman bayar gateway.
 *  - Lunas otomatis lewat webhook (controller/command/webhook-xendit.php, webhook-midtrans.php) atau saat admin klinik
 *    menekan "Cek status". Keduanya selalu menanyakan status ke API gateway (bukan percaya isi notifikasi), lalu
 *    pgSelesaikan() menandai tagihan lunas lewat tgLunas() (tercatat juga di ms_faskes_payment).
 *  - Setiap percobaan bayar = satu baris pg_transaksi. Satu transaksi hanya bisa melunasi sekali (UPDATE ... WHERE status='pending').
 */
require_once __DIR__ . '/tagihanLangganan.php';

const PG_GATEWAY = ['xendit' => 'Xendit', 'midtrans' => 'Midtrans'];
const PG_SETTING_BAWAAN = [
   'pg_aktif' => '',               // '' (nonaktif) | xendit | midtrans
   'pg_mode' => 'sandbox',         // sandbox | production
   'pg_kedaluwarsa_jam' => '24',
   'pg_xendit_secret' => '',
   'pg_xendit_token' => '',
   'pg_midtrans_server' => '',
];
const PG_RAHASIA = ['pg_xendit_secret', 'pg_xendit_token', 'pg_midtrans_server'];
const PG_STATUS = ['pending' => 'Menunggu pembayaran', 'lunas' => 'Lunas', 'kedaluwarsa' => 'Kedaluwarsa', 'gagal' => 'Gagal'];

function pgSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   kkSiapkan($k);
   tgSiapkan($k);
   $k->query("CREATE TABLE IF NOT EXISTS pg_transaksi (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_tagihan INT NOT NULL,
      id_customer INT NOT NULL,
      gateway VARCHAR(10) NOT NULL,
      mode VARCHAR(10) NOT NULL,
      order_id VARCHAR(50) NOT NULL,
      ref_id VARCHAR(80) NULL,
      url VARCHAR(500) NULL,
      jumlah BIGINT NOT NULL,
      status VARCHAR(12) NOT NULL DEFAULT 'pending',
      metode VARCHAR(80) NULL,
      kedaluwarsa_at DATETIME NULL,
      dibayar_at DATETIME NULL,
      catatan VARCHAR(255) NULL,
      payload TEXT NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_pg_order (order_id),
      KEY idx_pg_tagihan (id_tagihan, status),
      KEY idx_pg_klinik (id_customer, created_at)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $siap = true;
}

function pgSetting(mysqli $k): array
{
   pgSiapkan($k);
   $s = PG_SETTING_BAWAAN;
   $r = $k->query("SELECT kunci, nilai FROM kk_setting WHERE kunci LIKE 'pg\\_%'");
   if ($r) foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) if (array_key_exists($x['kunci'], $s)) $s[$x['kunci']] = (string) $x['nilai'];
   return $s;
}

function pgSimpan(mysqli $k, array $nilai): void
{
   pgSiapkan($k);
   $st = $k->prepare("INSERT INTO kk_setting (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
   foreach ($nilai as $kunci => $v) {
      if (!array_key_exists($kunci, PG_SETTING_BAWAAN)) continue;
      $v = (string) $v;
      $st->bind_param('ss', $kunci, $v);
      $st->execute();
   }
   $st->close();
}

/** Untuk browser: rahasia diganti penanda ada/tidak + 4 karakter terakhir. */
function pgSettingAman(array $s): array
{
   foreach (PG_RAHASIA as $r) {
      $s[$r . '_ada'] = $s[$r] !== '';
      $s[$r . '_akhir'] = $s[$r] !== '' ? substr($s[$r], -4) : '';
      $s[$r] = '';
   }
   return $s;
}

/** Gateway siap dipakai (dipilih dan kuncinya lengkap). */
function pgSiap(array $s): bool
{
   if ($s['pg_aktif'] === 'xendit') return $s['pg_xendit_secret'] !== '' && $s['pg_xendit_token'] !== '';
   if ($s['pg_aktif'] === 'midtrans') return $s['pg_midtrans_server'] !== '';
   return false;
}

/* ===================== HTTP ===================== */

/** @return array{0:int,1:array|null,2:string} kode HTTP, JSON, teks mentah */
function pgHttp(string $metode, string $url, string $kunci, ?array $isi = null): array
{
   $ch = curl_init($url);
   curl_setopt_array($ch, [
      CURLOPT_CUSTOMREQUEST => $metode,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 25,
      CURLOPT_CONNECTTIMEOUT => 10,
      CURLOPT_USERPWD => $kunci . ':',
      CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
   ]);
   if ($isi !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($isi, JSON_UNESCAPED_UNICODE));
   $teks = curl_exec($ch);
   $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
   $err = curl_error($ch);
   curl_close($ch);
   if ($teks === false) throw new RuntimeException('Gateway tidak bisa dihubungi: ' . $err);
   $j = json_decode((string) $teks, true);
   return [$kode, is_array($j) ? $j : null, (string) $teks];
}

function pgUrlMidtrans(string $mode, bool $snap): string
{
   $prod = $mode === 'production';
   return $snap ? ($prod ? 'https://app.midtrans.com/snap/v1/transactions' : 'https://app.sandbox.midtrans.com/snap/v1/transactions')
      : ($prod ? 'https://api.midtrans.com/v2/' : 'https://api.sandbox.midtrans.com/v2/');
}

/* ===================== transaksi ===================== */

function pgTransaksi(mysqli $k, string $kolom, $nilai): ?array
{
   pgSiapkan($k);
   $kol = in_array($kolom, ['id', 'order_id', 'ref_id'], true) ? $kolom : 'id';
   $r = kkBaris($k, "SELECT * FROM pg_transaksi WHERE $kol = ? LIMIT 1", $kol === 'id' ? 'i' : 's', [$nilai]);
   return $r[0] ?? null;
}

/**
 * Buat (atau pakai ulang) transaksi pembayaran untuk satu tagihan terbit milik klinik.
 * @return array transaksi (dengan url halaman bayar)
 */
function pgBayar(mysqli $k, int $idTagihan, int $idc, string $urlKembali, string $oleh): array
{
   $s = pgSetting($k);
   if (!pgSiap($s)) throw new InvalidArgumentException('Pembayaran online belum diaktifkan. Hubungi tim MediSafe.');
   $t = tgAda($k, $idTagihan);
   if (!$t || (int) $t['id_customer'] !== $idc) throw new InvalidArgumentException('Tagihan tidak ditemukan.');
   if ($t['status'] !== 'terbit') throw new InvalidArgumentException('Tagihan ini tidak bisa dibayar (status: ' . $t['status'] . ').');
   $jumlah = (int) round((float) $t['total']);
   if ($jumlah < 10000) throw new InvalidArgumentException('Nominal tagihan terlalu kecil untuk pembayaran online (minimal Rp10.000).');
   $gw = $s['pg_aktif'];
   $mode = $s['pg_mode'] === 'production' ? 'production' : 'sandbox';

   // pakai ulang transaksi yang masih berlaku (mis. halaman bayar tertutup)
   $lama = kkBaris($k, "SELECT * FROM pg_transaksi WHERE id_tagihan = ? AND status = 'pending' AND gateway = ? AND mode = ? AND jumlah = ?
      AND url IS NOT NULL AND (kedaluwarsa_at IS NULL OR kedaluwarsa_at > NOW() + INTERVAL 10 MINUTE) ORDER BY id DESC LIMIT 1", 'issi', [$idTagihan, $gw, $mode, $jumlah]);
   if ($lama) return $lama[0];

   $jam = max(1, min(168, (int) $s['pg_kedaluwarsa_jam']));
   $orderId = 'MS-' . $idTagihan . '-' . date('ymdHis') . '-' . bin2hex(random_bytes(2));
   $kl = tgKlinik($k, $idc) ?: [];
   $uraian = mb_substr('Tagihan ' . $t['nomor'] . ' · ' . $t['uraian'], 0, 250);
   $kedaluwarsa = date('Y-m-d H:i:s', time() + $jam * 3600);

   if ($gw === 'xendit') {
      $isi = [
         'external_id' => $orderId,
         'amount' => $jumlah,
         'currency' => 'IDR',
         'description' => $uraian,
         'invoice_duration' => $jam * 3600,
         'success_redirect_url' => $urlKembali . (str_contains($urlKembali, '?') ? '&' : '?') . 'bayar=' . rawurlencode($orderId),
         'failure_redirect_url' => $urlKembali . (str_contains($urlKembali, '?') ? '&' : '?') . 'bayar=' . rawurlencode($orderId),
         'items' => [['name' => mb_substr($t['uraian'], 0, 250), 'quantity' => 1, 'price' => $jumlah]],
      ];
      if (filter_var($kl['pic_email'] ?? '', FILTER_VALIDATE_EMAIL)) $isi['payer_email'] = $kl['pic_email'];
      [$kode, $j, $mentah] = pgHttp('POST', 'https://api.xendit.co/v2/invoices', $s['pg_xendit_secret'], $isi);
      if ($kode >= 300 || empty($j['invoice_url'])) throw new RuntimeException('Xendit menolak: ' . ($j['message'] ?? mb_substr($mentah, 0, 200)));
      $ref = (string) $j['id'];
      $url = (string) $j['invoice_url'];
      if (!empty($j['expiry_date'])) $kedaluwarsa = date('Y-m-d H:i:s', strtotime($j['expiry_date']));
   } else {
      $isi = [
         'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $jumlah],
         'item_details' => [['id' => (string) $t['id'], 'price' => $jumlah, 'quantity' => 1, 'name' => mb_substr($t['nomor'] . ' ' . $t['uraian'], 0, 50)]],
         'customer_details' => array_filter([
            'first_name' => mb_substr((string) ($kl['pic_name'] ?? $kl['clinic_name'] ?? ''), 0, 50),
            'email' => filter_var($kl['pic_email'] ?? '', FILTER_VALIDATE_EMAIL) ? $kl['pic_email'] : null,
            'phone' => $kl['pic_phone'] ?? null,
         ]),
         'callbacks' => ['finish' => $urlKembali . (str_contains($urlKembali, '?') ? '&' : '?') . 'bayar=' . rawurlencode($orderId)],
         'expiry' => ['unit' => 'hour', 'duration' => $jam],
      ];
      [$kode, $j, $mentah] = pgHttp('POST', pgUrlMidtrans($mode, true), $s['pg_midtrans_server'], $isi);
      if ($kode >= 300 || empty($j['redirect_url'])) throw new RuntimeException('Midtrans menolak: ' . (isset($j['error_messages']) ? implode('; ', (array) $j['error_messages']) : mb_substr($mentah, 0, 200)));
      $ref = (string) ($j['token'] ?? '');
      $url = (string) $j['redirect_url'];
   }

   $st = $k->prepare("INSERT INTO pg_transaksi (id_tagihan, id_customer, gateway, mode, order_id, ref_id, url, jumlah, kedaluwarsa_at, dibuat_oleh)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
   $st->bind_param('iisssssiss', $idTagihan, $idc, $gw, $mode, $orderId, $ref, $url, $jumlah, $kedaluwarsa, $oleh);
   if (!$st->execute()) throw new RuntimeException('Gagal menyimpan transaksi: ' . $st->error);
   $id = (int) $st->insert_id;
   $st->close();
   return pgTransaksi($k, 'id', $id);
}

/**
 * Tanya status transaksi ke API gateway.
 * @return array{status:string, metode:string, waktu:?string, jumlah:?int, mentah:array}
 *         status: lunas | pending | kedaluwarsa | gagal
 */
function pgStatusGateway(mysqli $k, array $trx): array
{
   $s = pgSetting($k);
   if ($trx['gateway'] === 'xendit') {
      if ($s['pg_xendit_secret'] === '') throw new RuntimeException('Kunci Xendit belum diisi.');
      [$kode, $j] = pgHttp('GET', 'https://api.xendit.co/v2/invoices/' . rawurlencode((string) $trx['ref_id']), $s['pg_xendit_secret']);
      if ($kode >= 300 || !$j) throw new RuntimeException('Xendit: status tidak bisa dibaca (HTTP ' . $kode . ').');
      if (($j['external_id'] ?? '') !== $trx['order_id']) throw new RuntimeException('Xendit: invoice tidak cocok dengan transaksi.');
      $st = strtoupper((string) ($j['status'] ?? ''));
      return [
         'status' => in_array($st, ['PAID', 'SETTLED'], true) ? 'lunas' : ($st === 'EXPIRED' ? 'kedaluwarsa' : 'pending'),
         'metode' => trim('Xendit ' . ($j['payment_method'] ?? '') . ' ' . ($j['payment_channel'] ?? $j['bank_code'] ?? '')),
         'waktu' => !empty($j['paid_at']) ? date('Y-m-d H:i:s', strtotime($j['paid_at'])) : null,
         'jumlah' => isset($j['paid_amount']) ? (int) round((float) $j['paid_amount']) : (isset($j['amount']) ? (int) round((float) $j['amount']) : null),
         'mentah' => array_intersect_key($j, array_flip(['id', 'external_id', 'status', 'amount', 'paid_amount', 'payment_method', 'payment_channel', 'paid_at'])),
      ];
   }
   if ($s['pg_midtrans_server'] === '') throw new RuntimeException('Server key Midtrans belum diisi.');
   [$kode, $j] = pgHttp('GET', pgUrlMidtrans((string) $trx['mode'], false) . rawurlencode((string) $trx['order_id']) . '/status', $s['pg_midtrans_server']);
   $sc = (string) ($j['status_code'] ?? '');
   if ($sc === '404') return ['status' => 'pending', 'metode' => 'Midtrans', 'waktu' => null, 'jumlah' => null, 'mentah' => ['status_code' => '404']]; // belum memilih cara bayar
   if ($kode >= 300 || !$j || ($j['order_id'] ?? '') !== $trx['order_id']) throw new RuntimeException('Midtrans: status tidak bisa dibaca (HTTP ' . $kode . ').');
   $ts = (string) ($j['transaction_status'] ?? '');
   $fraud = (string) ($j['fraud_status'] ?? 'accept');
   $status = ($ts === 'settlement' || ($ts === 'capture' && $fraud === 'accept')) ? 'lunas'
      : ($ts === 'expire' ? 'kedaluwarsa' : (in_array($ts, ['deny', 'cancel', 'failure'], true) ? 'gagal' : 'pending'));
   $kanal = $j['va_numbers'][0]['bank'] ?? ($j['issuer'] ?? ($j['store'] ?? ''));
   return [
      'status' => $status,
      'metode' => trim('Midtrans ' . ($j['payment_type'] ?? '') . ' ' . $kanal),
      'waktu' => $j['settlement_time'] ?? ($status === 'lunas' ? ($j['transaction_time'] ?? null) : null),
      'jumlah' => isset($j['gross_amount']) ? (int) round((float) $j['gross_amount']) : null,
      'mentah' => array_intersect_key($j, array_flip(['order_id', 'transaction_status', 'fraud_status', 'payment_type', 'gross_amount', 'settlement_time', 'transaction_id'])),
   ];
}

/**
 * Terapkan status gateway ke transaksi (dan tagihan bila lunas). Aman dipanggil berulang (webhook bisa dikirim ulang).
 * @return array transaksi terbaru
 */
function pgSelesaikan(mysqli $k, array $trx, array $g, string $sumber): array
{
   $id = (int) $trx['id'];
   $payload = mb_substr(json_encode(['sumber' => $sumber, 'waktu' => date('c'), 'gateway' => $g['mentah']], JSON_UNESCAPED_UNICODE), 0, 4000);
   if ($trx['status'] !== 'pending') return $trx;

   if ($g['status'] === 'lunas') {
      if ($g['jumlah'] !== null && $g['jumlah'] < (int) $trx['jumlah']) {
         $st = $k->prepare("UPDATE pg_transaksi SET catatan = ?, payload = ? WHERE id = ?");
         $c = 'Nominal dibayar (' . $g['jumlah'] . ') kurang dari tagihan (' . $trx['jumlah'] . '); tidak ditandai lunas.';
         $st->bind_param('ssi', $c, $payload, $id);
         $st->execute();
         error_log('[paymentGateway] ' . $trx['order_id'] . ': ' . $c);
         return pgTransaksi($k, 'id', $id);
      }
      $waktu = $g['waktu'] ? date('Y-m-d H:i:s', strtotime($g['waktu'])) : date('Y-m-d H:i:s');
      $metode = mb_substr($g['metode'] ?: PG_GATEWAY[$trx['gateway']], 0, 80);
      $st = $k->prepare("UPDATE pg_transaksi SET status = 'lunas', metode = ?, dibayar_at = ?, payload = ?, catatan = NULL WHERE id = ? AND status = 'pending'");
      $st->bind_param('sssi', $metode, $waktu, $payload, $id);
      $st->execute();
      $kunci = $st->affected_rows === 1;   // hanya satu proses yang melunasi
      $st->close();
      if (!$kunci) return pgTransaksi($k, 'id', $id);
      try {
         tgLunas($k, (int) $trx['id_tagihan'], substr($waktu, 0, 10), $metode, 'Pembayaran online ' . $trx['order_id'], 'gateway:' . $trx['gateway']);
         pgLog($k, 'tagihan_lunas_online', $trx, 'Tagihan lunas lewat ' . PG_GATEWAY[$trx['gateway']] . ' (' . $metode . ')');
      } catch (InvalidArgumentException $e) {
         // tagihan sudah tidak terbit (mis. sudah ditandai lunas manual): uang tetap tercatat di transaksi
         $c = mb_substr('Dibayar, tetapi tagihan tidak bisa ditandai lunas: ' . $e->getMessage(), 0, 255);
         $st = $k->prepare("UPDATE pg_transaksi SET catatan = ? WHERE id = ?");
         $st->bind_param('si', $c, $id);
         $st->execute();
         error_log('[paymentGateway] ' . $trx['order_id'] . ': ' . $c);
      } catch (Throwable $e) {
         // gagal teknis: kembalikan ke pending supaya webhook berikutnya / cek status mencoba lagi
         $st = $k->prepare("UPDATE pg_transaksi SET status = 'pending', metode = NULL, dibayar_at = NULL WHERE id = ?");
         $st->bind_param('i', $id);
         $st->execute();
         throw $e;
      }
      return pgTransaksi($k, 'id', $id);
   }

   if (in_array($g['status'], ['kedaluwarsa', 'gagal'], true)) {
      $st = $k->prepare("UPDATE pg_transaksi SET status = ?, payload = ? WHERE id = ? AND status = 'pending'");
      $st->bind_param('ssi', $g['status'], $payload, $id);
      $st->execute();
   }
   return pgTransaksi($k, 'id', $id);
}

function pgLog(mysqli $k, string $aksi, array $trx, string $ket): void
{
   try {
      if (!function_exists('logAktivitas')) require_once __DIR__ . '/activityLog.php';
      logAktivitas($k, 'pengaturan', $aksi, ['tipe' => 'tagihan', 'id' => (int) $trx['id_tagihan'], 'label' => $trx['order_id']], $ket, null,
         ['gateway' => $trx['gateway'], 'jumlah' => (int) $trx['jumlah']], (int) $trx['id_customer']);
   } catch (Throwable $e) {
      error_log('[paymentGateway] log: ' . $e->getMessage());
   }
}

/** URL dasar aplikasi dari permintaan saat ini, mis. https://app.medisafe.id */
function pgUrlDasar(): string
{
   $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
   $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'app.medisafe.id'));
   return ($https ? 'https' : 'http') . '://' . $host;
}
