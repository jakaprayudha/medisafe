<?php
/**
 * Cron harian: kirim pengingat kontrak (H-30 / H-7, diatur di Monitoring Kesehatan Klien) ke PIC klinik lewat WhatsApp/email.
 * Tahap yang sudah terkirim dicatat di kk_pengingat_log, jadi aman dijalankan berkali-kali sehari.
 *
 *   CLI : php controller/command/pengingat-kontrak.php [--uji]
 *   Web : https://<domain>/controller/command/pengingat-kontrak.php?kunci=<cron_kunci>[&uji=1]
 *         (folder controller/command tidak memeriksa sesi, jadi akses web wajib memakai kunci dari halaman pengaturan)
 * Contoh crontab (setiap hari 08.00): 0 8 * * * php /path/medisafe/controller/command/pengingat-kontrak.php
 */
if (PHP_SAPI === 'cli') $_SERVER['SCRIPT_FILENAME'] = __FILE__; // connect.php mengenali folder command walau dijalankan dengan path relatif
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/kesehatanKlien.php';
mysqli_report(MYSQLI_REPORT_OFF);

$cli = PHP_SAPI === 'cli';
if (!$cli) {
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   $kunci = (string) ($_GET['kunci'] ?? '');
   $s = kkSetting($koneksi);
   if ($kunci === '' || !hash_equals($s['cron_kunci'], $kunci)) {
      http_response_code(403);
      echo json_encode(['success' => false, 'message' => 'Kunci tidak valid']);
      exit;
   }
}
$uji = $cli ? in_array('--uji', $argv ?? [], true) : !empty($_GET['uji']);

try {
   $r = kkJalankanPengingat($koneksi, ['uji' => $uji, 'oleh' => 'cron']);
} catch (Throwable $e) {
   error_log('[pengingat-kontrak] ' . $e->getMessage());
   $r = ['aktif' => null, 'hasil' => [], 'error' => $e->getMessage()];
}
$ringkas = [];
foreach ($r['hasil'] as $h) $ringkas[$h['status']] = ($ringkas[$h['status']] ?? 0) + 1;
$keluaran = ['success' => empty($r['error']), 'waktu' => date('Y-m-d H:i:s'), 'uji' => $uji, 'aktif' => $r['aktif'], 'ringkas' => $ringkas] + $r;

if ($cli) {
   if (!empty($r['error'])) { fwrite(STDERR, 'Gagal: ' . $r['error'] . PHP_EOL); exit(1); }
   if (!$r['aktif']) { echo '[' . date('Y-m-d H:i:s') . '] Pengingat otomatis nonaktif.' . PHP_EOL; exit(0); }
   echo '[' . date('Y-m-d H:i:s') . '] ' . ($uji ? '(UJI) ' : '') . count($r['hasil']) . ' pengingat diproses' . PHP_EOL;
   foreach ($r['hasil'] as $h) echo sprintf("  %-9s %-6s %-5s %-30s %s%s", $h['status'], $h['tahap'] ?? '-', $h['kanal'], mb_substr($h['nama'], 0, 30), $h['tujuan'] ?? '', $h['pesan'] ? ' — ' . $h['pesan'] : '') . PHP_EOL;
   exit(0);
}
echo json_encode($keluaran, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
