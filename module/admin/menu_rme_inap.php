<?php
/**
 * Menu atas RME rawat inap.
 *   Dokter & admin : menu dikelompokkan (tampilan: menu_rme_tab.php).
 *   Peran lain     : satu baris menu keperawatan.
 * Menu baru cukup ditambahkan di $riKelompok (dan $riPerawat bila perlu).
 */
// pasien persalinan: halaman yang dibuka dari menu persalinan tetap menampilkan menu persalinan (bukan menu rawat inap)
if (($_GET['menu'] ?? '') === 'persalinan') {
   require __DIR__ . '/menu_persalinan.php';
   return;
}
require_once __DIR__ . '/../../utility/jenisKlinik.php';
require_once __DIR__ . '/../../utility/visitGuard.php';
$roles = $_SESSION['roles'] ?? '';
$riLengkap = in_array($roles, ['dokter', 'admin'], true);

$riKelompok = [
   ['Pemeriksaan', 'ti-stethoscope', [
      'rme_inap' => 'Pemeriksaan Medis',
      'pemeriksaan_generalis_tubuh' => 'Pemeriksaan Generalis Tubuh',
      'triase' => 'Triase',
      'cppt' => 'CPPT',
      'riwayat' => 'Riwayat Pengobatan',
   ]],
   ['Obat', 'ti-pill', [
      'permintaan_farmasi' => 'Permintaan Farmasi',
      'cpo' => 'CPO',
      'resep' => 'Resep Luar',
      'rekonsiliasi_obat' => 'Rekonsiliasi Obat',
      'vaksin' => 'Vaksin',
   ]],
   ['Penunjang', 'ti-microscope', [
      'penunjang' => 'Laboratorium',
      'form_ekg' => 'EKG',
      'form_usg' => 'USG',
   ]],
   ['Tindakan', 'ti-activity', [
      'billing' => 'Tindakan',
      'penanda_operasi' => 'Penanda Operasi',
   ] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : []) // hanya Klinik Utama
   + ['persalinan_anc' => 'Persalinan (ANC)']],
   ['Keperawatan', 'ti-heart', [
      'asesmen_keperawatan' => 'Asesmen Keperawatan',
      'form_gizi' => 'Gizi & Nutrisi',
      'edukasi_pasien' => 'Edukasi',
      'serah_terima' => 'Serah Terima',
   ]],
   ['Pulang & Dokumen', 'ti-file-text', [
      'perencanaan_pulang' => 'Perencanaan Pulang',
      'resume_medis' => 'Resume Medis',
      'form_dok_perawatan' => 'Foto Perawatan',
      'form_dok_pasien' => 'Dokumen Pasien',
   ]],
];
$riPerawat = [
   'permintaan_farmasi' => 'Permintaan Farmasi',
   'cppt' => 'CPPT',
   'cpo' => 'CPO',
   'asesmen_keperawatan' => 'Asesmen Keperawatan',
   'edukasi_pasien' => 'Edukasi',
   'rekonsiliasi_obat' => 'Rekonsiliasi Obat',
   'perencanaan_pulang' => 'Perencanaan Pulang',
   'serah_terima' => 'Serah Terima',
];
if (!$riLengkap) $riKelompok = [['Menu', '', $riPerawat]];
$mtRme = 'c';
$mtJudul = 'Menu RME rawat inap';
$mtKelompok = $riKelompok;
$mtSelesai = bolehSelesaikanPemeriksaan();
$mtKembali = $riLengkap ? 'module/doctor/pemeriksaan-rawat-inap' : null;
require __DIR__ . '/menu_rme_tab.php';
