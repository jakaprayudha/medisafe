<?php
/** Menu atas RME poliklinik B (rme=b). Tampilan: menu_rme_tab.php. Menu baru cukup ditambahkan di $mtKelompok. */
require_once __DIR__ . '/../../utility/jenisKlinik.php';
$mtRme = 'b';
$mtJudul = 'Menu RME poliklinik';
$mtSelesai = false;
$mtKembali = null;
$mtKelompok = [
   ['Pemeriksaan', 'ti-stethoscope', [
      'pemeriksaan_b' => 'Pemeriksaan Medis',
      'riwayat' => 'Riwayat Pengobatan',
   ]],
   ['Obat & Vaksin', 'ti-pill', [
      'permintaan_farmasi' => 'Permintaan Farmasi',
      'resep' => 'Resep Luar',
      'vaksin' => 'Vaksin',
   ]],
   ['Penunjang', 'ti-microscope', [
      'penunjang' => 'Penunjang Medis',
      'form_usg' => 'USG',
   ]],
   ['Tindakan', 'ti-activity', [
      'billing' => 'Biaya',
      'penanda_operasi' => 'Penanda Operasi',
   ] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : []) // hanya Klinik Utama
   + ['persalinan_anc' => 'Persalinan (ANC)']],
   ['Tindak Lanjut', 'ti-clipboard-check', [
      'edukasi_pasien' => 'Edukasi',
      'rawat_inap' => 'Rawat Inap',
   ]],
];
require __DIR__ . '/menu_rme_tab.php';
