<?php
/**
 * Login kiosk 30 hari untuk akun role "console" (module/admisi/counter-ticket).
 *
 * Alur:
 * - Login akun console (controller/auth.php) -> kioskTerbitkan(): token acak disimpan (hash) di tabel kiosk_token,
 *   cookie KIOSK_COOKIE berlaku KIOSK_HARI hari (tetap ada walau browser ditutup / PC dimatikan).
 * - Buka counter-ticket tanpa sesi -> kioskArahkan(): bila cookie ada, ke index?kiosk=1 (halaman publik yang punya koneksi DB).
 * - index?kiosk=1 (controller/auth.php) -> kioskPulihkan(): token dicek ke DB (user aktif, role console, belum kedaluwarsa),
 *   sesi dibuat ulang, lalu kembali ke counter-ticket.
 * - Token dicabut bila password diganti, akun dinonaktifkan/dihapus (controller/master/userController.php).
 * Masa berlaku tetap 30 hari sejak login (tidak diperpanjang otomatis); setelah itu login ulang.
 */

const KIOSK_COOKIE = 'medisafe_kiosk';
const KIOSK_HARI = 30;

function kioskSiapTabel(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS kiosk_token (
      id INT AUTO_INCREMENT PRIMARY KEY,
      selector CHAR(24) NOT NULL,
      token_hash CHAR(64) NOT NULL,
      uid_user VARCHAR(100) NOT NULL,
      id_customer INT NOT NULL,
      user_agent VARCHAR(255) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      last_used_at DATETIME NULL,
      expires_at DATETIME NOT NULL,
      UNIQUE KEY uk_selector (selector),
      KEY idx_user (uid_user)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function kioskSetCookie(string $nilai, int $kadaluarsa): void
{
   setcookie(KIOSK_COOKIE, $nilai, [
      'expires'  => $kadaluarsa,
      'path'     => '/',
      'secure'   => !empty($_SERVER['HTTPS']),
      'httponly' => true,
      'samesite' => 'Lax',
   ]);
}

function kioskHapusCookie(): void
{
   if (isset($_COOKIE[KIOSK_COOKIE])) kioskSetCookie('', time() - 3600);
   unset($_COOKIE[KIOSK_COOKIE]);
}

/** Terbitkan token kiosk setelah login akun console berhasil. */
function kioskTerbitkan(mysqli $db, array $user): void
{
   try {
      kioskSiapTabel($db);
      $selector = bin2hex(random_bytes(12));
      $validator = bin2hex(random_bytes(32));
      $hash = hash('sha256', $validator);
      $exp = time() + KIOSK_HARI * 86400;
      $expDb = date('Y-m-d H:i:s', $exp);
      $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
      $uid = (string) $user['uid_user'];
      $idc = (int) $user['id_customer'];

      $del = $db->prepare("DELETE FROM kiosk_token WHERE uid_user = ? AND expires_at < NOW()");
      $del->bind_param('s', $uid);
      $del->execute();
      $del->close();

      $st = $db->prepare("INSERT INTO kiosk_token (selector, token_hash, uid_user, id_customer, user_agent, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
      $st->bind_param('sssiss', $selector, $hash, $uid, $idc, $ua, $expDb);
      $st->execute();
      $st->close();
      kioskSetCookie($selector . ':' . $validator, $exp);
   } catch (Throwable $e) {
      error_log('[kiosk] terbitkan: ' . $e->getMessage());
   }
}

/**
 * Pulihkan sesi dari cookie kiosk. Mengembalikan true bila sesi console berhasil dibuat.
 * Dipanggil dari controller/auth.php (index?kiosk=1) sebelum ada output.
 */
function kioskPulihkan(mysqli $db): bool
{
   $c = (string) ($_COOKIE[KIOSK_COOKIE] ?? '');
   if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $c, $m)) {
      kioskHapusCookie();
      return false;
   }
   try {
      kioskSiapTabel($db);
      $st = $db->prepare("SELECT t.id, t.token_hash, u.uid_user, u.username, u.roles, u.id_customer, u.status, u.fullname
         FROM kiosk_token t JOIN ms_users u ON u.uid_user = t.uid_user AND u.id_customer = t.id_customer
         WHERE t.selector = ? AND t.expires_at > NOW() LIMIT 1");
      $st->bind_param('s', $m[1]);
      $st->execute();
      $r = $st->get_result()->fetch_assoc();
      $st->close();

      if (!$r || !hash_equals($r['token_hash'], hash('sha256', $m[2])) || $r['roles'] !== 'console' || (string) $r['status'] !== '1') {
         if ($r) {
            $d = $db->prepare("DELETE FROM kiosk_token WHERE id = ?");
            $d->bind_param('i', $r['id']);
            $d->execute();
            $d->close();
         }
         kioskHapusCookie();
         return false;
      }

      $u = $db->prepare("UPDATE kiosk_token SET last_used_at = NOW() WHERE id = ?");
      $u->bind_param('i', $r['id']);
      $u->execute();
      $u->close();

      session_regenerate_id(true);
      unset($_SESSION['switch_dari'], $_SESSION['kode_dokter']);
      $_SESSION['uid_user'] = $r['uid_user'];
      $_SESSION['username'] = $r['username'];
      $_SESSION['roles'] = $r['roles'];
      $_SESSION['id_customer'] = $r['id_customer'];
      $_SESSION['status'] = $r['status'];
      $_SESSION['fullname'] = $r['fullname'];

      require_once __DIR__ . '/activityLog.php';
      logAktivitas($db, 'auth', 'login_kiosk', ['tipe' => 'user', 'id' => $r['uid_user'], 'label' => $r['username']], 'Sesi kiosk dipulihkan dari token 30 hari');
      return true;
   } catch (Throwable $e) {
      error_log('[kiosk] pulihkan: ' . $e->getMessage());
      return false;
   }
}

/**
 * Untuk halaman kiosk (counter-ticket), sebelum controller/view.php: bila belum login,
 * arahkan ke index?kiosk=1 (cookie ada) atau ke halaman login. $keRoot = jalur relatif ke root aplikasi.
 */
function kioskArahkan(string $keRoot): void
{
   if (session_status() === PHP_SESSION_NONE) {
      session_set_cookie_params([
         'lifetime' => 0,
         'path'     => '/',
         'secure'   => !empty($_SERVER['HTTPS']),
         'httponly' => true,
         'samesite' => 'Lax',
      ]);
      session_start();
   }
   if (!empty($_SESSION['uid_user'])) return;
   session_write_close();
   header('Location: ' . $keRoot . (isset($_COOKIE[KIOSK_COOKIE]) ? 'index?kiosk=1' : 'index'));
   exit;
}

/** Cabut semua token kiosk milik user (password diganti / akun nonaktif / dihapus). */
function kioskCabut(mysqli $db, string $uidUser): void
{
   try {
      if (!$db->query("SHOW TABLES LIKE 'kiosk_token'")->fetch_row()) return;
      $st = $db->prepare("DELETE FROM kiosk_token WHERE uid_user = ?");
      $st->bind_param('s', $uidUser);
      $st->execute();
      $st->close();
   } catch (Throwable $e) {
      error_log('[kiosk] cabut: ' . $e->getMessage());
   }
}
