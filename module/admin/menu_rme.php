<?php
/** Menu atas RME poliklinik (rme=a). Tampilan: menu_rme_tab.php. Menu baru cukup ditambahkan di $mtKelompok. */
require_once __DIR__ . '/../../utility/jenisKlinik.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/visitGuard.php';
$roles = $_SESSION['roles'] ?? '';
$mtRme = 'a';
$mtJudul = 'Menu RME poliklinik';
$mtSelesai = bolehSelesaikanPemeriksaan();
$mtRanap = in_array($roles, ['dokter', 'admin'], true); // menu permintaan rawat inap
$mtKembali = null;
$mtKelompok = [
   ['Pemeriksaan', 'ti-stethoscope', [
      'kunjungan' => 'Pemeriksaan Medis',
      'odontogram' => 'Odontogram',
      'riwayat' => 'Riwayat Pengobatan',
      'rme_new' => 'View RME (Baru)',
   ]],
   ['Obat & Vaksin', 'ti-pill', [
      'permintaan_farmasi' => 'Permintaan Farmasi',
      'resep' => 'Resep Luar',
      'vaksin' => 'Vaksin',
      'imunisasi' => 'Imunisasi',
   ]],
   ['Penunjang', 'ti-microscope', [
      'penunjang' => 'Laboratorium',
      'form_usg' => 'USG',
   ]],
   ['Tindakan', 'ti-activity', [
      'billing' => 'Tindakan',
      'penanda_operasi' => 'Penanda Operasi',
   ] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : []) // hanya Klinik Utama
   + ['persalinan_anc' => 'Persalinan (ANC)']],
   ['Tindak Lanjut', 'ti-clipboard-check', [
      'edukasi_pasien' => 'Edukasi',
      'form_dinkes_balita' => 'Dinkes Balita',
   ] + ($mtRanap ? ['rawat_inap' => 'Rawat Inap'] : [])],
];
// produk Klinik Gigi: RME Gigi di depan, odontogram lama diganti RME Gigi, menu non-gigi (USG, persalinan, imunisasi,
// Dinkes balita) disembunyikan. Halaman-halaman itu tetap bisa dibuka lewat URL.
if (klinikGigi()) {
   $mtKelompok = [
      ['Gigi', 'ti-dental', [
         'rme_gigi' => 'RME Gigi',
         'kunjungan' => 'Pemeriksaan Medis',
         'riwayat' => 'Riwayat Pengobatan',
         'rme_new' => 'View RME (Baru)',
      ]],
      ['Obat', 'ti-pill', [
         'permintaan_farmasi' => 'Permintaan Farmasi',
         'resep' => 'Resep Luar',
      ]],
      ['Penunjang', 'ti-microscope', ['penunjang' => 'Laboratorium']],
      ['Tindakan', 'ti-activity', ['billing' => 'Tindakan'] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])],
      ['Tindak Lanjut', 'ti-clipboard-check', ['edukasi_pasien' => 'Edukasi'] + ($mtRanap ? ['rawat_inap' => 'Rawat Inap'] : [])],
   ];
}
// produk Klinik Kecantikan: RME Estetika di depan, menu kebidanan/anak/gigi disembunyikan (tetap bisa dibuka lewat URL)
if (klinikKecantikan()) {
   $mtKelompok = [
      ['Estetika', 'ti-sparkles', [
         'rme_estetika' => 'RME Estetika',
         'kunjungan' => 'Pemeriksaan Medis',
         'riwayat' => 'Riwayat Pengobatan',
         'rme_new' => 'View RME (Baru)',
      ]],
      ['Obat', 'ti-pill', ['permintaan_farmasi' => 'Permintaan Farmasi', 'resep' => 'Resep Luar']],
      ['Penunjang', 'ti-microscope', ['penunjang' => 'Laboratorium']],
      ['Tindakan', 'ti-activity', ['billing' => 'Tindakan'] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])],
      ['Tindak Lanjut', 'ti-clipboard-check', ['edukasi_pasien' => 'Edukasi'] + ($mtRanap ? ['rawat_inap' => 'Rawat Inap'] : [])],
   ];
}
// produk Klinik Hewan: RME Hewan di depan, menu manusia (kebidanan/anak/gigi/rawat inap) disembunyikan (penitipan lewat RME Hewan)
if (klinikHewan()) {
   $mtKelompok = [
      ['Veteriner', 'ti-paw', [
         'rme_hewan' => 'RME Hewan',
         'riwayat' => 'Riwayat Pengobatan',
      ]],
      ['Obat', 'ti-pill', ['permintaan_farmasi' => 'Permintaan Farmasi', 'resep' => 'Resep Luar']],
      ['Penunjang', 'ti-microscope', ['penunjang' => 'Laboratorium']],
      ['Tindakan', 'ti-activity', ['billing' => 'Tindakan'] + (klinikUtama() ? ['anestesi' => 'Anestesi', 'operasi' => 'Operasi'] : [])],
      ['Tindak Lanjut', 'ti-clipboard-check', ['edukasi_pasien' => 'Edukasi']],
   ];
}
// produk Puskesmas: menu lengkap, odontogram lama diganti RME Gigi (untuk poli gigi)
if (puskesmas()) {
   $mtKelompok[0][2] = ['kunjungan' => 'Pemeriksaan Medis', 'rme_gigi' => 'RME Gigi', 'riwayat' => 'Riwayat Pengobatan', 'rme_new' => 'View RME (Baru)'];
}
require __DIR__ . '/menu_rme_tab.php';
