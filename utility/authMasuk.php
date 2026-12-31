<?php
/**
 * Proses login bersama untuk web (controller/auth.php) dan aplikasi mobile (mobile/auth.php).
 *
 * authMasuk() memeriksa kunci percobaan gagal, password, status akun, meng-upgrade hash lama,
 * lalu mengisi sesi. Pesan gagal sama untuk username tidak ada / password salah (anti user enumeration).
 * Mengembalikan ['ok' => true, 'user' => baris ms_users] atau ['ok' => false, 'pesan' => '...'].
 * Butuh utility/security.php dan utility/activityLog.php sudah dimuat, serta sesi sudah aktif.
 */

const MSG_LOGIN_GAGAL = 'Username atau Password salah';

function authMasuk(mysqli $koneksi, string $username, string $password, string $sumber = 'web'): array
{
   $label = $sumber === 'mobile' ? ' (aplikasi mobile)' : '';

   if (loginLockRemaining($koneksi, $username) > 0) {
      // 🔒 Terkunci: ditolak walau password benar
      logAktivitas($koneksi, 'auth', 'login_terkunci', ['tipe' => 'user', 'label' => $username], 'Login ditolak: akun terkunci sementara' . $label, null, null, 0);
      return ['ok' => false, 'pesan' => 'Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_LOCK_MINUTES . ' menit.'];
   }

   $st = $koneksi->prepare("SELECT * FROM ms_users WHERE username = ?");
   $st->bind_param('s', $username);
   $st->execute();
   $datauser = $st->get_result()->fetch_assoc();
   $st->close();

   if (!$datauser || !verifyPassword($password, (string) $datauser['password'])) {
      loginRecordFailure($koneksi, $username);
      logAktivitas($koneksi, 'auth', 'login_gagal', ['tipe' => 'user', 'id' => $datauser['uid_user'] ?? null, 'label' => $username],
         ($datauser ? 'Password salah' : 'Username tidak terdaftar') . $label, null, null, $datauser ? (int) $datauser['id_customer'] : 0);
      return ['ok' => false, 'pesan' => MSG_LOGIN_GAGAL];
   }

   // Status akun hanya dibuka ke pemilik kredensial yang valid
   if ($datauser['status'] == '0') {
      logAktivitas($koneksi, 'auth', 'login_nonaktif', ['tipe' => 'user', 'id' => $datauser['uid_user'], 'label' => $username], 'Login ditolak: akun nonaktif' . $label, null, null, (int) $datauser['id_customer']);
      return ['ok' => false, 'pesan' => 'Akun anda dinonaktifkan, silakan hubungi admin.'];
   }

   loginClearFailures($koneksi, $username);

   // Upgrade hash md5 lama ke bcrypt
   if (passwordNeedsRehash((string) $datauser['password'])) {
      $newHash = hashPassword($password);
      $up = $koneksi->prepare("UPDATE ms_users SET password = ? WHERE uid_user = ?");
      $up->bind_param('ss', $newHash, $datauser['uid_user']);
      $up->execute();
      $up->close();
   }

   authMulaiSesi($koneksi, $datauser);
   logAktivitas($koneksi, 'auth', 'login', ['tipe' => 'user', 'id' => $datauser['uid_user'], 'label' => $datauser['username']], 'Login sebagai ' . $datauser['roles'] . $label);
   return ['ok' => true, 'user' => $datauser];
}

/** Isi sesi untuk user yang identitasnya SUDAH diverifikasi pemanggil (password di atas, atau biometrik di mobile/auth.php). */
function authMulaiSesi(mysqli $koneksi, array $datauser): void
{
   session_regenerate_id(true);
   unset($_SESSION['switch_dari'], $_SESSION['kode_dokter']); // login baru: bukan sesi switch user

   if ($datauser['roles'] == 'dokter') {
      $fullname = $datauser['fullname'];
      $kdDokter = $datauser['kdDokter'];
      $dq = $koneksi->prepare("SELECT doctor_code FROM ms_doctor WHERE doctor_name = ? OR doctor_code = ?");
      $dq->bind_param('ss', $fullname, $kdDokter);
      $dq->execute();
      $dok = $dq->get_result()->fetch_assoc();
      $dq->close();
      $_SESSION['kode_dokter'] = $dok['doctor_code'] ?? null;
   }

   $_SESSION['uid_user'] = $datauser['uid_user'];
   $_SESSION['username'] = $datauser['username'];
   $_SESSION['roles'] = $datauser['roles'];
   $_SESSION['id_customer'] = $datauser['id_customer'];
   $_SESSION['status'] = $datauser['status'];
   $_SESSION['fullname'] = $datauser['fullname'];
}
