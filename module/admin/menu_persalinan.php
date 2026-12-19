<?php
/**
 * Menu atas RME pasien persalinan. Tampilan: menu_rme_tab.php. Semua tautan membawa &menu=persalinan sehingga halaman
 * tujuan (yang memuat menu_rme_inap.php untuk rme=c) tetap menampilkan menu ini, bukan menu rawat inap.
 * Menu baru cukup ditambahkan di $mtKelompok.
 */
require_once __DIR__ . '/../../utility/jenisKlinik.php';
$mtRme = 'c';
$mtParam = ['menu' => 'persalinan'];
$mtJudul = 'Menu RME persalinan';
$mtSelesai = false;
$mtKembali = in_array($_SESSION['roles'] ?? '', ['perawat', 'bidan'], true) ? 'module/nurse/pemeriksaan-rawat-inap' : 'module/doctor/pemeriksaan-rawat-inap';
$mtKelompok = [
   ['Pemeriksaan', 'ti-stethoscope', [
      'rme_persalinan' => 'Pemeriksaan Medis',
      'triase' => 'Triase',
      'instruksi' => 'Instruksi Dokter',
      'cppt' => 'CPPT',
      'riwayat' => 'Riwayat Pengobatan',
   ]],
   ['Persalinan & KIA', 'ti-baby-carriage', [
      'form_rekap_persalinan' => 'Pelayanan Persalinan',
      'form_upload_buku_kia' => 'Buku KIA',
      'form_kb' => 'Status KB',
   ]],
   ['Obat & Vaksin', 'ti-pill', [
      'permintaan_farmasi' => 'Permintaan Farmasi',
      'resep' => 'Resep Luar',
      'vaksin' => 'Vaksin',
   ]],
   ['Penunjang', 'ti-microscope', [
      'penunjang' => 'Penunjang Medis',
      'form_ekg' => 'EKG',
      'form_usg' => 'USG',
   ]],
   ['Tindakan', 'ti-activity', [
      'billing' => 'Biaya',
      'penanda_operasi' => 'Penanda Operasi',
   ] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])], // hanya Klinik Utama
   ['Pulang & Dokumen', 'ti-file-text', [
      'resume_medis' => 'Resume Medis',
      'form_io_ranap' => 'Masuk Keluar Ranap',
      'form_upload_klaim' => 'SEP',
      'form_pernyataan' => 'Pernyataan Peserta',
      'form_capture_patient' => 'Foto Pasien',
      'form_dok_perawatan' => 'Foto Perawatan',
      'form_dok_pasien' => 'Dokumen Pasien',
   ]],
];
require __DIR__ . '/menu_rme_tab.php';
