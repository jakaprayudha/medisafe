<?php
/** Menu atas RME poliklinik (rme=a). Tampilan: menu_rme_tab.php. Menu baru cukup ditambahkan di $mtKelompok. */
require_once __DIR__ . '/../../utility/jenisKlinik.php';
$roles = $_SESSION['roles'] ?? '';
$mtRme = 'a';
$mtJudul = 'Menu RME poliklinik';
$mtSelesai = in_array($roles, ['dokter', 'admin'], true);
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
   ] + ($mtSelesai ? ['rawat_inap' => 'Rawat Inap'] : [])],
];
require __DIR__ . '/menu_rme_tab.php';
