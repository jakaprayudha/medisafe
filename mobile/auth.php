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
 * POST aksi=reset            -> username; reset mandiri dinonaktifkan (sama dengan web), permintaan dicatat di log
 * POST wajib header X-Requested-With: medisafe-mobile (form lintas situs tidak bisa mengirim header ini).
 * Semua jawaban HTTP 200; gagal = ok:false + pesan (+ kode status asli).
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/../utility/security.php';
require_once __DIR__ . '/../utility/activityLog.php';
require_once __DIR__ . '/../utility/authMasuk.php';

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
 * url relatif dari /mobile/; menu yang mengarah ke modul web (../module/...) dibuka di versi web.
 */
function mbMenu(string $role): array
{
   $m = fn($label, $ikon, $url) => ['label' => $label, 'ikon' => $ikon, 'url' => $url];
   switch ($role) {
      case 'dokter':
         return [$m('Periksa', 'stetoskop', '../module/doctor/pemeriksaan'), $m('Riwayat', 'riwayat', '../module/doctor/riwayat-visit')];
      case 'perawat':
      case 'bidan':
         return [$m('Periksa', 'stetoskop', '../module/nurse/pemeriksaan'), $m('Riwayat', 'riwayat', '../module/doctor/riwayat-visit')];
      case 'receptionis':
         return [$m('Daftar', 'daftar', '../module/admisi/pendaftaran'), $m('Kunjungan', 'riwayat', '../module/admisi/listdatakunjungan')];
      case 'kasir':
         return [$m('Kasir', 'kasir', '../module/admin/kasir'), $m('Laporan', 'laporan', '../module/admin/rpt_kasir')];
      case 'apoteker':
         return [$m('Resep', 'resep', '../module/pharmacy/permintaan-resep'), $m('Stok', 'stok', '../module/admin/pharmacy')];
      case 'analislab':
         return [$m('Lab', 'lab', '../module/lab/permintaan-lab'), $m('Dashboard', 'dashboard', '../module/admin/')];
      case 'hrd':
         return [$m('Pegawai', 'pegawai', '../module/admin/hrd_pegawai'), $m('Cuti', 'cuti', '../module/admin/hrd_cuti')];
      case 'administrator':
         return [$m('Monitoring', 'monitor', '../module/admin/monitoring-antrean'), $m('Faskes', 'faskes', '../module/administrator/master-faskes')];
      case 'console':
         return [$m('Antrean', 'tiket', '../module/admisi/counter-ticket'), $m('Panggil', 'panggil', '../module/admisi/counter-call')];
      default: // admin, superadmin, role lain
         return [$m('Dashboard', 'dashboard', '../module/admin/'), $m('HRD', 'pegawai', '../module/admin/hrd_dashboard')];
   }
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
   return [
      'nama' => (string) ($_SESSION['fullname'] ?? ''),
      'username' => (string) ($_SESSION['username'] ?? ''),
      'role' => $role,
      'klinik' => $klinik,
      // halaman versi web lengkap untuk role ini (relatif dari /mobile/)
      'web' => $role === 'console' ? '../module/admisi/counter-ticket' : '../module/admin',
      'menu' => mbMenu($role),
   ];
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
