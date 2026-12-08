<?php
/**
 * Definisi RME Anestesi & Sedasi — dipakai bersama oleh halaman (module/admin/anestesi),
 * controller (controller/visit/anestesiController.php) dan cetakan (module/admin/print/formulir_anestesi.php).
 *
 * 1 rekam anestesi = 1 tindakan operasi/prosedur (mis. SC, laparotomi, debridement) dalam satu kunjungan, diisi
 * bertahap oleh dokter anestesi / penata anestesi:
 *   pra     Asesmen pra-anestesi & pra-sedasi (sebelum hari H / di ruang rawat)
 *   izin    Edukasi & persetujuan tindakan anestesi
 *   induksi Asesmen pra-induksi (re-evaluasi di kamar operasi) + Sign In (WHO Surgical Safety Checklist)
 *   intra   Laporan / catatan anestesi durante operasi (obat, cairan, monitoring hemodinamik, komplikasi)
 *   pasca   Pemantauan pasca anestesi di ruang pulih (Aldrete / Bromage / Steward) + instruksi pasca anestesi
 * Acuan isi: PMK 519/2011 Pedoman Penyelenggaraan Pelayanan Anestesiologi & Terapi Intensif dan standar
 * akreditasi (SNARS/STARKES bab Pelayanan Anestesi & Bedah).
 *
 * Tipe field: date, time, text, textarea, number{min,max,step,unit}, select{opsi}, radio{opsi}, checks{opsi},
 *             calc (dihitung server & halaman), tabel{kolom: kunci => [label, tipe, opsi/placeholder, saran?]}.
 * 'wajib_selesai' = wajib sebelum tahap ditandai selesai; 'wajib_rr' = idem bila pasien dirawat di ruang pulih.
 * Opsi skor ditulis "N – keterangan": angka di depan dijumlahkan oleh anHitung().
 */

const AN_TAHAP_URUT = ['pra', 'izin', 'induksi', 'intra', 'pasca'];

function anYaTidak(): array
{
   return ['Tidak', 'Ya'];
}

/** Kategori operasi (dipakai juga oleh RME Operasi). */
function anKategoriOperasi(): array
{
   return ['Sectio caesarea (SC)', 'Obstetri & ginekologi (non-SC)', 'Bedah umum / digestif', 'Ortopedi', 'Urologi', 'THT', 'Mata', 'Gigi & mulut', 'Bedah plastik / luka', 'Bedah anak', 'Bedah minor', 'Prosedur diagnostik / endoskopi', 'Lainnya'];
}

/** Teknik anestesi (dipakai di rencana pra-anestesi & teknik final pra-induksi). */
function anTeknik(): array
{
   return [
      'Anestesi umum – ETT', 'Anestesi umum – LMA', 'Anestesi umum – sungkup muka', 'Anestesi umum – TIVA',
      'Spinal (SAB)', 'Epidural', 'Kombinasi spinal-epidural (CSE)', 'Blok saraf perifer',
      'Sedasi ringan/sedang', 'Sedasi dalam', 'Anestesi lokal + MAC',
   ];
}

/** Teknik termasuk anestesi umum / regional (untuk pemilihan skor pemulihan & validasi). */
function anTeknikUmum(string $t): bool
{
   return str_starts_with($t, 'Anestesi umum') || str_starts_with($t, 'Sedasi');
}
function anTeknikRegional(string $t): bool
{
   return in_array($t, ['Spinal (SAB)', 'Epidural', 'Kombinasi spinal-epidural (CSE)', 'Blok saraf perifer'], true);
}

/** Saran nama obat anestesi (datalist, tetap boleh diketik bebas). */
function anSaranObat(): array
{
   return [
      'Midazolam', 'Fentanyl', 'Petidin', 'Morfin', 'Propofol', 'Ketamin', 'Etomidat', 'Tiopental',
      'Rokuronium', 'Atrakurium', 'Vekuronium', 'Suksinilkolin', 'Sevofluran', 'Isofluran', 'Desfluran',
      'Bupivakain 0,5% heavy', 'Bupivakain 0,5% isobarik', 'Levobupivakain', 'Lidokain 2%', 'Ropivakain',
      'Efedrin', 'Fenilefrin', 'Norepinefrin', 'Epinefrin', 'Sulfas atropin', 'Neostigmin', 'Sugammadex',
      'Ondansetron', 'Deksametason', 'Metoklopramid', 'Omeprazol', 'Ranitidin', 'Ketorolak', 'Parasetamol IV',
      'Tramadol', 'Oksitosin', 'Metilergometrin', 'Karbetosin', 'Asam traneksamat', 'MgSO4 20%', 'Furosemid',
      'Cefazolin', 'Ceftriaxone', 'Kalsium glukonas', 'Natrium bikarbonat',
   ];
}

function anSaranCairan(): array
{
   return ['Ringer laktat', 'Ringer asetat', 'NaCl 0,9%', 'Dekstrosa 5%', 'Koloid (gelatin)', 'Koloid (HES)', 'PRC', 'Whole blood', 'FFP', 'Trombosit (TC)'];
}

/**
 * Skema: tahap => [judul, ikon, keterangan, [kode bagian => [judul bagian, [field => definisi], keterangan?]]].
 * Bagian 'umum' (identitas tindakan) disimpan bersama setiap tahap.
 */
function anSkema(): array
{
   $n = fn($label, $unit, $min, $max, $step = 'any', $extra = []) => ['tipe' => 'number', 'label' => $label, 'unit' => $unit, 'min' => $min, 'max' => $max, 'step' => $step] + $extra;
   $ta = fn($label, $ph = '', $extra = []) => ['tipe' => 'textarea', 'label' => $label, 'ph' => $ph] + $extra;
   $tx = fn($label, $ph = '', $extra = []) => ['tipe' => 'text', 'label' => $label, 'ph' => $ph, 'max' => 255] + $extra;
   $sel = fn($label, $opsi, $extra = []) => ['tipe' => 'select', 'label' => $label, 'opsi' => $opsi] + $extra;
   $rad = fn($label, $opsi, $extra = []) => ['tipe' => 'radio', 'label' => $label, 'opsi' => $opsi] + $extra;
   $jam = fn($label, $extra = []) => ['tipe' => 'time', 'label' => $label] + $extra;
   $chk = fn($label, $opsi, $extra = []) => ['tipe' => 'checks', 'label' => $label, 'opsi' => $opsi] + $extra;
   $kes = ['Compos mentis', 'Apatis', 'Somnolen', 'Sopor', 'Koma'];
   $ttv = fn($p, $lebar = 2) => [
      $p . 'td_sistol' => $n('TD sistolik', 'mmHg', 30, 300, '1', ['lebar' => $lebar]),
      $p . 'td_diastol' => $n('TD diastolik', 'mmHg', 10, 200, '1', ['lebar' => $lebar]),
      $p . 'nadi' => $n('Nadi', 'x/mnt', 20, 250, '1', ['lebar' => $lebar]),
      $p . 'rr' => $n('Respirasi', 'x/mnt', 4, 80, '1', ['lebar' => $lebar]),
      $p . 'suhu' => $n('Suhu', '°C', 30, 43, 'any', ['lebar' => $lebar]),
      $p . 'spo2' => $n('SpO₂', '%', 40, 100, '1', ['lebar' => $lebar]),
   ];
   $kolomMonitor = [
      'jam' => ['Jam', 'time'], 'sistol' => ['Sistol', 'number', [30, 300]], 'diastol' => ['Diastol', 'number', [10, 200]],
      'nadi' => ['Nadi', 'number', [20, 250]], 'spo2' => ['SpO₂', 'number', [40, 100]], 'rr' => ['RR', 'number', [4, 80]],
   ];

   return [
      'umum' => ['Identitas Tindakan', 'ti-id', 'Diisi sekali, berlaku untuk semua tahap.', [
         'U' => ['Identitas tindakan', [
            'tanggal_tindakan' => ['tipe' => 'date', 'label' => 'Tanggal tindakan', 'wajib' => true, 'lebar' => 3],
            'kategori' => $sel('Kategori operasi', anKategoriOperasi(), ['wajib' => true, 'lebar' => 3]),
            'sifat' => $sel('Sifat operasi', ['Elektif', 'Urgen', 'Darurat (cito)'], ['lebar' => 2]),
            'ruang' => $tx('Ruang / kamar operasi', 'mis. OK 1', ['lebar' => 4]),
            'tindakan' => $tx('Rencana tindakan / operasi', 'mis. SC + MOW, Laparotomi eksplorasi', ['wajib' => true, 'lebar' => 6]),
            'diagnosis_pra' => $tx('Diagnosis pra-bedah', '', ['lebar' => 6]),
            'dokter_operator' => $tx('Dokter operator', '', ['lebar' => 4, 'saran' => 'dokter']),
            'dokter_anestesi' => $tx('Dokter anestesi', '', ['wajib' => true, 'lebar' => 4, 'saran' => 'dokter']),
            'penata_anestesi' => $tx('Penata / perawat anestesi', '', ['lebar' => 4]),
         ]],
      ]],

      'pra' => ['Pra-Anestesi', 'ti-stethoscope', 'Asesmen pra-anestesi & pra-sedasi: dilakukan sebelum hari tindakan (elektif) atau sesaat sebelum tindakan (darurat).', [
         'A' => ['Anamnesis', [
            'tanggal_pra' => ['tipe' => 'date', 'label' => 'Tanggal asesmen', 'lebar' => 3, 'wajib_selesai' => true],
            'jam_pra' => $jam('Jam', ['lebar' => 2]),
            'sumber_anamnesis' => $sel('Sumber anamnesis', ['Autoanamnesis', 'Alloanamnesis', 'Auto & allo'], ['lebar' => 3]),
            'keluhan_pra' => $ta('Keluhan / indikasi operasi', '', ['lebar' => 12, 'baris' => 2]),
            'riwayat_penyakit' => $chk('Riwayat penyakit', ['Tidak ada', 'Hipertensi', 'Diabetes melitus', 'Asma', 'PPOK', 'Penyakit jantung', 'Stroke', 'Penyakit ginjal', 'Penyakit hati', 'Kejang / epilepsi', 'Tuberkulosis', 'Gangguan pembekuan darah', 'Gangguan tiroid', 'OSA / mendengkur berat']),
            'riwayat_penyakit_lain' => $tx('Penyakit lain / keterangan', '', ['lebar' => 12]),
            'riwayat_operasi' => $ta('Riwayat operasi sebelumnya', 'Jenis operasi, tahun', ['lebar' => 6, 'baris' => 2]),
            'riwayat_anestesi' => $sel('Riwayat anestesi', ['Belum pernah', 'Pernah – tanpa masalah', 'Pernah – ada komplikasi'], ['lebar' => 6]),
            'komplikasi_anestesi_dulu' => $chk('Komplikasi anestesi sebelumnya (pasien / keluarga)', ['Mual-muntah pasca operasi', 'Sulit intubasi', 'Alergi obat anestesi', 'Bangun lambat', 'Hipertermia maligna', 'Nyeri kepala pasca spinal']),
            'alergi' => $tx('Alergi obat / makanan / lateks', 'Tulis "Tidak ada" bila tidak ada', ['lebar' => 6, 'wajib_selesai' => true]),
            'obat_rutin' => $tx('Obat yang sedang dikonsumsi', 'termasuk antikoagulan / antiplatelet / herbal', ['lebar' => 6]),
            'kebiasaan' => $chk('Kebiasaan', ['Merokok', 'Alkohol', 'Obat terlarang']),
            'puasa_padat' => $n('Puasa makanan padat', 'jam', 0, 72, 'any', ['lebar' => 3]),
            'puasa_cair' => $n('Puasa cairan jernih', 'jam', 0, 72, 'any', ['lebar' => 3]),
            'gigi' => $chk('Gigi', ['Normal', 'Gigi palsu', 'Gigi goyang', 'Kawat gigi'], ['lebar' => 6]),
         ]],
         'O' => ['Data obstetri (SC / pasien hamil)', [
            'gpa' => $tx('G P A', 'mis. G2P1A0', ['lebar' => 3, 'max' => 30]),
            'usia_kehamilan' => $n('Usia kehamilan', 'minggu', 4, 45, 'any', ['lebar' => 3]),
            'jumlah_janin' => $sel('Janin', ['Tunggal', 'Gemelli', 'Triplet / lebih'], ['lebar' => 3]),
            'preeklamsia' => $sel('Preeklamsia', ['Tidak', 'Preeklamsia', 'Preeklamsia berat', 'Eklamsia', 'Sindrom HELLP'], ['lebar' => 3]),
            'indikasi_sc' => $tx('Indikasi SC', 'mis. bekas SC 2x, gawat janin, letak lintang', ['lebar' => 8]),
            'riwayat_sc' => $n('Riwayat SC sebelumnya', 'kali', 0, 10, '1', ['lebar' => 4]),
         ], 'Isi bila operasi SC atau pasien sedang hamil.'],
         'B' => ['Pemeriksaan fisik', [
            'bb' => $n('Berat badan', 'kg', 0.3, 350, 'any', ['lebar' => 2]),
            'tb' => $n('Tinggi badan', 'cm', 20, 250, 'any', ['lebar' => 2]),
            'imt' => ['tipe' => 'calc', 'label' => 'IMT', 'unit' => 'kg/m²', 'lebar' => 2],
            'kesadaran' => $sel('Kesadaran', $kes, ['lebar' => 3]),
            'gcs' => $n('GCS', '', 3, 15, '1', ['lebar' => 3]),
         ] + $ttv('') + [
            'b1' => $tx('B1 – Breath (napas)', 'jalan napas, suara napas, ronki/wheezing', ['lebar' => 6]),
            'b2' => $tx('B2 – Blood (sirkulasi)', 'akral, CRT, bunyi jantung, edema', ['lebar' => 6]),
            'b3' => $tx('B3 – Brain (neurologis)', 'GCS, pupil, defisit neurologis', ['lebar' => 6]),
            'b4' => $tx('B4 – Bladder (perkemihan)', 'BAK, kateter, produksi urin', ['lebar' => 6]),
            'b5' => $tx('B5 – Bowel (pencernaan)', 'distensi, bising usus, mual/muntah', ['lebar' => 6]),
            'b6' => $tx('B6 – Bone (muskuloskeletal & kulit)', 'deformitas tulang belakang, infeksi lokasi tusukan', ['lebar' => 6]),
         ]],
         'C' => ['Penilaian jalan napas', [
            'mallampati' => $sel('Mallampati', ['I', 'II', 'III', 'IV'], ['lebar' => 2, 'wajib_selesai' => true]),
            'buka_mulut' => $sel('Buka mulut', ['≥ 3 jari', '< 3 jari'], ['lebar' => 2]),
            'tiromental' => $sel('Jarak tiromental', ['≥ 6 cm', '< 6 cm'], ['lebar' => 2]),
            'gerak_leher' => $sel('Gerak leher', ['Bebas', 'Terbatas'], ['lebar' => 2]),
            'leher_pendek' => $rad('Leher pendek / obesitas', anYaTidak(), ['lebar' => 2]),
            'janggut_massa' => $rad('Massa / trauma wajah-leher', anYaTidak(), ['lebar' => 2]),
            'prediksi_sulit' => $sel('Prediksi jalan napas sulit', ['Tidak', 'Sulit ventilasi', 'Sulit intubasi', 'Sulit ventilasi & intubasi'], ['lebar' => 4, 'wajib_selesai' => true]),
            'risiko_aspirasi' => $rad('Risiko aspirasi (lambung penuh, hamil, ileus)', anYaTidak(), ['lebar' => 4]),
            'catatan_jalan_napas' => $tx('Catatan', '', ['lebar' => 4]),
         ]],
         'D' => ['Pemeriksaan penunjang', [
            'lab_hb' => $n('Hemoglobin', 'g/dL', 1, 25, 'any', ['lebar' => 2]),
            'lab_ht' => $n('Hematokrit', '%', 5, 75, 'any', ['lebar' => 2]),
            'lab_leukosit' => $n('Leukosit', '10³/µL', 0, 200, 'any', ['lebar' => 2]),
            'lab_trombosit' => $n('Trombosit', '10³/µL', 0, 2000, 'any', ['lebar' => 2]),
            'lab_gds' => $n('Gula darah sewaktu', 'mg/dL', 10, 1500, 'any', ['lebar' => 2]),
            'lab_ureum' => $n('Ureum', 'mg/dL', 0, 500, 'any', ['lebar' => 2]),
            'lab_kreatinin' => $n('Kreatinin', 'mg/dL', 0, 30, 'any', ['lebar' => 2]),
            'lab_pt' => $n('PT', 'detik', 0, 200, 'any', ['lebar' => 2]),
            'lab_aptt' => $n('APTT', 'detik', 0, 300, 'any', ['lebar' => 2]),
            'lab_natrium' => $n('Natrium', 'mmol/L', 80, 200, 'any', ['lebar' => 2]),
            'lab_kalium' => $n('Kalium', 'mmol/L', 1, 12, 'any', ['lebar' => 2]),
            'lab_hbsag' => $sel('HBsAg', ['Non-reaktif', 'Reaktif', 'Belum diperiksa'], ['lebar' => 2]),
            'golongan_darah' => $sel('Golongan darah', ['A', 'B', 'AB', 'O'], ['lebar' => 2]),
            'rhesus' => $sel('Rhesus', ['Positif', 'Negatif'], ['lebar' => 2]),
            'ekg' => $tx('EKG', 'mis. sinus rhythm, HR 88', ['lebar' => 4]),
            'rontgen' => $tx('Foto toraks', '', ['lebar' => 4]),
            'penunjang_lain' => $tx('Penunjang lain / konsultasi', 'mis. konsul penyakit dalam / jantung', ['lebar' => 12]),
         ]],
         'E' => ['Kesimpulan & rencana anestesi', [
            'asa' => $sel('Status fisik ASA', ['ASA I', 'ASA II', 'ASA III', 'ASA IV', 'ASA V', 'ASA VI'], ['lebar' => 3, 'wajib_selesai' => true]),
            'asa_e' => $rad('Emergensi (E)', anYaTidak(), ['lebar' => 3]),
            'rencana_teknik' => $sel('Rencana teknik anestesi', anTeknik(), ['lebar' => 3, 'wajib_selesai' => true]),
            'teknik_alternatif' => $sel('Teknik alternatif', anTeknik(), ['lebar' => 3]),
            'premedikasi' => $tx('Premedikasi', 'obat, dosis, rute, jam', ['lebar' => 6]),
            'persiapan' => $chk('Persiapan', ['Puasa sesuai instruksi', 'Pasang infus', 'Darah tersedia', 'Konsul spesialis lain', 'Lepas perhiasan / gigi palsu', 'Profilaksis antibiotik', 'Profilaksis aspirasi']),
            'darah_disiapkan' => $tx('Darah disiapkan', 'mis. PRC 2 kolf', ['lebar' => 4]),
            'rencana_pasca' => $sel('Rencana perawatan pasca anestesi', ['Ruang pulih → bangsal', 'ICU / HCU', 'Rawat jalan (one day care)'], ['lebar' => 4]),
            'manajemen_nyeri' => $tx('Rencana manajemen nyeri', 'mis. analgetik IV terjadwal, epidural analgesia', ['lebar' => 4]),
            'kelayakan' => $sel('Kesimpulan', ['Layak anestesi', 'Layak dengan catatan / optimasi', 'Ditunda', 'Tidak layak'], ['lebar' => 4, 'wajib_selesai' => true]),
            'catatan_pra' => $tx('Catatan / alasan ditunda', '', ['lebar' => 8]),
         ]],
      ]],

      'izin' => ['Persetujuan', 'ti-file-certificate', 'Edukasi & persetujuan tindakan anestesi/sedasi oleh pasien atau wali. Tanda tangan dibubuhkan pada lembar cetak.', [
         'P' => ['Edukasi & persetujuan tindakan anestesi', [
            'tanggal_izin' => ['tipe' => 'date', 'label' => 'Tanggal', 'lebar' => 3, 'wajib_selesai' => true],
            'jam_izin' => $jam('Jam', ['lebar' => 2]),
            'pemberi_info' => $tx('Pemberi informasi (dokter)', '', ['lebar' => 7, 'wajib_selesai' => true, 'saran' => 'dokter']),
            'edukasi' => $chk('Informasi yang telah dijelaskan', ['Diagnosis & kondisi pasien', 'Jenis & teknik anestesi', 'Tujuan & manfaat', 'Risiko & komplikasi', 'Alternatif teknik anestesi', 'Prognosis', 'Puasa sebelum anestesi', 'Penanganan nyeri pasca operasi', 'Kemungkinan transfusi darah', 'Kemungkinan perawatan ICU'], ['wajib_selesai' => true]),
            'penerima_info' => $tx('Penerima informasi / pemberi persetujuan', '', ['lebar' => 5, 'wajib_selesai' => true]),
            'hubungan' => $sel('Hubungan dengan pasien', ['Pasien sendiri', 'Suami', 'Istri', 'Ayah', 'Ibu', 'Anak', 'Saudara kandung', 'Wali lainnya'], ['lebar' => 3, 'wajib_selesai' => true]),
            'keputusan' => $rad('Keputusan', ['Setuju', 'Menolak'], ['lebar' => 4, 'wajib_selesai' => true]),
            'teknik_disetujui' => $sel('Teknik yang disetujui', anTeknik(), ['lebar' => 4]),
            'saksi_1' => $tx('Saksi 1 (keluarga)', '', ['lebar' => 4]),
            'saksi_2' => $tx('Saksi 2 (petugas)', '', ['lebar' => 4]),
            'catatan_izin' => $tx('Catatan (mis. alasan menolak)', '', ['lebar' => 12]),
         ]],
      ]],

      'induksi' => ['Pra-Induksi', 'ti-clipboard-check', 'Re-evaluasi sesaat sebelum induksi di kamar operasi + Sign In (WHO Surgical Safety Checklist) bersama perawat.', [
         'R' => ['Asesmen pra-induksi', [
            'jam_pra_induksi' => $jam('Jam re-evaluasi', ['lebar' => 2, 'wajib_selesai' => true]),
            'pi_kesadaran' => $sel('Kesadaran', $kes, ['lebar' => 3]),
         ] + $ttv('pi_', 2) + [
            'perubahan_kondisi' => $rad('Perubahan kondisi sejak asesmen pra-anestesi', ['Tidak ada', 'Ada'], ['lebar' => 5, 'wajib_selesai' => true]),
            'perubahan_ket' => $tx('Keterangan perubahan', '', ['lebar' => 7]),
            'puasa_konfirmasi' => $rad('Puasa sesuai instruksi', ['Ya', 'Tidak'], ['lebar' => 3]),
            'akses_iv' => $tx('Akses intravena', 'mis. IV kateter 18G tangan kiri', ['lebar' => 5]),
            'teknik_final' => $sel('Teknik anestesi yang dilakukan', anTeknik(), ['lebar' => 4, 'wajib_selesai' => true]),
         ]],
         'S' => ['Sign In (sebelum induksi)', [
            'sign_in' => $chk('Dikonfirmasi bersama tim', ['Identitas pasien', 'Lokasi operasi ditandai', 'Prosedur / tindakan', 'Persetujuan tindakan (inform consent)', 'Mesin & obat anestesi telah dicek lengkap', 'Pulse oksimeter terpasang & berfungsi', 'Suction siap', 'Obat & alat emergensi tersedia'], ['wajib_selesai' => true]),
            'si_alergi' => $rad('Riwayat alergi', ['Tidak ada', 'Ada'], ['lebar' => 4]),
            'si_jalan_napas' => $rad('Risiko jalan napas sulit / aspirasi', ['Tidak', 'Ya – alat & bantuan tersedia'], ['lebar' => 4]),
            'si_perdarahan' => $rad('Risiko perdarahan > 500 mL (7 mL/kg pada anak)', ['Tidak', 'Ya – akses IV & cairan/darah tersedia'], ['lebar' => 4]),
            'jam_sign_in' => $jam('Jam sign in', ['lebar' => 3]),
            'perawat_sirkuler' => $tx('Perawat sirkuler', '', ['lebar' => 5]),
         ]],
      ]],

      'intra' => ['Durante Operasi', 'ti-heart-rate-monitor', 'Laporan anestesi selama operasi: teknik, obat, cairan, pemantauan hemodinamik dan kejadian penting.', [
         'W' => ['Waktu & posisi', [
            'jam_mulai_anestesi' => $jam('Mulai anestesi', ['lebar' => 2, 'wajib_selesai' => true]),
            'jam_mulai_operasi' => $jam('Mulai operasi (insisi)', ['lebar' => 2]),
            'jam_selesai_operasi' => $jam('Selesai operasi', ['lebar' => 2]),
            'jam_selesai_anestesi' => $jam('Selesai anestesi', ['lebar' => 2, 'wajib_selesai' => true]),
            'lama_anestesi' => ['tipe' => 'calc', 'label' => 'Lama anestesi', 'lebar' => 2],
            'lama_operasi' => ['tipe' => 'calc', 'label' => 'Lama operasi', 'lebar' => 2],
            'posisi' => $sel('Posisi pasien', ['Telentang (supine)', 'Litotomi', 'Lateral kiri', 'Lateral kanan', 'Tengkurap (prone)', 'Duduk', 'Trendelenburg', 'Anti-trendelenburg'], ['lebar' => 4]),
            'monitoring_alat' => $chk('Monitoring terpasang', ['EKG', 'NIBP', 'SpO₂', 'EtCO₂', 'Suhu', 'Kateter urin', 'Arteri line', 'CVP'], ['lebar' => 8]),
         ]],
         'G' => ['Anestesi umum / sedasi', [
            'induksi' => $sel('Induksi', ['Intravena', 'Inhalasi', 'Rapid sequence induction (RSI)', 'Tidak dilakukan'], ['lebar' => 3]),
            'jalan_napas' => $sel('Pengelolaan jalan napas', ['ETT', 'LMA', 'Sungkup muka', 'Kanul nasal / O₂ sungkup', 'Trakeostomi', 'Tidak dipakai'], ['lebar' => 3]),
            'ukuran_alat' => $tx('Ukuran / jenis', 'mis. ETT non-kinking 7.0, cuff +', ['lebar' => 3]),
            'cormack' => $sel('Cormack-Lehane', ['1', '2a', '2b', '3', '4'], ['lebar' => 1]),
            'percobaan_intubasi' => $n('Percobaan', 'kali', 1, 10, '1', ['lebar' => 2]),
            'ventilasi' => $sel('Ventilasi', ['Spontan', 'Asisten', 'Kendali manual', 'Kendali mesin (ventilator)'], ['lebar' => 3]),
            'setting_ventilator' => $tx('Setting ventilator', 'mis. VC, VT 450, RR 12, PEEP 5, FiO₂ 50%', ['lebar' => 5]),
            'agen_inhalasi' => $sel('Agen inhalasi', ['Tidak ada', 'Sevofluran', 'Isofluran', 'Desfluran', 'Halotan'], ['lebar' => 2]),
            'gas_pembawa' => $tx('O₂ / N₂O / udara', 'mis. O₂ 2 L + air 2 L', ['lebar' => 2]),
         ], 'Isi bila teknik anestesi umum atau sedasi.'],
         'L' => ['Anestesi regional', [
            'regional_posisi' => $sel('Posisi penusukan', ['Duduk', 'Lateral kiri', 'Lateral kanan'], ['lebar' => 2]),
            'regional_lokasi' => $tx('Lokasi tusukan', 'mis. L3–L4 median', ['lebar' => 2, 'max' => 60]),
            'regional_jarum' => $tx('Jarum', 'mis. Spinocan 27G', ['lebar' => 2, 'max' => 60]),
            'regional_tusukan' => $n('Jumlah tusukan', 'kali', 1, 10, '1', ['lebar' => 2]),
            'regional_lcs' => $sel('LCS', ['Jernih', 'Keruh', 'Bercampur darah', 'Tidak keluar'], ['lebar' => 2]),
            'regional_level' => $tx('Level blok sensorik', 'mis. T4', ['lebar' => 2, 'max' => 30]),
            'regional_obat' => $tx('Obat regional', 'mis. Bupivakain 0,5% heavy 10 mg + Fentanyl 25 mcg', ['lebar' => 8]),
            'regional_kateter' => $tx('Kateter epidural', 'kedalaman / ruang', ['lebar' => 4]),
            'regional_blok' => $tx('Blok saraf perifer', 'jenis blok, panduan USG/stimulator, obat & volume', ['lebar' => 12]),
         ], 'Isi bila spinal / epidural / CSE / blok saraf perifer.'],
         'M' => ['Obat-obatan', [
            'obat' => ['tipe' => 'tabel', 'label' => 'Obat yang diberikan', 'kolom' => [
               'jam' => ['Jam', 'time'], 'obat' => ['Obat', 'text', 'nama obat', 'obat'], 'dosis' => ['Dosis', 'text', 'mis. 100'],
               'satuan' => ['Satuan', 'select', ['mg', 'mcg', 'g', 'mL', 'IU', 'tetes', '%']],
               'rute' => ['Rute', 'select', ['IV', 'IM', 'SC', 'Intratekal', 'Epidural', 'Perineural', 'Inhalasi', 'Infiltrasi', 'Oral', 'Rektal']],
               'ket' => ['Keterangan', 'text'],
            ]],
         ]],
         'F' => ['Cairan, darah & keseimbangan', [
            'cairan' => ['tipe' => 'tabel', 'label' => 'Cairan / darah masuk', 'kolom' => [
               'jam' => ['Jam', 'time'], 'jenis' => ['Jenis', 'text', 'mis. Ringer laktat', 'cairan'], 'volume' => ['Volume (mL)', 'number', [0, 10000]], 'ket' => ['Keterangan', 'text'],
            ]],
            'perdarahan' => $n('Perdarahan', 'mL', 0, 20000, '1', ['lebar' => 2]),
            'urin' => $n('Urin', 'mL', 0, 10000, '1', ['lebar' => 2]),
            'cairan_lain_keluar' => $n('Keluar lain (cairan ketuban, NGT)', 'mL', 0, 10000, '1', ['lebar' => 3]),
            'total_masuk' => ['tipe' => 'calc', 'label' => 'Total masuk', 'unit' => 'mL', 'lebar' => 2],
            'total_keluar' => ['tipe' => 'calc', 'label' => 'Total keluar', 'unit' => 'mL', 'lebar' => 2],
            'balans' => ['tipe' => 'calc', 'label' => 'Balans cairan', 'unit' => 'mL', 'lebar' => 1],
            'ebv' => ['tipe' => 'calc', 'label' => 'Estimasi volume darah (EBV)', 'unit' => 'mL', 'lebar' => 3],
            'abl' => ['tipe' => 'calc', 'label' => 'Perdarahan maksimal diizinkan (ABL)', 'unit' => 'mL', 'lebar' => 3],
            'ht_target' => $n('Ht target (untuk ABL)', '%', 15, 45, 'any', ['lebar' => 3]),
            'persen_perdarahan' => ['tipe' => 'calc', 'label' => 'Perdarahan dari EBV', 'unit' => '%', 'lebar' => 3],
         ]],
         'K' => ['Kelahiran bayi (SC)', [
            'jam_lahir' => $jam('Jam bayi lahir', ['lebar' => 2]),
            'jk_bayi' => $sel('Jenis kelamin', ['Laki-laki', 'Perempuan'], ['lebar' => 2]),
            'bb_bayi' => $n('Berat lahir', 'gram', 200, 7000, '1', ['lebar' => 2]),
            'apgar_1' => $n('APGAR menit 1', '', 0, 10, '1', ['lebar' => 2]),
            'apgar_5' => $n('APGAR menit 5', '', 0, 10, '1', ['lebar' => 2]),
            'uterotonika' => $tx('Uterotonika', 'mis. Oksitosin 10 IU IV pelan + 20 IU drip', ['lebar' => 6]),
            'kondisi_bayi' => $tx('Kondisi bayi', 'mis. menangis kuat, dirawat gabung / perinatologi', ['lebar' => 6]),
         ], 'Isi bila operasi SC.'],
         'H' => ['Pemantauan hemodinamik', [
            'monitor_intra' => ['tipe' => 'tabel', 'label' => 'Tanda vital (tiap 5–15 menit)', 'grafik' => true, 'kolom' => $kolomMonitor + [
               'etco2' => ['EtCO₂', 'number', [0, 120]], 'ket' => ['Kejadian / tindakan', 'text'],
            ]],
         ]],
         'X' => ['Kejadian penting & akhir anestesi', [
            'komplikasi_intra' => $chk('Kejadian / komplikasi', ['Tidak ada', 'Hipotensi', 'Hipertensi', 'Bradikardia', 'Takikardia / aritmia', 'Desaturasi', 'Spasme laring / bronkus', 'Sulit intubasi', 'Aspirasi', 'Mual / muntah', 'Menggigil', 'Reaksi alergi / anafilaksis', 'Blok spinal tinggi / total', 'Konversi ke anestesi umum', 'Perdarahan masif', 'Henti jantung'], ['wajib_selesai' => true]),
            'penanganan_komplikasi' => $ta('Penanganan', '', ['lebar' => 12, 'baris' => 2]),
            'ekstubasi' => $sel('Ekstubasi', ['Sadar (awake)', 'Dalam (deep)', 'Tidak diekstubasi', 'Tidak relevan'], ['lebar' => 3]),
            'kondisi_akhir' => $sel('Kondisi akhir anestesi', ['Stabil', 'Tidak stabil'], ['lebar' => 3, 'wajib_selesai' => true]),
            'pindah_ke' => $sel('Dipindahkan ke', ['Ruang pulih (RR)', 'ICU / HCU', 'Bangsal langsung'], ['lebar' => 3, 'wajib_selesai' => true]),
            'catatan_intra' => $tx('Catatan', '', ['lebar' => 3]),
         ]],
      ]],

      'pasca' => ['Pasca Anestesi', 'ti-bed', 'Pemantauan di ruang pulih sampai memenuhi kriteria pindah, dan instruksi pasca anestesi.', [
         'Q' => ['Masuk ruang pulih', [
            'jam_masuk_rr' => $jam('Jam masuk', ['lebar' => 2, 'wajib_rr' => true]),
            'rr_kesadaran' => $sel('Kesadaran', $kes, ['lebar' => 3]),
            'rr_jalan_napas' => $sel('Jalan napas', ['Bebas, napas spontan', 'Pipa orofaring (OPA)', 'LMA', 'ETT'], ['lebar' => 4]),
            'rr_oksigen' => $tx('Oksigen', 'mis. kanul nasal 3 L/mnt', ['lebar' => 3]),
         ]],
         'N' => ['Pemantauan di ruang pulih', [
            'monitor_rr' => ['tipe' => 'tabel', 'label' => 'Tanda vital (tiap 15 menit)', 'grafik' => true, 'kolom' => $kolomMonitor + [
               'nyeri' => ['Nyeri (0–10)', 'number', [0, 10]], 'ket' => ['Keterangan', 'text'],
            ]],
         ]],
         'Z' => ['Skor pemulihan & kriteria pindah', [
            'skor_dipakai' => $sel('Skor yang dipakai', ['Aldrete (anestesi umum / sedasi)', 'Bromage (anestesi regional)', 'Steward (anak)'], ['lebar' => 4, 'wajib_rr' => true]),
            'ald_aktivitas' => $sel('Aldrete – aktivitas', ['2 – Menggerakkan 4 ekstremitas', '1 – Menggerakkan 2 ekstremitas', '0 – Tidak dapat bergerak'], ['lebar' => 4, 'grup' => 'aldrete']),
            'ald_napas' => $sel('Aldrete – pernapasan', ['2 – Napas dalam & batuk bebas', '1 – Sesak / napas terbatas', '0 – Apnea'], ['lebar' => 4, 'grup' => 'aldrete']),
            'ald_sirkulasi' => $sel('Aldrete – sirkulasi', ['2 – TD ± 20% nilai pra-anestesi', '1 – TD ± 20–49%', '0 – TD ± ≥ 50%'], ['lebar' => 4, 'grup' => 'aldrete']),
            'ald_kesadaran' => $sel('Aldrete – kesadaran', ['2 – Sadar penuh', '1 – Bangun bila dipanggil', '0 – Tidak merespons'], ['lebar' => 4, 'grup' => 'aldrete']),
            'ald_spo2' => $sel('Aldrete – SpO₂', ['2 – > 92% dengan udara ruangan', '1 – Perlu O₂ agar > 90%', '0 – < 90% walau dengan O₂'], ['lebar' => 4, 'grup' => 'aldrete']),
            'aldrete_total' => ['tipe' => 'calc', 'label' => 'Total Aldrete (pindah bila ≥ 9)', 'lebar' => 4, 'grup' => 'aldrete'],
            'bromage' => $sel('Bromage', ['0 – Gerak tungkai penuh', '1 – Tak dapat angkat tungkai lurus, lutut masih fleksi', '2 – Tak dapat fleksi lutut, kaki masih bergerak', '3 – Tak dapat menggerakkan kaki & lutut'], ['lebar' => 8, 'grup' => 'bromage']),
            'stw_kesadaran' => $sel('Steward – kesadaran', ['2 – Bangun', '1 – Respons terhadap rangsang', '0 – Tidak respons'], ['lebar' => 4, 'grup' => 'steward']),
            'stw_napas' => $sel('Steward – jalan napas', ['2 – Batuk / menangis', '1 – Jalan napas terjaga', '0 – Perlu bantuan napas'], ['lebar' => 4, 'grup' => 'steward']),
            'stw_motorik' => $sel('Steward – motorik', ['2 – Gerak bertujuan', '1 – Gerak tanpa tujuan', '0 – Tidak bergerak'], ['lebar' => 4, 'grup' => 'steward']),
            'steward_total' => ['tipe' => 'calc', 'label' => 'Total Steward (pindah bila ≥ 5)', 'lebar' => 4, 'grup' => 'steward'],
            'kriteria_pindah' => ['tipe' => 'calc', 'label' => 'Kriteria pindah', 'lebar' => 8],
            'nyeri_keluar' => $n('Nyeri saat keluar (NRS)', '', 0, 10, '1', ['lebar' => 3]),
            'mual_muntah' => $sel('Mual / muntah', ['Tidak', 'Mual', 'Muntah'], ['lebar' => 3]),
            'menggigil' => $rad('Menggigil', anYaTidak(), ['lebar' => 3]),
            'komplikasi_rr' => $tx('Komplikasi di ruang pulih', '', ['lebar' => 3]),
         ]],
         'Y' => ['Keluar ruang pulih', [
            'jam_keluar_rr' => $jam('Jam keluar', ['lebar' => 2, 'wajib_rr' => true]),
            'lama_rr' => ['tipe' => 'calc', 'label' => 'Lama di ruang pulih', 'lebar' => 2],
            'pindah_rr' => $sel('Dipindahkan ke', ['Bangsal / rawat inap', 'Ruang bersalin / nifas', 'ICU / HCU', 'Pulang (rawat jalan)'], ['lebar' => 4, 'wajib_rr' => true]),
            'serah_terima' => $tx('Diserahterimakan kepada', 'perawat ruangan', ['lebar' => 4]),
         ]],
         'I' => ['Instruksi pasca anestesi', [
            'instr_posisi' => $tx('Posisi / mobilisasi', 'mis. head up 30°, mobilisasi bertahap setelah blok hilang', ['lebar' => 6]),
            'instr_nutrisi' => $tx('Makan / minum', 'mis. minum bertahap bila sadar penuh & tidak mual', ['lebar' => 6]),
            'instr_infus' => $tx('Cairan infus', 'mis. RL 20 tpm', ['lebar' => 6]),
            'instr_oksigen' => $tx('Oksigen', '', ['lebar' => 6]),
            'instr_analgetik' => $ta('Analgetik', 'obat, dosis, rute, interval', ['lebar' => 6, 'baris' => 2]),
            'instr_obat_lain' => $ta('Obat lain (antiemetik, antibiotik, dll.)', '', ['lebar' => 6, 'baris' => 2]),
            'instr_monitor' => $tx('Pemantauan', 'mis. TTV tiap 15 mnt 1 jam pertama, lalu tiap 30 mnt', ['lebar' => 12]),
            'instr_lain' => $ta('Instruksi lain / tanda bahaya yang harus dilaporkan', '', ['lebar' => 12, 'baris' => 2]),
         ]],
      ]],
   ];
}

/** Semua field per tahap (tanpa bagian) — kunci tahap => [field => definisi]. */
function anFieldTahap(): array
{
   static $hasil = null;
   if ($hasil !== null) return $hasil;
   $hasil = [];
   foreach (anSkema() as $t => [, , , $bagian]) {
      $hasil[$t] = [];
      foreach ($bagian as [, $fields]) $hasil[$t] += $fields;
   }
   return $hasil;
}

/** Angka di depan opsi skor "2 – ..." -> 2, atau null. */
function anSkor($v): ?int
{
   return is_string($v) && preg_match('/^(\d+)\s*–/u', $v, $m) ? (int) $m[1] : null;
}

/** Selisih menit antar jam HH:MM (melewati tengah malam dihitung +24 jam). */
function anMenit(string $awal, string $akhir): ?int
{
   if (!preg_match('/^\d{2}:\d{2}$/', $awal) || !preg_match('/^\d{2}:\d{2}$/', $akhir)) return null;
   [$h1, $m1] = array_map('intval', explode(':', $awal));
   [$h2, $m2] = array_map('intval', explode(':', $akhir));
   $d = ($h2 * 60 + $m2) - ($h1 * 60 + $m1);
   return $d < 0 ? $d + 1440 : $d;
}

function anDurasi(?int $menit): string
{
   if ($menit === null) return '';
   return $menit >= 60 ? intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit' : $menit . ' menit';
}

/**
 * Hitungan otomatis (versi JavaScript yang sama ada di halaman):
 * IMT, lama anestesi/operasi/ruang pulih, total cairan masuk/keluar & balans,
 * EBV (pria 75 mL/kg, wanita 65 mL/kg, anak < 12 th 80 mL/kg, bayi < 1 th 85 mL/kg),
 * ABL = EBV × (Ht awal − Ht target) / Ht awal, % perdarahan dari EBV, total Aldrete / Steward, kriteria pindah.
 */
function anHitung(array $d, string $jk, ?int $umur): array
{
   $f = fn($k) => isset($d[$k]) && $d[$k] !== '' && is_numeric($d[$k]) ? (float) $d[$k] : null;
   $bb = $f('bb');
   $tb = $f('tb');
   $d['imt'] = ($bb && $tb) ? (string) round($bb / (($tb / 100) ** 2), 1) : '';

   $d['lama_anestesi'] = anDurasi(anMenit((string) ($d['jam_mulai_anestesi'] ?? ''), (string) ($d['jam_selesai_anestesi'] ?? '')));
   $d['lama_operasi'] = anDurasi(anMenit((string) ($d['jam_mulai_operasi'] ?? ''), (string) ($d['jam_selesai_operasi'] ?? '')));
   $d['lama_rr'] = anDurasi(anMenit((string) ($d['jam_masuk_rr'] ?? ''), (string) ($d['jam_keluar_rr'] ?? '')));

   $masuk = 0.0;
   $adaMasuk = false;
   foreach ((array) ($d['cairan'] ?? []) as $r) {
      if (is_array($r) && is_numeric($r['volume'] ?? null)) { $masuk += (float) $r['volume']; $adaMasuk = true; }
   }
   $keluarList = [$f('perdarahan'), $f('urin'), $f('cairan_lain_keluar')];
   $adaKeluar = count(array_filter($keluarList, fn($x) => $x !== null)) > 0;
   $keluar = array_sum(array_map(fn($x) => $x ?? 0, $keluarList));
   $d['total_masuk'] = $adaMasuk ? (string) round($masuk) : '';
   $d['total_keluar'] = $adaKeluar ? (string) round($keluar) : '';
   $d['balans'] = ($adaMasuk || $adaKeluar) ? (($masuk - $keluar) > 0 ? '+' : '') . round($masuk - $keluar) : '';

   $ebv = null;
   if ($bb) {
      $perKg = ($umur !== null && $umur < 1) ? 85 : (($umur !== null && $umur < 12) ? 80 : (stripos($jk, 'p') === 0 ? 65 : 75));
      $ebv = $bb * $perKg;
   }
   $d['ebv'] = $ebv ? (string) round($ebv) : '';
   $ht = $f('lab_ht');
   $target = $f('ht_target');
   $d['abl'] = ($ebv && $ht && $target && $ht > $target) ? (string) round($ebv * ($ht - $target) / $ht) : '';
   $perd = $f('perdarahan');
   $d['persen_perdarahan'] = ($ebv && $perd !== null) ? (string) round($perd / $ebv * 100, 1) : '';

   $sum = function (array $keys) use ($d): ?int {
      $t = 0;
      foreach ($keys as $k) {
         $s = anSkor($d[$k] ?? '');
         if ($s === null) return null;
         $t += $s;
      }
      return $t;
   };
   $ald = $sum(['ald_aktivitas', 'ald_napas', 'ald_sirkulasi', 'ald_kesadaran', 'ald_spo2']);
   $stw = $sum(['stw_kesadaran', 'stw_napas', 'stw_motorik']);
   $brm = anSkor($d['bromage'] ?? '');
   $d['aldrete_total'] = $ald === null ? '' : (string) $ald;
   $d['steward_total'] = $stw === null ? '' : (string) $stw;
   $skor = (string) ($d['skor_dipakai'] ?? '');
   $kriteria = '';
   if (str_starts_with($skor, 'Aldrete') && $ald !== null) {
      $kriteria = $ald >= 9 ? "Memenuhi kriteria pindah (Aldrete $ald ≥ 9)" : "Belum memenuhi kriteria pindah (Aldrete $ald < 9)";
   } elseif (str_starts_with($skor, 'Bromage') && $brm !== null) {
      $kriteria = $brm <= 2 ? "Memenuhi kriteria pindah (Bromage $brm ≤ 2)" : "Belum memenuhi kriteria pindah (Bromage $brm = 3)";
   } elseif (str_starts_with($skor, 'Steward') && $stw !== null) {
      $kriteria = $stw >= 5 ? "Memenuhi kriteria pindah (Steward $stw ≥ 5)" : "Belum memenuhi kriteria pindah (Steward $stw < 5)";
   }
   $d['kriteria_pindah'] = $kriteria;
   return $d;
}

/** Tahap yang wajib selesai agar rekam anestesi lengkap. Bila pra-anestesi menyimpulkan ditunda / tidak layak: cukup pra. */
function anTahapWajib(array $d): array
{
   return in_array($d['kelayakan'] ?? '', ['Ditunda', 'Tidak layak'], true) ? ['pra'] : AN_TAHAP_URUT;
}
