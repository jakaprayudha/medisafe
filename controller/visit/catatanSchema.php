<?php
/**
 * Skema "catatan RME" (satu jenis = satu formulir, banyak catatan per kunjungan) untuk:
 *   asesmen_kep   Asesmen keperawatan: risiko jatuh (Morse / Humpty Dumpty), nyeri, risiko dekubitus (Braden), skrining gizi (MST)
 *   edukasi       Edukasi pasien & keluarga terintegrasi
 *   rekonsiliasi  Rekonsiliasi obat (masuk / pindah / pulang)
 *   pulang        Perencanaan pulang (discharge planning)
 *   serah_terima  Serah terima / transfer pasien (SBAR)
 * Disimpan di tabel rme_catatan (controller/visit/catatanController.php); halaman module/admin/catatan_view.php,
 * cetak module/admin/print/inc_catatan_cetak.php. Field memakai tipe rtIsi / rtField (utility/rmeTahap.php).
 *
 * Bagian: kode => ['judul', 'ket'?, 'syarat'? => [field, [nilai...]] (bagian tampil & disimpan hanya bila cocok), 'f' => fields].
 * Field calc: 'jumlah' => [field skor...] (pilihan berawalan "angka – ") atau
 *             'kategori' => ['dari' => field, 'batas' => [[nilai_min, label]...] urut naik, 'buruk' => [label...]].
 */

const RC_JENIS = ['asesmen_kep', 'edukasi', 'rekonsiliasi', 'pulang', 'serah_terima'];

/** Skor dari label pilihan "25 – Ya" -> 25; null bila bukan pilihan berskor. */
function rcSkor($v): ?int
{
   return preg_match('/^(\d+)\s*–/u', (string) $v, $m) ? (int) $m[1] : null;
}

function rcSkema(string $jenis): ?array
{
   static $cache = [];
   if (!in_array($jenis, RC_JENIS, true)) return null;
   if (isset($cache[$jenis])) return $cache[$jenis];

   $n = fn($label, $unit, $min, $max, $extra = []) => ['tipe' => 'number', 'label' => $label, 'unit' => $unit, 'min' => $min, 'max' => $max, 'step' => 'any'] + $extra;
   $ta = fn($label, $ph = '', $extra = []) => ['tipe' => 'textarea', 'label' => $label, 'ph' => $ph, 'baris' => 2] + $extra;
   $tx = fn($label, $ph = '', $extra = []) => ['tipe' => 'text', 'label' => $label, 'ph' => $ph, 'max' => 255] + $extra;
   $sel = fn($label, $opsi, $extra = []) => ['tipe' => 'select', 'label' => $label, 'opsi' => $opsi] + $extra;
   $rad = fn($label, $opsi, $extra = []) => ['tipe' => 'radio', 'label' => $label, 'opsi' => $opsi] + $extra;
   $chk = fn($label, $opsi, $extra = []) => ['tipe' => 'checks', 'label' => $label, 'opsi' => $opsi] + $extra;
   $calc = fn($label, $extra = []) => ['tipe' => 'calc', 'label' => $label] + $extra;
   $waktu = [
      'tanggal' => ['tipe' => 'date', 'label' => 'Tanggal', 'wajib' => true, 'lebar' => 2],
      'jam' => ['tipe' => 'time', 'label' => 'Jam', 'wajib' => true, 'lebar' => 2],
   ];
   $petugas = fn($label = 'Petugas', $lebar = 4) => $tx($label, 'nama & profesi', ['wajib' => true, 'lebar' => $lebar, 'saran' => 'nakes', 'max' => 100]);

   $s = match ($jenis) {
      'asesmen_kep' => [
         'judul' => 'Asesmen Keperawatan', 'singkat' => 'Asesmen keperawatan', 'ikon' => 'ti-heart-rate-monitor', 'warna' => ['#fef3c7', '#92400e'],
         'ket' => 'Risiko jatuh (Morse / Humpty Dumpty), nyeri, risiko dekubitus (Braden) dan skrining gizi (MST). Kaji ulang tiap shift / bila kondisi berubah.',
         'halaman' => 'asesmen_keperawatan', 'cetak' => 'formulir_asesmen_keperawatan',
         'ttd' => [['Perawat / bidan pengkaji', 'petugas']],
         'bagian' => [
            'U' => ['judul' => 'Pengkajian', 'f' => $waktu + [
               'jenis_asesmen' => $sel('Jenis asesmen', ['Awal masuk', 'Ulang (rutin / per shift)', 'Ulang (perubahan kondisi)', 'Ulang (pasca jatuh / tindakan)', 'Sebelum pulang'], ['wajib' => true, 'lebar' => 4]),
               'petugas' => $petugas('Perawat / bidan'),
            ]],
            'J' => ['judul' => 'Risiko jatuh', 'ket' => 'Morse untuk dewasa, Humpty Dumpty untuk anak < 18 tahun.', 'f' => [
               'skala_jatuh' => $rad('Skala', ['Morse (dewasa)', 'Humpty Dumpty (anak)', 'Tidak dikaji'], ['lebar' => 6]),
            ]],
            'M' => ['judul' => 'Morse Fall Scale', 'syarat' => ['skala_jatuh', ['Morse (dewasa)']], 'f' => [
               'mf_riwayat' => $sel('Riwayat jatuh (3 bulan terakhir)', ['0 – Tidak', '25 – Ya'], ['lebar' => 4]),
               'mf_diagnosis' => $sel('Diagnosis sekunder (> 1 diagnosis)', ['0 – Tidak', '15 – Ya'], ['lebar' => 4]),
               'mf_alat' => $sel('Alat bantu jalan', ['0 – Tidak ada / tirah baring / dibantu perawat', '15 – Kruk / tongkat / walker', '30 – Berpegangan pada perabot'], ['lebar' => 4]),
               'mf_infus' => $sel('Terpasang infus / heparin lock', ['0 – Tidak', '20 – Ya'], ['lebar' => 4]),
               'mf_gaya' => $sel('Gaya berjalan / berpindah', ['0 – Normal / tirah baring / kursi roda', '10 – Lemah', '20 – Terganggu'], ['lebar' => 4]),
               'mf_mental' => $sel('Status mental', ['0 – Sadar akan kemampuan diri', '15 – Lupa / melebih-lebihkan kemampuan'], ['lebar' => 4]),
               'mf_total' => $calc('Skor Morse', ['lebar' => 3, 'jumlah' => ['mf_riwayat', 'mf_diagnosis', 'mf_alat', 'mf_infus', 'mf_gaya', 'mf_mental']]),
               'mf_kategori' => $calc('Kategori', ['lebar' => 5, 'kategori' => ['dari' => 'mf_total', 'batas' => [[0, 'Tidak berisiko (0–24)'], [25, 'Risiko rendah (25–44)'], [45, 'Risiko tinggi (≥ 45)']], 'buruk' => ['Risiko tinggi (≥ 45)']]]),
            ]],
            'H' => ['judul' => 'Humpty Dumpty', 'syarat' => ['skala_jatuh', ['Humpty Dumpty (anak)']], 'f' => [
               'hd_umur' => $sel('Umur', ['4 – < 3 tahun', '3 – 3 s.d. < 7 tahun', '2 – 7 s.d. < 13 tahun', '1 – ≥ 13 tahun'], ['lebar' => 3]),
               'hd_jk' => $sel('Jenis kelamin', ['2 – Laki-laki', '1 – Perempuan'], ['lebar' => 3]),
               'hd_diagnosis' => $sel('Diagnosis', ['4 – Kelainan neurologi', '3 – Perubahan oksigenasi (gangguan napas, dehidrasi, anemia, anoreksia, sinkop, pusing)', '2 – Gangguan perilaku / psikiatri', '1 – Diagnosis lain'], ['lebar' => 6]),
               'hd_kognitif' => $sel('Gangguan kognitif', ['3 – Tidak menyadari keterbatasan', '2 – Lupa keterbatasan', '1 – Orientasi baik terhadap diri sendiri'], ['lebar' => 4]),
               'hd_lingkungan' => $sel('Faktor lingkungan', ['4 – Riwayat jatuh / bayi diletakkan di tempat tidur dewasa', '3 – Memakai alat bantu / bayi di boks', '2 – Pasien di tempat tidur', '1 – Di luar area perawatan'], ['lebar' => 4]),
               'hd_operasi' => $sel('Respons operasi / sedasi / anestesi', ['3 – Dalam 24 jam', '2 – Dalam 48 jam', '1 – > 48 jam / tidak ada'], ['lebar' => 4]),
               'hd_obat' => $sel('Penggunaan obat', ['3 – Bersamaan: sedatif, barbiturat, antidepresan, diuretik, narkotik', '2 – Salah satu obat di atas', '1 – Obat lain / tidak ada'], ['lebar' => 6]),
               'hd_total' => $calc('Skor Humpty Dumpty', ['lebar' => 3, 'jumlah' => ['hd_umur', 'hd_jk', 'hd_diagnosis', 'hd_kognitif', 'hd_lingkungan', 'hd_operasi', 'hd_obat']]),
               'hd_kategori' => $calc('Kategori', ['lebar' => 3, 'kategori' => ['dari' => 'hd_total', 'batas' => [[0, 'Risiko rendah (7–11)'], [12, 'Risiko tinggi (≥ 12)']], 'buruk' => ['Risiko tinggi (≥ 12)']]]),
            ]],
            'I' => ['judul' => 'Pencegahan jatuh', 'syarat' => ['skala_jatuh', ['Morse (dewasa)', 'Humpty Dumpty (anak)']], 'f' => [
               'intervensi_jatuh' => $chk('Intervensi yang dilakukan', ['Orientasi ruangan & bel panggil', 'Tempat tidur posisi rendah & roda terkunci', 'Pagar tempat tidur terpasang', 'Gelang / penanda kuning risiko jatuh', 'Alas kaki anti-licin', 'Pendampingan saat mobilisasi', 'Edukasi pasien & keluarga', 'Kaji ulang obat berisiko', 'Pemantauan tiap 1 jam']),
            ]],
            'N' => ['judul' => 'Nyeri', 'f' => [
               'ada_nyeri' => $rad('Nyeri', ['Tidak', 'Ya'], ['lebar' => 3]),
            ]],
            'P' => ['judul' => 'Pengkajian nyeri', 'syarat' => ['ada_nyeri', ['Ya']], 'f' => [
               'metode_nyeri' => $sel('Metode', ['NRS (0–10)', 'Wong-Baker FACES', 'FLACC (anak < 3 th / tidak kooperatif)', 'CPOT / BPS (pasien tidak sadar)'], ['lebar' => 4]),
               'skor_nyeri' => $n('Skor nyeri', '/ 10', 0, 10, ['lebar' => 2]),
               'nyeri_kategori' => $calc('Kategori', ['lebar' => 3, 'kategori' => ['dari' => 'skor_nyeri', 'batas' => [[0, 'Tidak nyeri'], [1, 'Nyeri ringan'], [4, 'Nyeri sedang'], [7, 'Nyeri berat']], 'buruk' => ['Nyeri berat']]]),
               'lokasi_nyeri' => $tx('Lokasi (region)', 'mis. perut kanan bawah', ['lebar' => 3]),
               'provokasi' => $tx('Pemicu (P)', 'mis. bergerak, batuk', ['lebar' => 3]),
               'kualitas_nyeri' => $sel('Kualitas (Q)', ['Tajam / ditusuk', 'Tumpul / ditekan', 'Terbakar', 'Berdenyut', 'Kram / melilit', 'Lainnya'], ['lebar' => 3]),
               'penjalaran' => $tx('Penjalaran (R)', '', ['lebar' => 3]),
               'durasi_nyeri' => $tx('Waktu / durasi (T)', 'mis. hilang timbul, ± 10 menit', ['lebar' => 3]),
               'tatalaksana_nyeri' => $chk('Tata laksana', ['Analgetik sesuai instruksi dokter', 'Kompres hangat / dingin', 'Relaksasi / napas dalam', 'Posisi nyaman', 'Distraksi', 'Lapor dokter (skor ≥ 7)']),
            ]],
            'D' => ['judul' => 'Risiko dekubitus (Braden)', 'ket' => 'Skor 6–23; makin kecil makin berisiko.', 'f' => [
               'br_sensori' => $sel('Persepsi sensori', ['1 – Terbatas sepenuhnya', '2 – Sangat terbatas', '3 – Sedikit terbatas', '4 – Tidak ada gangguan'], ['lebar' => 4]),
               'br_lembap' => $sel('Kelembapan kulit', ['1 – Selalu lembap', '2 – Sangat lembap', '3 – Kadang lembap', '4 – Jarang lembap'], ['lebar' => 4]),
               'br_aktivitas' => $sel('Aktivitas', ['1 – Tirah baring', '2 – Terbatas di kursi', '3 – Kadang berjalan', '4 – Sering berjalan'], ['lebar' => 4]),
               'br_mobilitas' => $sel('Mobilitas', ['1 – Imobilisasi total', '2 – Sangat terbatas', '3 – Sedikit terbatas', '4 – Tidak ada batasan'], ['lebar' => 4]),
               'br_nutrisi' => $sel('Nutrisi', ['1 – Sangat buruk', '2 – Kurang memadai', '3 – Memadai', '4 – Sangat baik'], ['lebar' => 4]),
               'br_gesekan' => $sel('Gesekan & pergeseran', ['1 – Bermasalah', '2 – Potensial bermasalah', '3 – Tidak ada masalah'], ['lebar' => 4]),
               'br_total' => $calc('Skor Braden', ['lebar' => 3, 'jumlah' => ['br_sensori', 'br_lembap', 'br_aktivitas', 'br_mobilitas', 'br_nutrisi', 'br_gesekan']]),
               'br_kategori' => $calc('Kategori', ['lebar' => 3, 'kategori' => ['dari' => 'br_total', 'batas' => [[0, 'Risiko sangat tinggi (≤ 9)'], [10, 'Risiko tinggi (10–12)'], [13, 'Risiko sedang (13–14)'], [15, 'Risiko rendah (15–18)'], [19, 'Tidak berisiko (≥ 19)']], 'buruk' => ['Risiko sangat tinggi (≤ 9)', 'Risiko tinggi (10–12)']]]),
               'luka_tekan' => $rad('Luka tekan saat ini', ['Tidak ada', 'Ada'], ['lebar' => 3]),
               'luka_ket' => $tx('Lokasi & derajat luka tekan', 'mis. sakrum, derajat II, 2×3 cm', ['lebar' => 3]),
               'intervensi_dekubitus' => $chk('Pencegahan dekubitus', ['Alih baring tiap 2 jam', 'Kasur antidekubitus', 'Kulit dijaga bersih & kering', 'Pelembap kulit', 'Bantalan pada tonjolan tulang', 'Optimalkan nutrisi & cairan']),
            ]],
            'G' => ['judul' => 'Skrining gizi (MST)', 'ket' => 'Skor ≥ 2: berisiko malnutrisi — rujuk ahli gizi (menu Gizi & Nutrisi).', 'f' => [
               'mst_bb' => $sel('Penurunan BB tanpa disengaja (6 bulan)', ['0 – Tidak ada', '2 – Tidak yakin', '1 – Turun 1–5 kg', '2 – Turun 6–10 kg', '3 – Turun 11–15 kg', '4 – Turun > 15 kg'], ['lebar' => 4]),
               'mst_makan' => $sel('Asupan makan berkurang karena nafsu makan turun', ['0 – Tidak', '1 – Ya'], ['lebar' => 4]),
               'mst_total' => $calc('Skor MST', ['lebar' => 2, 'jumlah' => ['mst_bb', 'mst_makan']]),
               'mst_kategori' => $calc('Kesimpulan', ['lebar' => 2, 'kategori' => ['dari' => 'mst_total', 'batas' => [[0, 'Tidak berisiko'], [2, 'Berisiko malnutrisi']], 'buruk' => ['Berisiko malnutrisi']]]),
            ]],
            'Z' => ['judul' => 'Catatan', 'f' => [
               'masalah_kep' => $ta('Masalah / diagnosis keperawatan', 'mis. Risiko jatuh; Nyeri akut b.d. agen cedera fisik', ['lebar' => 6]),
               'rencana' => $ta('Rencana / tindak lanjut', 'mis. kaji ulang nyeri 30 menit pasca analgetik; konsul gizi', ['lebar' => 6]),
            ]],
         ],
      ],

      'edukasi' => [
         'judul' => 'Edukasi Pasien & Keluarga Terintegrasi', 'singkat' => 'Edukasi', 'ikon' => 'ti-school', 'warna' => ['#dcfce7', '#166534'],
         'ket' => 'Catatan edukasi oleh dokter, perawat, bidan, apoteker, ahli gizi dan profesi lain — asesmen kebutuhan, materi, metode dan evaluasi pemahaman.',
         'halaman' => 'edukasi_pasien', 'cetak' => 'formulir_edukasi_pasien',
         'ttd' => [['Pemberi edukasi', 'petugas'], ['Penerima edukasi', 'nama_penerima']],
         'bagian' => [
            'U' => ['judul' => 'Edukasi', 'f' => $waktu + [
               'profesi' => $sel('Profesi pemberi', ['Dokter', 'Perawat', 'Bidan', 'Apoteker', 'Ahli gizi', 'Fisioterapis', 'Lainnya'], ['wajib' => true, 'lebar' => 3]),
               'petugas' => $petugas('Nama pemberi edukasi', 5),
            ]],
            'A' => ['judul' => 'Asesmen kebutuhan edukasi', 'f' => [
               'bahasa' => $sel('Bahasa', ['Indonesia', 'Daerah', 'Asing'], ['lebar' => 3]),
               'penerjemah' => $rad('Perlu penerjemah', ['Tidak', 'Ya'], ['lebar' => 3]),
               'baca_tulis' => $rad('Kemampuan baca tulis', ['Baik', 'Kurang', 'Tidak bisa'], ['lebar' => 3]),
               'kesediaan' => $rad('Kesediaan menerima', ['Bersedia', 'Tidak bersedia'], ['lebar' => 3]),
               'hambatan' => $chk('Hambatan belajar', ['Tidak ada', 'Pendengaran', 'Penglihatan', 'Kognitif', 'Fisik', 'Emosional', 'Bahasa', 'Budaya / keyakinan'], ['lebar' => 7]),
               'preferensi' => $chk('Cara belajar yang disukai', ['Lisan', 'Tulisan', 'Demonstrasi', 'Audio-visual'], ['lebar' => 5]),
            ]],
            'M' => ['judul' => 'Materi & metode', 'f' => [
               'materi' => $chk('Materi edukasi', ['Diagnosis & kondisi penyakit', 'Rencana perawatan / tindakan', 'Penggunaan obat yang aman', 'Efek samping obat', 'Diet & nutrisi', 'Manajemen nyeri', 'Penggunaan alat medis', 'Rehabilitasi / latihan', 'Pencegahan infeksi & cuci tangan', 'Pencegahan risiko jatuh', 'Perawatan di rumah', 'Tanda bahaya & kapan kembali', 'Hak & kewajiban pasien'], ['wajib' => true]),
               'uraian' => $ta('Uraian materi', 'Isi edukasi yang disampaikan', ['lebar' => 12, 'baris' => 3]),
               'metode' => $chk('Metode', ['Lisan / diskusi', 'Demonstrasi', 'Leaflet / brosur', 'Audio-visual', 'Lainnya'], ['wajib' => true, 'lebar' => 9]),
               'durasi' => $n('Durasi', 'menit', 1, 240, ['lebar' => 3]),
            ]],
            'P' => ['judul' => 'Penerima & evaluasi', 'f' => [
               'penerima' => $rad('Penerima', ['Pasien', 'Keluarga', 'Pasien & keluarga'], ['wajib' => true, 'lebar' => 5]),
               'nama_penerima' => $tx('Nama penerima', '', ['wajib' => true, 'lebar' => 4, 'max' => 100]),
               'hubungan' => $tx('Hubungan dengan pasien', 'mis. suami, anak', ['lebar' => 3, 'max' => 60]),
               'evaluasi' => $sel('Evaluasi pemahaman', ['Memahami & dapat menjelaskan ulang', 'Memahami sebagian — perlu pengulangan', 'Belum memahami — perlu edukasi ulang', 'Perlu demonstrasi ulang'], ['wajib' => true, 'lebar' => 6]),
               'rencana_ulang' => $tx('Rencana edukasi ulang', 'mis. besok pagi bersama keluarga', ['lebar' => 6]),
            ]],
         ],
      ],

      'rekonsiliasi' => [
         'judul' => 'Rekonsiliasi Obat', 'singkat' => 'Rekonsiliasi obat', 'ikon' => 'ti-pills', 'warna' => ['#ede9fe', '#5b21b6'],
         'ket' => 'Bandingkan obat yang digunakan pasien sebelumnya dengan instruksi saat ini — saat masuk, pindah ruang dan pulang — dan putuskan lanjut / ubah / stop.',
         'halaman' => 'rekonsiliasi_obat', 'cetak' => 'formulir_rekonsiliasi_obat',
         'ttd' => [['Petugas rekonsiliasi', 'petugas'], ['DPJP / dokter', 'dokter']],
         'bagian' => [
            'U' => ['judul' => 'Rekonsiliasi', 'f' => $waktu + [
               'tahap' => $sel('Saat', ['Masuk (admisi)', 'Pindah ruang / unit', 'Pulang'], ['wajib' => true, 'lebar' => 3]),
               'petugas' => $petugas('Apoteker / petugas', 3),
               'dokter' => $tx('DPJP / dokter verifikasi', '', ['lebar' => 4, 'saran' => 'nakes', 'max' => 100]),
               'alergi' => $tx('Alergi obat', 'Tidak ada / nama obat & reaksi', ['lebar' => 6]),
               'sumber_info' => $chk('Sumber informasi', ['Pasien', 'Keluarga', 'Obat yang dibawa', 'Resep / catatan sebelumnya', 'Surat rujukan / faskes lain'], ['lebar' => 6]),
            ]],
            'O' => ['judul' => 'Daftar obat', 'f' => [
               'ada_obat' => $rad('Obat yang digunakan sebelumnya', ['Ada', 'Tidak ada'], ['wajib' => true, 'lebar' => 4]),
            ]],
            'T' => ['judul' => 'Obat & keputusan', 'syarat' => ['ada_obat', ['Ada']], 'f' => [
               'obat' => ['tipe' => 'tabel', 'label' => 'Obat', 'kolom' => [
                  'nama' => ['Nama obat', 'text', 'nama & kekuatan'],
                  'dosis' => ['Dosis', 'text', 'mis. 1 tab'],
                  'frekuensi' => ['Frekuensi', 'text', 'mis. 2×1'],
                  'rute' => ['Rute', 'select', ['Oral', 'Sublingual', 'IV', 'IM', 'SC', 'Inhalasi', 'Topikal', 'Rektal', 'Tetes mata / telinga', 'Lainnya']],
                  'terakhir' => ['Terakhir diminum', 'text', 'tgl / jam'],
                  'keputusan' => ['Keputusan', 'select', ['Lanjut', 'Lanjut, ubah dosis / aturan', 'Stop', 'Tunda sementara', 'Ganti obat lain']],
                  'ket' => ['Keterangan', 'text', 'alasan / pengganti'],
               ]],
            ]],
            'Z' => ['judul' => 'Tindak lanjut', 'f' => [
               'diskrepansi' => $ta('Ketidaksesuaian & tindak lanjut', 'mis. duplikasi amlodipin dengan obat rawat inap — dikonfirmasi ke DPJP', ['lebar' => 6]),
               'catatan' => $ta('Catatan', '', ['lebar' => 6]),
            ]],
         ],
      ],

      'pulang' => [
         'judul' => 'Perencanaan Pulang (Discharge Planning)', 'singkat' => 'Perencanaan pulang', 'ikon' => 'ti-door-exit', 'warna' => ['#e0f2fe', '#075985'],
         'ket' => 'Skrining kebutuhan saat masuk, persiapan selama dirawat, dan kesiapan pada hari pulang.',
         'halaman' => 'perencanaan_pulang', 'cetak' => 'formulir_perencanaan_pulang',
         'ttd' => [['Petugas', 'petugas'], ['Pasien / keluarga', 'penerima']],
         'bagian' => [
            'U' => ['judul' => 'Perencanaan', 'f' => $waktu + [
               'tahap' => $sel('Tahap', ['Skrining saat masuk', 'Evaluasi selama dirawat', 'Hari pulang'], ['wajib' => true, 'lebar' => 3]),
               'petugas' => $petugas('Petugas', 5),
            ]],
            'S' => ['judul' => 'Skrining & estimasi', 'f' => [
               'lama_rawat' => $n('Perkiraan lama rawat', 'hari', 1, 365, ['lebar' => 3]),
               'perkiraan_pulang' => ['tipe' => 'date', 'label' => 'Perkiraan tanggal pulang', 'lebar' => 3],
               'kriteria' => $chk('Kriteria perlu perencanaan pulang khusus', ['Tidak ada', 'Usia ≥ 65 tahun', 'Keterbatasan mobilitas', 'Perawatan / pengobatan lanjutan di rumah', 'Bantuan aktivitas sehari-hari', 'Tinggal sendiri', 'Penyakit kronis / terminal']),
            ]],
            'K' => ['judul' => 'Kebutuhan setelah pulang', 'f' => [
               'kebutuhan' => $chk('Kebutuhan', ['Edukasi obat', 'Edukasi diet', 'Perawatan luka', 'Alat bantu (kursi roda / walker)', 'Oksigen di rumah', 'Home care', 'Fisioterapi lanjutan', 'Rujuk balik FKTP / PRB']),
               'perawat_rumah' => $tx('Yang merawat di rumah', 'nama & hubungan', ['lebar' => 5]),
               'transportasi' => $sel('Transportasi pulang', ['Kendaraan pribadi', 'Ambulans', 'Kendaraan umum / taksi', 'Lainnya'], ['lebar' => 3]),
               'hambatan_pulang' => $tx('Hambatan pulang', 'mis. tangga di rumah, biaya', ['lebar' => 4]),
            ]],
            'P' => ['judul' => 'Kesiapan pulang', 'syarat' => ['tahap', ['Hari pulang']], 'f' => [
               'tgl_pulang' => ['tipe' => 'date', 'label' => 'Tanggal pulang', 'lebar' => 3],
               'kondisi_pulang' => $sel('Kondisi saat pulang', ['Sembuh', 'Membaik', 'Belum sembuh', 'Pulang atas permintaan sendiri', 'Dirujuk', 'Meninggal'], ['lebar' => 3]),
               'obat_pulang' => $rad('Obat pulang', ['Diserahkan & dijelaskan', 'Tidak ada obat pulang'], ['lebar' => 6]),
               'edukasi_pulang' => $chk('Edukasi yang sudah diberikan', ['Obat', 'Diet', 'Aktivitas', 'Perawatan luka', 'Tanda bahaya', 'Jadwal kontrol']),
               'kontrol_tgl' => ['tipe' => 'date', 'label' => 'Tanggal kontrol', 'lebar' => 3],
               'kontrol_ke' => $tx('Kontrol ke', 'poli / dokter / FKTP', ['lebar' => 4]),
               'penerima' => $tx('Diterima oleh (pasien / keluarga)', '', ['lebar' => 5, 'max' => 100]),
               'dokumen' => $chk('Dokumen diserahkan', ['Resume medis', 'Surat kontrol', 'Hasil penunjang', 'Surat keterangan sakit', 'Surat rujukan', 'Buku KIA']),
            ]],
            'Z' => ['judul' => 'Catatan', 'f' => [
               'catatan' => $ta('Catatan', '', ['lebar' => 12]),
            ]],
         ],
      ],

      'serah_terima' => [
         'judul' => 'Serah Terima / Transfer Pasien (SBAR)', 'singkat' => 'Serah terima', 'ikon' => 'ti-arrows-exchange', 'warna' => ['#ffe4e6', '#9f1239'],
         'ket' => 'Serah terima antar shift, pindah ruang / unit, atau rujukan ke faskes lain dengan format SBAR.',
         'halaman' => 'serah_terima', 'cetak' => 'formulir_serah_terima',
         'ttd' => [['Yang menyerahkan', 'petugas'], ['Yang menerima', 'penerima']],
         'bagian' => [
            'U' => ['judul' => 'Serah terima', 'f' => $waktu + [
               'jenis_st' => $sel('Jenis', ['Antar shift', 'Pindah ruang / unit', 'Rujuk ke faskes lain'], ['wajib' => true, 'lebar' => 3]),
               'shift' => $sel('Shift', ['Pagi → Siang', 'Siang → Malam', 'Malam → Pagi'], ['lebar' => 3]),
               'dari' => $tx('Dari (ruang / unit)', '', ['wajib' => true, 'lebar' => 3, 'max' => 100]),
               'ke' => $tx('Ke (ruang / unit / faskes)', '', ['wajib' => true, 'lebar' => 3, 'max' => 100]),
            ]],
            'S' => ['judul' => 'S — Situation', 'f' => [
               'diagnosis' => $tx('Diagnosis', '', ['lebar' => 6]),
               'alasan' => $tx('Alasan pindah / masalah saat ini', '', ['wajib' => true, 'lebar' => 6]),
            ]],
            'B' => ['judul' => 'B — Background', 'f' => [
               'riwayat' => $ta('Riwayat singkat & perawatan', 'riwayat penyakit, hari rawat, tindakan / operasi', ['lebar' => 6]),
               'alergi' => $tx('Alergi', '', ['lebar' => 6]),
               'obat_terakhir' => $ta('Obat / cairan yang sedang berjalan', 'nama, dosis, jam terakhir diberikan', ['lebar' => 6]),
               'alat' => $chk('Alat terpasang', ['Tidak ada', 'Infus', 'Kateter urin', 'NGT', 'Oksigen', 'Drain', 'Monitor', 'Lainnya'], ['lebar' => 6]),
            ]],
            'A' => ['judul' => 'A — Assessment', 'f' => [
               'kesadaran' => $sel('Kesadaran', ['Compos mentis', 'Apatis', 'Somnolen', 'Sopor', 'Koma'], ['lebar' => 3]),
               'gcs' => $n('GCS', '', 3, 15, ['lebar' => 2]),
               'td_s' => $n('Sistol', 'mmHg', 40, 300, ['lebar' => 2]),
               'td_d' => $n('Diastol', 'mmHg', 20, 200, ['lebar' => 2]),
               'nadi' => $n('Nadi', 'x/mnt', 20, 250, ['lebar' => 3]),
               'rr' => $n('Napas', 'x/mnt', 4, 80, ['lebar' => 2]),
               'suhu' => $n('Suhu', '°C', 30, 43, ['lebar' => 2]),
               'spo2' => $n('SpO₂', '%', 40, 100, ['lebar' => 2]),
               'nyeri' => $n('Skala nyeri', '/ 10', 0, 10, ['lebar' => 2]),
               'risiko_jatuh' => $sel('Risiko jatuh', ['Tidak berisiko', 'Risiko rendah', 'Risiko tinggi'], ['lebar' => 4]),
               'kondisi' => $ta('Temuan penting', 'mis. luka operasi rembes, urin 0,3 mL/kg/jam', ['lebar' => 12]),
            ]],
            'R' => ['judul' => 'R — Recommendation', 'f' => [
               'rekomendasi' => $ta('Rekomendasi / yang perlu dilanjutkan', '', ['wajib' => true, 'lebar' => 6]),
               'pending' => $ta('Pemeriksaan / tindakan yang belum selesai', '', ['lebar' => 6]),
            ]],
            'X' => ['judul' => 'Rujukan', 'syarat' => ['jenis_st', ['Rujuk ke faskes lain']], 'f' => [
               'transportasi' => $sel('Transportasi', ['Ambulans', 'Ambulans + perawat', 'Ambulans + dokter', 'Kendaraan pribadi', 'Lainnya'], ['lebar' => 4]),
               'pendamping' => $tx('Petugas pendamping', '', ['lebar' => 4]),
               'konfirmasi' => $tx('Konfirmasi faskes tujuan', 'nama petugas / jam / SISRUTE', ['lebar' => 4]),
            ]],
            'T' => ['judul' => 'Serah terima', 'f' => [
               'petugas' => $petugas('Yang menyerahkan', 5),
               'penerima' => $tx('Yang menerima', 'nama & profesi', ['wajib' => true, 'lebar' => 5, 'saran' => 'nakes', 'max' => 100]),
               'jam_terima' => ['tipe' => 'time', 'label' => 'Jam diterima', 'lebar' => 2],
            ]],
         ],
      ],
   };
   return $cache[$jenis] = $s;
}

/** Semua field satu jenis (gabungan bagian). */
function rcField(array $skema): array
{
   $f = [];
   foreach ($skema['bagian'] as $b) $f += $b['f'];
   return $f;
}

/** Bagian yang aktif untuk isian $d (syarat terpenuhi). */
function rcBagianAktif(array $skema, array $d): array
{
   return array_filter($skema['bagian'], fn($b) => empty($b['syarat']) || in_array($d[$b['syarat'][0]] ?? '', $b['syarat'][1], true));
}

/**
 * Hitung field calc (jumlah skor, kategori). $tolak: callable(pesan, field) dipanggil bila skor baru sebagian terisi
 * (server) — tanpa $tolak total dibiarkan kosong (pratinjau / cetak).
 */
function rcHitung(array $skema, array $d, ?callable $tolak = null): array
{
   $f = rcField($skema);
   foreach ($f as $k => $def) {
      if ($def['tipe'] !== 'calc') continue;
      $d[$k] = '';
      if (isset($def['jumlah'])) {
         $isi = array_filter($def['jumlah'], fn($x) => ($d[$x] ?? '') !== '');
         if (count($isi) === count($def['jumlah'])) $d[$k] = (string) array_sum(array_map(fn($x) => rcSkor($d[$x]), $def['jumlah']));
         elseif ($isi && $tolak) {
            $kurang = array_values(array_diff($def['jumlah'], $isi))[0];
            $tolak('Lengkapi semua butir ' . preg_replace('/^Skor /u', '', $def['label']) . " (belum: {$f[$kurang]['label']}).", $kurang);
         }
      }
   }
   foreach ($f as $k => $def) {
      if ($def['tipe'] !== 'calc' || !isset($def['kategori'])) continue;
      $v = $d[$def['kategori']['dari']] ?? '';
      if ($v === '' || !is_numeric($v)) continue;
      foreach ($def['kategori']['batas'] as [$min, $label]) if ((float) $v >= $min) $d[$k] = $label;
   }
   return $d;
}

/** Ringkasan satu baris untuk daftar & kolom `ringkasan`. */
function rcRingkas(string $jenis, array $d): string
{
   $p = fn(...$x) => implode(' · ', array_filter($x, fn($v) => $v !== '' && $v !== null));
   $kat = fn($v) => preg_replace('/\s*\(.*\)$/u', '', (string) $v);
   switch ($jenis) {
      case 'asesmen_kep':
         $jatuh = ($d['mf_total'] ?? '') !== '' ? 'Jatuh (Morse ' . $d['mf_total'] . '): ' . $kat($d['mf_kategori'])
            : (($d['hd_total'] ?? '') !== '' ? 'Jatuh (HD ' . $d['hd_total'] . '): ' . $kat($d['hd_kategori']) : '');
         $nyeri = ($d['ada_nyeri'] ?? '') === 'Tidak' ? 'Tidak nyeri' : (($d['skor_nyeri'] ?? '') !== '' ? 'Nyeri ' . $d['skor_nyeri'] . '/10' : '');
         return $p($d['jenis_asesmen'] ?? '', $jatuh, $nyeri,
            ($d['br_total'] ?? '') !== '' ? 'Braden ' . $d['br_total'] . ': ' . $kat($d['br_kategori']) : '',
            ($d['mst_total'] ?? '') !== '' ? 'MST ' . $d['mst_total'] : '');
      case 'edukasi':
         $m = $d['materi'] ?? [];
         return $p($d['profesi'] ?? '', implode(', ', array_slice($m, 0, 3)) . (count($m) > 3 ? ' +' . (count($m) - 3) : ''), 'kepada ' . ($d['nama_penerima'] ?? ''), $d['evaluasi'] ?? '');
      case 'rekonsiliasi':
         if (($d['ada_obat'] ?? '') !== 'Ada') return $p($d['tahap'] ?? '', 'Tidak ada obat sebelumnya');
         $kp = array_count_values(array_map(fn($r) => preg_replace('/,.*$/', '', $r['keputusan'] ?: 'Belum diputuskan'), $d['obat'] ?? []));
         return $p($d['tahap'] ?? '', count($d['obat'] ?? []) . ' obat', implode(', ', array_map(fn($k, $v) => "$v $k", array_keys($kp), $kp)));
      case 'pulang':
         return $p($d['tahap'] ?? '', ($d['perkiraan_pulang'] ?? '') !== '' ? 'Perkiraan pulang ' . date('d-m-Y', strtotime($d['perkiraan_pulang'])) : '',
            $d['kondisi_pulang'] ?? '', ($d['kontrol_tgl'] ?? '') !== '' ? 'Kontrol ' . date('d-m-Y', strtotime($d['kontrol_tgl'])) : '');
      case 'serah_terima':
         return $p($d['jenis_st'] ?? '', ($d['dari'] ?? '') . ' → ' . ($d['ke'] ?? ''), 'Diterima: ' . ($d['penerima'] ?? ''));
   }
   return '';
}

/**
 * Validasi khusus per jenis (setelah rtIsi & pembuangan bagian tak aktif). $k = kunjungan (rtKunjungan).
 * Menolak lewat rtTolak.
 */
function rcCek(string $jenis, array $d, array $k): void
{
   switch ($jenis) {
      case 'asesmen_kep':
         $ada = ($d['mf_total'] ?? '') !== '' || ($d['hd_total'] ?? '') !== '' || ($d['ada_nyeri'] ?? '') !== '' || ($d['br_total'] ?? '') !== '' || ($d['mst_total'] ?? '') !== '';
         if (!$ada) rtTolak('Isi minimal satu pengkajian (risiko jatuh, nyeri, Braden, atau MST).', 'skala_jatuh');
         if (in_array($d['skala_jatuh'] ?? '', ['Morse (dewasa)', 'Humpty Dumpty (anak)'], true) && ($d['mf_total'] ?? '') === '' && ($d['hd_total'] ?? '') === '') {
            rtTolak('Lengkapi butir skala risiko jatuh yang dipilih.', $d['skala_jatuh'] === 'Morse (dewasa)' ? 'mf_riwayat' : 'hd_umur');
         }
         if (($d['ada_nyeri'] ?? '') === 'Ya' && ($d['skor_nyeri'] ?? '') === '') rtTolak('Isi skor nyeri.', 'skor_nyeri');
         if (($d['luka_tekan'] ?? '') === 'Ada' && ($d['luka_ket'] ?? '') === '') rtTolak('Tulis lokasi & derajat luka tekan.', 'luka_ket');
         break;
      case 'edukasi':
         if (in_array('Tidak ada', $d['hambatan'] ?? [], true) && count($d['hambatan']) > 1) rtTolak('Hambatan "Tidak ada" tidak boleh dipilih bersama hambatan lain.', 'hambatan');
         break;
      case 'rekonsiliasi':
         if (($d['ada_obat'] ?? '') === 'Ada') {
            $obat = $d['obat'] ?? [];
            if (!$obat) rtTolak('Tambahkan minimal satu obat, atau pilih "Tidak ada".', 'obat');
            foreach ($obat as $i => $r) {
               if ($r['nama'] === '') rtTolak('Nama obat baris ' . ($i + 1) . ' wajib diisi.', 'obat');
               if ($r['keputusan'] === '') rtTolak('Pilih keputusan untuk ' . $r['nama'] . '.', 'obat');
            }
         }
         break;
      case 'pulang':
         if (in_array('Tidak ada', $d['kriteria'] ?? [], true) && count($d['kriteria']) > 1) rtTolak('Kriteria "Tidak ada" tidak boleh dipilih bersama kriteria lain.', 'kriteria');
         if (($d['tahap'] ?? '') === 'Hari pulang' && ($d['kondisi_pulang'] ?? '') === '') rtTolak('Pilih kondisi saat pulang.', 'kondisi_pulang');
         if (($d['kontrol_tgl'] ?? '') !== '' && ($d['tgl_pulang'] ?? '') !== '' && $d['kontrol_tgl'] < $d['tgl_pulang']) rtTolak('Tanggal kontrol tidak boleh sebelum tanggal pulang.', 'kontrol_tgl');
         if (($d['perkiraan_pulang'] ?? '') !== '' && ($d['perkiraan_pulang'] < substr((string) $k['visit_date'], 0, 10))) rtTolak('Perkiraan pulang tidak boleh sebelum tanggal masuk.', 'perkiraan_pulang');
         break;
      case 'serah_terima':
         if (in_array('Tidak ada', $d['alat'] ?? [], true) && count($d['alat']) > 1) rtTolak('Alat "Tidak ada" tidak boleh dipilih bersama alat lain.', 'alat');
         if (($d['td_s'] ?? '') !== '' && ($d['td_d'] ?? '') !== '' && (float) $d['td_d'] >= (float) $d['td_s']) rtTolak('Diastol harus lebih kecil dari sistol.', 'td_d');
         if (mb_strtolower(trim($d['petugas'] ?? '')) === mb_strtolower(trim($d['penerima'] ?? ''))) rtTolak('Yang menerima harus berbeda dengan yang menyerahkan.', 'penerima');
         break;
   }
}

/**
 * Isian awal catatan baru. $k = kunjungan (rtKunjungan), $x = ['pengguna' => nama, 'asesmen' => data asesmen keperawatan terakhir].
 */
function rcPrefill(string $jenis, array $k, array $x): array
{
   $d = ['tanggal' => date('Y-m-d'), 'jam' => date('H:i'), 'petugas' => $x['pengguna'] ?? ''];
   $alergi = function_exists('rtAlergi') ? rtAlergi($k) : '';
   switch ($jenis) {
      case 'asesmen_kep':
         $umur = $k['umur'];
         if ($umur !== null) {
            $d['skala_jatuh'] = $umur < 18 ? 'Humpty Dumpty (anak)' : 'Morse (dewasa)';
            if ($umur < 18) {
               $d['hd_umur'] = $umur < 3 ? '4 – < 3 tahun' : ($umur < 7 ? '3 – 3 s.d. < 7 tahun' : ($umur < 13 ? '2 – 7 s.d. < 13 tahun' : '1 – ≥ 13 tahun'));
               $g = strtolower((string) $k['patient_gender']);
               if ($g !== '') $d['hd_jk'] = str_starts_with($g, 'l') ? '2 – Laki-laki' : '1 – Perempuan';
            }
         }
         break;
      case 'rekonsiliasi':
         $d['alergi'] = $alergi;
         break;
      case 'serah_terima':
         $a = $x['asesmen'] ?? [];
         $kat = (string) ($a['mf_kategori'] ?? '') !== '' ? $a['mf_kategori'] : (string) ($a['hd_kategori'] ?? '');
         $d += [
            'diagnosis' => (string) ($k['diagnosa'] ?? ''), 'alergi' => $alergi,
            'td_s' => rtAngka($k['sistole'] ?? ''), 'td_d' => rtAngka($k['diastole'] ?? ''), 'nadi' => rtAngka($k['nadi'] ?? ''),
            'rr' => rtAngka($k['respirasi'] ?? ''), 'suhu' => rtAngka($k['suhu'] ?? ''), 'spo2' => rtAngka($k['saturasi'] ?? ''),
            'risiko_jatuh' => str_starts_with($kat, 'Risiko tinggi') ? 'Risiko tinggi' : (str_starts_with($kat, 'Risiko rendah') ? 'Risiko rendah' : (str_starts_with($kat, 'Tidak') ? 'Tidak berisiko' : '')),
            'nyeri' => ($a['ada_nyeri'] ?? '') === 'Tidak' ? '0' : (string) ($a['skor_nyeri'] ?? ''),
         ];
         break;
   }
   return $d;
}

/** Ringkas skema untuk JavaScript halaman. */
function rcSkemaJs(array $skema): array
{
   $f = [];
   foreach (rcField($skema) as $k => $def) {
      $f[$k] = array_intersect_key($def, array_flip(['tipe', 'kolom', 'jumlah', 'kategori', 'label', 'wajib']));
   }
   $syarat = [];
   foreach ($skema['bagian'] as $kode => $b) if (!empty($b['syarat'])) $syarat[$kode] = $b['syarat'];
   return ['field' => $f, 'syarat' => $syarat];
}
