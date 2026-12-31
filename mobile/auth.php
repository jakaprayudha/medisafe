<?php
/**
 * API sesi aplikasi mobile (PWA /mobile). JSON.
 *
 * Nama file auth.php termasuk halaman publik di database/connect.php, jadi bisa dipanggil sebelum login.
 * Logika login sama persis dengan web (utility/authMasuk.php): kunci percobaan gagal, akun nonaktif, log aktivitas.
 *
 * GET  ?aksi=sesi            -> { masuk: bool, user? }
 * POST aksi=masuk            -> username, password
 * POST aksi=keluar
 * POST aksi=ganti_password  -> lama, baru, ulang (akun sendiri, wajib login)
 * POST aksi=bio_opsi       -> tantangan login biometrik (sebelum login)
 * POST aksi=bio_masuk      -> id, client, auth, ttd: login biometrik (utility/biometrik.php)
 * POST aksi=bio_perangkat  -> perangkat biometrik akun sendiri
 * POST aksi=bio_siap       -> password: tantangan untuk mengaktifkan di HP ini
 * POST aksi=bio_daftar     -> id, client, auth, kunci, perangkat
 * POST aksi=bio_hapus      -> id: cabut satu perangkat sendiri
 * POST aksi=reset            -> username; reset mandiri dinonaktifkan (sama dengan web), permintaan dicatat di log
 * POST wajib header X-Requested-With: medisafe-mobile (form lintas situs tidak bisa mengirim header ini).
 * Semua jawaban HTTP 200; gagal = ok:false + pesan (+ kode status asli).
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/../utility/security.php';
require_once __DIR__ . '/../utility/activityLog.php';
require_once __DIR__ . '/../utility/authMasuk.php';
require_once __DIR__ . '/../utility/biometrik.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Selalu HTTP 200: server produksi mengganti isi respons 4xx/5xx dengan halaman HTML, sehingga pesan JSON hilang.
// Status asli dikirim di field "kode"; aplikasi membaca "ok" dan "pesan".
function mbJawab(array $d, int $kode = 200): void
{
   if ($kode !== 200) $d['kode'] = $kode;
   http_response_code(200);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

/**
 * Dua menu utama per role di menu bawah aplikasi (kiri & kanan tombol Absensi; Beranda dan Akun selalu ada).
 * url relatif dari /mobile/ dan selalu halaman aplikasi, tidak pernah halaman web (../module/...).
 */
function mbMenu(string $role): array
{
   $m = fn($label, $ikon, $url) => ['label' => $label, 'ikon' => $ikon, 'url' => $url];
   switch ($role) {
      case 'dokter':
      case 'perawat':
      case 'bidan':
         return [$m('Periksa', 'stetoskop', 'periksa'), $m('Antrean', 'antrean', 'antrean')];
      case 'receptionis':
         return [$m('Daftar', 'daftar', 'pendaftaran'), $m('Antrean', 'antrean', 'antrean')];
      case 'kasir':
         return [$m('Kasir', 'kasir', 'kasir'), $m('Tagihan', 'tagihan', 'antrean')];
      case 'apoteker':
         return [$m('Resep', 'resep', 'resep'), $m('Antrean', 'antrean', 'antrean')];
      case 'analislab':
         return [$m('Lab', 'lab', 'lab'), $m('Antrean', 'antrean', 'antrean')];
      case 'hrd':
         return [$m('HRD', 'pegawai', 'hrd'), $m('Persetujuan', 'setuju', 'antrean')];
      case 'administrator':
         return [$m('Faskes', 'faskes', 'faskes'), $m('Laporan', 'laporan', 'antrean')];
      case 'console':
         return [$m('Tiket', 'tiket', 'tiket'), $m('Panggil', 'panggil', 'panggil')];
      case 'admin':
      case 'superadmin':
         return [$m('Dashboard', 'dashboard', 'dashboard'), $m('Laporan', 'laporan', (int) ($_SESSION['id_customer'] ?? 0) > 0 ? 'laporan' : 'antrean')];
      default: // role lain: menu kepegawaian
         return [$m('Jadwal', 'kalender', 'jadwal'), $m('Cuti', 'cuti', 'saya')];
   }
}

/**
 * Empat kotak pintasan Beranda per role (menu kerja yang paling sering dipakai). Absensi tidak dimasukkan karena
 * sudah ada di kartu absensi dan tombol tengah menu bawah. url relatif dari /mobile/, selalu halaman aplikasi.
 */
function mbPintas(string $role, array $kelola): array
{
   $p = fn($label, $ikon, $url, $warna) => ['label' => $label, 'ikon' => $ikon, 'url' => $url, 'warna' => $warna];
   $pasien = $p('Pasien', 'pasien', 'pasien', 'ungu');
   $jadwal = $p('Jadwal', 'kalender', 'jadwal', 'kuning');
   switch ($role) {
      case 'dokter':
      case 'perawat':
      case 'bidan':
         return [$p('Periksa', 'stetoskop', 'periksa', 'biru'), $p('Antrean', 'antrean', 'antrean', 'hijau'), $pasien, $jadwal];
      case 'receptionis':
         return [$p('Daftar', 'daftar', 'pendaftaran', 'biru'), $p('Kunjungan', 'riwayat', 'kunjungan', 'hijau'), $pasien, $jadwal];
      case 'kasir':
         return [$p('Kasir', 'kasir', 'kasir', 'biru'), $p('Tagihan', 'tagihan', 'antrean', 'hijau'), $p('Laporan', 'laporan', 'laporan?r=kasir', 'kuning'), $p('Cek harga', 'cari', 'harga', 'ungu')];
      case 'apoteker':
         return [$p('Resep', 'resep', 'resep', 'biru'), $p('Antrean', 'antrean', 'antrean', 'hijau'), $p('Stok obat', 'stok', 'obat', 'kuning'), $p('Kedaluwarsa', 'kedaluwarsa', 'laporan?r=expired', 'merah')];
      case 'analislab':
         return [$p('Lab', 'lab', 'lab', 'biru'), $p('Antrean', 'antrean', 'antrean', 'hijau'), $pasien, $jadwal];
      case 'hrd':
         return [$p('Pegawai', 'pegawai', 'hrd?m=pegawai', 'biru'), $p('Persetujuan', 'setuju', 'antrean', 'hijau'), $p('Absensi tim', 'jam', 'hrd?m=absensi', 'kuning'), $p('Jadwal', 'kalender', 'hrd?m=jadwal', 'ungu')];
      case 'administrator':
         return [$p('Faskes', 'faskes', 'faskes', 'biru'), $p('Laporan', 'laporan', 'antrean', 'hijau'), $kelola['user'] ? $p('User', 'pengguna', 'user', 'kuning') : $p('Faskes baru', 'tambah', 'faskes?baru=1', 'kuning'), $p('Profil', 'akun', 'akun', 'ungu')];
      case 'console':
         return [$p('Tiket', 'tiket', 'tiket', 'biru'), $p('Panggil', 'panggil', 'panggil', 'hijau'), $p('Daftar poli', 'daftar', 'pendaftaran', 'kuning'),
            $kelola['daftar'] && $kelola['daftar']['bpjs'] ? $p('Check-in', 'hp', 'tiket?m=jkn', 'ungu') : $p('Profil', 'akun', 'akun', 'ungu')];
      case 'admin':
      case 'superadmin':
         if ((int) ($_SESSION['id_customer'] ?? 0) <= 0) { // akun pusat: akun admin tiap klinik dikelola dari Faskes
            return [$p('Dashboard', 'dashboard', 'dashboard', 'biru'), $p('Laporan', 'laporan', 'antrean', 'hijau'), $p('Monitoring', 'monitor', 'monitoring', 'kuning'), $p('Faskes', 'faskes', 'faskes', 'ungu')];
         }
         return [$p('Dashboard', 'dashboard', 'dashboard', 'biru'), $p('Laporan', 'laporan', 'laporan', 'hijau'), $kelola['hrd'] ? $p('HRD', 'pegawai', 'hrd', 'kuning') : $pasien, $p('User', 'pengguna', 'user', 'ungu')];
      default:
         return [$jadwal, $p('Cuti', 'cuti', 'saya', 'hijau'), $p('Absensi', 'jam', 'absensi', 'biru'), $p('Profil', 'akun', 'akun', 'ungu')];
   }
}

/** Farmasi & kasir digabung di faskes ini? Hanya memengaruhi menu bawaan role kasir dan apoteker. */
function mbGabung(mysqli $k, string $role, int $idc): bool
{
   if ($role !== 'kasir' && $role !== 'apoteker') return false;
   $st = $k->prepare("SELECT f.status_farmasi_kasir FROM setting_clinic sc LEFT JOIN ms_faskes f ON f.id_clinic = sc.id WHERE sc.id_customer = ? LIMIT 1");
   $st->bind_param('i', $idc);
   $st->execute();
   $gabung = (int) ($st->get_result()->fetch_row()[0] ?? 0) === 1;
   $st->close();
   return $gabung;
}

/**
 * Laporan yang boleh dibuka user ini di mobile/laporan. Aturannya sama dengan menu Laporan versi web
 * (module/admin/sidebar.php): lini produk faskes, menu per user (utility/aksesMenu.php), dan peran.
 */
function mbLaporan(mysqli $k, string $role, int $idc): array
{
   if ($idc <= 0) return [];
   require_once __DIR__ . '/../utility/liniProduk.php';
   require_once __DIR__ . '/../utility/aksesMenu.php';
   // kunci mobile => [menu web, fitur lini produk]
   $peta = [
      'appointment' => ['admin/rpt_appointment', ''], 'kunjungan' => ['admin/rpt_kunjungan_detail', ''], 'diagnosis' => ['admin/rpt_diagnosis', 'icd'],
      'prosedur' => ['admin/rpt_prosedur', ''], 'ranap' => ['admin/rpt_ranap', 'ranap'], 'rujukan' => ['admin/rpt_rujukan', 'rujukan'], 'lb1' => ['admin/rpt_lb1', ''],
      'kasir' => ['admin/rpt_kasir', ''], 'resep' => ['admin/rpt_resep', ''], 'farmasi' => ['admin/rpt_farmasi', ''],
      'usage' => ['admin/pharmacy_usage', ''], 'expired' => ['admin/pharmacy_expired', ''],
   ];
   try {
      if ($role === 'admin') {
         $boleh = praktikMandiri($k, $idc) ? ['kunjungan', 'diagnosis', 'prosedur', 'resep', 'rujukan', 'kasir'] : array_keys($peta);
         if (!puskesmas($k, $idc)) $boleh = array_diff($boleh, ['lb1']);
      } else {
         $menu = amUserLogin($k);
         if ($menu === null) {
            $menu = amBawaan($role, mbGabung($k, $role, $idc));
         }
         // diagnosis, tindakan & LB1 hanya untuk admin (endpoint-nya juga menolak peran lain)
         $boleh = array_diff(array_keys(array_filter($peta, fn($p) => in_array($p[0], $menu, true))), ['diagnosis', 'prosedur', 'lb1']);
      }
      return array_values(array_filter($boleh, fn($x) => $peta[$x][1] === '' || lpMenu($peta[$x][1], $k, $idc)));
   } catch (Throwable $e) {
      error_log('[mobile/auth laporan] ' . $e->getMessage());
      return [];
   }
}

/**
 * Halaman kelola di mobile (hrd, user, lab, pasien, kasir): aturan peran sama dengan API-nya; praktik mandiri tidak punya menu HRD di web.
 * Kasir tidak membuka data pasien (berisi rekam medis), sama seperti menu bawaannya di web, kecuali diberi akses oleh admin.
 * lab, pasien & kasir mengikuti hak akses menu per user (utility/aksesMenu.php). pasien = false atau { ubah, bpjs }:
 * di Klinik Hewan data pasien tidak diubah lewat form pasien manusia, bpjs = tombol cari peserta BPJS.
 * daftar = false atau { lokal, bpjs, hewan, kios }: aturan module/admisi/pendaftaran (console: kiosk, module/admisi/counter-ticket).
 * loket = false atau { tiket, panggil }. faskes & monitoring hanya akun pusat.
 */
function mbKelola(mysqli $k, string $role, int $idc): array
{
   $pusat = ['faskes' => in_array($role, ['superadmin', 'administrator'], true), 'monitoring' => $role === 'superadmin'];
   if ($idc <= 0) return ['hrd' => false, 'user' => false, 'lab' => false, 'pasien' => false, 'kasir' => false, 'resep' => false, 'obat' => false, 'daftar' => false, 'loket' => false] + $pusat;
   require_once __DIR__ . '/../utility/liniProduk.php';
   $admin = in_array($role, ['admin', 'superadmin', 'administrator'], true);
   require_once __DIR__ . '/../utility/aksesMenu.php';
   require_once __DIR__ . '/../utility/layananBpjs.php';
   $menu = amUserLogin($k); // null = menu bawaan peran
   $klinis = $admin || in_array($role, ['dokter', 'perawat', 'bidan', 'analislab'], true);
   $lab = $menu === null ? $klinis : in_array('lab/permintaan-lab', $menu, true);
   $pasien = $menu === null ? $klinis || in_array($role, ['receptionis', 'apoteker'], true) : in_array('admisi/registrasi-new', $menu, true);
   try {
      $punya = $admin ? [] : ($menu ?? amBawaan($role, mbGabung($k, $role, $idc)));
      $kasir = $admin || in_array('admin/kasir', $punya, true);
      $resep = $admin || in_array('pharmacy/permintaan-resep', $punya, true);
      $obat = $admin || in_array('admin/pharmacy', $punya, true);
   } catch (Throwable $e) {
      error_log('[mobile/auth kasir] ' . $e->getMessage());
      $kasir = $role === 'kasir' && $menu === null;
      $resep = $obat = $role === 'apoteker' && $menu === null;
      $punya = $menu ?? [];
   }
   $kios = $role === 'console';
   $loket = ['tiket' => $admin || $kios || in_array('admisi/counter-ticket', $punya, true), 'panggil' => $admin || $kios || in_array('admisi/counter-call', $punya, true)];
   $daftar = false;
   if ($admin || $kios || in_array('admisi/registrasi-poliklinik', $punya, true)) {
      $hewan = klinikHewan($k, $idc);
      $bpjs = !$hewan && bpjsAktif($k, $idc);
      $st = $k->prepare('SELECT 1 FROM setting_antrol WHERE id_customer = ? LIMIT 1');
      $st->bind_param('i', $idc);
      $st->execute();
      $daftar = ['lokal' => !$bpjs || (bool) $st->get_result()->fetch_row(), 'bpjs' => $bpjs, 'hewan' => $hewan, 'kios' => $kios];
      $st->close();
   }
   return ['hrd' => $role === 'hrd' || ($admin && !praktikMandiri($k, $idc)), 'user' => $admin, 'lab' => $lab, 'kasir' => $kasir, 'resep' => $resep,
      'obat' => $obat ? ['bpjs' => bpjsAktif($k, $idc)] : false,
      'pasien' => $pasien ? ['ubah' => !klinikHewan($k, $idc), 'bpjs' => bpjsAktif($k, $idc) && lpMenu('bpjs', $k, $idc)] : false,
      'daftar' => $daftar, 'loket' => $loket['tiket'] || $loket['panggil'] ? $loket : false] + $pusat;
}

/** Data user untuk tampilan aplikasi (tanpa data sensitif). */
function mbUser(mysqli $k): array
{
   $idc = (int) ($_SESSION['id_customer'] ?? 0);
   $klinik = '';
   if ($idc > 0) {
      $st = $k->prepare("SELECT clinic_name FROM setting_clinic WHERE id_customer = ? ORDER BY id LIMIT 1");
      $st->bind_param('i', $idc);
      $st->execute();
      $klinik = (string) ($st->get_result()->fetch_assoc()['clinic_name'] ?? '');
      $st->close();
   }
   $role = (string) ($_SESSION['roles'] ?? '');
   $kelola = mbKelola($k, $role, $idc);
   return [
      'nama' => (string) ($_SESSION['fullname'] ?? ''),
      'username' => (string) ($_SESSION['username'] ?? ''),
      'role' => $role,
      'klinik' => $klinik,
      'menu' => mbMenu($role),
      // pintasan ke halaman yang ditutup admin lewat hak akses menu tidak ditampilkan
      'pintas' => array_values(array_filter(mbPintas($role, $kelola), fn($x) => $kelola[['lab' => 'lab', 'pasien' => 'pasien', 'kasir' => 'kasir', 'harga' => 'kasir', 'resep' => 'resep', 'obat' => 'obat',
         'pendaftaran' => 'daftar', 'kunjungan' => 'daftar'][$x['url']] ?? ''] ?? true)),
      'kelola' => $kelola,
      'laporan' => mbLaporan($k, $role, $idc),
   ];
}

/** Baris ms_users menurut uid, null bila tidak ada. */
function mbBarisUser(mysqli $k, string $uid): ?array
{
   $st = $k->prepare("SELECT * FROM ms_users WHERE uid_user = ? LIMIT 1");
   $st->bind_param('s', $uid);
   $st->execute();
   $u = $st->get_result()->fetch_assoc();
   $st->close();
   return $u ?: null;
}

/** Aksi login biometrik (bio_*). Selalu mengakhiri permintaan. */
function mbBiometrik(mysqli $k, string $aksi): void
{
   if ($aksi === 'bio_opsi') mbJawab(['ok' => true, 'tantangan' => bmOpsi('masuk'), 'domain' => bmDomain()]);

   if ($aksi === 'bio_masuk') {
      $b = bmPeriksa($k, $_POST);
      $u = mbBarisUser($k, (string) $b['uid_user']);
      if (!bmMasihBerlaku($b, $u)) {
         bmCabut($k, (string) $b['uid_user'], (int) $b['id']);
         throw new BiometrikGalat('Password akun ini sudah diganti. Masuk dengan password, lalu aktifkan lagi biometrik di menu Akun.', 410);
      }
      $ref = ['tipe' => 'user', 'id' => $u['uid_user'], 'label' => $u['username']];
      // aturan sama dengan login password: akun terkunci atau nonaktif tetap ditolak
      if (loginLockRemaining($k, (string) $u['username']) > 0) {
         logAktivitas($k, 'auth', 'login_terkunci', $ref, 'Login biometrik ditolak: akun terkunci sementara (aplikasi mobile)', null, null, (int) $u['id_customer']);
         mbJawab(['ok' => false, 'pesan' => 'Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam ' . LOGIN_LOCK_MINUTES . ' menit.'], 401);
      }
      if ((string) $u['status'] === '0') {
         logAktivitas($k, 'auth', 'login_nonaktif', $ref, 'Login biometrik ditolak: akun nonaktif (aplikasi mobile)', null, null, (int) $u['id_customer']);
         mbJawab(['ok' => false, 'pesan' => 'Akun anda dinonaktifkan, silakan hubungi admin.'], 401);
      }
      authMulaiSesi($k, $u);
      logAktivitas($k, 'auth', 'login', $ref, 'Login sebagai ' . $u['roles'] . ' dengan biometrik, ' . $b['perangkat'] . ' (aplikasi mobile)');
      mbJawab(['ok' => true, 'user' => mbUser($k)]);
   }

   // ---------- kelola perangkat: wajib login ----------
   $u = empty($_SESSION['uid_user']) ? null : mbBarisUser($k, (string) $_SESSION['uid_user']);
   if (!$u) mbJawab(['ok' => false, 'pesan' => 'Sesi berakhir, silakan masuk lagi.'], 401);
   $ref = ['tipe' => 'user', 'id' => $u['uid_user'], 'label' => $u['username']];
   $boleh = $u['roles'] !== 'console' && empty($_SESSION['switch_dari']); // bukan akun kiosk bersama, bukan sesi switch user

   if ($aksi === 'bio_perangkat') {
      mbJawab(['ok' => true, 'boleh' => $boleh, 'perangkat' => array_map(fn($r) => ['id' => (int) $r['id'], 'sidik' => $r['kred_hash'], 'nama' => $r['perangkat'],
         'dibuat' => $r['created_at'], 'dipakai' => $r['last_used_at']], bmPerangkat($k, $u))]);
   }
   if ($aksi === 'bio_hapus') {
      if (!bmCabut($k, (string) $u['uid_user'], (int) ($_POST['id'] ?? 0))) mbJawab(['ok' => false, 'pesan' => 'Perangkat tidak ditemukan.'], 404);
      logAktivitas($k, 'user', 'biometrik_cabut', $ref, 'Login biometrik satu perangkat dicabut oleh pemilik akun (aplikasi mobile)');
      mbJawab(['ok' => true, 'pesan' => 'Login biometrik dimatikan.']);
   }
   if (!$boleh) mbJawab(['ok' => false, 'pesan' => 'Login biometrik tidak tersedia untuk akun ini.'], 403);

   if ($aksi === 'bio_siap') {
      // password wajib: sesi yang tertinggal terbuka tidak boleh bisa menambah cara masuk baru
      $kunci = loginLockRemaining($k, (string) $u['username']);
      if ($kunci > 0) mbJawab(['ok' => false, 'pesan' => 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, (int) ceil($kunci / 60)) . ' menit.'], 429);
      if (!verifyPassword((string) ($_POST['password'] ?? ''), (string) $u['password'])) {
         loginRecordFailure($k, (string) $u['username']);
         mbJawab(['ok' => false, 'pesan' => 'Password salah.'], 422);
      }
      loginClearFailures($k, (string) $u['username']);
      if (count(bmPerangkat($k, $u)) >= BM_MAKS) mbJawab(['ok' => false, 'pesan' => 'Sudah ada ' . BM_MAKS . ' perangkat. Hapus salah satu dulu.'], 409);
      mbJawab(['ok' => true, 'tantangan' => bmOpsi('daftar', (string) $u['uid_user']), 'domain' => bmDomain(),
         'user' => ['id' => bmKode(hash('sha256', 'medisafe|' . $u['uid_user'], true)), 'username' => (string) $u['username'], 'nama' => (string) $u['fullname']]]);
   }
   if ($aksi === 'bio_daftar') {
      bmDaftarkan($k, $u, $_POST);
      logAktivitas($k, 'user', 'biometrik_aktif', $ref, 'Login biometrik diaktifkan di ' . mb_substr((string) ($_POST['perangkat'] ?? 'perangkat'), 0, 120) . ' (aplikasi mobile)');
      mbJawab(['ok' => true, 'pesan' => 'Login biometrik aktif di HP ini.']);
   }
   mbJawab(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
}

$aksi = (string) ($_GET['aksi'] ?? $_POST['aksi'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
   if ($aksi !== 'sesi') mbJawab(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
   if (empty($_SESSION['uid_user'])) mbJawab(['ok' => true, 'masuk' => false]);
   mbJawab(['ok' => true, 'masuk' => true, 'user' => mbUser($koneksi)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') mbJawab(['ok' => false, 'pesan' => 'Metode tidak diizinkan.'], 405);
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'medisafe-mobile') mbJawab(['ok' => false, 'pesan' => 'Permintaan tidak valid.'], 403);

if ($aksi === 'masuk') {
   $username = trim((string) ($_POST['username'] ?? ''));
   $password = (string) ($_POST['password'] ?? '');
   if ($username === '' || $password === '') mbJawab(['ok' => false, 'pesan' => 'Username dan password wajib diisi.'], 422);
   $hasil = authMasuk($koneksi, $username, $password, 'mobile');
   if (!$hasil['ok']) mbJawab(['ok' => false, 'pesan' => $hasil['pesan']], 401);
   mbJawab(['ok' => true, 'user' => mbUser($koneksi)]);
}

if ($aksi === 'keluar') {
   if (!empty($_SESSION['uid_user'])) {
      logAktivitas($koneksi, 'auth', 'logout', ['tipe' => 'user', 'id' => $_SESSION['uid_user'], 'label' => $_SESSION['username'] ?? null], 'Logout dari aplikasi mobile');
   }
   $_SESSION = [];
   session_destroy();
   mbJawab(['ok' => true]);
}

if ($aksi === 'ganti_password') {
   // Ganti password akun sendiri dari halaman Akun. Wajib password lama; salah password lama ikut dihitung
   // ke kunci percobaan login (3x salah = terkunci 5 menit) agar tidak bisa ditebak dari sesi yang tertinggal terbuka.
   if (empty($_SESSION['uid_user'])) mbJawab(['ok' => false, 'pesan' => 'Sesi berakhir, silakan masuk lagi.'], 401);
   require_once __DIR__ . '/../utility/kioskSesi.php';
   $uid = (string) $_SESSION['uid_user'];
   $username = (string) ($_SESSION['username'] ?? '');
   $lama = (string) ($_POST['lama'] ?? '');
   $baru = (string) ($_POST['baru'] ?? '');
   $ulang = (string) ($_POST['ulang'] ?? '');
   if ($lama === '' || $baru === '' || $ulang === '') mbJawab(['ok' => false, 'pesan' => 'Semua kolom wajib diisi.'], 422);
   $kunci = loginLockRemaining($koneksi, $username);
   if ($kunci > 0) mbJawab(['ok' => false, 'pesan' => 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, (int) ceil($kunci / 60)) . ' menit.'], 429);
   if ($baru !== $ulang) mbJawab(['ok' => false, 'pesan' => 'Konfirmasi password baru tidak sama.'], 422);
   if ($err = passwordPolicyError($baru)) mbJawab(['ok' => false, 'pesan' => $err], 422);
   if ($baru === $lama) mbJawab(['ok' => false, 'pesan' => 'Password baru harus berbeda dari password lama.'], 422);

   $st = $koneksi->prepare("SELECT id_user, password FROM ms_users WHERE uid_user = ? LIMIT 1");
   $st->bind_param('s', $uid);
   $st->execute();
   $u = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$u || !verifyPassword($lama, (string) $u['password'])) {
      loginRecordFailure($koneksi, $username);
      mbJawab(['ok' => false, 'pesan' => 'Password lama salah.'], 422);
   }
   loginClearFailures($koneksi, $username);
   $hash = hashPassword($baru);
   $idUser = (int) $u['id_user'];
   $st = $koneksi->prepare("UPDATE ms_users SET password = ? WHERE id_user = ?");
   $st->bind_param('si', $hash, $idUser);
   $st->execute();
   $st->close();
   bmCabut($koneksi, $uid); // login biometrik harus diaktifkan lagi dengan password baru
   kioskCabut($koneksi, $uid); // login kiosk 30 hari ikut dicabut, sama seperti ganti password di web
   session_regenerate_id(true);
   logAktivitas($koneksi, 'user', 'reset_password', ['tipe' => 'user', 'id' => $uid, 'label' => $username], 'Ganti password akun sendiri (aplikasi mobile)');
   mbJawab(['ok' => true, 'pesan' => 'Password berhasil diganti.']);
}

if (strpos($aksi, 'bio_') === 0) {
   try {
      mbBiometrik($koneksi, $aksi);
   } catch (BiometrikGalat $e) {
      mbJawab(['ok' => false, 'pesan' => $e->getMessage()], $e->getCode() ?: 422);
   } catch (Throwable $e) {
      error_log('[mobile/auth biometrik] ' . $e->getMessage());
      mbJawab(['ok' => false, 'pesan' => 'Login biometrik sedang bermasalah. Gunakan password.'], 500);
   }
}

if ($aksi === 'reset') {
   // Reset password mandiri tetap dinonaktifkan (tanpa verifikasi identitas = pengambilalihan akun).
   // Jawaban selalu sama apa pun username-nya (anti user enumeration); permintaan dicatat agar admin klinik bisa melihat.
   $username = mb_substr(trim((string) ($_POST['username'] ?? '')), 0, 100);
   if ($username === '') mbJawab(['ok' => false, 'pesan' => 'Username wajib diisi.'], 422);
   $st = $koneksi->prepare("SELECT uid_user, id_customer FROM ms_users WHERE username = ? LIMIT 1");
   $st->bind_param('s', $username);
   $st->execute();
   $u = $st->get_result()->fetch_assoc();
   $st->close();
   logAktivitas($koneksi, 'auth', 'reset_diminta', ['tipe' => 'user', 'id' => $u['uid_user'] ?? null, 'label' => $username],
      'Permintaan reset password dari aplikasi mobile' . ($u ? '' : ' (username tidak terdaftar)'), null, null, $u ? (int) $u['id_customer'] : 0);
   mbJawab(['ok' => true, 'pesan' => 'Permintaan dicatat. Reset password dilakukan oleh admin klinik Anda lewat menu User; hubungi admin untuk mendapatkan password baru.']);
}

mbJawab(['ok' => false, 'pesan' => 'Aksi tidak dikenal.'], 400);
