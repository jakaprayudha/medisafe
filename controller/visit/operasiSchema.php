<?php
/**
 * Definisi RME Operasi (pembedahan) — dipakai bersama oleh halaman (module/admin/operasi), controller
 * (controller/visit/operasiController.php) dan cetakan (module/admin/print/formulir_operasi.php).
 *
 * 1 rekam operasi = 1 tindakan pembedahan dalam satu kunjungan (mis. SC, appendektomi, herniorafi), dapat dihubungkan
 * ke rekam anestesi (RME Anestesi) tindakan yang sama. Diisi bertahap:
 *   pra       Asesmen pra-bedah oleh dokter operator (indikasi, rencana, penandaan lokasi, persiapan darah)
 *   izin      Persetujuan tindakan kedokteran (pembedahan)
 *   persiapan Checklist persiapan & serah terima pasien ruang rawat -> kamar operasi
 *   timeout   Time Out sebelum insisi (WHO Surgical Safety Checklist) — Sign In ada di RME Anestesi
 *   laporan   Laporan operasi: tim, waktu, diagnosis pasca bedah, uraian, temuan, perdarahan, implan, spesimen, data bayi (SC)
 *   signout   Hitung kasa/jarum/instrumen, Sign Out dan instruksi pasca bedah
 * Acuan isi: Permenkes 290/2008 (persetujuan tindakan kedokteran), WHO Surgical Safety Checklist, standar akreditasi
 * (SNARS/STARKES bab Pelayanan Anestesi & Bedah). Tipe field sama dengan anestesiSchema.php, ditambah
 * 'pilih' (pilihan dinamis, opsi diisi halaman; divalidasi controller).
 */
require_once __DIR__ . '/anestesiSchema.php';

const OP_TAHAP_URUT = ['pra', 'izin', 'persiapan', 'timeout', 'laporan', 'signout'];

/** Item Sign Out yang harus dikonfirmasi seluruhnya. */
function opSignOutWajib(): array
{
   return ['Nama prosedur dikonfirmasi & dicatat', 'Jumlah kasa, jarum & instrumen lengkap', 'Spesimen diberi label (nama pasien & asal jaringan)', 'Masalah peralatan telah dicatat', 'Perhatian utama pemulihan disampaikan tim'];
}

/** Item Time Out yang harus dikonfirmasi seluruhnya. */
function opTimeOutWajib(): array
{
   return ['Anggota tim memperkenalkan nama & peran', 'Konfirmasi identitas pasien', 'Konfirmasi prosedur', 'Konfirmasi lokasi insisi'];
}

/** Item Sign In bila operasi tanpa rekam anestesi (anestesi lokal oleh operator). */
function opSignInWajib(): array
{
   return ['Identitas pasien', 'Lokasi operasi ditandai', 'Prosedur / tindakan', 'Persetujuan tindakan (inform consent)', 'Riwayat alergi ditanyakan'];
}

/** Saran nama tindakan (datalist, tetap boleh diketik bebas). */
function opSaranTindakan(): array
{
   return [
      'Sectio caesarea (SC)', 'SC + MOW', 'Histerektomi', 'Kistektomi', 'Kuretase', 'Laparotomi eksplorasi', 'Appendektomi',
      'Herniorafi / hernioplasti', 'Kolesistektomi', 'Eksisi tumor jinak', 'Debridement', 'Hecting / repair luka',
      'Insisi & drainase abses', 'Sirkumsisi', 'Hemoroidektomi', 'Tonsilektomi', 'ORIF', 'Ekstraksi katarak', 'Odontektomi',
   ];
}

/**
 * Skema: tahap => [judul, ikon, keterangan, [kode bagian => [judul bagian, [field => definisi], keterangan?]]].
 * Kunci field yang sama dengan rekam anestesi (mis. gpa, jam_mulai_operasi, perdarahan, jam_lahir) diisi awal dari rekam
 * anestesi yang dihubungkan.
 */
function opSkema(): array
{
   $n = fn($label, $unit, $min, $max, $step = 'any', $extra = []) => ['tipe' => 'number', 'label' => $label, 'unit' => $unit, 'min' => $min, 'max' => $max, 'step' => $step] + $extra;
   $ta = fn($label, $ph = '', $extra = []) => ['tipe' => 'textarea', 'label' => $label, 'ph' => $ph] + $extra;
   $tx = fn($label, $ph = '', $extra = []) => ['tipe' => 'text', 'label' => $label, 'ph' => $ph, 'max' => 255] + $extra;
   $sel = fn($label, $opsi, $extra = []) => ['tipe' => 'select', 'label' => $label, 'opsi' => $opsi] + $extra;
   $rad = fn($label, $opsi, $extra = []) => ['tipe' => 'radio', 'label' => $label, 'opsi' => $opsi] + $extra;
   $jam = fn($label, $extra = []) => ['tipe' => 'time', 'label' => $label] + $extra;
   $tgl = fn($label, $extra = []) => ['tipe' => 'date', 'label' => $label] + $extra;
   $chk = fn($label, $opsi, $extra = []) => ['tipe' => 'checks', 'label' => $label, 'opsi' => $opsi] + $extra;
   $calc = fn($label, $extra = []) => ['tipe' => 'calc', 'label' => $label] + $extra;
   $kes = ['Compos mentis', 'Apatis', 'Somnolen', 'Sopor', 'Koma'];

   return [
      'umum' => ['Identitas Tindakan', 'ti-id', 'Diisi sekali, berlaku untuk semua tahap.', [
         'U' => ['Identitas tindakan', [
            'tanggal_tindakan' => $tgl('Tanggal tindakan', ['wajib' => true, 'lebar' => 3]),
            'kategori' => $sel('Kategori operasi', anKategoriOperasi(), ['wajib' => true, 'lebar' => 3]),
            'sifat' => $sel('Sifat operasi', ['Elektif', 'Urgen', 'Darurat (cito)'], ['lebar' => 2]),
            'ruang' => $tx('Ruang / kamar operasi', 'mis. OK 1', ['lebar' => 4]),
            'tindakan' => $tx('Rencana tindakan / operasi', 'mis. SC + MOW, Appendektomi', ['wajib' => true, 'lebar' => 6, 'saran' => 'tindakan']),
            'diagnosis_pra' => $tx('Diagnosis pra-bedah', '', ['lebar' => 6, 'wajib' => true]),
            'dokter_operator' => $tx('Dokter operator', '', ['wajib' => true, 'lebar' => 4, 'saran' => 'dokter']),
            'dokter_anestesi' => $tx('Dokter anestesi', 'kosongkan bila anestesi lokal oleh operator', ['lebar' => 4, 'saran' => 'dokter']),
            'teknik_anestesi' => $sel('Jenis anestesi', anTeknik(), ['lebar' => 4]),
            'id_anestesi' => ['tipe' => 'pilih', 'label' => 'Rekam anestesi terkait', 'kosong' => '— Tidak dihubungkan (anestesi lokal / tanpa rekam anestesi) —', 'lebar' => 12],
         ]],
      ]],

      'pra' => ['Asesmen Pra-Bedah', 'ti-stethoscope', 'Asesmen oleh dokter operator sebelum operasi: indikasi, rencana tindakan, penandaan lokasi dan persiapan.', [
         'A' => ['Anamnesis & pemeriksaan', [
            'tanggal_pra' => $tgl('Tanggal asesmen', ['lebar' => 3, 'wajib_selesai' => true]),
            'jam_pra' => $jam('Jam', ['lebar' => 2]),
            'keluhan' => $ta('Keluhan utama & riwayat penyakit sekarang', '', ['baris' => 2, 'wajib_selesai' => true]),
            'riwayat_penyakit' => $tx('Riwayat penyakit dahulu / penyerta', 'mis. hipertensi terkontrol, DM tipe 2', ['lebar' => 6]),
            'obat_rutin' => $tx('Obat yang sedang dikonsumsi', 'mis. antikoagulan / antiplatelet dihentikan sejak …', ['lebar' => 6]),
            'alergi' => $tx('Alergi', 'tulis "Tidak ada" bila tidak ada', ['lebar' => 6, 'wajib_selesai' => true]),
            'riwayat_operasi' => $tx('Riwayat operasi sebelumnya', '', ['lebar' => 6]),
            'pemeriksaan_fisik' => $ta('Pemeriksaan fisik umum', 'Keadaan umum, tanda vital, kepala-leher, thoraks, abdomen, ekstremitas', ['lebar' => 6, 'baris' => 3]),
            'status_lokalis' => $ta('Status lokalis', 'Lokasi, inspeksi, palpasi, perkusi, auskultasi', ['lebar' => 6, 'baris' => 3]),
            'penunjang' => $ta('Hasil pemeriksaan penunjang', 'Laboratorium, radiologi, USG, EKG', ['baris' => 2]),
         ]],
         'O' => ['Data obstetri', [
            'gpa' => $tx('G P A', 'mis. G2P1A0', ['lebar' => 3, 'max' => 30]),
            'usia_kehamilan' => $n('Usia kehamilan', 'minggu', 4, 45, 'any', ['lebar' => 3]),
            'djj' => $n('DJJ', 'x/mnt', 40, 220, '1', ['lebar' => 3]),
            'presentasi' => $sel('Presentasi janin', ['Kepala', 'Bokong (sungsang)', 'Lintang', 'Ganda (gemelli)', 'Belum diketahui'], ['lebar' => 3]),
            'taksiran_berat_janin' => $n('Taksiran berat janin', 'gram', 300, 7000, '1', ['lebar' => 3]),
            'indikasi_sc' => $tx('Indikasi SC', 'mis. bekas SC 2x, gawat janin, letak lintang', ['lebar' => 9]),
         ], 'Isi bila operasi SC / obstetri.'],
         'B' => ['Rencana pembedahan', [
            'indikasi_operasi' => $ta('Indikasi operasi', '', ['baris' => 2, 'wajib_selesai' => true]),
            'rencana_tindakan' => $ta('Rencana tindakan & pendekatan', 'mis. laparotomi insisi Pfannenstiel; laparoskopi', ['baris' => 2]),
            'estimasi_lama' => $n('Perkiraan lama operasi', 'menit', 5, 1440, '1', ['lebar' => 3]),
            'estimasi_perdarahan' => $n('Perkiraan perdarahan', 'mL', 0, 10000, '1', ['lebar' => 3]),
            'kebutuhan_darah' => $tx('Persiapan darah', 'mis. PRC 2 kolf siap; tidak perlu', ['lebar' => 6]),
            'penandaan_lokasi' => $rad('Penandaan lokasi operasi', ['Sudah ditandai', 'Tidak perlu (organ tunggal / tanpa sisi)', 'Belum'], ['lebar' => 8, 'wajib_selesai' => true]),
            'sisi_operasi' => $sel('Sisi / lokasi', ['Kanan', 'Kiri', 'Bilateral', 'Garis tengah', 'Tidak berlaku'], ['lebar' => 4]),
            'risiko_operasi' => $ta('Risiko / penyulit yang diperkirakan', '', ['baris' => 2]),
            'rencana_rawat' => $sel('Rencana perawatan pasca operasi', ['Rawat inap', 'Rawat gabung ibu-bayi', 'ICU / HCU', 'One day care (pulang hari yang sama)'], ['lebar' => 6]),
            'konsul' => $tx('Konsultasi / pemeriksaan tambahan', 'mis. konsul penyakit dalam, kardiologi', ['lebar' => 6]),
         ]],
      ]],

      'izin' => ['Persetujuan Tindakan', 'ti-signature', 'Penjelasan & persetujuan tindakan kedokteran (pembedahan) oleh dokter operator kepada pasien / keluarga.', [
         'P' => ['Pemberian informasi', [
            'tanggal_izin' => $tgl('Tanggal', ['lebar' => 3, 'wajib_selesai' => true]),
            'jam_izin' => $jam('Jam', ['lebar' => 2]),
            'pemberi_info' => $tx('Pemberi informasi (dokter)', '', ['lebar' => 7, 'wajib_selesai' => true, 'saran' => 'dokter']),
            'info_diberikan' => $chk('Informasi yang telah dijelaskan', ['Diagnosis & dasar diagnosis', 'Tindakan yang akan dilakukan', 'Indikasi tindakan', 'Tata cara tindakan', 'Tujuan & manfaat', 'Risiko & komplikasi', 'Prognosis', 'Alternatif tindakan & risikonya', 'Perkiraan biaya'], ['wajib_selesai' => true]),
            'info_risiko' => $ta('Risiko & komplikasi yang dijelaskan', 'mis. perdarahan, infeksi luka operasi, cedera organ sekitar, risiko anestesi', ['lebar' => 6, 'baris' => 2]),
            'info_alternatif' => $ta('Alternatif tindakan', '', ['lebar' => 6, 'baris' => 2]),
            'penerima_info' => $tx('Penerima informasi / pemberi persetujuan', '', ['lebar' => 5, 'wajib_selesai' => true]),
            'hubungan' => $sel('Hubungan dengan pasien', ['Pasien sendiri', 'Suami', 'Istri', 'Ayah', 'Ibu', 'Anak', 'Saudara kandung', 'Wali lainnya'], ['lebar' => 3, 'wajib_selesai' => true]),
            'keputusan' => $rad('Keputusan', ['Setuju', 'Menolak'], ['lebar' => 4, 'wajib_selesai' => true]),
            'catatan_izin' => $ta('Catatan / alasan penolakan', '', ['baris' => 2]),
            'saksi_1' => $tx('Saksi 1 (keluarga)', '', ['lebar' => 6]),
            'saksi_2' => $tx('Saksi 2 (petugas)', '', ['lebar' => 6]),
         ]],
      ]],

      'persiapan' => ['Persiapan & Serah Terima', 'ti-clipboard-check', 'Checklist persiapan pra-operasi dan serah terima pasien dari ruang rawat ke kamar operasi (perawat).', [
         'C' => ['Checklist persiapan', [
            'tanggal_serah' => $tgl('Tanggal', ['lebar' => 3, 'wajib_selesai' => true]),
            'jam_serah' => $jam('Jam serah terima', ['lebar' => 2, 'wajib_selesai' => true]),
            'asal_ruang' => $tx('Dari ruang', 'mis. IGD, Rawat inap Melati, VK', ['lebar' => 4]),
            'persiapan' => $chk('Persiapan yang sudah dilakukan', [
               'Identitas & gelang pasien sesuai', 'Persetujuan tindakan operasi ditandatangani', 'Persetujuan anestesi ditandatangani',
               'Lokasi operasi ditandai', 'Puasa sesuai instruksi', 'Perhiasan, gigi palsu & lensa kontak dilepas', 'Pakaian operasi',
               'Infus terpasang', 'Kateter urin terpasang', 'Persiapan kulit / cukur', 'Hasil laboratorium tersedia',
               'Hasil radiologi / USG tersedia', 'Darah tersedia / sudah dipesan', 'Antibiotik profilaksis disiapkan',
            ], ['wajib_selesai' => true]),
            'mulai_puasa' => $jam('Puasa sejak jam', ['lebar' => 3]),
            'obat_terakhir' => $tx('Obat terakhir diberikan (nama, jam)', '', ['lebar' => 9]),
         ]],
         'V' => ['Kondisi saat serah terima', [
            'kesadaran_serah' => $sel('Kesadaran', $kes, ['lebar' => 3]),
            'po_td_sistol' => $n('TD sistolik', 'mmHg', 30, 300, '1', ['lebar' => 2]),
            'po_td_diastol' => $n('TD diastolik', 'mmHg', 10, 200, '1', ['lebar' => 2]),
            'po_nadi' => $n('Nadi', 'x/mnt', 20, 250, '1', ['lebar' => 2]),
            'po_rr' => $n('Respirasi', 'x/mnt', 4, 80, '1', ['lebar' => 1]),
            'po_suhu' => $n('Suhu', '°C', 30, 43, 'any', ['lebar' => 2]),
            'catatan_serah' => $ta('Catatan khusus', 'mis. pasien cemas, gigi goyang, alat bantu', ['baris' => 2]),
            'perawat_ruangan' => $tx('Perawat yang menyerahkan', '', ['lebar' => 6, 'wajib_selesai' => true]),
            'perawat_ok' => $tx('Perawat kamar operasi yang menerima', '', ['lebar' => 6, 'wajib_selesai' => true]),
         ]],
      ]],

      'timeout' => ['Time Out', 'ti-hand-stop', 'Dilakukan seluruh tim sesaat sebelum insisi kulit (WHO Surgical Safety Checklist).', [
         'N' => ['Sign In (tanpa rekam anestesi)', [
            'sign_in_manual' => $chk('Sign In sebelum tindakan', opSignInWajib()),
            'jam_sign_in_manual' => $jam('Jam sign in', ['lebar' => 3]),
         ], 'Untuk operasi dengan anestesi lokal oleh operator. Bila ada rekam anestesi, Sign In dicatat di RME Anestesi.'],
         'T' => ['Time Out (sebelum insisi)', [
            'jam_time_out' => $jam('Jam time out', ['lebar' => 3, 'wajib_selesai' => true]),
            'time_out' => $chk('Dikonfirmasi bersama seluruh tim', opTimeOutWajib(), ['wajib_selesai' => true]),
            'antibiotik' => $rad('Antibiotik profilaksis ≤ 60 menit sebelum insisi', ['Sudah diberikan', 'Tidak diperlukan'], ['lebar' => 6, 'wajib_selesai' => true]),
            'nama_antibiotik' => $tx('Antibiotik & dosis', 'mis. Cefazolin 2 g IV', ['lebar' => 4]),
            'jam_antibiotik' => $jam('Jam pemberian', ['lebar' => 2]),
            'pencitraan' => $rad('Hasil pencitraan penting ditampilkan', ['Ditampilkan', 'Tidak diperlukan'], ['lebar' => 6]),
         ]],
         'K' => ['Antisipasi kejadian kritis', [
            'kritis_operator' => $tx('Operator: langkah kritis / tidak rutin, lama operasi, antisipasi perdarahan', '', ['lebar' => 12]),
            'kritis_anestesi' => $tx('Anestesi: perhatian khusus pada pasien', '', ['lebar' => 12]),
            'sterilitas' => $rad('Perawat: sterilitas (indikator) telah dikonfirmasi', ['Ya', 'Bermasalah'], ['lebar' => 6, 'wajib_selesai' => true]),
            'masalah_alat' => $tx('Masalah peralatan / hal lain', '', ['lebar' => 6]),
         ]],
      ]],

      'laporan' => ['Laporan Operasi', 'ti-file-text', 'Ditulis dokter operator segera setelah operasi selesai.', [
         'W' => ['Tim & waktu operasi', [
            'asisten' => $tx('Asisten operator', '', ['lebar' => 4]),
            'perawat_instrumen' => $tx('Perawat instrumen', '', ['lebar' => 4]),
            'perawat_sirkuler' => $tx('Perawat sirkuler', '', ['lebar' => 4]),
            'jam_mulai_operasi' => $jam('Mulai operasi (insisi)', ['lebar' => 3, 'wajib_selesai' => true]),
            'jam_selesai_operasi' => $jam('Selesai operasi', ['lebar' => 3, 'wajib_selesai' => true]),
            'lama_operasi' => $calc('Lama operasi', ['lebar' => 3]),
         ]],
         'D' => ['Diagnosis & tindakan', [
            'diagnosis_pasca' => $tx('Diagnosis pasca bedah', '', ['lebar' => 6, 'wajib_selesai' => true]),
            'tindakan_dilakukan' => $tx('Tindakan yang dilakukan', '', ['lebar' => 6, 'wajib_selesai' => true, 'saran' => 'tindakan']),
            'jenis_operasi' => $sel('Jenis / golongan operasi', ['Kecil', 'Sedang', 'Besar', 'Khusus'], ['lebar' => 3, 'wajib_selesai' => true]),
            'klasifikasi_luka' => $sel('Klasifikasi luka operasi', ['Bersih', 'Bersih terkontaminasi', 'Terkontaminasi', 'Kotor / infeksi'], ['lebar' => 3, 'wajib_selesai' => true]),
            'posisi' => $sel('Posisi pasien', ['Supine (telentang)', 'Litotomi', 'Lateral dekubitus', 'Prone (telungkup)', 'Trendelenburg', 'Reverse Trendelenburg', 'Duduk / beach chair'], ['lebar' => 3]),
            'desinfeksi' => $sel('Desinfeksi kulit', ['Povidone iodine', 'Klorheksidin-alkohol', 'Povidone iodine + alkohol', 'Lainnya'], ['lebar' => 3]),
            'insisi' => $tx('Jenis & lokasi insisi', 'mis. Pfannenstiel, McBurney, mediana', ['lebar' => 12]),
         ]],
         'R' => ['Uraian operasi', [
            'uraian' => $ta('Uraian / jalannya operasi', 'Tulis kronologis langkah operasi', ['baris' => 10, 'max' => 10000, 'templat' => true, 'wajib_selesai' => true]),
            'temuan' => $ta('Temuan operasi', 'Organ, kelainan, ukuran, perlekatan', ['baris' => 3]),
         ]],
         'L' => ['Kelahiran bayi (SC)', [
            'jam_lahir' => $jam('Jam bayi lahir', ['lebar' => 2]),
            'jk_bayi' => $sel('Jenis kelamin', ['Laki-laki', 'Perempuan'], ['lebar' => 2]),
            'bb_bayi' => $n('Berat lahir', 'gram', 200, 7000, '1', ['lebar' => 2]),
            'pb_bayi' => $n('Panjang lahir', 'cm', 20, 65, 'any', ['lebar' => 2]),
            'apgar_1' => $n('APGAR menit 1', '', 0, 10, '1', ['lebar' => 2]),
            'apgar_5' => $n('APGAR menit 5', '', 0, 10, '1', ['lebar' => 2]),
            'ketuban' => $sel('Air ketuban', ['Jernih', 'Keruh / bercampur mekonium', 'Hijau kental', 'Berbau', 'Sudah habis'], ['lebar' => 4]),
            'plasenta' => $sel('Plasenta', ['Lahir lengkap', 'Tidak lengkap – dibersihkan', 'Perlekatan abnormal (akreta)'], ['lebar' => 4]),
            'mow' => $sel('Tubektomi (MOW)', ['Tidak', 'Ya – Pomeroy', 'Ya – metode lain'], ['lebar' => 4]),
            'kondisi_bayi' => $tx('Kondisi bayi', 'mis. menangis kuat, IMD, dirawat gabung / perinatologi', ['lebar' => 12]),
         ], 'Isi bila operasi SC.'],
         'J' => ['Perdarahan, implan & spesimen', [
            'perdarahan' => $n('Perdarahan', 'mL', 0, 20000, '1', ['lebar' => 3, 'wajib_selesai' => true]),
            'transfusi' => $tx('Transfusi', 'mis. PRC 1 kolf; tidak ada', ['lebar' => 5]),
            'drain' => $rad('Drain', ['Tidak', 'Ya'], ['lebar' => 4]),
            'drain_ket' => $tx('Jenis & lokasi drain', '', ['lebar' => 6]),
            'penutupan' => $tx('Penutupan luka / jahitan', 'mis. jahitan subkutikuler, benang absorbable 3-0', ['lebar' => 6]),
            'implan' => ['tipe' => 'tabel', 'label' => 'Implan / alat yang ditinggalkan', 'kolom' => [
               'nama' => ['Nama implan / alat', 'text', 'mis. mesh polipropilen'], 'ukuran' => ['Ukuran / tipe', 'text'],
               'jumlah' => ['Jumlah', 'number', [1, 999]], 'lot' => ['No. lot / seri', 'text'],
            ]],
            'spesimen' => $sel('Spesimen / jaringan', ['Tidak ada', 'Dikirim ke patologi anatomi', 'Dikirim ke mikrobiologi', 'Diserahkan ke keluarga', 'Dimusnahkan'], ['lebar' => 4, 'wajib_selesai' => true]),
            'spesimen_ket' => $tx('Jenis jaringan / keterangan', '', ['lebar' => 8]),
            'komplikasi' => $chk('Komplikasi durante operasi', ['Tidak ada', 'Perdarahan masif', 'Cedera organ sekitar', 'Cedera kandung kemih / ureter', 'Cedera usus', 'Henti jantung', 'Lainnya'], ['wajib_selesai' => true]),
            'komplikasi_ket' => $ta('Keterangan & penanganan komplikasi', '', ['baris' => 2]),
         ]],
      ]],

      'signout' => ['Sign Out & Instruksi', 'ti-checklist', 'Sebelum pasien keluar kamar operasi: hitung alat & bahan, Sign Out dan instruksi pasca bedah.', [
         'H' => ['Hitung kasa, jarum & instrumen', [
            'hitung_alat' => ['tipe' => 'tabel', 'label' => 'Penghitungan', 'kolom' => [
               'item' => ['Item', 'select', ['Kasa', 'Kasa besar / lap', 'Jarum', 'Pisau', 'Instrumen', 'Lainnya']],
               'awal' => ['Awal', 'number', [0, 999]], 'tambahan' => ['Tambahan', 'number', [0, 999]], 'akhir' => ['Akhir', 'number', [0, 999]],
               'ket' => ['Keterangan', 'text'],
            ]],
            'hasil_hitung' => $calc('Hasil penghitungan', ['lebar' => 6]),
            'tindakan_hitung' => $tx('Tindak lanjut bila tidak sesuai', 'mis. eksplorasi ulang, foto rontgen', ['lebar' => 6]),
         ]],
         'S' => ['Sign Out (sebelum pasien keluar kamar operasi)', [
            'sign_out' => $chk('Dikonfirmasi perawat bersama tim', opSignOutWajib(), ['wajib_selesai' => true]),
            'jam_sign_out' => $jam('Jam sign out', ['lebar' => 3, 'wajib_selesai' => true]),
            'kondisi_keluar' => $sel('Kondisi pasien keluar kamar operasi', ['Stabil', 'Tidak stabil'], ['lebar' => 4, 'wajib_selesai' => true]),
            'pindah_ke' => $sel('Dipindahkan ke', ['Ruang pulih (RR)', 'Rawat inap / bangsal', 'ICU / HCU', 'Pulang (one day care)'], ['lebar' => 5, 'wajib_selesai' => true]),
         ]],
         'I' => ['Instruksi pasca bedah', [
            'instr_pemantauan' => $ta('Pemantauan', 'mis. TTV tiap 15 menit 1 jam pertama, lalu tiap jam; perdarahan pervaginam; produksi drain', ['lebar' => 6, 'baris' => 2]),
            'instr_obat' => $ta('Terapi / obat', 'mis. Ceftriaxone 1 g/12 jam IV, Ketorolak 30 mg/8 jam IV', ['lebar' => 6, 'baris' => 2]),
            'instr_cairan' => $tx('Cairan infus', '', ['lebar' => 6]),
            'instr_diet' => $tx('Diet / minum', 'mis. minum bertahap setelah bising usus (+)', ['lebar' => 6]),
            'instr_mobilisasi' => $tx('Mobilisasi & posisi', 'mis. miring kanan-kiri 6 jam, duduk 24 jam', ['lebar' => 6]),
            'instr_luka' => $tx('Perawatan luka / drain / kateter', 'mis. ganti verband hari ke-3, aff kateter 24 jam', ['lebar' => 6]),
            'instr_lain' => $ta('Instruksi lain', 'Pemeriksaan laboratorium, kontrol, tanda bahaya', ['baris' => 2]),
         ]],
      ]],
   ];
}

/** Field per tahap (gabungan semua bagian). */
function opFieldTahap(): array
{
   static $hasil = null;
   if ($hasil !== null) return $hasil;
   $hasil = [];
   foreach (opSkema() as $t => [, , , $bagian]) {
      $hasil[$t] = [];
      foreach ($bagian as [, $fields]) $hasil[$t] += $fields;
   }
   return $hasil;
}

/**
 * Hasil penghitungan alat & bahan: '' (belum diisi), 'Sesuai', atau 'Tidak sesuai: Kasa (10 → 9), ...'.
 * Item dianggap sesuai bila awal + tambahan = akhir.
 */
function opHasilHitung(array $rows): string
{
   $beda = [];
   $ada = false;
   foreach ($rows as $r) {
      if (($r['awal'] ?? '') === '' && ($r['akhir'] ?? '') === '') continue;
      $ada = true;
      $harus = (int) ($r['awal'] ?? 0) + (int) ($r['tambahan'] ?? 0);
      $akhir = ($r['akhir'] ?? '') === '' ? null : (int) $r['akhir'];
      if ($akhir !== $harus) $beda[] = (($r['item'] ?? '') ?: 'Item') . ' (' . $harus . ' → ' . ($akhir ?? '?') . ')';
   }
   if (!$ada) return '';
   return $beda ? 'Tidak sesuai: ' . implode(', ', $beda) : 'Sesuai';
}

/** Nilai turunan (sama dengan hitung() di halaman). */
function opHitung(array $d): array
{
   $d['lama_operasi'] = rtDurasi(rtMenit((string) ($d['jam_mulai_operasi'] ?? ''), (string) ($d['jam_selesai_operasi'] ?? '')));
   $d['hasil_hitung'] = opHasilHitung((array) ($d['hitung_alat'] ?? []));
   return $d;
}

/** Tahap yang harus selesai agar rekam berstatus final: ditolak pasien -> berhenti di persetujuan. */
function opTahapWajib(array $d): array
{
   return ($d['keputusan'] ?? '') === 'Menolak' ? ['pra', 'izin'] : OP_TAHAP_URUT;
}

/** Templat uraian operasi (diisi lewat tombol "Pakai templat"; tetap harus disesuaikan). */
function opTemplatUraian(): array
{
   return [
      'sc' => "1. Pasien posisi telentang dalam anestesi spinal, dilakukan a/antisepsis lapangan operasi dan dipersempit dengan doek steril.\n2. Insisi Pfannenstiel ± 10 cm, diperdalam lapis demi lapis hingga peritoneum parietal, peritoneum dibuka.\n3. Tampak uterus gravidus sesuai usia kehamilan, plika vesikouterina diidentifikasi dan disisihkan ke bawah.\n4. Insisi segmen bawah rahim secara melintang, diperlebar secara tumpul.\n5. Bayi dilahirkan dengan meluksir kepala, jam … , jenis kelamin … , BB … g, PB … cm, APGAR …/… .\n6. Tali pusat dijepit dan dipotong, bayi diserahkan ke tim neonatus. Oksitosin diberikan.\n7. Plasenta dilahirkan … , kesan lengkap. Kavum uteri dibersihkan.\n8. SBR dijahit 2 lapis, kontrol perdarahan, perdarahan (-).\n9. Kedua adneksa dievaluasi: … . (MOW: tuba kanan & kiri diikat dan dipotong cara Pomeroy.)\n10. Kavum abdomen dibersihkan, hitung kasa & instrumen lengkap.\n11. Dinding abdomen ditutup lapis demi lapis, kulit dijahit subkutikuler.\n12. Operasi selesai. Perdarahan ± … mL, urin … mL jernih.",
      'umum' => "1. Pasien posisi … dalam anestesi … , dilakukan a/antisepsis lapangan operasi dan dipersempit dengan doek steril.\n2. Insisi … ± … cm, diperdalam lapis demi lapis hingga … .\n3. Temuan: … .\n4. Dilakukan … .\n5. Kontrol perdarahan, perdarahan (-). Lapangan operasi dicuci dengan NaCl 0,9%.\n6. Hitung kasa, jarum & instrumen lengkap.\n7. Luka operasi ditutup lapis demi lapis, kulit dijahit … .\n8. Operasi selesai. Perdarahan ± … mL.",
   ];
}
