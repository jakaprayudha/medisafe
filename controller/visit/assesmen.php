<?php
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/vitalSign.php';

if (isset($_POST['simpan_pemeriksaan'])) {

   // dipakai bersama oleh beberapa halaman RME (form POST biasa)
   $in = fn($k) => trim((string) ($_POST[$k] ?? ''));
   $rm = $in('nomor_rm');
   $nomor_visit = $in('nomor_visit');
   $id_patient = $in('id_patient');
   $idCustomerAsesmen = (string) ($_SESSION['id_customer'] ?? '');
   $diagnosa_sekunder = isset($_POST['diagnosa_sekunder']) && is_array($_POST['diagnosa_sekunder'])
      ? implode(',', array_filter(array_map('trim', $_POST['diagnosa_sekunder']), 'strlen'))
      : '';
   // sebagian halaman mengirim "bmi_keterangan", handler dulu hanya membaca "bmi_ket" -> keterangan BMI tidak tersimpan
   $bmiKet = $in('bmi_ket') !== '' ? $in('bmi_ket') : $in('bmi_keterangan');
   // diagnosa sekunder hanya diubah oleh halaman yang memiliki kolomnya (penanda diagnosa_sekunder_ada);
   // dulu halaman tanpa kolom ini (pemeriksaan_b, rme_persalinan) mengosongkan diagnosa sekunder setiap kali simpan
   $kelolaSekunder = isset($_POST['diagnosa_sekunder']) || !empty($_POST['diagnosa_sekunder_ada']) ? 1 : 0;
   // kunjungan + pasien wajib ada di faskes sesi; dulu UPDATE yang tidak mengenai baris apa pun tetap "berhasil"
   $cekAsesmen = $koneksi->prepare("SELECT 1 FROM pasien_visit WHERE visit_ID = ? AND id_patient = ? AND id_customer = ? LIMIT 1");
   $cekAsesmen->bind_param('sss', $nomor_visit, $id_patient, $idCustomerAsesmen);
   $cekAsesmen->execute();
   $asesmenAda = (bool) $cekAsesmen->get_result()->fetch_row();
   $cekAsesmen->close();
   $asLama = $asesmenAda ? logAmbilBaris($koneksi, 'pasien_visit', 'visit_ID', $nomor_visit) : null;
   // nilai tanda vital di luar batas wajar ditolak (lihat utility/vitalSign.php)
   $asesmenPesan = $asesmenAda ? '' : 'Data kunjungan/pasien tidak ditemukan untuk faskes ini.';
   $vsSalah = vsCek([
      'tekanan_darah' => $in('tekanan_darah'), 'suhu' => $in('suhu'), 'nadi' => $in('nadi'), 'respirasi' => $in('respirasi'),
      'tinggi' => $in('tinggi'), 'berat' => $in('berat'), 'saturasi' => $in('saturasi'),
   ]);
   if ($vsSalah) {
      $asesmenAda = false;
      $asesmenPesan = implode(' ', $vsSalah);
   }


   $stmt = $koneksi->prepare("UPDATE pasien_visit SET
         kondisi_masuk = ?,
         tekanan_darah = ?,
         suhu = ?,
         nadi = ?,
         respirasi = ?,
         tinggi_badan = ?,
         berat_badan = ?,
         bmi = ?,
         bmi_keterangan = ?,

         anamnesa = ?,
         keluhan_penyerta = ?,
         riwayat_alergi = ?,
         riwayat_penyakit_pribadi = ?,
         riwayat_penyakit_sekarang = ?,
         riwayat_pengobatan = ?,
         pemeriksaan_fisik = ?,
         pemeriksaan_fungsional = ?,
         diagnosa = ?,
         tindakan = ?,
         edukasi = ?,
         visit_out = ?, 
         kondisi_keluar = ?,
         saturasi = ?,
         diagnosa_sekunder = IF(? = 1, ?, diagnosa_sekunder)
      WHERE visit_ID = ? AND id_patient = ? AND id_customer = ?
   ");

   $stmt->bind_param(
      "sssssssssssssssssssssssissss",

      $in('kondisi_masuk'),
      $in('tekanan_darah'),
      $in('suhu'),
      $in('nadi'),
      $in('respirasi'),
      $in('tinggi'),
      $in('berat'),
      $in('bmi'),
      $bmiKet,

      $in('keluhan_utama'), // masuk ke anamnesa
      $in('keluhan_penyerta'),
      $in('riwayat_alergi'),
      $in('riwayat_penyakit_pribadi'),
      $in('riwayat_penyakit_sekarang'),
      $in('riwayat_pengobatan'),
      $in('pemeriksaan_fisik'),
      $in('pemeriksaan_fungsional'),
      $in('diagnosa'),
      $in('tindakan'),
      $in('edukasi'),
      $in('cara_keluar'),
      $in('cara_keluar'),
      $in('saturasi'),
      $kelolaSekunder,
      $diagnosa_sekunder,

      $nomor_visit,
      $id_patient,
      $idCustomerAsesmen
   );

   $asesmenTersimpan = $asesmenAda && $stmt->execute();
   if ($asesmenTersimpan && $asLama) logBaris($koneksi, 'klinis', 'pasien_visit', 'visit_ID', $nomor_visit, $asLama,
      ['tipe' => 'asesmen', 'label' => 'Asesmen · ' . ($asLama['patient_name_pcare'] ?? ''), 'visit_ID' => $nomor_visit], 'Asesmen / pemeriksaan disimpan');
   // halaman yang mendefinisikan ASESMEN_TANPA_ALERT menampilkan notifikasinya sendiri (tanpa <script> sebelum <!doctype>)
   if (!defined('ASESMEN_TANPA_ALERT')) {
      echo $asesmenTersimpan ? "<script>alert('Pemeriksaan berhasil disimpan');</script>"
         : '<script>alert(' . json_encode('Gagal menyimpan' . ($asesmenPesan !== '' ? ":\n" . $asesmenPesan : ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ');</script>';
   }

   $stmt->close();
}
