<?php
/**
 * Hak akses menu per user (diatur admin klinik di module/admin/user).
 *
 * ms_users.akses_menu: NULL = menu bawaan peran (menu/menu-*.php), selain itu JSON daftar halaman yang dipilih admin.
 * Hanya menu yang memang jalan untuk peran non-admin yang ditawarkan; halaman khusus admin (User, Pengaturan, Log,
 * Monitoring, dst.) tidak ada di katalog karena endpoint-nya dikunci requireRole().
 *
 * Yang dijaga di sini: isi sidebar dan pembukaan HALAMAN menu lewat URL. Endpoint API tetap mengikuti peran
 * (requireRole), tidak mengikuti pilihan menu ini.
 */
require_once __DIR__ . '/liniProduk.php';   // lpMenu(): cakupan menu per lini produk (AM_LINI)

/** Peran yang menunya bisa diatur. Admin tidak termasuk supaya tidak bisa terkunci; console tidak punya menu. */
const AM_ROLE = ['dokter', 'perawat', 'bidan', 'receptionis', 'kasir', 'apoteker', 'analislab', 'hrd'];
const AM_KLINIS = ['dokter', 'perawat', 'bidan'];

/**
 * Grup => [halaman => [label, ikon, opsi]]. Halaman = path di bawah module/ tanpa .php.
 * opsi: bpjs (hanya faskes rekanan BPJS), tab (buka tab baru), role (hanya peran ini),
 *       bebas (bisa dibuka semua user dari navbar, jadi tidak diblokir walau tidak dipilih)
 */
const AM_KATALOG = [
   'Admisi' => [
      'admisi/registrasi-new' => ['Data Pasien', 'mdi:account-multiple-outline'],
      'admisi/registrasi-poliklinik' => ['Registrasi Poliklinik', 'mdi:register-outline'],
      'admin/listpasienadmisi' => ['MobileJKN', 'mdi:cellphone-check', ['bpjs' => true]],
      'admin/bpjs_status' => ['Status Koneksi BPJS', 'mdi:lan-connect', ['bpjs' => true, 'bebas' => true]],
      'admisi/registrasi-inap' => ['Registrasi Rawat Inap', 'mdi:bed-outline'],
      'admin/status_pulang' => ['Status Pulang Ranap', 'mdi:exit-run'],
      'display/display-admisi' => ['Display Antrean', 'mdi:monitor', ['tab' => true]],
      'admisi/counter-ticket' => ['Ambil Antrean', 'mdi:ticket-outline', ['tab' => true]],
      'admisi/counter-call' => ['Panggilan', 'mdi:bullhorn-outline'],
      'admin/form-letter' => ['Surat', 'mdi:email-outline'],
   ],
   'RME Dokter' => [
      'doctor/pemeriksaan' => ['Poliklinik (Dokter)', 'mdi:stethoscope', ['role' => ['dokter']]], // daftarnya disaring menurut nama dokter yang login
      'doctor/pemeriksaan-rawat-inap' => ['Rawat Inap (Dokter)', 'mdi:bed-outline', ['role' => ['dokter']]],
   ],
   'RME Perawat / Bidan' => [
      'nurse/pemeriksaan' => ['Poliklinik (Perawat)', 'mdi:clipboard-pulse-outline'],
      'nurse/pemeriksaan-rawat-inap' => ['Rawat Inap (Perawat)', 'mdi:bed-outline'],
   ],
   'Surat Medis' => [
      'letter/form-sick' => ['Surat Sakit', 'material-symbols:description-outline', ['role' => AM_KLINIS]],
   ],
   'Farmasi' => [
      'pharmacy/permintaan-resep' => ['Permintaan Resep', 'mdi:prescription'],
      'admin/pharmacy' => ['Master Obat & BMHP', 'mdi:drugs'],
      'admin/pharmacy_usage' => ['Pemakaian Obat Pasien', 'mdi:account-details-outline'],
      'admin/pharmacy_expired' => ['Expired Obat', 'mdi:calendar-alert'],
      'display/display-farmasi' => ['Display Farmasi', 'mdi:monitor', ['tab' => true]],
   ],
   'Laboratorium' => [
      'lab/permintaan-lab' => ['Permintaan Pemeriksaan', 'mdi:microscope'],
   ],
   'Kasir' => [
      'admin/kasir' => ['Penerimaan (Kasir)', 'mdi:cash-register'],
   ],
   'Laporan' => [
      'admin/rpt_appointment' => ['Laporan Appointment', 'mdi:calendar-check-outline'],
      'admin/rpt_kunjungan_detail' => ['Laporan Detail Kunjungan', 'mdi:file-document-outline'],
      'admin/rpt_ranap' => ['Laporan Rawat Inap', 'mdi:file-document-outline'],
      'admin/rpt_rujukan' => ['Laporan Rujukan', 'mdi:file-document-outline'],
      'admin/rpt_resep' => ['Laporan Pelayanan Resep', 'mdi:file-document-outline'],
      'admin/rpt_farmasi' => ['Laporan Stok Farmasi', 'mdi:file-document-outline'],
      'admin/rpt_kasir' => ['Laporan Kasir', 'mdi:file-document-outline'],
   ],
   'Master Data' => [
      'admin/poli' => ['Master Poliklinik', 'mdi:hospital-building'],
      'admin/room' => ['Master Kamar Rawat Inap', 'mdi:door'],
      'admin/doctor' => ['Master Dokter', 'mdi:doctor'],
      'admin/nurse' => ['Master Tenaga Kesehatan', 'mdi:account-heart-outline'],
      'admin/tarif' => ['Master Tarif', 'mdi:tag-outline'],
   ],
   'HRD' => [
      'admin/hrd_dashboard' => ['Dashboard HRD', 'solar:chart-2-linear', ['role' => ['hrd']]],
      'admin/hrd_pegawai' => ['Data Pegawai', 'solar:users-group-rounded-linear', ['role' => ['hrd']]],
      'admin/hrd_jadwal' => ['Jadwal Shift', 'solar:calendar-linear', ['role' => ['hrd']]],
      'admin/hrd_absensi' => ['Absensi', 'solar:clock-circle-linear', ['role' => ['hrd']]],
      'admin/hrd_cuti' => ['Cuti & Izin', 'solar:suitcase-linear', ['role' => ['hrd']]],
      'admin/hrd_pengajuan' => ['Koreksi & Lembur', 'solar:clipboard-check-linear', ['role' => ['hrd']]],
      'admin/hrd_gaji' => ['Penggajian', 'solar:wallet-money-linear', ['role' => ['hrd']]],
      'admin/hrd_laporan' => ['Laporan HRD', 'solar:document-text-linear', ['role' => ['hrd']]],
      'admin/hrd_saya' => ['Absensi & Cuti Saya', 'solar:user-check-linear', ['bebas' => true]],
   ],
];

/** Cakupan lini produk per halaman katalog: kunci LP_MENU_TANPA (utility/liniProduk.php). Halaman di luar cakupan produk tidak ditawarkan. */
const AM_LINI = [
   'admisi/registrasi-new' => 'pasien_umum',
   'admin/listpasienadmisi' => 'bpjs',
   'admin/bpjs_status' => 'bpjs',
   'admisi/registrasi-inap' => 'ranap',
   'admin/status_pulang' => 'ranap',
   'admin/form-letter' => 'surat_medis',
   'doctor/pemeriksaan-rawat-inap' => 'ranap',
   'nurse/pemeriksaan-rawat-inap' => 'ranap',
   'letter/form-sick' => 'surat_medis',
   'lab/permintaan-lab' => 'lab',
   'admin/rpt_ranap' => 'ranap',
   'admin/rpt_rujukan' => 'rujukan',
   'admin/room' => 'ranap',
];

/** Halaman kembar: file yang isinya halaman lain di katalog. */
const AM_ALIAS = ['admin/patient' => 'admisi/registrasi-new', 'admin/patient_details' => 'admisi/registrasi-new'];

/** Menu bawaan tiap peran, harus sama dengan menu/menu-*.php (dipakai sebagai centang awal di form user). */
function amBawaan(string $role, bool $farmasiKasirGabung = false): array
{
   $farmasi = ['pharmacy/permintaan-resep', 'admin/pharmacy', 'display/display-farmasi', 'admin/rpt_resep', 'admin/rpt_farmasi', 'admin/pharmacy_usage', 'admin/pharmacy_expired'];
   $kasir = ['admin/kasir', 'admin/rpt_kasir'];
   switch ($role) {
      case 'receptionis':
         return array_keys(AM_KATALOG['Admisi']);
      case 'dokter':
         return [...array_keys(AM_KATALOG['RME Dokter']), 'letter/form-sick'];
      case 'perawat':
      case 'bidan':
         return [...array_keys(AM_KATALOG['RME Perawat / Bidan']), 'letter/form-sick'];
      case 'apoteker':
         return $farmasiKasirGabung ? [...$farmasi, ...$kasir] : $farmasi;
      case 'kasir':
         return $farmasiKasirGabung ? [...array_values(array_diff($farmasi, ['admin/pharmacy'])), ...$kasir] : $kasir;
      case 'analislab':
         return ['lab/permintaan-lab'];
      case 'hrd':
         return array_keys(AM_KATALOG['HRD']);
   }
   return [];
}

/** Katalog yang berlaku untuk satu peran di satu faskes: grup => [halaman => [label, ikon, opsi]]. */
function amKatalog(string $role, bool $bpjs): array
{
   $out = [];
   if (!in_array($role, AM_ROLE, true)) return $out;
   foreach (AM_KATALOG as $grup => $isi) {
      foreach ($isi as $hal => $m) {
         $o = $m[2] ?? [];
         if (!empty($o['bpjs']) && !$bpjs) continue;
         if (isset($o['role']) && !in_array($role, $o['role'], true)) continue;
         if (isset(AM_LINI[$hal]) && function_exists('lpMenu') && !lpMenu(AM_LINI[$hal])) continue;   // di luar cakupan produk faskes
         $out[$grup][$hal] = [$m[0], $m[1], $o];
      }
   }
   return $out;
}

/** Halaman yang selalu boleh: beranda HRD (role hrd dialihkan ke sana, jadi tidak boleh terkunci). */
function amWajib(string $role): array
{
   return $role === 'hrd' ? ['admin/hrd_dashboard'] : [];
}

/** Isi kolom akses_menu -> daftar halaman, atau null bila mengikuti bawaan peran. */
function amUrai(?string $json): ?array
{
   if ($json === null || $json === '') return null;
   $a = json_decode($json, true);
   return is_array($a) ? array_values(array_filter($a, 'is_string')) : null;
}

/**
 * Pilihan menu user yang sedang login (dibaca dari DB tiap halaman, jadi perubahan admin langsung berlaku tanpa login ulang).
 * null = ikuti menu bawaan peran.
 */
function amUserLogin(mysqli $k): ?array
{
   static $hasil = false;
   if ($hasil !== false) return $hasil;
   $hasil = null;
   $role = (string) ($_SESSION['roles'] ?? '');
   $uid = (string) ($_SESSION['uid_user'] ?? '');
   if ($uid === '' || !in_array($role, AM_ROLE, true)) return $hasil;
   try {
      $st = $k->prepare("SELECT akses_menu FROM ms_users WHERE uid_user = ? LIMIT 1");
      if ($st) {
         $st->bind_param('s', $uid);
         $st->execute();
         $pilih = amUrai($st->get_result()->fetch_row()[0] ?? null);
         $st->close();
         if ($pilih !== null) $hasil = array_values(array_unique([...amWajib($role), ...$pilih]));
      }
   } catch (Throwable $e) {
      // 1054 = kolom belum dibuat: belum ada user yang menunya diatur
      if ((int) $e->getCode() !== 1054) error_log('[aksesMenu] ' . $e->getMessage());
   }
   return $hasil;
}

/** Halaman yang sedang dibuka, mis. "admin/kasir" (null bila bukan halaman module/<folder>/<file>). */
function amHalamanIni(): ?string
{
   return preg_match('~module/([\w-]+/[\w-]+)(?:\.php)?$~', (string) ($_SERVER['SCRIPT_NAME'] ?? ''), $m) ? $m[1] : null;
}

/** Tolak halaman menu yang tidak dipilih admin untuk user ini. Dipanggil controller/view.php sebelum ada output. */
function amJagaHalaman(mysqli $k): void
{
   $hal = amHalamanIni();
   if ($hal === null) return;
   $hal = $hal === 'admin/patient' ? AM_ALIAS[$hal] : $hal; // patient_details dibuka dari banyak alur, tidak ikut dijaga
   $menu = null;
   foreach (AM_KATALOG as $isi) if (isset($isi[$hal])) $menu = $isi[$hal];
   if ($menu === null || !empty($menu[2]['bebas'])) return;
   $boleh = amUserLogin($k);
   if ($boleh === null || in_array($hal, $boleh, true)) return;
   $beranda = ($_SESSION['roles'] ?? '') === 'hrd' ? '../admin/hrd_dashboard' : '../admin/';
   header('Location: ' . $beranda . '?akses=ditolak'); // semua halaman pemakai view.php ada di module/<folder>/
   exit;
}

/** Halaman menu yang ditandai aktif; halaman turunan (kasir_detail, pharmacy_stock, RME) mengikuti menu induknya. */
function amAktif(array $daftar): ?string
{
   $h = amHalamanIni();
   if ($h === null) return null;
   $h = AM_ALIAS[$h] ?? $h;
   if (in_array($h, $daftar, true)) return $h;
   $cocok = null;
   foreach ($daftar as $d) {
      if (preg_match('~^' . preg_quote($d, '~') . '[_-]~', $h) && strlen($d) > strlen((string) $cocok)) $cocok = $d;
   }
   if ($cocok === null && isset($_GET['rme'])) {
      $akhir = $_GET['rme'] === 'c' ? '/pemeriksaan-rawat-inap' : '/pemeriksaan';
      foreach ($daftar as $d) if (str_ends_with($d, $akhir)) return $d;
   }
   return $cocok;
}
