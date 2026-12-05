<?php
/**
 * Endpoint untuk aplikasi FlexCodeSDK.exe (scanner sidik jari Fingerspot) — dipanggil oleh aplikasi desktop,
 * BUKAN oleh browser, sehingga tidak membawa sesi login. Wajib terdaftar di $public_pages database/connect.php:
 *     'fingerspot-sdk.php'
 * Keamanan: token sesi sekali pakai (dibuat controller/admisi/sidikJariController.php oleh petugas yang login,
 * berlaku FP_UMUR_TOKEN detik) + tanda tangan md5 dari lisensi alat (sn, vc, ac, vkey) di tabel fp_device.
 * Lihat utility/sidikJari.php untuk alur lengkap.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/sidikJari.php';
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
fpSiapkan($koneksi);

// SDK menambahkan "vc=..." ke URL getac; bisa dengan "?" kedua, jadi query dibaca manual
$qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
$aksi = (string) ($_GET['a'] ?? '');
if (preg_match('/^ac\b/', $aksi)) $aksi = 'ac';
$token = strtolower((string) ($_GET['t'] ?? ''));

/** Jawaban untuk SDK: "empty" = tidak membuka halaman apa pun (status dipantau halaman admisi). */
function fpJawabSdk(): void
{
   echo 'empty';
   exit;
}

switch ($aksi) {
   case 'daftar': {
      $s = fpSesiAktif($koneksi, $token, 'daftar');
      if (!$s) {
         http_response_code(404);
         exit('Sesi rekam sidik jari tidak valid / kedaluwarsa. Ulangi dari halaman pendaftaran.');
      }
      // user_id ; SecurityKey ; batas waktu ; URL proses ; URL getac
      echo $token . ';' . FP_SECURITY_KEY . ';' . FP_BATAS_DAFTAR . ';' . fpUrlSdk('simpan-daftar') . ';' . fpUrlSdk('ac');
      exit;
   }

   case 'verifikasi': {
      $s = fpSesiAktif($koneksi, $token, 'verifikasi');
      $tpl = $s ? fpTemplatePasien($koneksi, (int) $s['id_customer'], (int) $s['id_patient']) : null;
      if (!$s || !$tpl) {
         http_response_code(404);
         exit('Sesi verifikasi tidak valid / kedaluwarsa, atau sidik jari pasien belum direkam.');
      }
      // user_id ; template ; SecurityKey ; batas waktu ; URL proses ; URL getac ; extraParams
      echo $token . ';' . $tpl['finger_data'] . ';' . FP_SECURITY_KEY . ';' . FP_BATAS_VERIFIKASI . ';'
         . fpUrlSdk('simpan-verifikasi') . ';' . fpUrlSdk('ac') . ';' . $token;
      exit;
   }

   case 'ac': {
      $vc = (string) ($_GET['vc'] ?? '');
      if ($vc === '' && preg_match('/(?:^|[?&])vc=([^&?#]+)/', $qs, $m)) $vc = urldecode($m[1]);
      $d = $vc !== '' ? fpSatu($koneksi, "SELECT ac, sn FROM fp_device WHERE vc = ? AND aktif = 1 LIMIT 1", 's', [$vc]) : null;
      if (!$d) {
         http_response_code(404);
         error_log('[fingerspot] getac: vc tidak terdaftar');
         exit('');
      }
      echo $d['ac'] . $d['sn'];
      exit;
   }

   case 'simpan-daftar': {
      // RegTemp = vStamp ; sn ; user_id ; template
      $data = explode(';', (string) ($_POST['RegTemp'] ?? ''));
      if (count($data) < 4) fpJawabSdk();
      [$vStamp, $sn, $userId, $regTemp] = $data;
      $userId = strtolower($userId);
      $s = fpSesiAktif($koneksi, $userId, 'daftar');
      if (!$s) fpJawabSdk();
      $dev = fpSatu($koneksi, "SELECT * FROM fp_device WHERE sn = ? AND aktif = 1 LIMIT 1", 's', [$sn]);
      if (!$dev || (int) $dev['id_customer'] !== (int) $s['id_customer']) {
         fpSelesaiSesi($koneksi, $userId, 'gagal', 'Alat sidik jari (SN ' . $sn . ') belum terdaftar untuk klinik ini.', $sn);
         fpJawabSdk();
      }
      $salt = md5($dev['ac'] . $dev['vkey'] . $regTemp . $sn . $userId);
      if (strtoupper($vStamp) !== strtoupper($salt) || $regTemp === '') {
         fpSelesaiSesi($koneksi, $userId, 'gagal', 'Data dari alat tidak valid (tanda tangan lisensi tidak cocok).', $sn);
         fpJawabSdk();
      }
      $ok = fpJalankan($koneksi, "INSERT INTO fp_pasien (id_customer, id_patient, jari, finger_data, sn, created_by, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE jari = VALUES(jari), finger_data = VALUES(finger_data), sn = VALUES(sn),
            created_by = VALUES(created_by), created_at = NOW()",
         'iissss', [(int) $s['id_customer'], (int) $s['id_patient'], (string) $s['jari'], $regTemp, $sn, (string) $s['nama_user']]);
      fpSelesaiSesi($koneksi, $userId, $ok >= 0 ? 'berhasil' : 'gagal', $ok >= 0 ? 'Sidik jari tersimpan.' : 'Gagal menyimpan sidik jari.', $sn);
      fpJawabSdk();
   }

   case 'simpan-verifikasi': {
      // VerPas = user_id ; vStamp ; waktu ; sn
      $data = explode(';', (string) ($_POST['VerPas'] ?? ''));
      if (count($data) < 4) fpJawabSdk();
      [$userId, $vStamp, $waktu, $sn] = $data;
      $userId = strtolower($userId);
      $s = fpSesiAktif($koneksi, $userId, 'verifikasi');
      if (!$s) fpJawabSdk();
      $tpl = fpTemplatePasien($koneksi, (int) $s['id_customer'], (int) $s['id_patient']);
      $dev = fpSatu($koneksi, "SELECT * FROM fp_device WHERE sn = ? AND aktif = 1 LIMIT 1", 's', [$sn]);
      if (!$tpl || !$dev || (int) $dev['id_customer'] !== (int) $s['id_customer']) {
         fpSelesaiSesi($koneksi, $userId, 'gagal', 'Alat sidik jari belum terdaftar untuk klinik ini atau template pasien tidak ada.', $sn);
         fpJawabSdk();
      }
      $salt = md5($sn . $tpl['finger_data'] . $dev['vc'] . $waktu . $userId . $dev['vkey']);
      $cocok = strtoupper($vStamp) === strtoupper($salt);
      fpSelesaiSesi($koneksi, $userId, $cocok ? 'berhasil' : 'gagal', $cocok ? 'Sidik jari cocok.' : 'Tanda tangan verifikasi tidak valid.', $sn);
      fpJawabSdk();
   }

   default:
      http_response_code(400);
      exit('Aksi tidak dikenal.');
}
