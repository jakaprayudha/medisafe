<?php
/**
 * Lini produk per faskes (setting_clinic.lini_produk).
 *   'klinik'  = Medisafe Klinik (default): menu admin lengkap.
 *   'praktik' = Medisafe Praktik, untuk praktik mandiri dokter: satu akun (admin = dokternya sendiri) dengan menu ringkas
 *               (module/admin/menu/menu-praktik.php).
 *   'gigi'    = Medisafe Klinik Gigi: menu admin lengkap, RME poliklinik memakai RME Gigi (module/admin/rme_gigi.php:
 *               odontogram kumulatif, pemeriksaan intraoral, DMF-T, rencana perawatan) — lihat utility/rmeGigi.php.
 *   'puskesmas' = Medisafe Puskesmas: menu admin lengkap + grup Puskesmas (Laporan LB1, Unit Jejaring — utility/puskesmas.php);
 *               RME poliklinik memakai RME Gigi menggantikan odontogram lama (untuk poli gigi).
 *   'kecantikan' = Medisafe Klinik Kecantikan: menu admin lengkap + grup Klinik Kecantikan (paket treatment per sesi,
 *               rekap terapis); RME poliklinik memakai RME Estetika (utility/kecantikan.php).
 *   'hewan'    = Medisafe Klinik Hewan: menu admin lengkap + grup Klinik Hewan (pemilik & hewan, pengingat vaksin, kandang &
 *               penitipan); RME poliklinik memakai RME Hewan (utility/hewan.php). Hewan = baris ms_patient tanpa NIK/BPJS.
 *
 * Diatur superadmin di module/administrator/master-faskes:
 *   - saat faskes baru didaftarkan sebagai praktik mandiri, lpSiapkanPraktik() langsung membuat Poli Umum, data dokter,
 *     jadwal praktik setiap hari dan akun login dokter (peran admin), sehingga praktik bisa langsung dipakai;
 *   - kolom Produk di daftar faskes untuk mengganti lini produk faskes yang sudah ada (hanya mengganti menu, tanpa
 *     membuat atau menghapus data).
 * Kolom dibuat otomatis (migrations/20261224b_lini_produk.sql).
 */

const LP_KLINIK = 'klinik';
const LP_PRAKTIK = 'praktik';
const LP_GIGI = 'gigi';
const LP_PUSKESMAS = 'puskesmas';
const LP_KECANTIKAN = 'kecantikan';
const LP_HEWAN = 'hewan';
const LP_DAFTAR = [
   LP_KLINIK => 'Klinik',
   LP_PRAKTIK => 'Praktik Mandiri Dokter',
   LP_GIGI => 'Klinik Gigi',
   LP_PUSKESMAS => 'Puskesmas',
   LP_KECANTIKAN => 'Klinik Kecantikan',
   LP_HEWAN => 'Klinik Hewan',
];
const LP_PESAN_GIGI = 'RME Gigi hanya tersedia untuk produk Klinik Gigi dan Puskesmas. Hubungi admin MediSafe untuk mengaktifkannya.';
const LP_PESAN_KECANTIKAN = 'Fitur ini hanya tersedia untuk produk Klinik Kecantikan. Hubungi admin MediSafe untuk mengaktifkannya.';
/** Poli bawaan Klinik Kecantikan baru (bukan layanan BPJS, jadi kode bukan kode poli BPJS). */
const LP_POLI_KECANTIKAN = ['EST', 'POLI ESTETIKA', 'E'];
/** Klinik Hewan: pasien = hewan, dibuat lewat Pemilik & Hewan / tombol Hewan baru di pendaftaran (bukan form pasien manusia). */
const LP_PESAN_HEWAN_PASIEN = 'Klinik Hewan: tambahkan hewan lewat tombol "Hewan baru" di Pendaftaran atau menu Pemilik & Hewan.';
const LP_PESAN_HEWAN = 'Fitur ini hanya tersedia untuk produk Klinik Hewan. Hubungi admin MediSafe untuk mengaktifkannya.';
/** Poli bawaan Klinik Hewan baru (bukan layanan BPJS). */
const LP_POLI_HEWAN = ['VET', 'POLI HEWAN', 'H'];
const LP_PESAN_PUSKESMAS = 'Fitur ini hanya tersedia untuk produk Puskesmas. Hubungi admin MediSafe untuk mengaktifkannya.';
/** Poli bawaan Puskesmas baru: [kode (= kode poli BPJS), nama, huruf antrean]. Poli lain (KB, imunisasi, lansia, MTBS) ditambah admin. */
const LP_POLI_PUSKESMAS = [['001', 'POLI UMUM', 'A'], ['002', 'POLI GIGI', 'G'], ['003', 'POLI KIA', 'K']];

/** Poli & jadwal bawaan praktik mandiri. Kode 001 = poli umum (sama dengan kode poli BPJS). */
const LP_POLI_KODE = '001';
const LP_POLI_NAMA = 'POLI UMUM';
const LP_POLI_ANTRIAN = 'A';
const LP_HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

function lpSiapkanKolom(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'lini_produk'");
      if ($r && $r->num_rows === 0) {
         $db->query("ALTER TABLE setting_clinic ADD COLUMN lini_produk VARCHAR(20) NOT NULL DEFAULT 'klinik'");
      }
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[liniProduk] ' . $e->getMessage());
   }
}

function lpNormal(?string $v): string
{
   return isset(LP_DAFTAR[(string) $v]) ? (string) $v : LP_KLINIK;
}

/** Lini produk faskes langsung dari database. null bila profil faskes belum ada. */
function lpBaca(mysqli $db, int $idc): ?string
{
   try {
      $st = $db->prepare("SELECT lini_produk FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if (!$st) return null;
      $st->bind_param('i', $idc);
      $st->execute();
      $row = $st->get_result()->fetch_assoc();
      $st->close();
      return $row ? lpNormal($row['lini_produk'] ?? null) : null;
   } catch (Throwable $e) {
      return null;   // kolom belum dibuat
   }
}

/** Apakah faskes ini praktik mandiri dokter? Tanpa argumen memakai $koneksi global & session. Di-cache per request. */
function praktikMandiri(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return false;
   return $cache[$idc] ??= lpBaca($db, $idc) === LP_PRAKTIK;
}

/** Apakah faskes ini produk Klinik Gigi (RME Gigi aktif)? Di-cache per request. */
function klinikGigi(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return false;
   return $cache[$idc] ??= lpBaca($db, $idc) === LP_GIGI;
}

/** Apakah faskes ini Puskesmas? Di-cache per request. */
function puskesmas(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return false;
   return $cache[$idc] ??= lpBaca($db, $idc) === LP_PUSKESMAS;
}

/** Apakah faskes ini Klinik Kecantikan? Di-cache per request. */
function klinikKecantikan(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return false;
   return $cache[$idc] ??= lpBaca($db, $idc) === LP_KECANTIKAN;
}

/** Hentikan endpoint JSON khusus Klinik Kecantikan bila faskes bukan Klinik Kecantikan. */
function lpWajibKecantikanJson(mysqli $db, int $idc): void
{
   if (klinikKecantikan($db, $idc)) return;
   if (!headers_sent()) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
   }
   echo json_encode(['status' => 'error', 'code' => 'BUKAN_KLINIK_KECANTIKAN', 'message' => LP_PESAN_KECANTIKAN], JSON_UNESCAPED_UNICODE);
   exit;
}

/** Apakah faskes ini Klinik Hewan? Di-cache per request. */
function klinikHewan(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return false;
   return $cache[$idc] ??= lpBaca($db, $idc) === LP_HEWAN;
}

/** Hentikan endpoint JSON khusus Klinik Hewan bila faskes bukan Klinik Hewan. */
function lpWajibHewanJson(mysqli $db, int $idc): void
{
   if (klinikHewan($db, $idc)) return;
   if (!headers_sent()) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
   }
   echo json_encode(['status' => 'error', 'code' => 'BUKAN_KLINIK_HEWAN', 'message' => LP_PESAN_HEWAN], JSON_UNESCAPED_UNICODE);
   exit;
}

/**
 * Cakupan menu sidebar per lini produk: kunci fitur yang DISEMBUNYIKAN karena di luar cakupan produk itu.
 * Dipakai semua menu peran (module/admin/menu/*.php) lewat lpMenu(); lini yang tidak tercantum (klinik, puskesmas) = semua tampil.
 *   ranap        rawat inap (kamar, registrasi & RME rawat inap, status pulang, laporan rawat inap)
 *   ugd          registrasi UGD
 *   lab          laboratorium (permintaan pemeriksaan)
 *   bpjs         BPJS / MobileJKN / antrean online (sama dengan klinik umum, utility/layananBpjs.php)
 *   pcare        layanan PCare admisi (skrining, kegiatan kelompok, MCU)
 *   satusehat    Satu Sehat (integrasi, monitoring, IDSH dokter / pasien)
 *   dinkes       Monitoring Dinkes
 *   rujukan      laporan rujukan
 *   icd          laporan diagnosis ICD-10
 *   surat_medis  surat keterangan untuk manusia (surat sakit, form surat)
 *   pasien_umum  data pasien manusia (Klinik Hewan memakai Pemilik & Hewan)
 * Halaman tetap bisa dibuka lewat URL; ini hanya merapikan menu sesuai produk.
 */
const LP_MENU_TANPA = [
   LP_PRAKTIK => ['ranap', 'ugd'],
   LP_GIGI => ['ranap', 'ugd', 'lab'],
   LP_KECANTIKAN => ['ranap', 'ugd', 'lab', 'bpjs', 'pcare', 'rujukan'],
   LP_HEWAN => ['ranap', 'ugd', 'bpjs', 'pcare', 'satusehat', 'dinkes', 'rujukan', 'icd', 'surat_medis', 'pasien_umum'],
];

/** Apakah menu fitur $kunci tampil untuk lini produk faskes ini (LP_MENU_TANPA)? Tanpa faskes / lini tidak terbaca = tampil. */
function lpMenu(string $kunci, ?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return true;
   $lini = $cache[$idc] ??= (lpBaca($db, $idc) ?? LP_KLINIK);
   return !in_array($kunci, LP_MENU_TANPA[$lini] ?? [], true);
}

/** RME Gigi boleh dipakai: Klinik Gigi dan Puskesmas (poli gigi). */
function rmeGigiAktif(?mysqli $db = null, ?int $idc = null): bool
{
   return klinikGigi($db, $idc) || puskesmas($db, $idc);
}

/** Hentikan endpoint JSON khusus Puskesmas bila faskes bukan Puskesmas. */
function lpWajibPuskesmasJson(mysqli $db, int $idc): void
{
   if (puskesmas($db, $idc)) return;
   if (!headers_sent()) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
   }
   echo json_encode(['status' => 'error', 'code' => 'BUKAN_PUSKESMAS', 'message' => LP_PESAN_PUSKESMAS], JSON_UNESCAPED_UNICODE);
   exit;
}

/** Hentikan endpoint JSON RME Gigi bila faskes bukan Klinik Gigi / Puskesmas. */
function lpWajibGigiJson(mysqli $db, int $idc): void
{
   if (rmeGigiAktif($db, $idc)) return;
   if (!headers_sent()) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
   }
   echo json_encode(['status' => 'error', 'code' => 'BUKAN_KLINIK_GIGI', 'message' => LP_PESAN_GIGI], JSON_UNESCAPED_UNICODE);
   exit;
}

/**
 * Siapkan Klinik Gigi yang baru dibuat: Poli Gigi (kode 002 = poli gigi BPJS, antrean G). Dokter, jadwal & user diatur
 * admin klinik seperti klinik biasa. Dipanggil di dalam transaksi pendaftaran faskes; melempar Exception bila gagal.
 */
function lpSiapkanGigi(mysqli $db, int $idc): array
{
   if ($idc <= 0) throw new RuntimeException('Faskes tidak valid.');
   $st = $db->prepare("SELECT 1 FROM ms_poli WHERE id_customer = ? LIMIT 1");
   $st->bind_param('i', $idc);
   $st->execute();
   $ada = (bool) $st->get_result()->fetch_row();
   $st->close();
   if ($ada) throw new RuntimeException("ID faskes $idc sudah memiliki data poli. Pendaftaran dibatalkan.");
   $kode = '002';
   $nama = 'POLI GIGI';
   $antri = 'G';
   $st = $db->prepare("INSERT INTO ms_poli (poli_code, poli_name, poli_queue, id_customer) VALUES (?, ?, ?, ?)");
   $st->bind_param('sssi', $kode, $nama, $antri, $idc);
   if (!$st->execute()) throw new RuntimeException('Simpan poli gagal: ' . $st->error);
   $id = (int) $db->insert_id;
   $st->close();
   return ['id_poli' => $id, 'poli' => $nama];
}

/** Siapkan Puskesmas baru: Poli Umum, Gigi, KIA (LP_POLI_PUSKESMAS). Ditolak bila nomor faskes sudah punya poli. */
function lpSiapkanPuskesmas(mysqli $db, int $idc): array
{
   if ($idc <= 0) throw new RuntimeException('Faskes tidak valid.');
   $st = $db->prepare("SELECT 1 FROM ms_poli WHERE id_customer = ? LIMIT 1");
   $st->bind_param('i', $idc);
   $st->execute();
   $ada = (bool) $st->get_result()->fetch_row();
   $st->close();
   if ($ada) throw new RuntimeException("ID faskes $idc sudah memiliki data poli. Pendaftaran dibatalkan.");
   $st = $db->prepare("INSERT INTO ms_poli (poli_code, poli_name, poli_queue, id_customer) VALUES (?, ?, ?, ?)");
   $nama = [];
   foreach (LP_POLI_PUSKESMAS as [$kode, $poli, $antri]) {
      $st->bind_param('sssi', $kode, $poli, $antri, $idc);
      if (!$st->execute()) throw new RuntimeException('Simpan poli gagal: ' . $st->error);
      $nama[] = $poli;
   }
   $st->close();
   return ['poli' => $nama];
}

/** Siapkan Klinik Kecantikan baru: Poli Estetika. Ditolak bila nomor faskes sudah punya poli. */
function lpSiapkanKecantikan(mysqli $db, int $idc): array
{
   if ($idc <= 0) throw new RuntimeException('Faskes tidak valid.');
   $st = $db->prepare("SELECT 1 FROM ms_poli WHERE id_customer = ? LIMIT 1");
   $st->bind_param('i', $idc);
   $st->execute();
   $ada = (bool) $st->get_result()->fetch_row();
   $st->close();
   if ($ada) throw new RuntimeException("ID faskes $idc sudah memiliki data poli. Pendaftaran dibatalkan.");
   [$kode, $nama, $antri] = LP_POLI_KECANTIKAN;
   $st = $db->prepare("INSERT INTO ms_poli (poli_code, poli_name, poli_queue, id_customer) VALUES (?, ?, ?, ?)");
   $st->bind_param('sssi', $kode, $nama, $antri, $idc);
   if (!$st->execute()) throw new RuntimeException('Simpan poli gagal: ' . $st->error);
   $st->close();
   return ['poli' => $nama];
}

/** Siapkan Klinik Hewan baru: Poli Hewan. Ditolak bila nomor faskes sudah punya poli. */
function lpSiapkanHewan(mysqli $db, int $idc): array
{
   if ($idc <= 0) throw new RuntimeException('Faskes tidak valid.');
   $st = $db->prepare("SELECT 1 FROM ms_poli WHERE id_customer = ? LIMIT 1");
   $st->bind_param('i', $idc);
   $st->execute();
   $ada = (bool) $st->get_result()->fetch_row();
   $st->close();
   if ($ada) throw new RuntimeException("ID faskes $idc sudah memiliki data poli. Pendaftaran dibatalkan.");
   [$kode, $nama, $antri] = LP_POLI_HEWAN;
   $st = $db->prepare("INSERT INTO ms_poli (poli_code, poli_name, poli_queue, id_customer) VALUES (?, ?, ?, ?)");
   $st->bind_param('sssi', $kode, $nama, $antri, $idc);
   if (!$st->execute()) throw new RuntimeException('Simpan poli gagal: ' . $st->error);
   $st->close();
   return ['poli' => $nama];
}

/**
 * Periksa isian pendaftaran praktik mandiri. Kembalikan [data bersih, null] atau [null, pesan error].
 * Field: nama_dokter, hp_dokter (opsional), username, password, jam_mulai, jam_selesai (opsional, HH:MM).
 */
function lpPeriksaPraktik(mysqli $db, array $in): array
{
   $nama = trim(preg_replace('/\s+/', ' ', (string) ($in['nama_dokter'] ?? '')));
   $hp = trim((string) ($in['hp_dokter'] ?? ''));
   $user = trim((string) ($in['username'] ?? ''));
   $pass = (string) ($in['password'] ?? '');
   $mulai = trim((string) ($in['jam_mulai'] ?? '')) ?: '08:00';
   $selesai = trim((string) ($in['jam_selesai'] ?? '')) ?: '21:00';

   if ($nama === '' || mb_strlen($nama) > 100) return [null, 'Nama dokter wajib diisi (maks. 100 karakter).'];
   if ($hp !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $hp)) return [null, 'Nomor handphone dokter tidak valid.'];
   if (!preg_match('/^[A-Za-z0-9._@-]{3,50}$/', $user)) {
      return [null, 'Username 3–50 karakter, hanya huruf, angka, titik, garis bawah, @ atau tanda minus (tanpa spasi).'];
   }
   $st = $db->prepare("SELECT 1 FROM ms_users WHERE LOWER(username) = LOWER(?) LIMIT 1");
   $st->bind_param('s', $user);
   $st->execute();
   $dipakai = (bool) $st->get_result()->fetch_row();
   $st->close();
   if ($dipakai) return [null, 'Username sudah digunakan (username berlaku untuk login di semua faskes).'];
   if (function_exists('passwordPolicyError') && ($err = passwordPolicyError($pass))) return [null, $err];
   if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $mulai) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $selesai) || $mulai >= $selesai) {
      return [null, 'Jam praktik tidak valid (jam mulai harus sebelum jam selesai).'];
   }
   return [['nama' => $nama, 'hp' => $hp, 'username' => $user, 'password' => $pass, 'mulai' => $mulai, 'selesai' => $selesai], null];
}

/**
 * Siapkan faskes praktik mandiri yang baru dibuat: Poli Umum, dokter, jadwal setiap hari, akun login dokter (admin).
 * Dipanggil di dalam transaksi pendaftaran faskes; melempar Exception bila gagal (pemanggil yang rollback).
 * $d = hasil lpPeriksaPraktik(). Kembalikan ringkasan yang dibuat.
 */
function lpSiapkanPraktik(mysqli $db, int $idc, array $d): array
{
   if ($idc <= 0) throw new RuntimeException('Faskes tidak valid.');

   // id_customer baru tidak boleh sudah dipakai data faskes lain (pengaman: jangan menambah akun ke klinik orang)
   foreach (['ms_users', 'ms_poli', 'ms_doctor'] as $t) {
      $st = $db->prepare("SELECT 1 FROM `$t` WHERE id_customer = ? LIMIT 1");
      $st->bind_param('i', $idc);
      $st->execute();
      $ada = (bool) $st->get_result()->fetch_row();
      $st->close();
      if ($ada) throw new RuntimeException("ID faskes $idc sudah memiliki data ($t). Pendaftaran dibatalkan.");
   }

   $eks = function (string $sql, string $types, array $p) use ($db): int {
      $st = $db->prepare($sql);
      if (!$st) throw new RuntimeException('Prepare gagal: ' . $db->error);
      $st->bind_param($types, ...$p);
      if (!$st->execute()) throw new RuntimeException('Simpan gagal: ' . $st->error);
      $id = (int) $db->insert_id;
      $st->close();
      return $id;
   };

   $poli = LP_POLI_KODE;
   $idPoli = $eks("INSERT INTO ms_poli (poli_code, poli_name, poli_queue, id_customer) VALUES (?, ?, ?, ?)",
      'sssi', [$poli, LP_POLI_NAMA, LP_POLI_ANTRIAN, $idc]);

   $kode = 'U001';
   do {
      $nomor = 'DCT-' . random_int(100000, 999999);
      $st = $db->prepare("SELECT 1 FROM ms_doctor WHERE doctor_number = ? LIMIT 1");
      $st->bind_param('s', $nomor);
      $st->execute();
      $dobel = (bool) $st->get_result()->fetch_row();
      $st->close();
   } while ($dobel);
   $alamat = '';
   $idDokter = $eks("INSERT INTO ms_doctor (doctor_number, doctor_code, doctor_name, id_poli, doctor_category, doctor_phone, doctor_address, id_customer)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 'sssssssi', [$nomor, $kode, $d['nama'], $poli, $poli, $d['hp'], $alamat, $idc]);

   $mulai = $d['mulai'] . ':00';
   $selesai = $d['selesai'] . ':00';
   foreach (LP_HARI as $h) {
      $eks("INSERT INTO ms_doctor_schedule (id_doctor, id_poli, id_customer, day_of_week, start_time, end_time, sch_status, kuota)
         VALUES (?, ?, ?, ?, ?, ?, '1', 0)", 'ssisss', [$kode, $poli, $idc, $h, $mulai, $selesai]);
   }

   do {
      $uid = 'USR-' . md5(random_bytes(16));
      $st = $db->prepare("SELECT 1 FROM ms_users WHERE uid_user = ? LIMIT 1");
      $st->bind_param('s', $uid);
      $st->execute();
      $dobel = (bool) $st->get_result()->fetch_row();
      $st->close();
   } while ($dobel);
   $hash = function_exists('hashPassword') ? hashPassword($d['password']) : password_hash($d['password'], PASSWORD_DEFAULT);
   $roles = 'admin';
   $path = 'admin';
   $oleh = (string) ($_SESSION['username'] ?? '');
   $eks("INSERT INTO ms_users (uid_user, id_customer, fullname, username, password, roles, path, kdDokter, created_by)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", 'sisssssss', [$uid, $idc, $d['nama'], $d['username'], $hash, $roles, $path, $kode, $oleh]);

   return [
      'id_poli' => $idPoli,
      'id_doctor' => $idDokter,
      'doctor_code' => $kode,
      'uid_user' => $uid,
      'username' => $d['username'],
      'jadwal' => count(LP_HARI) . ' hari, ' . $d['mulai'] . '–' . $d['selesai'],
   ];
}
