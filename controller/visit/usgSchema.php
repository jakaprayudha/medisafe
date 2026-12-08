<?php
/**
 * Definisi RME USG (ultrasonografi) — dipakai halaman (module/admin/form_usg), controller (controller/ranap/usgController.php)
 * dan cetakan (module/admin/print/formulir_usg.php). Tabel usg_results: kolom lama tetap dipakai (tanggal_pemeriksaan,
 * usia_kandungan, dokter, interpretasi = kesimpulan, usg1..3) + kolom baru jenis, data (JSON isian terstruktur), saran, usg4..6.
 * Rekam lama (jenis NULL) dianggap USG obstetri dengan usia kandungan & kesimpulan berupa teks bebas.
 *
 * Tipe field sama dengan RME bertahap (utility/rmeTahap.php -> rtIsi). Ukuran biometri dalam milimeter.
 * Rumus:
 *   - Usia kehamilan dari CRL: Robinson (hari = 8,052 × √CRL(mm) + 23,73), CRL 2–85 mm
 *   - Usia kehamilan dari biometri: Hadlock 1984 — gabungan BPD/HC/AC/FL bila lengkap, selain itu rata-rata parameter tunggal
 *   - Taksiran berat janin (TBJ/EFW): Hadlock 1985 (BPD-HC-AC-FL / HC-AC-FL / AC-FL)
 *   - HPL: HPHT + 280 hari (Naegele) dan tanggal USG + (280 − usia kehamilan USG)
 *   - Volume uterus / prostat: elipsoid 0,523 × p × l × t
 *   - Ketuban: AFI < 5 cm oligohidramnion, ≥ 25 cm polihidramnion; SDP < 2 cm / > 8 cm
 */

const USG_JENIS = [
   'obstetri' => 'Obstetri (kehamilan)',
   'ginekologi' => 'Ginekologi',
   'abdomen' => 'Abdomen',
   'lainnya' => 'Lainnya (tiroid, mammae, jaringan lunak, dll.)',
];
const USG_SLOT = ['usg1', 'usg2', 'usg3', 'usg4', 'usg5', 'usg6'];

/** Bagian per jenis: kode => [judul, jenis (null = semua), fields, ket?]. */
function usgSkema(): array
{
   $n = fn($label, $unit, $min, $max, $step = 'any', $extra = []) => ['tipe' => 'number', 'label' => $label, 'unit' => $unit, 'min' => $min, 'max' => $max, 'step' => $step] + $extra;
   $ta = fn($label, $ph = '', $extra = []) => ['tipe' => 'textarea', 'label' => $label, 'ph' => $ph] + $extra;
   $tx = fn($label, $ph = '', $extra = []) => ['tipe' => 'text', 'label' => $label, 'ph' => $ph, 'max' => 500] + $extra;
   $sel = fn($label, $opsi, $extra = []) => ['tipe' => 'select', 'label' => $label, 'opsi' => $opsi] + $extra;
   $rad = fn($label, $opsi, $extra = []) => ['tipe' => 'radio', 'label' => $label, 'opsi' => $opsi] + $extra;
   $calc = fn($label, $extra = []) => ['tipe' => 'calc', 'label' => $label] + $extra;
   $mm = fn($label, $max, $lebar = 3) => $n($label, 'mm', 0.1, $max, 'any', ['lebar' => $lebar]);

   return [
      'U' => ['Pemeriksaan', null, [
         'tanggal_pemeriksaan' => ['tipe' => 'date', 'label' => 'Tanggal pemeriksaan', 'wajib' => true, 'lebar' => 3],
         'jenis' => $sel('Jenis USG', array_values(USG_JENIS), ['wajib' => true, 'lebar' => 4]),
         'cara' => $sel('Cara / probe', ['Transabdominal', 'Transvaginal', 'Transrektal', 'Lainnya'], ['lebar' => 2]),
         'dokter' => $tx('Dokter pemeriksa', '', ['wajib' => true, 'lebar' => 3, 'saran' => 'dokter', 'max' => 100]),
         'indikasi' => $tx('Indikasi / keterangan klinis', 'mis. ANC rutin, nyeri perut kanan bawah, perdarahan pervaginam', ['lebar' => 12]),
      ]],

      // ---------- OBSTETRI ----------
      'K' => ['Kehamilan', 'obstetri', [
         'hpht' => ['tipe' => 'date', 'label' => 'HPHT', 'lebar' => 3],
         'uk_hpht' => $calc('Usia kehamilan (HPHT)', ['lebar' => 3]),
         'hpl_hpht' => $calc('HPL (HPHT)', ['lebar' => 3]),
         'uk_manual' => $tx('Usia kehamilan (isian manual)', 'bila HPHT / biometri tidak ada', ['lebar' => 3, 'max' => 50]),
         'jumlah_janin' => $sel('Jumlah janin', ['Tunggal', 'Gemelli', 'Triplet atau lebih'], ['lebar' => 3]),
         'janin_hidup' => $rad('Janin hidup', ['Ya', 'Tidak'], ['lebar' => 3]),
         'djj' => $n('DJJ', 'x/mnt', 40, 220, '1', ['lebar' => 3]),
         'gerak_janin' => $sel('Gerak janin', ['Aktif', 'Lemah', 'Tidak tampak'], ['lebar' => 3]),
         'presentasi' => $sel('Presentasi', ['Kepala', 'Bokong', 'Lintang', 'Oblik', 'Belum dapat ditentukan'], ['lebar' => 3]),
         'jk_janin' => $sel('Jenis kelamin janin', ['Belum terlihat', 'Laki-laki', 'Perempuan', 'Tidak dinilai'], ['lebar' => 3]),
         'kelainan_janin' => $tx('Kelainan / anatomi janin', 'mis. tidak tampak kelainan kongenital mayor', ['lebar' => 6]),
      ]],
      'T' => ['Trimester I', 'obstetri', [
         'gs' => $mm('Kantong gestasi (GS)', 120),
         'crl' => $mm('CRL', 90),
         'yolk_sac' => $rad('Yolk sac', ['Ada', 'Tidak ada'], ['lebar' => 3]),
         'nt' => $mm('Nuchal translucency (NT)', 10),
      ], 'Isi bila usia kehamilan < 14 minggu.'],
      'B' => ['Biometri janin', 'obstetri', [
         'bpd' => $mm('BPD', 120),
         'hc' => $mm('HC', 400),
         'ac' => $mm('AC', 450),
         'fl' => $mm('FL', 90),
         'uk_usg' => $calc('Usia kehamilan (USG)', ['lebar' => 4]),
         'efw' => $calc('Taksiran berat janin (TBJ)', ['lebar' => 4, 'unit' => 'gram']),
         'hpl_usg' => $calc('HPL (USG)', ['lebar' => 4]),
      ], 'Usia kehamilan & TBJ dihitung otomatis (Hadlock).'],
      'P' => ['Plasenta, ketuban & serviks', 'obstetri', [
         'plasenta' => $sel('Lokasi plasenta', ['Fundus', 'Korpus anterior', 'Korpus posterior', 'Lateral', 'Letak rendah', 'Previa marginalis', 'Previa parsialis', 'Previa totalis'], ['lebar' => 4]),
         'grade_plasenta' => $sel('Maturasi plasenta', ['Grade 0', 'Grade I', 'Grade II', 'Grade III'], ['lebar' => 4]),
         'lilitan' => $sel('Lilitan tali pusat', ['Tidak tampak', 'Ada lilitan'], ['lebar' => 4]),
         'afi_1' => $n('AFI kuadran 1', 'cm', 0, 30, 'any', ['lebar' => 2]),
         'afi_2' => $n('AFI kuadran 2', 'cm', 0, 30, 'any', ['lebar' => 2]),
         'afi_3' => $n('AFI kuadran 3', 'cm', 0, 30, 'any', ['lebar' => 2]),
         'afi_4' => $n('AFI kuadran 4', 'cm', 0, 30, 'any', ['lebar' => 2]),
         'afi' => $calc('AFI total', ['lebar' => 2, 'unit' => 'cm']),
         'sdp' => $n('SDP (kantong terdalam)', 'cm', 0, 20, 'any', ['lebar' => 2]),
         'ketuban' => $calc('Kesan ketuban', ['lebar' => 4]),
         'serviks' => $mm('Panjang serviks', 80, 4),
         'kesan_serviks' => $tx('Keterangan serviks', 'mis. OUI tertutup', ['lebar' => 4]),
      ]],

      // ---------- GINEKOLOGI ----------
      'G' => ['Uterus', 'ginekologi', [
         'posisi_uterus' => $sel('Posisi uterus', ['Antefleksi', 'Retrofleksi', 'Antefleksi–anteversi', 'Retrofleksi–retroversi', 'Tidak tampak (pasca histerektomi)'], ['lebar' => 4]),
         'uterus_p' => $mm('Panjang uterus', 200, 2),
         'uterus_l' => $mm('Lebar uterus', 200, 2),
         'uterus_t' => $mm('Tebal (AP) uterus', 200, 2),
         'uterus_vol' => $calc('Volume uterus', ['lebar' => 2, 'unit' => 'mL']),
         'endometrium' => $mm('Tebal endometrium', 40, 3),
         'miometrium' => $tx('Miometrium', 'mis. homogen; tampak massa hipoekoik 32×28 mm (mioma)', ['lebar' => 9]),
      ]],
      'O' => ['Adneksa & kavum Douglas', 'ginekologi', [
         'ovarium_kanan' => $tx('Ovarium kanan', 'ukuran, folikel, kista', ['lebar' => 6]),
         'ovarium_kiri' => $tx('Ovarium kiri', 'ukuran, folikel, kista', ['lebar' => 6]),
         'massa_adneksa' => $tx('Massa adneksa', '', ['lebar' => 8]),
         'cairan_bebas' => $sel('Cairan bebas', ['Tidak ada', 'Minimal', 'Ada'], ['lebar' => 4]),
      ]],

      // ---------- ABDOMEN ----------
      'A' => ['Organ abdomen', 'abdomen', [
         'hepar' => $tx('Hepar', '', ['lebar' => 6]),
         'kandung_empedu' => $tx('Kandung empedu', '', ['lebar' => 6]),
         'duktus_bilier' => $tx('Duktus biliaris', '', ['lebar' => 6]),
         'pankreas' => $tx('Pankreas', '', ['lebar' => 6]),
         'lien' => $tx('Lien', '', ['lebar' => 6]),
         'aorta' => $tx('Aorta / KGB para-aorta', '', ['lebar' => 6]),
         'ginjal_kanan' => $tx('Ginjal kanan', '', ['lebar' => 6]),
         'ginjal_kiri' => $tx('Ginjal kiri', '', ['lebar' => 6]),
         'vesika_urinaria' => $tx('Vesika urinaria', '', ['lebar' => 6]),
         'prostat_uterus' => $tx('Prostat / uterus & adneksa', '', ['lebar' => 6]),
         'prostat_p' => $mm('Prostat: panjang', 120, 2),
         'prostat_l' => $mm('Prostat: lebar', 120, 2),
         'prostat_t' => $mm('Prostat: tebal', 120, 2),
         'prostat_vol' => $calc('Volume prostat', ['lebar' => 2, 'unit' => 'mL']),
         'asites' => $sel('Asites', ['Tidak ada', 'Minimal', 'Sedang', 'Masif'], ['lebar' => 4]),
         'appendiks' => $tx('Appendiks / lain-lain', 'mis. tidak tampak gambaran appendisitis', ['lebar' => 12]),
      ]],

      // ---------- LAINNYA ----------
      'L' => ['Regio yang diperiksa', 'lainnya', [
         'regio' => $tx('Regio / organ', 'mis. tiroid, mammae kanan, regio inguinal kiri', ['lebar' => 12]),
         'temuan' => $ta('Temuan', '', ['baris' => 5]),
      ]],

      'Z' => ['Kesimpulan', null, [
         'kesimpulan' => $ta('Kesimpulan / kesan', '', ['baris' => 4, 'wajib' => true]),
         'saran' => $ta('Saran', 'mis. kontrol USG 4 minggu lagi; rujuk Sp.OG', ['baris' => 2]),
      ]],
   ];
}

/** Semua field (gabungan bagian). */
function usgField(): array
{
   static $f = null;
   if ($f !== null) return $f;
   $f = [];
   foreach (usgSkema() as [, , $fields]) $f += $fields;
   return $f;
}

/** Kunci jenis dari label ('Obstetri (kehamilan)' -> 'obstetri'); '' bila tidak dikenal. */
function usgKodeJenis(string $label): string
{
   $k = array_search($label, USG_JENIS, true);
   return $k === false ? '' : (string) $k;
}

/** Isian normal standar organ abdomen (tombol "Isi organ normal"). */
function usgNormalAbdomen(): array
{
   return [
      'hepar' => 'Ukuran normal, tepi tajam, permukaan rata, ekostruktur parenkim homogen, tidak tampak nodul / massa, v. porta & v. hepatika tidak melebar',
      'kandung_empedu' => 'Ukuran normal, dinding tidak menebal, tidak tampak batu / sludge',
      'duktus_bilier' => 'Intra & ekstrahepatik tidak melebar',
      'pankreas' => 'Ukuran normal, ekostruktur homogen, duktus pankreatikus tidak melebar',
      'lien' => 'Ukuran normal, ekostruktur homogen, tidak tampak nodul',
      'aorta' => 'Kaliber normal, tidak tampak pembesaran KGB para-aorta',
      'ginjal_kanan' => 'Ukuran normal, batas korteks-medula tegas, sistem pelviokalises tidak melebar, tidak tampak batu',
      'ginjal_kiri' => 'Ukuran normal, batas korteks-medula tegas, sistem pelviokalises tidak melebar, tidak tampak batu',
      'vesika_urinaria' => 'Dinding regular tidak menebal, tidak tampak batu / massa',
      'asites' => 'Tidak ada',
   ];
}

function usgDurasiHari(int $hari): string
{
   return intdiv($hari, 7) . ' minggu ' . ($hari % 7) . ' hari';
}

/** Usia kehamilan (hari) dari biometri; [hari, dasar] atau null. Ukuran dalam mm. */
function usgUkBiometri(array $d): ?array
{
   $v = fn($k) => is_numeric($d[$k] ?? null) && (float) $d[$k] > 0 ? (float) $d[$k] : null;
   $crl = $v('crl');
   if ($crl !== null && $crl >= 2 && $crl <= 85) return [(int) round(8.052 * sqrt($crl) + 23.73), 'CRL'];
   [$bpd, $hc, $ac, $fl] = array_map(fn($x) => $x === null ? null : $x / 10, [$v('bpd'), $v('hc'), $v('ac'), $v('fl')]);   // cm
   if ($bpd && $hc && $ac && $fl) {
      $mg = 10.85 + 0.06 * $hc * $fl + 0.67 * $bpd + 0.168 * $ac;
      return [(int) round($mg * 7), 'Hadlock BPD-HC-AC-FL'];
   }
   $est = [];
   if ($bpd) $est['BPD'] = 9.54 + 1.482 * $bpd + 0.1676 * $bpd ** 2;
   if ($hc) $est['HC'] = 8.96 + 0.540 * $hc + 0.0003 * $hc ** 3;
   if ($ac) $est['AC'] = 8.14 + 0.753 * $ac + 0.0036 * $ac ** 2;
   if ($fl) $est['FL'] = 10.35 + 2.460 * $fl + 0.170 * $fl ** 2;
   if (!$est) return null;
   return [(int) round(array_sum($est) / count($est) * 7), 'Hadlock ' . implode('-', array_keys($est))];
}

/** Taksiran berat janin Hadlock (gram) atau null. */
function usgEfw(array $d): ?int
{
   $v = fn($k) => is_numeric($d[$k] ?? null) && (float) $d[$k] > 0 ? (float) $d[$k] / 10 : null;   // mm -> cm
   [$bpd, $hc, $ac, $fl] = [$v('bpd'), $v('hc'), $v('ac'), $v('fl')];
   if (!$ac || !$fl) return null;
   if ($bpd && $hc) $log = 1.3596 - 0.00386 * $ac * $fl + 0.0064 * $hc + 0.00061 * $bpd * $ac + 0.0424 * $ac + 0.174 * $fl;
   elseif ($hc) $log = 1.326 - 0.00326 * $ac * $fl + 0.0107 * $hc + 0.0438 * $ac + 0.158 * $fl;
   else $log = 1.304 + 0.05281 * $ac + 0.1938 * $fl - 0.004 * $ac * $fl;
   return (int) round(10 ** $log);
}

/** Nilai turunan (sama dengan hitung() di halaman). $d berisi isian bersih + tanggal_pemeriksaan. */
function usgHitung(array $d): array
{
   $tgl = date_create((string) ($d['tanggal_pemeriksaan'] ?? '')) ?: null;
   $f = fn($k) => is_numeric($d[$k] ?? null) ? (float) $d[$k] : null;
   $tglId = fn(DateTime $x) => $x->format('d-m-Y');
   foreach (['uk_hpht', 'hpl_hpht', 'uk_usg', 'efw', 'hpl_usg', 'afi', 'ketuban', 'uterus_vol', 'prostat_vol'] as $k) $d[$k] = '';

   if ($tgl && ($d['hpht'] ?? '') !== '' && ($hpht = date_create($d['hpht']))) {
      $hari = (int) $hpht->diff($tgl)->format('%r%a');
      if ($hari >= 0 && $hari <= 310) $d['uk_hpht'] = usgDurasiHari($hari);
      $d['hpl_hpht'] = $tglId((clone $hpht)->modify('+280 days'));
   }
   if ($uk = usgUkBiometri($d)) {
      $d['uk_usg'] = usgDurasiHari($uk[0]) . ' (' . $uk[1] . ')';
      if ($tgl) $d['hpl_usg'] = $tglId((clone $tgl)->modify('+' . (280 - $uk[0]) . ' days'));
   }
   $efw = usgEfw($d);
   $d['efw'] = $efw === null ? '' : (string) $efw;

   $afi = array_map($f, ['afi_1', 'afi_2', 'afi_3', 'afi_4']);
   if (!in_array(null, $afi, true)) $d['afi'] = (string) round(array_sum($afi), 1);
   if ($d['afi'] !== '') {
      $a = (float) $d['afi'];
      $d['ketuban'] = $a < 5 ? 'Oligohidramnion (AFI < 5 cm)' : ($a >= 25 ? 'Polihidramnion (AFI ≥ 25 cm)' : 'Cukup (AFI normal)');
   } elseif (($s = $f('sdp')) !== null) {
      $d['ketuban'] = $s < 2 ? 'Oligohidramnion (SDP < 2 cm)' : ($s > 8 ? 'Polihidramnion (SDP > 8 cm)' : 'Cukup (SDP normal)');
   }
   $vol = function ($p) use ($f) {
      $x = [$f($p . '_p'), $f($p . '_l'), $f($p . '_t')];
      return in_array(null, $x, true) ? '' : (string) round(0.523 * $x[0] * $x[1] * $x[2] / 1000, 1);
   };
   $d['uterus_vol'] = $vol('uterus');
   $d['prostat_vol'] = $vol('prostat');
   return $d;
}

/** Teks usia kandungan untuk kolom usia_kandungan (daftar & kompatibilitas): USG, lalu HPHT, lalu isian manual. */
function usgUsiaKandungan(array $d): string
{
   if (($d['uk_usg'] ?? '') !== '') return preg_replace('/ \(.*\)$/', '', $d['uk_usg']) . ' (USG)';
   if (($d['uk_hpht'] ?? '') !== '') return $d['uk_hpht'] . ' (HPHT)';
   return (string) ($d['uk_manual'] ?? '');
}
