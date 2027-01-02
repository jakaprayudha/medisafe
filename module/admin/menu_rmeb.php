<?php
/** Menu atas RME poliklinik B (rme=b). Tampilan: menu_rme_tab.php. Menu baru cukup ditambahkan di $mtKelompok. */
require_once __DIR__ . '/../../utility/jenisKlinik.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/visitGuard.php';
$mtRme = 'b';
$mtJudul = 'Menu RME poliklinik';
$mtSelesai = bolehSelesaikanPemeriksaan();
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
// produk Klinik Gigi: lihat menu_rme.php
if (klinikGigi()) {
   $mtKelompok = [
      ['Gigi', 'ti-dental', [
         'rme_gigi' => 'RME Gigi',
         'pemeriksaan_b' => 'Pemeriksaan Medis',
         'riwayat' => 'Riwayat Pengobatan',
      ]],
      ['Obat', 'ti-pill', ['permintaan_farmasi' => 'Permintaan Farmasi', 'resep' => 'Resep Luar']],
      ['Penunjang', 'ti-microscope', ['penunjang' => 'Penunjang Medis']],
      ['Tindakan', 'ti-activity', ['billing' => 'Biaya'] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])],
      ['Tindak Lanjut', 'ti-clipboard-check', ['edukasi_pasien' => 'Edukasi', 'rawat_inap' => 'Rawat Inap']],
   ];
}
// produk Klinik Kecantikan: lihat menu_rme.php
if (klinikKecantikan()) {
   $mtKelompok = [
      ['Estetika', 'ti-sparkles', ['rme_estetika' => 'RME Estetika', 'pemeriksaan_b' => 'Pemeriksaan Medis', 'riwayat' => 'Riwayat Pengobatan']],
      ['Obat', 'ti-pill', ['permintaan_farmasi' => 'Permintaan Farmasi', 'resep' => 'Resep Luar']],
      ['Penunjang', 'ti-microscope', ['penunjang' => 'Penunjang Medis']],
      ['Tindakan', 'ti-activity', ['billing' => 'Biaya'] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])],
      ['Tindak Lanjut', 'ti-clipboard-check', ['edukasi_pasien' => 'Edukasi', 'rawat_inap' => 'Rawat Inap']],
   ];
}
// produk Klinik Hewan: lihat menu_rme.php
if (klinikHewan()) {
   $mtKelompok = [
      ['Veteriner', 'ti-paw', ['rme_hewan' => 'RME Hewan', 'riwayat' => 'Riwayat Pengobatan']],
      ['Obat', 'ti-pill', ['permintaan_farmasi' => 'Permintaan Farmasi', 'resep' => 'Resep Luar']],
      ['Penunjang', 'ti-microscope', ['penunjang' => 'Penunjang Medis']],
      ['Tindakan', 'ti-activity', ['billing' => 'Biaya'] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])],
      ['Tindak Lanjut', 'ti-clipboard-check', ['edukasi_pasien' => 'Edukasi']],
   ];
}
// produk Puskesmas: RME Gigi untuk poli gigi (lihat menu_rme.php)
if (puskesmas()) {
   $mtKelompok[0][2] = ['pemeriksaan_b' => 'Pemeriksaan Medis', 'rme_gigi' => 'RME Gigi', 'riwayat' => 'Riwayat Pengobatan'];
}
require __DIR__ . '/menu_rme_tab.php';
