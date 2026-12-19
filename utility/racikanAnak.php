<?php
/**
 * Hitungan racikan anak (pasien < 18 tahun) dari umur dan berat badan.
 * Dipakai controller/farmasi/racikan.php (hitung & simpan) dan module/admin/permintaan_farmasi (tombol Racikan Anak).
 *
 * Dosis selalu diisi dokter; sistem tidak menyimpan atau menyarankan dosis obat. 1 bungkus = 1 kali minum.
 * Semua hitungan hanya di sini: browser meminta hasilnya lewat POST hitung=1, jadi tidak ada rumus kedua di JS.
 * Kolom rck_anak (JSON) di permintaan_pharmacy & ms_racikan_template: migrations/20261219_racikan_anak.sql.
 */

const RA_UMUR_MAKS = 18;          // tahun; mulai umur ini memakai Form Racikan biasa
const RA_BB_DEWASA = 68;          // kg, pembagi rumus Clark
const RA_SELISIH_MAKS = 0.05;     // pembulatan jumlah obat (2 desimal) tidak boleh menggeser dosis lebih dari 5%
const RA_METODE = [
   'kg_kali' => 'mg/kgBB/kali',
   'kg_hari' => 'mg/kgBB/hari',
   'dewasa_umur' => 'mg/kali dosis dewasa, disesuaikan umur',
   'dewasa_bb' => 'mg/kali dosis dewasa, disesuaikan berat badan',
   'tetap' => 'mg/kali (dosis tetap)',
];

function raKolomAda(mysqli $db): bool
{
   static $ada = null;
   if ($ada) return true;
   $ada = true;
   foreach (['permintaan_pharmacy', 'ms_racikan_template'] as $t) {
      $r = $db->query("SHOW COLUMNS FROM $t LIKE 'rck_anak'");
      if (!$r || $r->num_rows === 0) $ada = false;
   }
   return $ada;
}

/** Tambah kolom bila migrasi belum dijalankan. Jangan dipanggil di dalam transaksi (ALTER = commit otomatis). */
function raSiapkan(mysqli $db): void
{
   if (raKolomAda($db)) return;
   foreach (['permintaan_pharmacy', 'ms_racikan_template'] as $t) {
      try {
         $db->query("ALTER TABLE $t ADD COLUMN rck_anak TEXT NULL");
      } catch (mysqli_sql_exception $e) {
         if ((int) $e->getCode() !== 1060) throw $e; // 1060 = kolom sudah ada
      }
   }
}

/** Kolom setting_clinic.racikan_anak (migrations/20261219b_racikan_anak_setting.sql). */
function raSiapkanSetting(mysqli $db): void
{
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'racikan_anak'");
      if ($r && $r->num_rows === 0) $db->query("ALTER TABLE setting_clinic ADD COLUMN racikan_anak TINYINT(1) NOT NULL DEFAULT 0");
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[racikanAnak] ' . $e->getMessage());
   }
}

/** Fitur Racikan Anak dipakai faskes ini? Nonaktif sampai diaktifkan admin klinik. Tidak pernah mengubah tabel. */
function raAktif(mysqli $db, int $idc): bool
{
   try {
      $st = $db->prepare("SELECT racikan_anak FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if (!$st) return false;
      $st->bind_param('i', $idc);
      $st->execute();
      $r = $st->get_result()->fetch_row();
      $st->close();
      return $r && (int) $r[0] === 1;
   } catch (Throwable $e) {
      return false; // kolom belum ada
   }
}

function raAngka($v): ?float
{
   $v = str_replace(',', '.', trim((string) $v));
   return is_numeric($v) && (float) $v > 0 ? (float) $v : null;
}

function raTeks(float $n, int $desimal = 2): string
{
   $t = number_format($n, $desimal, ',', '.');
   return str_contains($t, ',') ? rtrim(rtrim($t, '0'), ',') : $t;
}

/** Data pasien untuk hitungan, atau null bila kunjungan bukan milik faskes. umur_bulan null bila tanggal lahir tidak valid. */
function raPasien(mysqli $db, string $visit, string $idc): ?array
{
   $st = $db->prepare("SELECT v.berat_badan, v.visit_date, p.patient_datebirth
      FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient
      WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
   $st->bind_param('ss', $visit, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$r) return null;

   $bulan = null;
   $lahir = substr((string) $r['patient_datebirth'], 0, 10);
   if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $lahir) && $lahir > '1900-01-01') {
      $tgl = substr((string) $r['visit_date'], 0, 10);
      $l = new DateTime($lahir);
      $k = new DateTime(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) && $tgl > '1900-01-01' ? $tgl : 'today');
      if ($l <= $k) {
         $d = $l->diff($k);
         $bulan = $d->y * 12 + $d->m;
      }
   }
   return [
      'umur_bulan' => $bulan,
      'umur' => $bulan === null ? '' : raUmurTeks($bulan),
      'anak' => $bulan !== null && $bulan < RA_UMUR_MAKS * 12,
      'bb' => raAngka($r['berat_badan']),
   ];
}

function raUmurTeks(int $bulan): string
{
   $t = intdiv($bulan, 12);
   $b = $bulan % 12;
   return $t === 0 ? "$b bulan" : "$t tahun" . ($b ? " $b bulan" : '');
}

/** Perkiraan berat badan menurut umur (rumus Behrman), hanya untuk peringatan salah ketik. */
function raBbPerkiraan(int $bulan): ?float
{
   $t = $bulan / 12;
   if ($bulan < 3 || $t > 12) return null;
   if ($bulan < 12) return ($bulan + 9) / 2;
   return $t < 6 ? 2 * $t + 8 : (7 * $t - 5) / 2;
}

/** Bagian dari dosis dewasa menurut umur: Fried (< 1 th), Young (1 - < 8 th), Dilling (>= 8 th). @return array{0: float, 1: string} */
function raFaktorUmur(int $bulan): array
{
   $t = $bulan / 12;
   if ($bulan < 12) return [$bulan / 150, "Fried $bulan/150"];
   if ($t < 8) return [$t / ($t + 12), 'Young ' . raTeks($t) . '/(' . raTeks($t) . '+12)'];
   return [min(1, $t / 20), 'Dilling ' . raTeks($t) . '/20'];
}

/**
 * Hitung racikan. $in: bb, kali (per hari), hari, bahan[] {metode, dosis, maks, kekuatan}.
 * Bahan yang belum lengkap: dilempar sebagai error bila $lengkap, selain itu hasilnya null (dipakai pratinjau).
 * @throws InvalidArgumentException pesan untuk pengguna
 */
function raHitung(array $in, array $pasien, bool $lengkap = true): array
{
   if (!$pasien['anak']) throw new InvalidArgumentException('Racikan Anak hanya untuk pasien di bawah ' . RA_UMUR_MAKS . ' tahun dengan tanggal lahir yang terisi.');
   $bb = raAngka($in['bb'] ?? '');
   $kali = raAngka($in['kali'] ?? '');
   $hari = raAngka($in['hari'] ?? '');
   if ($bb === null || $bb < 0.5 || $bb > 200) throw new InvalidArgumentException('Isi berat badan anak (0,5–200 kg).');
   if ($kali === null || $kali != floor($kali) || $kali > 12) throw new InvalidArgumentException('Isi berapa kali minum per hari (1–12).');
   if ($hari === null || $hari != floor($hari) || $hari > 90) throw new InvalidArgumentException('Isi lama pemberian (1–90 hari).');
   $umur = (int) $pasien['umur_bulan'];
   $bungkus = (int) ($kali * $hari);

   $ingat = [];
   $kira = raBbPerkiraan($umur);
   if ($kira !== null && ($bb < $kira * 0.5 || $bb > $kira * 2)) {
      $ingat[] = 'Berat badan ' . raTeks($bb) . ' kg jauh dari perkiraan umur ' . raUmurTeks($umur) . ' (sekitar ' . raTeks($kira, 0) . ' kg). Periksa kembali.';
   }
   if ($pasien['bb'] !== null && abs($pasien['bb'] - $bb) > 0.001) {
      $ingat[] = 'Berat badan berbeda dengan vital sign kunjungan ini (' . raTeks($pasien['bb']) . ' kg).';
   }
   if ($umur < 1) $ingat[] = 'Pasien berumur kurang dari 1 bulan. Pastikan dosis khusus neonatus.';

   $hasil = [];
   foreach (array_values((array) ($in['bahan'] ?? [])) as $i => $b) {
      $hasil[] = raHitungBahan(is_array($b) ? $b : [], $i + 1, $bb, $umur, (int) $kali, $bungkus, $lengkap);
   }
   return ['bb' => $bb, 'umur_bulan' => $umur, 'umur' => raUmurTeks($umur), 'kali' => (int) $kali, 'hari' => (int) $hari, 'bungkus' => $bungkus, 'peringatan' => $ingat, 'bahan' => $hasil];
}

function raHitungBahan(array $b, int $no, float $bb, int $umur, int $kali, int $bungkus, bool $lengkap): ?array
{
   $metode = (string) ($b['metode'] ?? '');
   $dosis = raAngka($b['dosis'] ?? '');
   $kekuatan = raAngka($b['kekuatan'] ?? '');
   $maksIsi = trim((string) ($b['maks'] ?? ''));
   $maks = raAngka($maksIsi);
   $salah = match (true) {
      !isset(RA_METODE[$metode]) => 'pilih cara hitung dosis.',
      $dosis === null => 'isi dosis.',
      $kekuatan === null => 'isi kandungan obat (mg per tablet/kapsul).',
      $maksIsi !== '' && $maks === null => 'dosis maksimal harus angka lebih dari 0.',
      default => null,
   };
   if ($salah !== null) {
      if ($lengkap) throw new InvalidArgumentException("Bahan #$no: $salah");
      return null;
   }

   $d = raTeks($dosis, 3);
   $kg = raTeks($bb);
   $ingat = [];
   switch ($metode) {
      case 'kg_kali':
         [$mg, $rumus] = [$dosis * $bb, "$d mg/kgBB/kali × $kg kg"];
         break;
      case 'kg_hari':
         [$mg, $rumus] = [$dosis * $bb / $kali, "$d mg/kgBB/hari × $kg kg ÷ $kali"];
         break;
      case 'dewasa_umur':
         [$f, $nama] = raFaktorUmur($umur);
         [$mg, $rumus] = [$dosis * $f, "dewasa $d mg × $nama"];
         break;
      case 'dewasa_bb':
         [$mg, $rumus] = [$dosis * min(1, $bb / RA_BB_DEWASA), "dewasa $d mg × Clark $kg/" . RA_BB_DEWASA];
         break;
      default:
         [$mg, $rumus] = [$dosis, 'dosis tetap'];
   }
   if ($mg <= 0) throw new InvalidArgumentException("Bahan #$no: rumus umur tidak bisa dipakai untuk bayi di bawah 1 bulan. Pilih cara hitung lain.");
   if ($maks !== null && $mg > $maks) {
      $ingat[] = 'Hasil hitung ' . raTeks($mg) . ' mg melebihi dosis maksimal, dipakai ' . raTeks($maks) . ' mg per kali.';
      $mg = $maks;
      $rumus .= ', dibatasi maksimal';
   } elseif ($maks === null && $bb >= 40 && str_starts_with($metode, 'kg_')) {
      $ingat[] = 'Berat badan ' . $kg . ' kg: isi dosis maksimal agar tidak melebihi dosis dewasa.';
   }

   $tepat = $mg * $bungkus / $kekuatan;
   $total = round($tepat, 2);
   if ($total <= 0 || abs($total - $tepat) / $tepat > RA_SELISIH_MAKS) {
      throw new InvalidArgumentException("Bahan #$no: jumlah obat terlalu kecil (" . raTeks($tepat, 4) . ' tablet untuk semua bungkus) sehingga dosisnya tidak bisa dibulatkan dengan aman. Pakai sediaan dengan kandungan lebih kecil.');
   }
   if ($total > 100000) throw new InvalidArgumentException("Bahan #$no: total obat terlalu besar. Periksa dosis dan kandungan obat.");
   if ($mg > 2 * $kekuatan) $ingat[] = 'Satu bungkus berisi ' . raTeks($mg / $kekuatan) . ' tablet. Periksa dosis dan kandungan obat.';

   return [
      'mg_kali' => round($mg, 3),
      'mg_hari' => round($mg * $kali, 3),
      'rumus' => $rumus,
      'total' => $total,
      'ambil' => (int) ceil(round($total, 4)),
      'catatan' => raTeks($mg) . " mg per bungkus ($rumus); total " . raTeks($total) . ' untuk ' . $bungkus . ' bungkus',
      'peringatan' => $ingat,
   ];
}

/** Kandungan mg yang tertulis di nama/dosis obat; null bila tidak ada, lebih dari satu, atau sediaan cair (mg per ml). */
function raKekuatan(string ...$teks): ?float
{
   foreach ($teks as $t) {
      if (preg_match('#/\s*\d*[.,]?\d*\s*ml|\bml\b|sir[uo]p|syr|susp|drop|inj|salep|kri?em|cream#i', $t)) return null;
      if (preg_match_all('/(\d+(?:[.,]\d+)?)\s*mg\b/i', $t, $m) && count(array_unique($m[1])) === 1) return raAngka($m[1][0]);
   }
   return null;
}

/** Isian dosis yang disimpan di kolom rck_anak, urut seperti bahan. */
function raSimpanan(array $in, array $hitung, string $ket, bool $template): string
{
   $bahan = array_map(fn($b) => [
      'id_pharmacy' => (int) ($b['id_pharmacy'] ?? 0),
      'metode' => (string) $b['metode'],
      'dosis' => raAngka($b['dosis']),
      'maks' => raAngka($b['maks'] ?? ''),
      'kekuatan' => raAngka($b['kekuatan']),
      'catatan' => mb_substr(trim((string) ($b['catatan'] ?? '')), 0, 500),
   ], array_values($in['bahan']));
   // template dipakai untuk anak lain: umur & berat badan tidak ikut disimpan
   $isi = ($template ? [] : ['bb' => $hitung['bb'], 'umur_bulan' => $hitung['umur_bulan']]) + ['kali' => $hitung['kali'], 'hari' => $hitung['hari'], 'ket' => $ket, 'bahan' => $bahan];
   return json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

/** Pasangkan isian dosis tersimpan ke daftar bahan (obat yang sama dua kali dipasangkan berurutan). */
function raPasangkan(array $bahan, ?array $anak): array
{
   $sisa = $anak['bahan'] ?? [];
   foreach ($bahan as &$b) {
      foreach ($sisa as $i => $s) {
         if ((int) $s['id_pharmacy'] !== (int) $b['id_pharmacy']) continue;
         $b['dosis'] = $s;
         $b['catatan'] = $s['catatan'] ?? '';
         unset($sisa[$i]);
         break;
      }
   }
   return $bahan;
}
