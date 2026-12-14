<?php
/**
 * Bundle Klaim — MODEL 2 (Modern + TTE). Dibuka lewat pengarah module/cetak/buka?doc=bundle_klaim&no=..&rm=..
 * bila faskes memilih model 2 (Setting > Faskes > Model Cetakan).
 *
 * Bedanya dengan model 1 (module/admin/print/bundle_klaim.php):
 *  - Sampul baru: identitas pasien & kunjungan, daftar isi + nomor halaman, blok TTE DPJP (QR + nama + status eKYC).
 *  - Scan tanda tangan petugas di semua formulir diganti QR TTE per penandatangan (tanpa gambar tanda tangan).
 *  - Footer setiap halaman: kode verifikasi dokumen + nomor halaman.
 *  - Setiap terbitan dicatat (cetak_dokumen/cetak_tte) dengan kode acak + SHA-256 PDF; diverifikasi di module/verify/verifikasi-tte.
 *  - Formulir memakai versi module/cetak2/<formulir>.php bila sudah ada, selain itu formulir model 1.
 * Parameter sama dengan model 1: no, rm, download=1, progress=<token> (progres dibaca module/admin/print/bundle_klaim_progress).
 */

/**
 * Pengganti cariTtdDokter() (helper_ttd_dokter.php memakai function_exists, jadi versi ini yang dipakai formulir):
 * alih-alih berkas scan tanda tangan, dibuat berkas QR TTE sementara di uploads/ttd_faskes/ yang lalu diganti
 * QR + keterangan oleh tteGantiTtdHtml(). Dideklarasikan sebelum helper dimuat.
 */
function cariTtdDokter($koneksi, $namaDokter, $idCustomer): ?string
{
   return tteBerkasQr(tteDariNama((string) $namaDokter));
}

/** Formulir di dalam bundle ikut tampilan model 2 (kop modern, tema) — lihat utility/cetakModel2.php. */
const CETAK_M2_AKTIF = true;

require __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../database/connect.php';
if (empty($_SESSION['uid_user']) || (int) ($_SESSION['id_customer'] ?? 0) <= 0) {
   http_response_code(401);
   header('Content-Type: text/plain; charset=utf-8');
   exit('Sesi login berakhir. Silakan login ulang.');
}
require_once __DIR__ . '/../admin/getdataclinic.php';
require_once __DIR__ . '/../../controller/visit/operationMarkerStore.php';
require_once __DIR__ . '/../admin/print/bundle_klaim_progress_lib.php';
require_once __DIR__ . '/../admin/print/qr_local.php';
require_once __DIR__ . '/../../utility/logoPemda.php';
require_once __DIR__ . '/../../utility/cetakTte.php';
require_once __DIR__ . '/inc/bundle_lib.php';
require_once __DIR__ . '/inc/sampul.php';
require_once __DIR__ . '/../../utility/cetakModel2.php'; // tema model 2 (m2Tema)
require_once __DIR__ . '/inc/kop.php'; // m2Faskes() untuk kota faskes

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$uidPenerbit = (string) ($_SESSION['uid_user'] ?? '');
$namaPenerbit = (string) ($_SESSION['username'] ?? '');
session_write_close(); // lepas kunci sesi agar polling progres tidak tertahan

function bkGagal(int $kode, string $pesan, ?KlaimProgres $pr = null, string $langkah = 'gabung'): void
{
   if ($pr) $pr->gagal($langkah, $pesan);
   http_response_code($kode);
   header('Content-Type: text/plain; charset=utf-8');
   echo $pesan;
   exit;
}

if ($uidPenerbit === '' || $idc <= 0) bkGagal(401, 'Sesi login berakhir. Silakan login ulang.');

set_time_limit(300);
$memLimit = trim((string) ini_get('memory_limit'));
if ($memLimit !== '' && $memLimit !== '-1') {
   $b = (int) $memLimit * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][strtolower(substr($memLimit, -1))] ?? 1);
   if ($b < 512 * 1048576) ini_set('memory_limit', '512M');
}

$visit = (string) ($_GET['no'] ?? '');
$rm = (string) ($_GET['rm'] ?? '');
$progres = new KlaimProgres((string) ($_GET['progress'] ?? ''));
if ($visit === '') bkGagal(400, 'Parameter tidak lengkap — tambahkan ?no=VISIT_ID&rm=NOMOR_RM');

[$tempDir, $fontDir] = bkFolderTemp();
if (!$tempDir) bkGagal(500, 'Gagal menyiapkan folder sementara untuk PDF.');
$siteRoot = realpath(__DIR__ . '/../../') . '/';

$tempPaths = [];
register_shutdown_function(function () use (&$tempPaths, $tempDir) {
   foreach ($tempPaths as $p) if (is_file($p)) @unlink($p);
   foreach (glob($tempDir . '*.{pdf,png}', GLOB_BRACE) ?: [] as $lama) {
      if (is_file($lama) && filemtime($lama) < time() - 3600) @unlink($lama);
   }
});

// =============================================================================
// DATA KUNJUNGAN (wajib milik faskes sesi)
// =============================================================================

function bkSatu(mysqli $db, string $sql, string $tipe, array $param): ?array
{
   try {
      $st = $db->prepare($sql);
      if (!$st) return null;
      $st->bind_param($tipe, ...$param);
      $st->execute();
      $r = $st->get_result()->fetch_assoc();
      $st->close();
      return $r ?: null;
   } catch (Throwable $e) {
      error_log('[bundle_klaim v2] ' . $e->getMessage());
      return null;
   }
}

$kunj = bkSatu($koneksi, "SELECT v.visit_ID, v.id_patient, v.id_doctor, v.visit_date, v.visit_time, pt.patient_name, pt.nomor_rm,
      pt.patient_nik, pt.patient_bpjs, pt.patient_datebirth, pt.patient_gender
   FROM pasien_visit v LEFT JOIN ms_patient pt ON pt.id_patient = v.id_patient
   WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1", 'si', [$visit, $idc]);
if (!$kunj) bkGagal(404, 'Kunjungan tidak ditemukan untuk faskes ini.');
$berkasUnggah = bkSatu($koneksi, "SELECT file_spp, file_fkpp FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1", 'si', [$visit, $idc]) ?? [];
$tambahan = bkSatu($koneksi, "SELECT v.visit_date_out, v.diagnosa_utama, v.diagnosa, p.provider_name
   FROM pasien_visit v LEFT JOIN ms_provider p ON p.id_provider = v.id_provider
   WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1", 'si', [$visit, $idc]) ?? [];
$ranap = bkSatu($koneksi, "SELECT pr.ranap_date, r.room_name, b.bed_name FROM permintaan_ranap pr
   LEFT JOIN ms_room r ON r.id_room = pr.id_room LEFT JOIN ms_room_bed b ON b.id_bed = pr.id_bed
   WHERE pr.visit_ID_inpatient = ? ORDER BY pr.id_ranap DESC LIMIT 1", 's', [$visit]) ?? [];
// tanggal pulang di resume medis (sama dengan sumber cetakan resume v2); visit_date_out sering kosong
// karena baru terisi saat status pulang ranap diproses
$resumePulang = bkSatu($koneksi, "SELECT tanggal_pulang, jam_pulang FROM resume_medis WHERE visit_ID = ? ORDER BY id_resume DESC LIMIT 1", 's', [$visit]) ?? [];
if ($rm === '') $rm = (string) ($kunj['nomor_rm'] ?? '');

// formulir model 1 membaca id_patient dari $_GET
$_GET['id_patient'] = $kunj['id_patient'];
$_GET['no'] = $visit;
$_GET['rm'] = $rm;

// =============================================================================
// DAFTAR FORMULIR (sama dengan model 1)
// =============================================================================

$adaTriase = (bool) bkSatu($koneksi, "SELECT id_triase FROM pasien_triase WHERE visit_ID = ? ORDER BY id_triase DESC LIMIT 1", 's', [$visit]);
$adaEkg = (bool) bkSatu($koneksi, "SELECT id_ekg FROM ekg_results WHERE visit_ID = ? ORDER BY id_ekg DESC LIMIT 1", 's', [$visit]);

$phpForms = ['formulir_dokumen.php', 'formulir_pasien.php'];
if ($adaTriase) $phpForms[] = 'formulir_triase.php';
array_push($phpForms, 'formulir_pengantar_ranap.php', 'formulir_cpo.php', 'formulir_cppt.php', 'formulir_lab.php', 'formulir_resume_v2.php');
if ($adaEkg) $phpForms[] = 'formulir_ekg.php';

$operationMarkerBundle = true;
try {
   $st = $koneksi->prepare("SELECT COUNT(*) AS total FROM operation_markers WHERE visit_ID = ? AND id_customer = ?");
   $st->bind_param('si', $visit, $idc);
   $st->execute();
   if ((int) $st->get_result()->fetch_assoc()['total'] > 0) $phpForms[] = 'formulir_penanda_operasi.php';
   $st->close();
} catch (Throwable $e) {
   error_log('[bundle_klaim v2] Operation marker: ' . $e->getMessage());
   bkGagal(500, 'Gagal membaca dokumen penanda operasi. Jalankan migrasi database sebelum membuat Bundle Klaim.');
}
// rekam anestesi yang sudah final (Selesai / Ditunda)
try {
   if ($koneksi->query("SHOW TABLES LIKE 'pasien_anestesi'")->fetch_row()
      && bkSatu($koneksi, "SELECT id_anestesi FROM pasien_anestesi WHERE visit_ID = ? AND id_customer = ? AND status <> 'Draft' LIMIT 1", 'si', [$visit, $idc])) {
      $phpForms[] = 'formulir_anestesi.php';
   }
} catch (Throwable $e) {
   error_log('[bundle_klaim v2] Anestesi: ' . $e->getMessage());
}
// rekam operasi yang sudah final (Selesai / Batal)
try {
   if ($koneksi->query("SHOW TABLES LIKE 'pasien_operasi'")->fetch_row()
      && bkSatu($koneksi, "SELECT id_operasi FROM pasien_operasi WHERE visit_ID = ? AND id_customer = ? AND status <> 'Draft' LIMIT 1", 'si', [$visit, $idc])) {
      $phpForms[] = 'formulir_operasi.php';
   }
} catch (Throwable $e) {
   error_log('[bundle_klaim v2] Operasi: ' . $e->getMessage());
}
// hasil USG (poli / rawat inap / persalinan)
try {
   if ($koneksi->query("SHOW TABLES LIKE 'usg_results'")->fetch_row()
      && bkSatu($koneksi, "SELECT id_usg FROM usg_results WHERE visit_ID = ? LIMIT 1", 's', [$visit])) {
      $phpForms[] = 'formulir_usg.php';
   }
} catch (Throwable $e) {
   error_log('[bundle_klaim v2] USG: ' . $e->getMessage());
}
// catatan RME (asesmen keperawatan, edukasi, rekonsiliasi obat, perencanaan pulang, serah terima)
try {
   if ($koneksi->query("SHOW TABLES LIKE 'rme_catatan'")->fetch_row()) {
      $st = $koneksi->prepare("SELECT DISTINCT jenis FROM rme_catatan WHERE visit_ID = ? AND id_customer = ?");
      $st->bind_param('si', $visit, $idc);
      $st->execute();
      $rcAda = array_column($st->get_result()->fetch_all(MYSQLI_NUM), 0);
      $st->close();
      foreach (['asesmen_kep' => 'formulir_asesmen_keperawatan.php', 'edukasi' => 'formulir_edukasi_pasien.php', 'rekonsiliasi' => 'formulir_rekonsiliasi_obat.php',
         'pulang' => 'formulir_perencanaan_pulang.php', 'serah_terima' => 'formulir_serah_terima.php'] as $rcJ => $rcF) {
         if (in_array($rcJ, $rcAda, true)) $phpForms[] = $rcF;
      }
   }
} catch (Throwable $e) {
   error_log('[bundle_klaim v2] Catatan RME: ' . $e->getMessage());
}

$labelForm = [
   'formulir_dokumen.php'         => 'Dokumentasi perawatan',
   'formulir_pasien.php'          => 'Identitas pasien',
   'formulir_triase.php'          => 'Triase',
   'formulir_pengantar_ranap.php' => 'Surat pengantar rawat inap',
   'formulir_cpo.php'             => 'Catatan pemberian obat (CPO)',
   'formulir_cppt.php'            => 'CPPT',
   'formulir_lab.php'             => 'Hasil laboratorium',
   'formulir_resume_v2.php'       => 'Resume medis',
   'formulir_ekg.php'             => 'Hasil EKG',
   'formulir_penanda_operasi.php' => 'Penanda lokasi operasi',
   'formulir_anestesi.php'        => 'Rekam anestesi & sedasi',
   'formulir_operasi.php'         => 'Rekam operasi',
   'formulir_usg.php'             => 'Hasil USG',
   'formulir_asesmen_keperawatan.php' => 'Asesmen keperawatan',
   'formulir_edukasi_pasien.php'  => 'Edukasi pasien & keluarga',
   'formulir_rekonsiliasi_obat.php' => 'Rekonsiliasi obat',
   'formulir_perencanaan_pulang.php' => 'Perencanaan pulang',
   'formulir_serah_terima.php'    => 'Serah terima / transfer pasien',
];

$dokLain = [];
try {
   $st = $koneksi->prepare("SELECT dokumen_path, judul_dokumen FROM pasien_dokumen_klaim_lainnya WHERE visit_ID = ? ORDER BY id_dokumen ASC");
   $st->bind_param('s', $visit);
   $st->execute();
   $dokLain = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
} catch (Throwable $e) {
   error_log('[bundle_klaim v2] Dokumen lainnya: ' . $e->getMessage());
}

$langkah = [];
foreach ($phpForms as $f) $langkah['f:' . $f] = $labelForm[$f] ?? ucwords(str_replace(['formulir_', '_', '.php'], ['', ' ', ''], $f));
foreach (['file_spp' => 'SEP', 'file_fkpp' => 'FKPP'] as $col => $label) {
   if (!empty($berkasUnggah[$col])) $langkah['u:' . $col] = $label . ' (unggahan)';
}
foreach ($dokLain as $i => $d) $langkah['d:' . $i] = trim((string) ($d['judul_dokumen'] ?? '')) ?: 'Dokumen klaim lainnya ' . ($i + 1);
$langkah['sampul'] = 'Sampul, daftar isi & tanda tangan elektronik';
$langkah['gabung'] = 'Menggabungkan & membubuhkan kode verifikasi';
$progres->mulai($langkah);

// =============================================================================
// TERBITAN TTE + PENANDATANGAN
// =============================================================================

$dokTte = tteDokumenBaru($koneksi, $idc, 'bundle_klaim', 'Berkas Klaim Rawat Inap', [
   'visit_ID' => $visit, 'nomor_rm' => $rm, 'nama_pasien' => $kunj['patient_name'] ?? null,
   'uid_user' => $uidPenerbit, 'dibuat_oleh' => $namaPenerbit,
]);
if (!$dokTte) bkGagal(500, 'Gagal mencatat dokumen TTE. Periksa koneksi database.', $progres, array_key_first($langkah));

tteKonteksMulai($koneksi, $dokTte, $idc);

// =============================================================================
// RENDER FORMULIR, UNGGAHAN & DOKUMEN LAIN
// =============================================================================

$bagian = []; // [label, path]
foreach ($phpForms as $f) {
   $progres->proses('f:' . $f);
   $v2 = __DIR__ . '/' . $f;
   $berkas = is_file($v2) ? $v2 : __DIR__ . '/../admin/print/' . $f;
   $path = bkRenderFormulir($berkas, $tempDir, $fontDir, $siteRoot);
   if (!$path && $f === 'formulir_penanda_operasi.php') {
      bkGagal(500, 'Gagal membuat PDF penanda operasi. Bundle Klaim tidak dibuat agar dokumen tidak terlewat.', $progres, 'f:' . $f);
   }
   if ($path) {
      $tempPaths[] = $path;
      $bagian[] = [$langkah['f:' . $f], $path, 'f:' . $f];
      $progres->selesai('f:' . $f);
   } else {
      $progres->lewati('f:' . $f, 'tidak dapat dibuat');
   }
}

$dirUnggah = realpath(__DIR__ . '/../../uploads/dokumen');
foreach (['file_spp' => 'SEP', 'file_fkpp' => 'FKPP'] as $col => $label) {
   $nama = (string) ($berkasUnggah[$col] ?? '');
   if ($nama === '') continue;
   $progres->proses('u:' . $col);
   $full = $dirUnggah ? realpath($dirUnggah . '/' . $nama) : false;
   if ($full && str_starts_with($full, $dirUnggah . DIRECTORY_SEPARATOR) && is_readable($full)) {
      $bagian[] = [$label, bkRatakanPdf($full, $tempDir, $tempPaths), 'u:' . $col];
      $progres->selesai('u:' . $col);
   } else {
      $progres->lewati('u:' . $col, 'berkas tidak ditemukan');
   }
}

$dirUploads = realpath(__DIR__ . '/../../uploads');
foreach ($dokLain as $i => $d) {
   $progres->proses('d:' . $i);
   $rel = trim((string) ($d['dokumen_path'] ?? ''));
   $full = $rel !== '' ? realpath($siteRoot . ltrim($rel, '/')) : false;
   if (!$full || !$dirUploads || !str_starts_with($full, $dirUploads . DIRECTORY_SEPARATOR) || !is_readable($full)) {
      $progres->lewati('d:' . $i, 'berkas tidak ditemukan');
      continue;
   }
   if (strtolower(pathinfo($full, PATHINFO_EXTENSION)) !== 'pdf') {
      $progres->lewati('d:' . $i, 'bukan PDF');
      continue;
   }
   $bagian[] = [$langkah['d:' . $i], bkRatakanPdf($full, $tempDir, $tempPaths), 'd:' . $i];
   $progres->selesai('d:' . $i);
}

// jumlah halaman per bagian (bagian yang tidak terbaca FPDI dilewati agar daftar isi akurat)
$bagianOk = [];
foreach ($bagian as [$label, $path, $kunci]) {
   $n = bkHitungHalaman($path);
   if ($n) $bagianOk[] = [$label, $path, $n];
   else $progres->lewati($kunci, 'format PDF tidak didukung');
}
if (!$bagianOk) bkGagal(422, 'Tidak ada dokumen yang dapat digabungkan untuk kunjungan ini.', $progres);

// =============================================================================
// SAMPUL
// =============================================================================

$progres->proses('sampul');
$umur = '';
if (!empty($kunj['patient_datebirth']) && strtotime($kunj['patient_datebirth'])) {
   $umur = (new DateTime($kunj['patient_datebirth']))->diff(new DateTime())->y . ' th';
}
$tglId = function (?string $t, bool $jam = false): string {
   if (!$t || !strtotime($t)) return (string) $t;
   $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
   $ts = strtotime($t);
   return date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts) . ($jam ? ' ' . date('H:i', $ts) : '');
};
$jk = strtoupper(substr((string) ($kunj['patient_gender'] ?? ''), 0, 1));
$jk = $jk === 'L' ? 'Laki-laki' : ($jk === 'P' ? 'Perempuan' : (string) ($kunj['patient_gender'] ?? ''));

$diag = trim((string) ($tambahan['diagnosa_utama'] ?? '')) ?: trim((string) ($tambahan['diagnosa'] ?? ''));
if ($diag !== '' && !str_contains($diag, ' - ')) {
   $kodeDiag = strtoupper(trim(preg_split('/[;,]/', $diag)[0]));
   $icd = bkSatu($koneksi, "SELECT icd10 FROM icd_10 WHERE code = ? LIMIT 1", 's', [$kodeDiag]);
   $diag = $icd ? $kodeDiag . ' - ' . $icd['icd10'] : $kodeDiag;
} elseif ($diag !== '') {
   $diag = trim(preg_split('/\s*;\s*/', $diag)[0]);
}
$ruang = trim(($ranap['room_name'] ?? '') . (!empty($ranap['bed_name']) ? ' / ' . $ranap['bed_name'] : ''));
$keluar = trim((string) ($resumePulang['tanggal_pulang'] ?? ''));
if ($keluar === '' || str_starts_with($keluar, '0000')) $keluar = trim((string) ($tambahan['visit_date_out'] ?? ''));
if (str_starts_with($keluar, '0000')) $keluar = '';

$pasien = [
   ['Nama pasien', $kunj['patient_name'] ?? ''],
   ['No. rekam medis', $kunj['nomor_rm'] ?? $rm],
   ['NIK', $kunj['patient_nik'] ?? ''],
   ['No. BPJS', $kunj['patient_bpjs'] ?? ''],
   ['Tanggal lahir', trim($tglId($kunj['patient_datebirth'] ?? '') . ($umur !== '' ? " ($umur)" : ''))],
   ['Jenis kelamin', $jk],
   ['No. kunjungan', $visit],
   ['Penjamin', $tambahan['provider_name'] ?? ''],
   ['Tanggal masuk', $tglId($ranap['ranap_date'] ?? $kunj['visit_date'] ?? '')],
   ['Tanggal keluar', $keluar !== '' ? trim($tglId($keluar) . (!empty($resumePulang['tanggal_pulang']) && $keluar === trim((string) $resumePulang['tanggal_pulang']) ? ' ' . substr((string) ($resumePulang['jam_pulang'] ?? ''), 0, 5) : '')) : ''],
   ['Ruang / bed', $ruang],
   ['DPJP', $kunj['id_doctor'] ?? ''],
   ['Diagnosa utama', $diag],
];

$tteDpjp = tteDariNama((string) ($kunj['id_doctor'] ?? ''));
$sampulTte = null;
if ($tteDpjp) {
   [$lblEk, $klsEk] = tteLabelEkyc($tteDpjp['status_ekyc'] ?? null);
   $sampulTte = ['nama' => $tteDpjp['nama'], 'peran' => 'Dokter Penanggung Jawab Pelayanan (DPJP)', 'url' => $tteDpjp['url'],
      'waktu' => $tglId($tteDpjp['dibuat_pada'], true) . ' WIB', 'ekyc_label' => $lblEk, 'ekyc_kelas' => $klsEk];
}

$logoKlinik = null;
if (!empty($datafaskes['image_clinic'])) {
   $p = realpath($siteRoot . 'uploads/' . $datafaskes['image_clinic']);
   if ($p && str_starts_with($p, $siteRoot)) $logoKlinik = $p;
}
$logoPemda = logoPemdaSrc($datafaskes ?? null, $siteRoot);
if ($logoPemda && !is_file($logoPemda)) $logoPemda = null;

$urlCek = tteUrlCek();
$buatSampul = function (int $halSampul) use ($bagianOk, $datafaskes, $logoKlinik, $logoPemda, $dokTte, $pasien, $sampulTte, $urlCek, $tglId, $tempDir, $fontDir, $siteRoot) {
   $isi = [];
   $hal = $halSampul + 1;
   foreach ($bagianOk as $i => [$label, , $n]) {
      $isi[] = [$i + 1, $label, $n > 1 ? $hal . '–' . ($hal + $n - 1) : (string) $hal];
      $hal += $n;
   }
   $html = bkHtmlSampul([
      'faskes' => ['nama' => $datafaskes['clinic_name'] ?? '', 'alamat' => $datafaskes['faskes_address'] ?? '',
         'telp' => $datafaskes['faskes_phone'] ?? '', 'email' => $datafaskes['pic_email'] ?? '',
         'logo' => $logoKlinik, 'logo_pemda' => $logoPemda],
      'judul' => 'BERKAS KLAIM RAWAT INAP',
      'subjudul' => count($bagianOk) . ' dokumen · ' . ($hal - 1) . ' halaman',
      'kode_tampil' => tteKodeTampil($dokTte['kode']),
      'diterbitkan' => $tglId(date('Y-m-d H:i:s'), true) . ' WIB',
      'pasien' => $pasien,
      'isi' => $isi,
      'tte' => $sampulTte,
      'url_verifikasi' => $urlCek,
   ]);
   return bkHtmlKePdf($html, $tempDir, $fontDir, $siteRoot, 'sampul');
};
$sampul = $buatSampul(1);
$nSampul = $sampul ? (bkHitungHalaman($sampul) ?? 1) : 0;
if ($sampul && $nSampul > 1) {
   $tempPaths[] = $sampul;
   $sampul = $buatSampul($nSampul);
}
if ($sampul) {
   $tempPaths[] = $sampul;
   $progres->selesai('sampul');
} else {
   $progres->lewati('sampul', 'sampul tidak dapat dibuat');
}

// =============================================================================
// GABUNG + FOOTER VERIFIKASI + OUTPUT
// =============================================================================

$progres->proses('gabung');
$urut = array_merge($sampul ? [$sampul] : [], array_column($bagianOk, 1));
[$isiPdf, $totalHal, $galat] = bkGabungDenganFooter($urut, tteKodeTampil($dokTte['kode']), $urlCek);
foreach ($galat as $g) error_log('[bundle_klaim v2] Gagal gabung ' . $g);
if ($isiPdf === '') bkGagal(500, 'Gagal menggabungkan dokumen menjadi PDF.', $progres);

tteDokumenSelesai($koneksi, $dokTte['id'], $totalHal, $isiPdf);
$progres->selesai('gabung');
$progres->tuntas();

$namaBerkas = preg_replace('/[^A-Za-z0-9_\-]+/', '-', 'Bundle_Klaim_' . $rm . '_' . $visit) . '.pdf';
header('Content-Type: application/pdf');
header('X-Model-Cetakan: 2');
header('Cache-Control: no-store');
header('Content-Disposition: ' . (($_GET['download'] ?? '') == '1' ? 'attachment' : 'inline') . '; filename="' . $namaBerkas . '"');
header('Content-Length: ' . strlen($isiPdf));
echo $isiPdf;
exit;
