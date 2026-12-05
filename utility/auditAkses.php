<?php
/**
 * Audit akses superadmin/administrator ke data klinik (tabel audit_akses, dilihat di module/administrator/audit-akses).
 *
 * Dicatat otomatis:
 *  - setiap endpoint yang lolos requireRole() (utility/security.php) bila pelakunya superadmin/administrator;
 *  - setiap halaman (controller/view.php) yang dibuka superadmin/administrator, termasuk saat "masuk sebagai" user klinik
 *    (pelaku = akun asal di $_SESSION['switch_dari'], klinik target = klinik akun yang dipakai);
 *  - masuk sebagai / kembali (controller/session/switchUser.php), buka dokumen kontrak, kirim tagihan, dll. lewat auditCatat().
 * Melihat (GET) yang sama oleh orang yang sama dicatat paling sering sekali per AUDIT_JEDA_LIHAT detik.
 * Audit tidak boleh menggagalkan request: semua error ditelan dan hanya ditulis ke error_log.
 */

const AUDIT_PERAN = ['superadmin', 'administrator'];
const AUDIT_JEDA_LIHAT = 600;
const AUDIT_PARAM_RAHASIA = '/pass|token|secret|kunci|key|otp|pin|signature|ttd|base64|foto|image|file/i';

function auditSiapkan(mysqli $k): bool
{
   static $siap = null;
   if ($siap !== null) return $siap;
   $siap = (bool) $k->query("CREATE TABLE IF NOT EXISTS audit_akses (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      created_at DATETIME NOT NULL,
      uid_user VARCHAR(100) NULL,
      username VARCHAR(100) NULL,
      fullname VARCHAR(150) NULL,
      roles VARCHAR(50) NULL,
      lewat_akun VARCHAR(150) NULL,
      id_customer INT NULL,
      aksi VARCHAR(30) NOT NULL,
      objek VARCHAR(190) NOT NULL,
      ref VARCHAR(500) NULL,
      keterangan VARCHAR(500) NULL,
      ip VARCHAR(45) NULL,
      user_agent VARCHAR(255) NULL,
      KEY idx_audit_waktu (created_at),
      KEY idx_audit_klinik (id_customer, created_at),
      KEY idx_audit_user (username, created_at),
      KEY idx_audit_dedupe (username, objek, created_at)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   return $siap;
}

/**
 * Pelaku yang diaudit, atau null bila bukan superadmin/administrator.
 * Saat "masuk sebagai": pelaku = akun asal, lewat_akun = akun yang sedang dipakai, klinik = klinik akun itu.
 */
function auditPelaku(): ?array
{
   $s = $_SESSION ?? [];
   $asal = $s['switch_dari'] ?? null;
   if (is_array($asal) && in_array($asal['roles'] ?? '', AUDIT_PERAN, true)) {
      return [
         'uid_user' => (string) ($asal['uid_user'] ?? ''), 'username' => (string) ($asal['username'] ?? ''),
         'fullname' => (string) ($asal['fullname'] ?? ''), 'roles' => (string) ($asal['roles'] ?? ''),
         'lewat_akun' => trim(($s['username'] ?? '') . ' (' . ($s['roles'] ?? '') . ')'),
         'id_customer' => isset($s['id_customer']) ? (int) $s['id_customer'] : null,
      ];
   }
   if (in_array($s['roles'] ?? '', AUDIT_PERAN, true) && !empty($s['uid_user'])) {
      return [
         'uid_user' => (string) $s['uid_user'], 'username' => (string) ($s['username'] ?? ''),
         'fullname' => (string) ($s['fullname'] ?? ''), 'roles' => (string) $s['roles'],
         'lewat_akun' => null, 'id_customer' => null,
      ];
   }
   return null;
}

/** Parameter request tanpa nilai rahasia/berukuran besar, untuk kolom ref. */
function auditRingkasParam(array $p): string
{
   $o = [];
   foreach ($p as $k => $v) {
      if (preg_match(AUDIT_PARAM_RAHASIA, (string) $k)) { $o[$k] = '***'; continue; }
      if (is_array($v)) { $o[$k] = '[' . count($v) . ']'; continue; }
      $v = (string) $v;
      $o[$k] = mb_strlen($v) > 60 ? mb_substr($v, 0, 60) . '…' : $v;
   }
   if (!$o) return '';
   $s = http_build_query($o);
   return mb_substr(urldecode($s), 0, 500);
}

/** Path skrip relatif terhadap root proyek, mis. controller/master/faskesController.php */
function auditObjek(): string
{
   $f = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
   $root = str_replace('\\', '/', dirname(__DIR__)) . '/';
   if ($root !== '/' && str_starts_with($f, $root)) $f = substr($f, strlen($root));
   return mb_substr($f !== '' ? $f : (string) ($_SERVER['SCRIPT_NAME'] ?? '-'), 0, 190);
}

/**
 * Catat satu akses. $idCustomer = klinik yang datanya diakses (null = lintas klinik / tidak spesifik).
 * $jedaDetik > 0: lewati bila pelaku yang sama sudah mencatat objek (+ref bila $jedaPerRef) + klinik yang sama dalam jeda itu.
 */
function auditCatat(?mysqli $k, string $aksi, string $objek, ?int $idCustomer = null, string $keterangan = '', string $ref = '', int $jedaDetik = 0, ?array $pelaku = null, bool $jedaPerRef = true): void
{
   try {
      $k = $k ?? ($GLOBALS['koneksi'] ?? null);
      if (!$k instanceof mysqli) return;
      $p = $pelaku ?? auditPelaku();
      if (!$p) return;
      if (!auditSiapkan($k)) return;
      $idCustomer = $idCustomer ?? $p['id_customer'];
      $objek = mb_substr($objek, 0, 190);
      $ref = mb_substr($ref, 0, 500);
      if ($jedaDetik > 0) {
         $st = $k->prepare("SELECT 1 FROM audit_akses WHERE username = ? AND objek = ? AND created_at >= NOW() - INTERVAL ? SECOND
            AND aksi = ? AND (? = 0 OR COALESCE(ref, '') = ?) AND COALESCE(id_customer, 0) = ? LIMIT 1");
         $idc0 = (int) $idCustomer;
         $perRef = $jedaPerRef ? 1 : 0;
         $st->bind_param('ssisisi', $p['username'], $objek, $jedaDetik, $aksi, $perRef, $ref, $idc0);
         $st->execute();
         $ada = $st->get_result()->num_rows > 0;
         $st->close();
         if ($ada) return;
      }
      $ip = trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]) ?: (string) ($_SERVER['REMOTE_ADDR'] ?? '');
      $ua = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
      $waktu = date('Y-m-d H:i:s');
      $ket = mb_substr($keterangan, 0, 500);
      $st = $k->prepare("INSERT INTO audit_akses (created_at, uid_user, username, fullname, roles, lewat_akun, id_customer, aksi, objek, ref, keterangan, ip, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
      $st->bind_param('ssssssissssss', $waktu, $p['uid_user'], $p['username'], $p['fullname'], $p['roles'], $p['lewat_akun'],
         $idCustomer, $aksi, $objek, $ref, $ket, $ip, $ua);
      $st->execute();
      $st->close();
   } catch (Throwable $e) {
      error_log('[auditAkses] ' . $e->getMessage());
   }
}

/** Aksi dari metode HTTP / parameter aksi. */
function auditAksiRequest(): string
{
   $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
   if ($m === 'GET' || $m === 'HEAD') return 'lihat';
   if ($m === 'DELETE') return 'hapus';
   $a = strtolower((string) ($_POST['aksi'] ?? $_POST['action'] ?? ''));
   if ($a !== '' && preg_match('/hapus|delete/', $a)) return 'hapus';
   return 'ubah';
}

/** Klinik target dari parameter request yang umum dipakai (id_customer / idc). */
function auditKlinikRequest(): ?int
{
   foreach (['id_customer', 'idc'] as $kunci) {
      $v = $_GET[$kunci] ?? $_POST[$kunci] ?? null;
      if (is_scalar($v) && ctype_digit((string) $v) && (int) $v > 0) return (int) $v;
   }
   return null;
}

/** Dipanggil requireRole() setelah lolos: catat endpoint yang diakses superadmin/administrator. */
function auditOtomatis(): void
{
   if (PHP_SAPI === 'cli' || !empty($GLOBALS['AUDIT_SUDAH'])) return;
   $p = auditPelaku();
   if (!$p) return;
   $GLOBALS['AUDIT_SUDAH'] = true;
   $aksi = auditAksiRequest();
   $objek = auditObjek();
   // tidak dicatat sebagai endpoint: halaman audit itu sendiri (halamannya tetap tercatat) & polling lencana menu
   if ($aksi === 'lihat' && (str_ends_with($objek, 'auditAksesController.php') || (str_ends_with($objek, 'kesehatanKlienController.php') && ($_GET['aksi'] ?? '') === 'ringkas'))) return;
   $param = $_GET;
   if ($aksi !== 'lihat') $param += array_intersect_key($_POST, array_flip(['aksi', 'action', 'id', 'id_customer', 'id_clinic', 'id_user', 'uid_user', 'id_patient', 'no']));
   // melihat: sekali per AUDIT_JEDA_LIHAT per endpoint + klinik (ganti filter/pencarian tidak menambah baris)
   auditCatat(null, $aksi, $objek, auditKlinikRequest() ?? $p['id_customer'], '', auditRingkasParam($param), $aksi === 'lihat' ? AUDIT_JEDA_LIHAT : 0, $p, false);
}

/** Dipanggil controller/view.php: catat halaman yang dibuka superadmin/administrator (termasuk saat masuk sebagai user klinik). */
function auditHalaman(): void
{
   if (PHP_SAPI === 'cli') return;
   $p = auditPelaku();
   if (!$p) return;
   auditCatat(null, $p['lewat_akun'] ? 'buka_halaman_klinik' : 'buka_halaman', auditObjek(), auditKlinikRequest() ?? $p['id_customer'],
      (string) ($GLOBALS['title'] ?? ''), auditRingkasParam($_GET), AUDIT_JEDA_LIHAT, $p);
}
