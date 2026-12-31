<?php
/**
 * Login biometrik aplikasi mobile (WebAuthn, tanpa library). Dipakai mobile/auth.php dan controller/master/userController.php.
 *
 * - Pencocokan sidik jari / wajah / PIN dilakukan HP. Server hanya menyimpan kunci publik per perangkat (tabel auth_biometrik).
 * - Aktifkan : bmOpsi('daftar') -> HP membuat pasangan kunci -> bmDaftarkan().
 * - Masuk    : bmOpsi('masuk')  -> HP menandatangani tantangan -> bmPeriksa() -> authMulaiSesi().
 * - Tantangan acak disimpan di sesi, sekali pakai, berlaku BM_DETIK detik.
 * - sidik_password: kunci hanya berlaku selama password akun tidak berubah, lewat jalur mana pun password itu diganti.
 * - Kunci publik diambil dari browser tanpa attestation: user sudah membuktikan diri dengan password saat mengaktifkan.
 */

const BM_DETIK = 300;
const BM_MAKS = 5; // perangkat per akun

/** Galat yang pesannya boleh ditampilkan ke user. */
class BiometrikGalat extends RuntimeException {}

function bmSiapTabel(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS auth_biometrik (
      id INT AUTO_INCREMENT PRIMARY KEY,
      uid_user VARCHAR(100) NOT NULL,
      id_customer INT NOT NULL,
      kred_hash CHAR(64) NOT NULL,
      kunci_publik TEXT NOT NULL,
      rp_id VARCHAR(190) NOT NULL,
      hitungan BIGINT UNSIGNED NOT NULL DEFAULT 0,
      sidik_password CHAR(64) NOT NULL,
      perangkat VARCHAR(120) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      last_used_at DATETIME NULL,
      UNIQUE KEY uk_kred (kred_hash),
      KEY idx_user (uid_user)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function bmAdaTabel(mysqli $db): bool
{
   return (bool) $db->query("SHOW TABLES LIKE 'auth_biometrik'")->fetch_row();
}

function bmKode(string $biner): string
{
   return rtrim(strtr(base64_encode($biner), '+/', '-_'), '=');
}

function bmBuka(string $teks): string
{
   $b = preg_match('/^[A-Za-z0-9_-]{1,8192}$/', $teks) ? base64_decode(strtr($teks, '-_', '+/')) : false;
   if ($b === false || $b === '') throw new BiometrikGalat('Data biometrik tidak lengkap. Coba lagi.');
   return $b;
}

/** Domain aplikasi (tanpa port). Kunci terikat ke domain ini. */
function bmDomain(): string
{
   return strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
}

function bmSidikPassword(array $user): string
{
   return hash('sha256', $user['uid_user'] . '|' . $user['password']);
}

/** Tantangan baru untuk $jenis 'daftar' | 'masuk'. */
function bmOpsi(string $jenis, string $uid = ''): string
{
   $t = bmKode(random_bytes(32));
   $_SESSION['bm_tantangan'] = ['jenis' => $jenis, 'nilai' => $t, 'uid' => $uid, 'habis' => time() + BM_DETIK];
   return $t;
}

/** Cocokkan clientDataJSON & authenticatorData dengan tantangan di sesi. Mengembalikan [hash client, flags, hitungan]. */
function bmCekData(string $jenis, string $uid, string $client, string $auth, string $rpId): array
{
   $t = $_SESSION['bm_tantangan'] ?? null;
   unset($_SESSION['bm_tantangan']); // sekali pakai, berhasil atau tidak
   if (!$t || $t['jenis'] !== $jenis || $t['uid'] !== $uid || $t['habis'] < time()) throw new BiometrikGalat('Waktu habis. Coba lagi.');

   $c = json_decode($client, true);
   $asal = parse_url((string) ($c['origin'] ?? ''));
   $domain = $asal['host'] ?? '';
   $aman = ($asal['scheme'] ?? '') === 'https' || (($asal['scheme'] ?? '') === 'http' && $domain === 'localhost');
   if (!is_array($c) || ($c['type'] ?? '') !== ($jenis === 'daftar' ? 'webauthn.create' : 'webauthn.get')
      || !hash_equals($t['nilai'], (string) ($c['challenge'] ?? '')) || !empty($c['crossOrigin'])
      || !$aman || $domain !== $rpId || $rpId !== bmDomain()) {
      throw new BiometrikGalat('Verifikasi biometrik tidak valid. Coba lagi.');
   }
   // authenticatorData: hash domain (32) + flags (1) + hitungan (4) + ...
   if (strlen($auth) < 37 || !hash_equals(hash('sha256', $rpId, true), substr($auth, 0, 32))) throw new BiometrikGalat('Verifikasi biometrik tidak valid. Coba lagi.');
   $flags = ord($auth[32]);
   if (($flags & 0x05) !== 0x05) throw new BiometrikGalat('HP belum memverifikasi sidik jari, wajah, atau PIN Anda.');
   return [hash('sha256', $client, true), $flags, unpack('N', substr($auth, 33, 4))[1]];
}

/** Kunci publik (SPKI) yang diterima: EC P-256 atau RSA >= 2048. Mengembalikan PEM. */
function bmKunciPem(string $spki): string
{
   $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
   $k = openssl_pkey_get_public($pem);
   $d = $k ? openssl_pkey_get_details($k) : null;
   $boleh = $d && (($d['type'] === OPENSSL_KEYTYPE_EC && ($d['ec']['curve_name'] ?? '') === 'prime256v1') || ($d['type'] === OPENSSL_KEYTYPE_RSA && $d['bits'] >= 2048));
   if (!$boleh) throw new BiometrikGalat('Jenis kunci HP ini tidak didukung.');
   return $pem;
}

/** Simpan kunci perangkat baru untuk $user (baris ms_users yang passwordnya baru saja diverifikasi). */
function bmDaftarkan(mysqli $db, array $user, array $in): void
{
   $auth = bmBuka((string) ($in['auth'] ?? ''));
   $idKred = bmBuka((string) ($in['id'] ?? ''));
   $rp = bmDomain();
   [, $flags, $n] = bmCekData('daftar', (string) $user['uid_user'], bmBuka((string) ($in['client'] ?? '')), $auth, $rp);
   // data kredensial: aaguid (16) + panjang id (2) + id
   $pj = strlen($auth) >= 55 ? unpack('n', substr($auth, 53, 2))[1] : 0;
   if (!($flags & 0x40) || $pj < 1 || !hash_equals(substr($auth, 55, $pj), $idKred)) throw new BiometrikGalat('Data biometrik tidak valid. Coba lagi.');
   $pem = bmKunciPem(bmBuka((string) ($in['kunci'] ?? '')));

   bmSiapTabel($db);
   bmBersihkan($db, $user);
   if (count(bmPerangkat($db, $user)) >= BM_MAKS) throw new BiometrikGalat('Sudah ada ' . BM_MAKS . ' perangkat. Hapus salah satu dulu.');
   $hash = hash('sha256', $idKred);
   $sidik = bmSidikPassword($user);
   $hp = mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($in['perangkat'] ?? ''))), 0, 120) ?: 'Perangkat';
   $idc = (int) $user['id_customer'];
   $st = $db->prepare("INSERT INTO auth_biometrik (uid_user, id_customer, kred_hash, kunci_publik, rp_id, hitungan, sidik_password, perangkat) VALUES (?,?,?,?,?,?,?,?)");
   $st->bind_param('sisssiss', $user['uid_user'], $idc, $hash, $pem, $rp, $n, $sidik, $hp);
   $st->execute();
   $st->close();
}

/** Periksa tanda tangan login. Mengembalikan baris auth_biometrik yang cocok; status akun & password dicek pemanggil lewat bmMasihBerlaku(). */
function bmPeriksa(mysqli $db, array $in): array
{
   $idKred = bmBuka((string) ($in['id'] ?? ''));
   $client = bmBuka((string) ($in['client'] ?? ''));
   $auth = bmBuka((string) ($in['auth'] ?? ''));
   $ttd = bmBuka((string) ($in['ttd'] ?? ''));
   [$hashClient, , $n] = bmCekData('masuk', '', $client, $auth, bmDomain());

   $r = null;
   if (bmAdaTabel($db)) {
      $hash = hash('sha256', $idKred);
      $st = $db->prepare("SELECT * FROM auth_biometrik WHERE kred_hash = ?");
      $st->bind_param('s', $hash);
      $st->execute();
      $r = $st->get_result()->fetch_assoc();
      $st->close();
   }
   if (!$r) throw new BiometrikGalat('Login biometrik di HP ini sudah tidak berlaku. Masuk dengan password, lalu aktifkan lagi di menu Akun.', 410);
   if ($r['rp_id'] !== bmDomain() || openssl_verify($auth . $hashClient, $ttd, $r['kunci_publik'], OPENSSL_ALGO_SHA256) !== 1) {
      throw new BiometrikGalat('Verifikasi biometrik gagal. Coba lagi atau masuk dengan password.');
   }
   // hitungan harus naik bila HP memakainya (0 terus = HP tidak memakai); mundur = kunci mungkin disalin
   $lama = (int) $r['hitungan'];
   if (($n > 0 || $lama > 0) && $n <= $lama) throw new BiometrikGalat('Verifikasi biometrik gagal. Masuk dengan password.');
   $id = (int) $r['id'];
   $st = $db->prepare("UPDATE auth_biometrik SET hitungan = ?, last_used_at = NOW() WHERE id = ?");
   $st->bind_param('ii', $n, $id);
   $st->execute();
   $st->close();
   return $r;
}

function bmMasihBerlaku(array $baris, ?array $user): bool
{
   return $user && $user['uid_user'] === $baris['uid_user'] && (int) $user['id_customer'] === (int) $baris['id_customer']
      && hash_equals($baris['sidik_password'], bmSidikPassword($user));
}

/** Perangkat yang masih berlaku untuk $user (butuh uid_user, id_customer, password). */
function bmPerangkat(mysqli $db, array $user): array
{
   if (!bmAdaTabel($db)) return [];
   $sidik = bmSidikPassword($user);
   $st = $db->prepare("SELECT id, kred_hash, perangkat, created_at, last_used_at FROM auth_biometrik WHERE uid_user = ? AND sidik_password = ? ORDER BY id DESC");
   $st->bind_param('ss', $user['uid_user'], $sidik);
   $st->execute();
   $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $rows;
}

/** Buang kunci lama yang sudah tidak berlaku karena password pernah diganti. */
function bmBersihkan(mysqli $db, array $user): void
{
   $sidik = bmSidikPassword($user);
   $st = $db->prepare("DELETE FROM auth_biometrik WHERE uid_user = ? AND sidik_password <> ?");
   $st->bind_param('ss', $user['uid_user'], $sidik);
   $st->execute();
   $st->close();
}

/** Cabut satu perangkat ($id) atau semua perangkat user. Mengembalikan jumlah yang dicabut. */
function bmCabut(mysqli $db, string $uid, ?int $id = null): int
{
   try {
      if (!bmAdaTabel($db)) return 0;
      $st = $db->prepare("DELETE FROM auth_biometrik WHERE uid_user = ?" . ($id === null ? '' : ' AND id = ?'));
      if ($id === null) $st->bind_param('s', $uid);
      else $st->bind_param('si', $uid, $id);
      $st->execute();
      $n = $st->affected_rows;
      $st->close();
      return max(0, $n);
   } catch (Throwable $e) {
      error_log('[biometrik] cabut: ' . $e->getMessage());
      return 0;
   }
}
