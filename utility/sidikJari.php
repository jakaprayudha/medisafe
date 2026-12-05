<?php
/**
 * Sidik jari pasien dengan scanner USB Fingerspot + FlexCode SDK (aplikasi Windows FlexCodeSDK.exe di PC loket).
 *
 * Alur (protokol web FlexCode SDK, hanya verifikasi 1:1):
 *   1. Halaman admisi meminta sesi ke controller/admisi/sidikJariController.php (butuh login) -> token sekali pakai.
 *   2. Browser membuka tautan finspot:FingerspotReg;<base64 URL> / finspot:FingerspotVer;<base64 URL>.
 *   3. FlexCodeSDK.exe memanggil module/fingerspot/fingerspot-sdk.php (tanpa sesi login; diamankan token + md5 lisensi alat):
 *        ?a=daftar|verifikasi&t=<token>   -> parameter untuk SDK
 *        ?a=ac (&vc=...)                   -> kode aktivasi alat
 *        ?a=simpan-daftar      POST RegTemp -> simpan template
 *        ?a=simpan-verifikasi  POST VerPas  -> hasil verifikasi
 *   4. Halaman admisi memantau status token (polling) sampai berhasil / gagal / waktu habis.
 *
 * Tabel dibuat otomatis (migrations/20261205b_sidik_jari.sql).
 */

/** Kunci enkripsi template di SDK. JANGAN diubah setelah dipakai: template lama tidak bisa diverifikasi lagi. */
const FP_SECURITY_KEY = 'MediSafeFP2026';
const FP_BATAS_DAFTAR = 20;      // detik, waktu SDK menunggu jari (minimal 4x tempel)
const FP_BATAS_VERIFIKASI = 10;  // detik
const FP_UMUR_TOKEN = 180;       // detik, token sesi berlaku
const FP_JARI = [
   'jempol_kanan' => 'Jempol kanan', 'telunjuk_kanan' => 'Telunjuk kanan', 'tengah_kanan' => 'Jari tengah kanan',
   'jempol_kiri' => 'Jempol kiri', 'telunjuk_kiri' => 'Telunjuk kiri', 'tengah_kiri' => 'Jari tengah kiri',
];

function fpSiapkan(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   $sql = [
      "CREATE TABLE IF NOT EXISTS fp_device (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         nama VARCHAR(100) NOT NULL,
         sn VARCHAR(64) NOT NULL,
         vc VARCHAR(64) NOT NULL,
         ac VARCHAR(128) NOT NULL,
         vkey VARCHAR(128) NOT NULL,
         aktif TINYINT(1) NOT NULL DEFAULT 1,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         UNIQUE KEY uk_fp_device_sn (sn),
         KEY idx_fp_device_vc (vc),
         KEY idx_fp_device_idc (id_customer)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS fp_pasien (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient BIGINT NOT NULL,
         jari VARCHAR(30) NULL,
         finger_data MEDIUMTEXT NOT NULL,
         sn VARCHAR(64) NULL,
         created_by VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         UNIQUE KEY uk_fp_pasien (id_customer, id_patient)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS fp_sesi (
         token CHAR(32) NOT NULL PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient BIGINT NOT NULL,
         jenis VARCHAR(12) NOT NULL,
         jari VARCHAR(30) NULL,
         uid_user VARCHAR(64) NULL,
         nama_user VARCHAR(100) NULL,
         status VARCHAR(12) NOT NULL DEFAULT 'menunggu',
         pesan VARCHAR(255) NULL,
         sn VARCHAR(64) NULL,
         visit_ID VARCHAR(64) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         selesai_at DATETIME NULL,
         KEY idx_fp_sesi_pasien (id_customer, id_patient, created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
   ];
   foreach ($sql as $q) {
      try {
         $db->query($q);
      } catch (Throwable $e) {
         error_log('[sidikJari] ' . $e->getMessage());
      }
   }
}

function fpSemua(mysqli $db, string $sql, string $types = '', array $p = []): array
{
   $st = $db->prepare($sql);
   if (!$st) return [];
   if ($types !== '') $st->bind_param($types, ...$p);
   $st->execute();
   $r = $st->get_result();
   $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $rows;
}

function fpSatu(mysqli $db, string $sql, string $types = '', array $p = []): ?array
{
   return fpSemua($db, $sql, $types, $p)[0] ?? null;
}

function fpJalankan(mysqli $db, string $sql, string $types, array $p): int
{
   $st = $db->prepare($sql);
   if (!$st) return -1;
   $st->bind_param($types, ...$p);
   $st->execute();
   $n = $st->affected_rows;
   $st->close();
   return $n;
}

/** URL dasar aplikasi (http(s)://host/<subfolder>/). */
function fpUrlDasar(): string
{
   $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
      || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
   $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
   if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) $host = 'localhost';
   $skrip = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
   $sub = '';
   foreach (['/module/', '/controller/'] as $penanda) {
      $pos = strpos($skrip, $penanda);
      if ($pos !== false) {
         $sub = substr($skrip, 0, $pos);
         break;
      }
   }
   return ($https ? 'https://' : 'http://') . $host . rtrim($sub, '/') . '/';
}

function fpUrlSdk(string $aksi, string $token = ''): string
{
   return fpUrlDasar() . 'module/fingerspot/fingerspot-sdk.php?a=' . $aksi . ($token !== '' ? '&t=' . $token : '');
}

/** Sesi token yang masih berlaku (status menunggu, belum kedaluwarsa). */
function fpSesiAktif(mysqli $db, string $token, string $jenis): ?array
{
   if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
   $s = fpSatu($db, "SELECT * FROM fp_sesi WHERE token = ? AND jenis = ? LIMIT 1", 'ss', [$token, $jenis]);
   if (!$s || $s['status'] !== 'menunggu') return null;
   if (strtotime($s['created_at']) < time() - FP_UMUR_TOKEN) return null;
   return $s;
}

function fpSelesaiSesi(mysqli $db, string $token, string $status, string $pesan, string $sn = ''): void
{
   fpJalankan($db, "UPDATE fp_sesi SET status = ?, pesan = ?, sn = NULLIF(?, ''), selesai_at = NOW() WHERE token = ?", 'ssss',
      [$status, mb_substr($pesan, 0, 250), $sn, $token]);
}

/** Template sidik jari pasien (null bila belum direkam). */
function fpTemplatePasien(mysqli $db, int $idc, int $idPatient): ?array
{
   return fpSatu($db, "SELECT id, jari, finger_data, sn, created_by, created_at FROM fp_pasien WHERE id_customer = ? AND id_patient = ? LIMIT 1",
      'ii', [$idc, $idPatient]);
}
