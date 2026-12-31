<?php
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/kioskSesi.php';
require_once __DIR__ . '/../../utility/biometrik.php';
require_once __DIR__ . '/../../utility/layananBpjs.php';
require_once __DIR__ . '/../../utility/aksesMenu.php';

header('Content-Type: application/json');

$id_customer = (int) ($_SESSION['id_customer'] ?? 0);

// 🔐 VALIDASI SESSION
if (!$id_customer) {
   http_response_code(401);
   echo json_encode([
      'status' => 'error',
      'message' => 'Session tidak valid / expired'
   ]);
   exit;
}

requireRole(['admin', 'superadmin', 'administrator']);

/** Role yang boleh dibuat dari halaman ini (selain dokter lewat form akses dokter). */
const ROLE_STAF = ['bidan', 'perawat', 'receptionis', 'kasir', 'apoteker', 'analislab', 'hrd', 'console'];
/** Akun role ini hanya boleh diubah oleh pemiliknya sendiri. */
const ROLE_TERKUNCI = ['admin', 'superadmin', 'administrator'];
/**
 * Data tambahan user (semua opsional). Kolom ditambahkan otomatis ke ms_users bila belum ada
 * (lihat juga migrations/20261204b_user_data_tambahan.sql). Mengembalikan daftar kolom yang tersedia.
 */
const USER_KOLOM_EKSTRA = [
   'no_hp' => 'VARCHAR(20) NULL',
   'email' => 'VARCHAR(100) NULL',
   'nik' => 'VARCHAR(16) NULL',
   'nip' => 'VARCHAR(30) NULL',
   'jenis_kelamin' => 'CHAR(1) NULL',
   'tgl_lahir' => 'DATE NULL',
   'alamat' => 'VARCHAR(255) NULL',
   'jabatan' => 'VARCHAR(100) NULL',
   'no_str' => 'VARCHAR(50) NULL',
   'no_sip' => 'VARCHAR(50) NULL',
   'akses_menu' => 'TEXT NULL', // pilihan menu (migrations/20261219c_akses_menu_user.sql)
];

$GLOBALS['USER_EKSTRA'] = userSiapkanKolom($koneksi);

function jawab(array $data, int $code = 200): void
{
   // aplikasi mobile: selalu HTTP 200 karena server produksi mengganti isi respons 4xx/5xx dengan halaman HTML
   if ($code !== 200 && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'medisafe-mobile') {
      $data['kode'] = $code;
      $code = 200;
   }
   http_response_code($code);
   echo json_encode($data);
   exit;
}

switch ($_SERVER['REQUEST_METHOD']) {
   case 'POST':
      createData($id_customer);
      break;
   case 'GET':
      if (isset($_GET['dokter'])) {
         getDokter($id_customer);
      } elseif (isset($_GET['menu'])) {
         getMenu($id_customer);
      } elseif (isset($_GET['id'])) {
         getID((int) $_GET['id'], $id_customer);
      } else {
         getData($id_customer);
      }
      break;
   case 'PUT':
      updateData($id_customer);
      break;
   case 'DELETE':
      deleteData($id_customer);
      break;
   default:
      jawab(['status' => 'error', 'message' => 'Metode tidak didukung'], 405);
}

// ================= HELPER =================

function userSiapkanKolom(mysqli $k): array
{
   $ada = [];
   try {
      foreach ($k->query("SHOW COLUMNS FROM ms_users")->fetch_all(MYSQLI_ASSOC) as $c) $ada[$c['Field']] = true;
      $kurang = array_diff_key(USER_KOLOM_EKSTRA, $ada);
      if ($kurang) {
         $k->query("ALTER TABLE ms_users " . implode(', ', array_map(fn($kol, $def) => "ADD COLUMN `$kol` $def", array_keys($kurang), $kurang)));
         foreach ($kurang as $kol => $_) $ada[$kol] = true;
      }
   } catch (Throwable $e) {
      error_log('[userController] kolom tambahan: ' . $e->getMessage());
   }
   return array_values(array_filter(array_keys(USER_KOLOM_EKSTRA), fn($kol) => isset($ada[$kol])));
}

/** Kolom SELECT tambahan (", no_hp, email, ...") sesuai kolom yang tersedia. */
function userKolomSelect(): string
{
   return $GLOBALS['USER_EKSTRA'] ? ', ' . implode(', ', $GLOBALS['USER_EKSTRA']) : '';
}

/**
 * Validasi data tambahan dari form. Hanya field yang dikirim yang diproses.
 * Mengembalikan [kolom => nilai|null]; nilai kosong disimpan NULL. Gagal -> jawab 422.
 */
function userDataTambahan(array $in, string $role): array
{
   $out = [];
   foreach ($GLOBALS['USER_EKSTRA'] as $kol) {
      if (!array_key_exists($kol, $in)) continue;
      if ($kol === 'akses_menu') { $out[$kol] = userAksesMenu((string) $in[$kol], $role); continue; }
      $v = trim(preg_replace('/\s+/u', ' ', (string) $in[$kol]));
      if ($v === '') { $out[$kol] = null; continue; }
      $salah = null;
      switch ($kol) {
         case 'no_hp':
            $v = preg_replace('/[\s().-]/', '', $v);
            if (str_starts_with($v, '+62')) $v = '0' . substr($v, 3);
            elseif (str_starts_with($v, '62')) $v = '0' . substr($v, 2);
            if (!preg_match('/^0[0-9]{8,14}$/', $v)) $salah = 'No. HP tidak valid (contoh 081234567890).';
            break;
         case 'email':
            $v = mb_strtolower($v);
            if (mb_strlen($v) > 100 || !filter_var($v, FILTER_VALIDATE_EMAIL)) $salah = 'Format email tidak valid.';
            break;
         case 'nik':
            if (!preg_match('/^[0-9]{16}$/', $v)) $salah = 'NIK harus 16 digit angka.';
            break;
         case 'nip':
            $v = str_replace(' ', '', $v);
            if (!preg_match('/^[0-9A-Za-z.\/-]{1,30}$/', $v)) $salah = 'NIP maksimal 30 karakter (angka/huruf).';
            break;
         case 'jenis_kelamin':
            $v = strtoupper(substr($v, 0, 1));
            if (!in_array($v, ['L', 'P'], true)) $salah = 'Jenis kelamin tidak valid.';
            break;
         case 'tgl_lahir':
            $d = DateTime::createFromFormat('!Y-m-d', $v);
            if (!$d || $d->format('Y-m-d') !== $v || $v < '1900-01-01' || $v > date('Y-m-d')) $salah = 'Tanggal lahir tidak valid.';
            break;
         case 'alamat':
            if (mb_strlen($v) > 255) $salah = 'Alamat maksimal 255 karakter.';
            break;
         case 'jabatan':
            if (mb_strlen($v) > 100) $salah = 'Jabatan maksimal 100 karakter.';
            break;
         case 'no_str':
         case 'no_sip':
            if (mb_strlen($v) > 50) $salah = ($kol === 'no_str' ? 'No. STR' : 'No. SIP') . ' maksimal 50 karakter.';
            break;
      }
      if ($salah) jawab(['status' => 'error', 'message' => $salah, 'field' => $kol], 422);
      $out[$kol] = $v;
   }
   return $out;
}

/** Validasi pilihan menu (JSON daftar halaman) terhadap katalog peran. Kosong = null = menu bawaan peran. */
function userAksesMenu(string $json, string $role): ?string
{
   global $koneksi, $id_customer;
   if (trim($json) === '' || !in_array($role, AM_ROLE, true)) return null;
   $gagal = fn(string $p) => jawab(['status' => 'error', 'message' => $p, 'field' => 'akses_menu'], 422);
   $pilih = json_decode($json, true);
   if (!is_array($pilih)) $gagal('Pilihan menu tidak valid.');
   $ada = array_merge([], ...array_map('array_keys', array_values(amKatalog($role, bpjsAktif($koneksi, $id_customer)))));
   foreach ($pilih as $p) if (!is_string($p) || !in_array($p, $ada, true)) $gagal('Ada menu yang tidak tersedia untuk peran ini.');
   if (!$pilih) $gagal('Pilih minimal satu menu, atau gunakan menu bawaan peran.');
   // urutan katalog, supaya simpan ulang tanpa perubahan tidak dianggap berubah
   return json_encode(array_values(array_intersect($ada, $pilih)), JSON_UNESCAPED_SLASHES);
}

/** Katalog menu tiap peran untuk form hak akses. */
function getMenu(int $id_customer): void
{
   global $koneksi;
   $st = $koneksi->prepare("SELECT status_farmasi_kasir FROM setting_clinic LEFT JOIN ms_faskes ON ms_faskes.id_clinic = setting_clinic.id WHERE setting_clinic.id_customer = ? LIMIT 1");
   $st->bind_param('i', $id_customer);
   $st->execute();
   $gabung = (int) ($st->get_result()->fetch_row()[0] ?? 0) === 1;
   $st->close();
   $bpjs = bpjsAktif($koneksi, $id_customer);
   $out = [];
   foreach (AM_ROLE as $role) {
      $grup = [];
      foreach (amKatalog($role, $bpjs) as $nama => $isi) {
         $grup[] = ['grup' => $nama, 'menu' => array_map(fn($h, $m) => ['hal' => $h, 'label' => $m[0]], array_keys($isi), array_values($isi))];
      }
      $out[$role] = ['grup' => $grup, 'bawaan' => amBawaan($role, $gabung), 'wajib' => amWajib($role)];
   }
   jawab(['status' => 'success', 'data' => $out]);
}

function kunciNamaDokter(?string $nama): string
{
   $s = strtoupper(trim((string) $nama));
   $s = preg_replace('/,.*$/', '', $s);
   $s = preg_replace('/^(DRG|DR)\b\.?\s*/', '', $s);
   return preg_replace('/[^A-Z0-9]/', '', $s);
}

function validUsername(string $u): ?string
{
   if ($u === '') {
      return 'Username wajib diisi.';
   }
   if (!preg_match('/^[A-Za-z0-9._@-]{3,50}$/', $u)) {
      return 'Username 3–50 karakter, hanya huruf, angka, titik, garis bawah, @ atau tanda minus (tanpa spasi).';
   }
   return null;
}

/** Username dipakai untuk login di semua faskes, jadi harus unik secara global. */
function usernameDipakai(mysqli $k, string $u, int $kecualiId = 0): bool
{
   $st = $k->prepare("SELECT 1 FROM ms_users WHERE LOWER(username)=LOWER(?) AND id_user<>? LIMIT 1");
   $st->bind_param("si", $u, $kecualiId);
   $st->execute();
   $ada = (bool) $st->get_result()->fetch_row();
   $st->close();
   return $ada;
}

function ambilUser(mysqli $k, int $id, int $idc): ?array
{
   $st = $k->prepare("SELECT id_user, uid_user, fullname, username, roles, status, kdDokter" . userKolomSelect() . " FROM ms_users WHERE id_user=? AND id_customer=?");
   $st->bind_param("ii", $id, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

function dokterFaskes(mysqli $k, int $idc, bool $aktifSaja = false): array
{
   $sql = "SELECT id_doctor, doctor_name, doctor_code, doctor_status FROM ms_doctor WHERE id_customer=?"
      . ($aktifSaja ? " AND doctor_status='1'" : "") . " ORDER BY doctor_status DESC, doctor_name ASC, id_doctor ASC";
   $st = $k->prepare($sql);
   $st->bind_param("i", $idc);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

function ambilDokter(mysqli $k, int $idDoctor, int $idc): ?array
{
   $st = $k->prepare("SELECT id_doctor, doctor_name, doctor_code FROM ms_doctor WHERE id_doctor=? AND id_customer=? AND doctor_status='1'");
   $st->bind_param("ii", $idDoctor, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

/** Status keterhubungan akun dokter dengan master dokter faskes. */
function linkDokter(array $u, array $byCode, array $byName): array
{
   $kode = trim((string) ($u['kdDokter'] ?? ''));
   $dc = $kode !== '' ? ($byCode[$kode] ?? null) : null;
   $dn = $byName[kunciNamaDokter($u['fullname'])] ?? null;

   if ($dc && $dn && $dc['doctor_code'] !== $dn['doctor_code']) {
      return ['status' => 'beda', 'nama' => $dc['doctor_name'], 'kode' => $dc['doctor_code'], 'id_doctor' => $dn['id_doctor']];
   }
   if ($dc) {
      return ['status' => 'ok', 'nama' => $dc['doctor_name'], 'kode' => $dc['doctor_code'], 'id_doctor' => $dc['id_doctor']];
   }
   if ($dn) {
      return ['status' => $kode === '' ? 'nama' : 'kode', 'nama' => $dn['doctor_name'], 'kode' => $dn['doctor_code'], 'id_doctor' => $dn['id_doctor']];
   }
   return ['status' => 'putus', 'nama' => null, 'kode' => $kode ?: null, 'id_doctor' => null];
}

function petaDokter(array $dokter): array
{
   $byCode = [];
   $byName = [];
   foreach ($dokter as $d) {
      $c = trim((string) $d['doctor_code']);
      if ($c !== '' && !isset($byCode[$c])) {
         $byCode[$c] = $d;
      }
      $n = kunciNamaDokter($d['doctor_name']);
      if ($n !== '' && !isset($byName[$n])) {
         $byName[$n] = $d;
      }
   }
   return [$byCode, $byName];
}

function bolehUbah(array $u): bool
{
   return !in_array($u['roles'], ROLE_TERKUNCI, true) || $u['uid_user'] === ($_SESSION['uid_user'] ?? null);
}

// ================= CREATE =================
function createData($id_customer)
{
   global $koneksi;

   $roles = (string) ($_POST['roles'] ?? '');
   $username = trim((string) ($_POST['username'] ?? ''));
   $password = (string) ($_POST['password'] ?? '');
   $kdDokter = null;

   if ($roles === 'dokter') {
      $dok = ambilDokter($koneksi, (int) ($_POST['id_doctor'] ?? 0), $id_customer);
      if (!$dok) {
         jawab(['status' => 'error', 'message' => 'Pilih dokter aktif dari master dokter faskes.'], 422);
      }
      $fullname = $dok['doctor_name'];
      $kdDokter = $dok['doctor_code'] !== null && $dok['doctor_code'] !== '' ? mb_substr($dok['doctor_code'], 0, 10) : null;
   } elseif ($roles === 'console') {
      // akun kiosk anjungan: cukup username & password
      $fullname = 'Console Antrean';
   } elseif (in_array($roles, ROLE_STAF, true)) {
      $fullname = trim((string) ($_POST['fullname'] ?? ''));
      if ($fullname === '' || mb_strlen($fullname) > 100) {
         jawab(['status' => 'error', 'message' => 'Nama lengkap wajib diisi (maks. 100 karakter).'], 422);
      }
   } else {
      jawab(['status' => 'error', 'message' => 'Role tidak valid.'], 422);
   }

   if ($err = validUsername($username)) {
      jawab(['status' => 'error', 'message' => $err], 422);
   }
   if (usernameDipakai($koneksi, $username)) {
      jawab(['status' => 'error', 'message' => 'Username sudah digunakan (username berlaku untuk login di semua faskes).'], 409);
   }
   if ($err = passwordPolicyError($password)) {
      jawab(['status' => 'error', 'message' => $err], 422);
   }
   $ekstra = $roles === 'console' ? [] : userDataTambahan($_POST, $roles);

   $uid = generateUserUID($koneksi);
   $hash = hashPassword($password);
   $path = 'admin';
   $by = (string) ($_SESSION['username'] ?? '');
   $kolEkstra = array_keys($ekstra);
   $st = $koneksi->prepare(
      "INSERT INTO ms_users (uid_user, id_customer, fullname, username, password, roles, path, kdDokter, created_by"
      . ($kolEkstra ? ', ' . implode(', ', $kolEkstra) : '') . ")
       VALUES (?,?,?,?,?,?,?,?,?" . str_repeat(',?', count($kolEkstra)) . ")"
   );
   $st->bind_param("sisssssss" . str_repeat('s', count($kolEkstra)), $uid, $id_customer, $fullname, $username, $hash, $roles, $path, $kdDokter, $by, ...array_values($ekstra));

   if ($st->execute()) {
      logAktivitas($koneksi, 'user', 'tambah', ['tipe' => 'user', 'id' => $uid, 'label' => $username], 'User baru dengan peran ' . $roles,
         null, array_merge(['fullname' => $fullname, 'username' => $username, 'roles' => $roles, 'kdDokter' => $kdDokter], array_filter($ekstra, fn($v) => $v !== null)));
      jawab(['status' => 'success', 'message' => 'User berhasil ditambahkan']);
   }
   jawab(['status' => 'error', 'message' => 'Gagal menyimpan user.'], 500);
}

// ================= GENERATE UID =================
function generateUserUID($koneksi)
{
   do {
      $uid = "USR-" . md5(random_bytes(16));
      $count = 0;
      $check = $koneksi->prepare("SELECT COUNT(*) FROM ms_users WHERE uid_user=?");
      $check->bind_param("s", $uid);
      $check->execute();
      $check->bind_result($count);
      $check->fetch();
      $check->close();
   } while ($count > 0);

   return $uid;
}

// ================= READ =================
function getData($id_customer)
{
   global $koneksi;

   // password & uid sengaja TIDAK dikirim ke browser
   $st = $koneksi->prepare(
      "SELECT id_user, uid_user, fullname, username, roles, status, created_at, signature_user, signature_timestamp, kdDokter" . userKolomSelect() . "
       FROM ms_users
       WHERE id_customer=?
       ORDER BY fullname ASC"
   );
   $st->bind_param("i", $id_customer);
   $st->execute();
   $data = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();

   // username yang juga dipakai akun lain (login hanya mengambil salah satunya)
   $dobel = [];
   if ($data) {
      $st = $koneksi->prepare(
         "SELECT LOWER(b.username) AS u, COUNT(*) AS n
          FROM ms_users a JOIN ms_users b ON LOWER(b.username)=LOWER(a.username) AND b.id_user<>a.id_user
          WHERE a.id_customer=?
          GROUP BY LOWER(b.username)"
      );
      $st->bind_param("i", $id_customer);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
         $dobel[$r['u']] = (int) $r['n'];
      }
      $st->close();
   }

   [$byCode, $byName] = petaDokter(dokterFaskes($koneksi, $id_customer));
   $self = $_SESSION['uid_user'] ?? null;

   $bio = []; // jumlah perangkat login biometrik per user
   if (bmAdaTabel($koneksi)) {
      $st = $koneksi->prepare("SELECT uid_user, COUNT(*) AS n FROM auth_biometrik WHERE id_customer=? GROUP BY uid_user");
      $st->bind_param("i", $id_customer);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $bio[$r['uid_user']] = (int) $r['n'];
      $st->close();
      unset($r);
   }

   foreach ($data as &$r) {
      $r['biometrik'] = $bio[$r['uid_user']] ?? 0;
      $r['is_self'] = $r['uid_user'] === $self;
      $r['terkunci'] = !bolehUbah($r);
      $r['ttd'] = !empty($r['signature_user']);
      $r['username_dobel'] = $dobel[mb_strtolower((string) $r['username'])] ?? 0;
      $r['dokter'] = $r['roles'] === 'dokter' ? linkDokter($r, $byCode, $byName) : null;
      unset($r['uid_user']);
   }
   unset($r);

   jawab(['status' => 'success', 'data' => $data]);
}

// ================= DAFTAR DOKTER (untuk form akses dokter) =================
function getDokter($id_customer)
{
   global $koneksi;

   $dokter = dokterFaskes($koneksi, $id_customer, true);

   $st = $koneksi->prepare("SELECT fullname, kdDokter FROM ms_users WHERE id_customer=? AND roles='dokter'");
   $st->bind_param("i", $id_customer);
   $st->execute();
   $akun = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();

   $punyaKode = [];
   $punyaNama = [];
   foreach ($akun as $a) {
      if (trim((string) $a['kdDokter']) !== '') {
         $punyaKode[trim($a['kdDokter'])] = true;
      }
      $punyaNama[kunciNamaDokter($a['fullname'])] = true;
   }

   $out = [];
   $seen = [];
   foreach ($dokter as $d) {
      $key = trim((string) $d['doctor_code']) . '|' . kunciNamaDokter($d['doctor_name']);
      if (isset($seen[$key])) {
         continue; // baris dokter dobel di master
      }
      $seen[$key] = true;
      $out[] = [
         'id_doctor' => (int) $d['id_doctor'],
         'doctor_name' => $d['doctor_name'],
         'doctor_code' => $d['doctor_code'],
         'punya_akun' => isset($punyaKode[trim((string) $d['doctor_code'])]) || isset($punyaNama[kunciNamaDokter($d['doctor_name'])]),
      ];
   }

   jawab(['status' => 'success', 'data' => $out]);
}

// ================= READ BY ID =================
function getID($id, $id_customer)
{
   global $koneksi;

   $u = ambilUser($koneksi, $id, $id_customer);
   if (!$u) {
      jawab(['status' => 'error', 'message' => 'Tidak ditemukan'], 404);
   }
   if (!bolehUbah($u)) {
      jawab(['status' => 'error', 'message' => 'Akun admin hanya bisa diubah oleh pemiliknya.'], 403);
   }
   if ($u['roles'] === 'dokter') {
      [$byCode, $byName] = petaDokter(dokterFaskes($koneksi, $id_customer));
      $u['dokter'] = linkDokter($u, $byCode, $byName);
   }
   $u['is_self'] = $u['uid_user'] === ($_SESSION['uid_user'] ?? null);
   unset($u['uid_user']);
   jawab(['status' => 'success', 'data' => $u]);
}

// ================= UPDATE =================
function updateData($id_customer)
{
   global $koneksi;

   parse_str(file_get_contents("php://input"), $_PUT);

   $id = (int) ($_PUT['id_user'] ?? 0);
   if ($id <= 0) {
      jawab(['status' => 'error', 'message' => 'ID tidak ditemukan'], 422);
   }

   $lama = ambilUser($koneksi, $id, $id_customer);
   if (!$lama) {
      jawab(['status' => 'error', 'message' => 'User tidak ditemukan'], 404);
   }
   if (!bolehUbah($lama)) {
      jawab(['status' => 'error', 'message' => 'Akun admin hanya bisa diubah oleh pemiliknya.'], 403);
   }
   $isSelf = $lama['uid_user'] === ($_SESSION['uid_user'] ?? null);

   // ================= TOGGLE STATUS =================
   if (isset($_GET['toggle_status'])) {
      $status = (string) ($_PUT['status'] ?? '');
      if ($status !== '0' && $status !== '1') {
         jawab(['status' => 'error', 'message' => 'Status tidak valid.'], 422);
      }
      if ($isSelf && $status === '0') {
         jawab(['status' => 'error', 'message' => 'Anda tidak bisa menonaktifkan akun sendiri.'], 409);
      }
      $s = (int) $status;
      $st = $koneksi->prepare("UPDATE ms_users SET status=? WHERE id_user=? AND id_customer=?");
      $st->bind_param("iii", $s, $id, $id_customer);
      if ($st->execute()) {
         if (!$s) bmCabut($koneksi, (string) $lama['uid_user']); // login biometrik diaktifkan lagi oleh user bila akunnya aktif kembali
         if (!$s) kioskCabut($koneksi, (string) $lama['uid_user']); // login kiosk 30 hari ikut dicabut
         logAktivitas($koneksi, 'user', $s ? 'aktifkan' : 'nonaktifkan', ['tipe' => 'user', 'id' => $lama['uid_user'], 'label' => $lama['username']],
            $lama['fullname'] . ' (' . $lama['roles'] . ')', ['status' => $lama['status']], ['status' => $s]);
         jawab(['status' => 'success', 'message' => $s ? 'User diaktifkan.' : 'User dinonaktifkan, tidak bisa login lagi.']);
      }
      jawab(['status' => 'error', 'message' => 'Gagal update status.'], 500);
   }

   // ================= CABUT LOGIN BIOMETRIK (HP hilang / diganti) =================
   if (isset($_GET['cabut_biometrik'])) {
      $n = bmCabut($koneksi, (string) $lama['uid_user']);
      if ($n) logAktivitas($koneksi, 'user', 'biometrik_cabut', ['tipe' => 'user', 'id' => $lama['uid_user'], 'label' => $lama['username']], "Login biometrik $n perangkat dicabut admin");
      jawab(['status' => 'success', 'message' => $n ? 'Login biometrik dicabut. User masuk dengan password.' : 'Tidak ada login biometrik yang aktif.']);
   }

   $set = [];
   $vals = [];

   // nama / tautan dokter
   if ($lama['roles'] === 'dokter' && !empty($_PUT['id_doctor'])) {
      $dok = ambilDokter($koneksi, (int) $_PUT['id_doctor'], $id_customer);
      if (!$dok) {
         jawab(['status' => 'error', 'message' => 'Dokter tidak ditemukan / tidak aktif.'], 422);
      }
      $set[] = 'fullname=?';
      $vals[] = $dok['doctor_name'];
      $set[] = 'kdDokter=?';
      $vals[] = $dok['doctor_code'] !== null && $dok['doctor_code'] !== '' ? mb_substr($dok['doctor_code'], 0, 10) : null;
   } elseif (isset($_PUT['fullname'])) {
      $fullname = trim((string) $_PUT['fullname']);
      if ($fullname === '' || mb_strlen($fullname) > 100) {
         jawab(['status' => 'error', 'message' => 'Nama lengkap wajib diisi (maks. 100 karakter).'], 422);
      }
      $set[] = 'fullname=?';
      $vals[] = $fullname;
   }

   // username: validasi hanya bila berubah (data lama bisa tidak sesuai format)
   if (isset($_PUT['username'])) {
      $username = trim((string) $_PUT['username']);
      if (mb_strtolower($username) !== mb_strtolower((string) $lama['username'])) {
         if ($err = validUsername($username)) {
            jawab(['status' => 'error', 'message' => $err], 422);
         }
         if (usernameDipakai($koneksi, $username, $id)) {
            jawab(['status' => 'error', 'message' => 'Username sudah digunakan (username berlaku untuk login di semua faskes).'], 409);
         }
      }
      if ($username !== $lama['username']) {
         $set[] = 'username=?';
         $vals[] = $username;
      }
   }

   // password (opsional)
   $pw = (string) ($_PUT['password'] ?? '');
   if (trim($pw) !== '') {
      if ($err = passwordPolicyError($pw)) {
         jawab(['status' => 'error', 'message' => $err], 422);
      }
      $set[] = 'password=?';
      $vals[] = hashPassword($pw);
   }

   // data tambahan (opsional): hanya kolom yang nilainya berubah
   foreach (userDataTambahan($_PUT, (string) $lama['roles']) as $kol => $v) {
      if ((string) ($lama[$kol] ?? '') === (string) ($v ?? '')) continue;
      $set[] = "$kol=?";
      $vals[] = $v;
   }

   // role & path sengaja tidak bisa diubah dari halaman ini

   if (!$set) {
      jawab(['status' => 'error', 'message' => 'Tidak ada perubahan'], 422);
   }

   // untuk log: kolom yang diubah (password hanya ditandai "diganti", hash tidak pernah dicatat)
   $baruLog = [];
   foreach ($set as $i => $kol) $baruLog[substr($kol, 0, -2)] = $vals[$i];
   $gantiPw = isset($baruLog['password']);
   unset($baruLog['password']);

   $set[] = 'udpated_at=?';
   $vals[] = date('Y-m-d H:i:s');
   $vals[] = $id;
   $vals[] = $id_customer;

   $st = $koneksi->prepare("UPDATE ms_users SET " . implode(',', $set) . " WHERE id_user=? AND id_customer=?");
   $st->bind_param(str_repeat('s', count($vals) - 2) . "ii", ...$vals);

   if ($st->execute()) {
      if ($gantiPw) bmCabut($koneksi, (string) $lama['uid_user']);
      if ($gantiPw) kioskCabut($koneksi, (string) $lama['uid_user']); // login kiosk 30 hari ikut dicabut
      [$l, $b] = logBeda($lama, $baruLog);
      if ($l || $b) logAktivitas($koneksi, 'user', 'ubah', ['tipe' => 'user', 'id' => $lama['uid_user'], 'label' => $lama['username']], 'Ubah data user', $l, $b);
      if ($gantiPw) logAktivitas($koneksi, 'user', 'reset_password', ['tipe' => 'user', 'id' => $lama['uid_user'], 'label' => $lama['username']],
         $isSelf ? 'Ganti password akun sendiri' : 'Password user diganti admin');
      jawab(['status' => 'success', 'message' => 'Data berhasil diupdate']);
   }
   jawab(['status' => 'error', 'message' => 'Gagal memperbarui user.'], 500);
}

// ================= DELETE =================
function deleteData($id_customer)
{
   global $koneksi;

   $id = (int) ($_GET['id'] ?? 0);
   if ($id <= 0) {
      jawab(['status' => 'error', 'message' => 'ID kosong'], 422);
   }

   $u = ambilUser($koneksi, $id, $id_customer);
   if (!$u) {
      jawab(['status' => 'error', 'message' => 'User tidak ditemukan'], 404);
   }
   if ($u['uid_user'] === ($_SESSION['uid_user'] ?? null)) {
      jawab(['status' => 'error', 'message' => 'Anda tidak bisa menghapus akun sendiri.'], 409);
   }
   if (!bolehUbah($u)) {
      jawab(['status' => 'error', 'message' => 'Akun admin tidak bisa dihapus dari halaman ini.'], 403);
   }

   $st = $koneksi->prepare("DELETE FROM ms_users WHERE id_user=? AND id_customer=?");
   $st->bind_param("ii", $id, $id_customer);
   if ($st->execute() && $st->affected_rows > 0) {
      bmCabut($koneksi, (string) $u['uid_user']);
      kioskCabut($koneksi, (string) $u['uid_user']);
      logAktivitas($koneksi, 'user', 'hapus', ['tipe' => 'user', 'id' => $u['uid_user'], 'label' => $u['username']], $u['fullname'] . ' (' . $u['roles'] . ')', $u);
      jawab(['status' => 'success', 'message' => 'User dihapus.']);
   }
   jawab(['status' => 'error', 'message' => 'Gagal menghapus user.'], 500);
}
