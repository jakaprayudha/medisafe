<?php
/**
 * Monitoring kesehatan klien + pengaturan pengingat kontrak (module/administrator/kesehatan-klien). Hanya superadmin/administrator.
 *  GET  aksi=data [&refresh=1]  -> status kesehatan semua faskes
 *  GET  aksi=ringkas            -> jumlah faskes kritis/peringatan (lencana menu)
 *  GET  aksi=setting            -> pengaturan pengingat (tanpa token/kata sandi)
 *  GET  aksi=log [&id_customer] -> riwayat pengingat
 *  GET  aksi=pratinjau          -> pengingat yang akan dikirim cron hari ini (tanpa mengirim)
 *  POST aksi=setting_simpan     -> simpan pengaturan (token/kata sandi kosong = tidak diubah)
 *  POST aksi=tes  kanal=wa|email tujuan=...  -> kirim pesan uji
 *  POST aksi=kirim id_customer [kanal]       -> kirim pengingat kontrak sekarang (manual)
 *  POST aksi=jalankan           -> jalankan pengingat terjadwal sekarang (sama seperti cron)
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/kesehatanKlien.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireRole(['superadmin', 'administrator']);
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? $_SESSION['uid_user'] ?? 'superadmin');
session_write_close();

function kkBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$metode = $_SERVER['REQUEST_METHOD'];
$aksi = (string) ($metode === 'POST' ? ($_POST['aksi'] ?? '') : ($_GET['aksi'] ?? 'data'));

try {
   if ($metode === 'GET') {
      if ($aksi === 'data') {
         $h = kkData($koneksi, !empty($_GET['refresh']));
         $s = kkSetting($koneksi);
         kkBalas(['success' => true] + $h + ['ringkas' => kkRingkas($h['data']), 'pengingat_aktif' => $s['aktif'] === '1', 'hari' => kkHari($s['hari'])]);
      }
      if ($aksi === 'ringkas') {
         kkBalas(['success' => true, 'ringkas' => kkRingkas(kkData($koneksi)['data'])]);
      }
      if ($aksi === 'setting') {
         $s = kkSetting($koneksi);
         $dasar = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
         $akar = preg_replace('#/controller/master/[^/]*$#', '', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
         $s['cron_url'] = $dasar . $akar . '/controller/command/pengingat-kontrak.php?kunci=' . $s['cron_kunci'];
         $s['cron_cli'] = 'php ' . realpath(__DIR__ . '/../command/pengingat-kontrak.php');
         kkBalas(['success' => true, 'data' => kkSettingAman($s)]);
      }
      if ($aksi === 'log') {
         kkSiapkan($koneksi);
         $idc = (int) ($_GET['id_customer'] ?? 0);
         $rows = kkBaris($koneksi, "SELECT l.id, l.id_customer, sc.clinic_name nama, l.contract_end, l.tahap, l.kanal, l.tujuan, l.status, l.pesan, l.oleh, l.created_at
               FROM kk_pengingat_log l LEFT JOIN setting_clinic sc ON sc.id_customer = l.id_customer
               WHERE (? = 0 OR l.id_customer = ?) ORDER BY l.id DESC LIMIT 200", 'ii', [$idc, $idc]);
         kkBalas(['success' => true, 'data' => $rows]);
      }
      if ($aksi === 'pratinjau') {
         $r = kkJalankanPengingat($koneksi, ['uji' => true, 'abaikan_aktif' => true]);
         kkBalas(['success' => true] + $r);
      }
      kkBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
   }

   if ($metode !== 'POST') kkBalas(['success' => false, 'message' => 'Metode tidak diizinkan'], 405);

   if ($aksi === 'setting_simpan') {
      $lama = kkSetting($koneksi);
      $baru = [];
      foreach (KK_SETTING_BAWAAN as $kunci => $_) {
         if ($kunci === 'cron_kunci' || !array_key_exists($kunci, $_POST)) continue;
         $v = trim((string) $_POST[$kunci]);
         if (in_array($kunci, KK_RAHASIA, true) && $v === '') continue; // kosong = tidak diubah
         $baru[$kunci] = $v;
      }
      if (!empty($_POST['hapus_wa_token'])) $baru['wa_token'] = '';
      if (!empty($_POST['hapus_smtp_pass'])) $baru['smtp_pass'] = '';
      foreach (['aktif', 'kanal_wa', 'kanal_email'] as $b) if (isset($baru[$b])) $baru[$b] = $baru[$b] === '1' ? '1' : '0';
      if (isset($baru['hari'])) $baru['hari'] = implode(',', kkHari($baru['hari']));
      if (isset($baru['wa_provider']) && !in_array($baru['wa_provider'], ['fonnte', 'wablas', 'webhook'], true)) kkBalas(['success' => false, 'message' => 'Penyedia WhatsApp tidak valid']);
      if (isset($baru['smtp_secure']) && !in_array($baru['smtp_secure'], ['tls', 'ssl', 'none'], true)) kkBalas(['success' => false, 'message' => 'Keamanan SMTP tidak valid']);
      if (isset($baru['smtp_port']) && $baru['smtp_port'] !== '' && (!ctype_digit($baru['smtp_port']) || (int) $baru['smtp_port'] > 65535)) kkBalas(['success' => false, 'message' => 'Port SMTP tidak valid']);
      if (!empty($baru['email_dari']) && !filter_var($baru['email_dari'], FILTER_VALIDATE_EMAIL)) kkBalas(['success' => false, 'message' => 'Email pengirim tidak valid']);
      if (!empty($baru['wa_url']) && !preg_match('#^https?://#i', $baru['wa_url'])) kkBalas(['success' => false, 'message' => 'URL WhatsApp harus diawali http(s)://']);
      if (!empty($_POST['kunci_baru'])) $baru['cron_kunci'] = bin2hex(random_bytes(16));
      kkSimpan($koneksi, $baru);
      // catat perubahan tanpa nilai rahasia
      $catatLama = $catatBaru = [];
      foreach ($baru as $kunci => $v) {
         if (($lama[$kunci] ?? null) === $v) continue;
         $rahasia = in_array($kunci, KK_RAHASIA, true) || $kunci === 'cron_kunci';
         $catatLama[$kunci] = $rahasia ? '***' : ($lama[$kunci] ?? '');
         $catatBaru[$kunci] = $rahasia ? '***' : $v;
      }
      if ($catatBaru) logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'kk_setting', 'label' => 'Pengingat kontrak'], 'Ubah pengaturan pengingat kontrak', $catatLama, $catatBaru, 0);
      kkBalas(['success' => true]);
   }

   if ($aksi === 'tes') {
      $s = kkSetting($koneksi);
      $kanal = (string) ($_POST['kanal'] ?? '');
      $tujuan = trim((string) ($_POST['tujuan'] ?? ''));
      $contoh = ['nama' => 'Klinik Contoh', 'pic' => 'PIC Klinik', 'sisa_hari' => 7, 'kontrak_akhir' => date('Y-m-d', strtotime('+7 days')), 'kode' => '-'];
      if ($kanal === 'wa') [$ok, $pesan] = kkKirimWa($s, $tujuan, "[UJI COBA]\n\n" . kkIsiTemplate($s['tpl_wa'], $contoh));
      elseif ($kanal === 'email') [$ok, $pesan] = kkKirimEmail($s, $tujuan, '[UJI COBA] ' . kkIsiTemplate($s['tpl_subjek'], $contoh), kkIsiTemplate($s['tpl_email'], $contoh));
      else kkBalas(['success' => false, 'message' => 'Kanal tidak valid']);
      kkBalas(['success' => $ok, 'message' => $pesan]);
   }

   if ($aksi === 'kirim') {
      $idc = (int) ($_POST['id_customer'] ?? 0);
      $kanal = in_array($_POST['kanal'] ?? '', ['wa', 'email'], true) ? $_POST['kanal'] : 'semua';
      if ($idc <= 0) kkBalas(['success' => false, 'message' => 'Faskes tidak valid']);
      $r = kkJalankanPengingat($koneksi, ['manual' => true, 'id_customer' => $idc, 'kanal' => $kanal, 'oleh' => $oleh]);
      if (!$r['hasil']) kkBalas(['success' => false, 'message' => 'Faskes tidak ditemukan']);
      logAktivitas($koneksi, 'pengaturan', 'kirim', ['tipe' => 'faskes', 'id' => $idc, 'label' => $r['hasil'][0]['nama'] ?? ''], 'Kirim pengingat kontrak manual', null, ['hasil' => $r['hasil']], $idc);
      $ok = (bool) array_filter($r['hasil'], fn($h) => $h['status'] === 'terkirim');
      kkBalas(['success' => $ok, 'hasil' => $r['hasil'], 'message' => $ok ? 'Pengingat terkirim' : 'Pengingat tidak terkirim']);
   }

   if ($aksi === 'jalankan') {
      $r = kkJalankanPengingat($koneksi, ['oleh' => $oleh]);
      if (!$r['aktif']) kkBalas(['success' => false, 'message' => 'Pengingat otomatis belum diaktifkan']);
      kkBalas(['success' => true] + $r);
   }

   kkBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
} catch (Throwable $e) {
   error_log('[kesehatanKlien] ' . $e->getMessage());
   kkBalas(['success' => false, 'message' => 'Gagal memproses data kesehatan klien.'], 500);
}
