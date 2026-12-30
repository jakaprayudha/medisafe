<?php
/**
 * Produk Puskesmas (setting_clinic.lini_produk = 'puskesmas') — lihat utility/liniProduk.php.
 *
 *  - Unit jejaring (pkm_jejaring): Pustu, Posyandu, Polindes, Poskesdes, Pusling, Posbindu. Unit dihubungkan ke satu poli
 *    pendaftaran (ms_poli.poli_name; pasien_visit.id_poli menyimpan nama poli), jadi kunjungan unit itu cukup didaftarkan
 *    ke polinya tanpa mengubah alur pendaftaran. Halaman module/admin/pkm_jejaring, API controller/master/jejaringController.php.
 *  - Laporan LB1 (data kesakitan bulanan, format SP2TP): per kode ICD-10 × 12 kelompok umur × L/P untuk kasus baru,
 *    ditambah jumlah kasus baru & lama. Halaman module/admin/rpt_lb1, API controller/report/lb1Controller.php.
 *
 * Kasus baru = pertama kali pasien didiagnosis penyakit itu (kategori ICD 3 karakter, mis. J06) pada tahun berjalan;
 * kunjungan berikutnya dengan kategori yang sama pada tahun itu = kasus lama. Kunjungan batal (visit_status 99) tidak dihitung.
 */

const PJ_JENIS = ['Pustu', 'Posyandu', 'Polindes', 'Poskesdes', 'Pusling', 'Posbindu', 'Lainnya'];
const LB1_UMUR = ['0–7 hr', '8–28 hr', '1–11 bl', '1–4 th', '5–9 th', '10–14 th', '15–19 th', '20–44 th', '45–54 th', '55–59 th', '60–69 th', '≥70 th'];
const LB1_L = ['l', 'pria', 'laki-laki', 'laki laki'];
const LB1_P = ['p', 'wanita', 'perempuan'];

function pjSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   $k->query("CREATE TABLE IF NOT EXISTS pkm_jejaring (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      jenis VARCHAR(20) NOT NULL,
      nama VARCHAR(100) NOT NULL,
      desa VARCHAR(100) NULL,
      alamat VARCHAR(255) NULL,
      penanggung_jawab VARCHAR(100) NULL,
      telepon VARCHAR(20) NULL,
      poli VARCHAR(100) NULL,
      aktif TINYINT(1) NOT NULL DEFAULT 1,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_pj_cust (id_customer, aktif)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   require_once __DIR__ . '/kolasi.php';
   kolasiSamakan($k, ['pkm_jejaring']);
   $siap = true;
}

/** Semua unit jejaring faskes + jumlah kunjungan bulan ini lewat polinya. */
function pjDaftar(mysqli $k, int $idc): array
{
   pjSiapkan($k);
   $st = $k->prepare("SELECT j.*, (SELECT COUNT(*) FROM pasien_visit pv WHERE pv.id_customer = j.id_customer AND j.poli IS NOT NULL AND j.poli <> ''
         AND pv.id_poli = j.poli AND pv.visit_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND (pv.visit_status IS NULL OR pv.visit_status <> 99)) AS kunjungan_bulan_ini
      FROM pkm_jejaring j WHERE j.id_customer = ? ORDER BY j.aktif DESC, FIELD(j.jenis, 'Pustu', 'Polindes', 'Poskesdes', 'Posyandu', 'Posbindu', 'Pusling', 'Lainnya'), j.nama");
   $st->bind_param('i', $idc);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

function pjAmbil(mysqli $k, int $idc, int $id): ?array
{
   pjSiapkan($k);
   $st = $k->prepare("SELECT * FROM pkm_jejaring WHERE id = ? AND id_customer = ? LIMIT 1");
   $st->bind_param('ii', $id, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

/** Nama poli aktif faskes (pilihan poli pendaftaran unit). */
function pjPoli(mysqli $k, int $idc): array
{
   $st = $k->prepare("SELECT DISTINCT TRIM(poli_name) n FROM ms_poli WHERE id_customer = ? AND COALESCE(poli_status, 1) = 1 AND TRIM(poli_name) <> '' ORDER BY n");
   $st->bind_param('i', $idc);
   $st->execute();
   $r = array_column($st->get_result()->fetch_all(MYSQLI_ASSOC), 'n');
   $st->close();
   return $r;
}

/** Tambah (id 0) atau ubah unit. Kembalikan id. */
function pjSimpan(mysqli $k, int $idc, array $in, string $oleh): int
{
   pjSiapkan($k);
   $id = (int) ($in['id'] ?? 0);
   $t = fn(string $f, int $n) => mb_substr(trim((string) ($in[$f] ?? '')), 0, $n);
   $jenis = $t('jenis', 20);
   $nama = $t('nama', 100);
   $poli = $t('poli', 100);
   if (!in_array($jenis, PJ_JENIS, true)) throw new RuntimeException('Jenis unit tidak valid.');
   if ($nama === '') throw new RuntimeException('Nama unit wajib diisi.');
   $tel = preg_replace('/[^0-9+]/', '', $t('telepon', 20));
   $aktif = ($in['aktif'] ?? '1') === '0' ? 0 : 1;
   if ($poli !== '') {
      if (!in_array($poli, pjPoli($k, $idc), true)) throw new RuntimeException('Poli pendaftaran tidak ditemukan atau nonaktif. Tambahkan dulu di Master Data > Poli.');
      $st = $k->prepare("SELECT nama FROM pkm_jejaring WHERE id_customer = ? AND poli = ? AND id <> ? LIMIT 1");
      $st->bind_param('isi', $idc, $poli, $id);
      $st->execute();
      $lain = $st->get_result()->fetch_row()[0] ?? null;
      $st->close();
      if ($lain !== null) throw new RuntimeException("Poli $poli sudah dipakai unit $lain. Satu poli hanya untuk satu unit.");
   }
   $poliDb = $poli !== '' ? $poli : null;
   $desa = $t('desa', 100);
   $alamat = $t('alamat', 255);
   $pj = $t('penanggung_jawab', 100);
   if ($id > 0) {
      if (!pjAmbil($k, $idc, $id)) throw new RuntimeException('Unit tidak ditemukan.');
      $st = $k->prepare("UPDATE pkm_jejaring SET jenis = ?, nama = ?, desa = ?, alamat = ?, penanggung_jawab = ?, telepon = ?, poli = ?, aktif = ? WHERE id = ? AND id_customer = ?");
      $st->bind_param('sssssssiii', $jenis, $nama, $desa, $alamat, $pj, $tel, $poliDb, $aktif, $id, $idc);
      $st->execute();
      $st->close();
      return $id;
   }
   $st = $k->prepare("INSERT INTO pkm_jejaring (id_customer, jenis, nama, desa, alamat, penanggung_jawab, telepon, poli, aktif, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
   $st->bind_param('isssssssis', $idc, $jenis, $nama, $desa, $alamat, $pj, $tel, $poliDb, $aktif, $oleh);
   $st->execute();
   $id = (int) $k->insert_id;
   $st->close();
   return $id;
}

function pjHapus(mysqli $k, int $idc, int $id): void
{
   pjSiapkan($k);
   $st = $k->prepare("DELETE FROM pkm_jejaring WHERE id = ? AND id_customer = ?");
   $st->bind_param('ii', $id, $idc);
   $st->execute();
   $n = $st->affected_rows;
   $st->close();
   if ($n !== 1) throw new RuntimeException('Unit tidak ditemukan.');
}

/* ------------------------------------------------------------------ LB1 ------------------------------------------------------------------ */

/** Indeks kelompok umur LB1 dari tanggal lahir & tanggal kunjungan; null bila tanggal lahir tidak diketahui/tidak masuk akal. */
function lb1Umur(?string $lahir, string $kunjungan): ?int
{
   if (!$lahir || !preg_match('/^\d{4}-\d{2}-\d{2}/', $lahir) || str_starts_with($lahir, '0000')) return null;
   $a = date_create(substr($lahir, 0, 10));
   $b = date_create(substr($kunjungan, 0, 10));
   if (!$a || !$b || $a > $b) return null;
   $d = $a->diff($b);
   if ($d->y === 0) {
      if ($d->days <= 7) return 0;
      if ($d->days <= 28) return 1;
      return 2;
   }
   foreach ([4 => 3, 9 => 4, 14 => 5, 19 => 6, 44 => 7, 54 => 8, 59 => 9, 69 => 10] as $maks => $i) if ($d->y <= $maks) return $i;
   return $d->y <= 130 ? 11 : null;
}

function lb1Jk(?string $g): ?string
{
   $g = strtolower(trim((string) $g));
   if (in_array($g, LB1_L, true)) return 'L';
   if (in_array($g, LB1_P, true)) return 'P';
   return null;
}

/** Kode ICD-10 sebuah kunjungan (utama + sekunder bila $semua), unik dan tervalidasi. */
function lb1Kode(?string $utama, ?string $sekunder, bool $semua): array
{
   $kode = [strtoupper(trim((string) $utama))];
   if ($semua && $sekunder !== null && !in_array(trim($sekunder), ['', ',', '[]', 'null'], true)) {
      foreach (preg_split('/[,;]+/', $sekunder) as $x) $kode[] = strtoupper(trim($x, " \t\"'[]"));
   }
   return array_values(array_unique(array_filter($kode, fn($c) => (bool) preg_match('/^[A-Z][0-9]{2}(\.[0-9A-Z]{1,4})?$/', $c))));
}

/** Parameter laporan: bulan (YYYY-MM), unit ('' semua | 'induk' | id unit), jenis (semua|utama), kelompok (kode|kategori). */
function lb1Param(array $in): array
{
   $bulan = (string) ($in['bulan'] ?? date('Y-m'));
   if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulan) || $bulan < '2000-01' || $bulan > date('Y-m', strtotime('+1 month'))) throw new InvalidArgumentException('Bulan tidak valid.');
   $unit = (string) ($in['unit'] ?? '');
   if ($unit !== '' && $unit !== 'induk' && !ctype_digit($unit)) throw new InvalidArgumentException('Unit tidak valid.');
   return [
      'bulan' => $bulan,
      'dari' => $bulan . '-01',
      'sampai' => date('Y-m-t', strtotime($bulan . '-01')),
      'unit' => $unit,
      'jenis' => ($in['jenis'] ?? 'semua') === 'utama' ? 'utama' : 'semua',
      'kelompok' => ($in['kelompok'] ?? 'kode') === 'kategori' ? 'kategori' : 'kode',
   ];
}

/** Laporan LB1. */
function lb1Laporan(mysqli $k, int $idc, array $in): array
{
   $p = lb1Param($in);
   pjSiapkan($k);
   // poli yang termasuk filter unit
   $unitNama = 'Semua (puskesmas induk + jejaring)';
   $poliUnit = null;      // null = semua poli
   $poliKecuali = [];     // untuk 'induk': poli milik unit jejaring dikecualikan
   if ($p['unit'] === 'induk') {
      $unitNama = 'Puskesmas induk (tanpa unit jejaring)';
      foreach (pjDaftar($k, $idc) as $u) if ($u['poli']) $poliKecuali[$u['poli']] = true;
   } elseif ($p['unit'] !== '') {
      $u = pjAmbil($k, $idc, (int) $p['unit']);
      if (!$u) throw new InvalidArgumentException('Unit jejaring tidak ditemukan.');
      $unitNama = $u['jenis'] . ' ' . $u['nama'];
      $poliUnit = (string) $u['poli'];
      if ($poliUnit === '') throw new InvalidArgumentException("Unit {$u['nama']} belum dihubungkan ke poli pendaftaran, jadi belum punya data kunjungan.");
   }

   $semua = $p['jenis'] === 'semua';
   $tahunAwal = substr($p['bulan'], 0, 4) . '-01-01';
   // kunjungan berdiagnosis dari awal tahun sampai akhir bulan laporan, urut waktu (untuk menentukan kasus baru/lama)
   $st = $k->prepare("SELECT pv.visit_date, pv.id_patient, TRIM(pv.id_poli) poli, pv.diagnosa, pv.diagnosa_sekunder, ms.patient_gender, ms.patient_datebirth
      FROM pasien_visit pv LEFT JOIN ms_patient ms ON ms.id_patient = pv.id_patient
      WHERE pv.visit_date BETWEEN ? AND ? AND pv.id_customer = ? AND (pv.visit_status IS NULL OR pv.visit_status <> 99)
        AND ((pv.diagnosa IS NOT NULL AND TRIM(pv.diagnosa) <> '')" . ($semua ? " OR (pv.diagnosa_sekunder IS NOT NULL AND TRIM(pv.diagnosa_sekunder) NOT IN ('', ',', '[]', 'null'))" : '') . ")
      ORDER BY pv.visit_date, pv.id");
   $st->bind_param('ssi', $tahunAwal, $p['sampai'], $idc);
   $st->execute();
   $res = $st->get_result();

   $pernah = [];   // id_patient => [kategori => true]
   $baris = [];
   $ring = ['kunjungan' => 0, 'diagnosis' => 0, 'baru' => 0, 'lama' => 0, 'tanpa_umur' => 0, 'tanpa_jk' => 0, 'pasien' => []];
   $kosong = fn() => ['umur' => array_fill(0, count(LB1_UMUR), ['L' => 0, 'P' => 0]), 'baru' => ['L' => 0, 'P' => 0, 'X' => 0], 'lama' => ['L' => 0, 'P' => 0, 'X' => 0], 'umur_x' => 0];
   while ($r = $res->fetch_assoc()) {
      $tgl = substr((string) $r['visit_date'], 0, 10);
      $pasien = (string) $r['id_patient'];
      $dalam = $tgl >= $p['dari'];
      if ($dalam) {
         $poli = (string) $r['poli'];
         if ($poliUnit !== null && $poli !== $poliUnit) $dalam = false;
         if ($poliKecuali && isset($poliKecuali[$poli])) $dalam = false;
      }
      $kodeKunjungan = lb1Kode($r['diagnosa'], $r['diagnosa_sekunder'], $semua);
      if ($dalam && $kodeKunjungan) {
         $ring['kunjungan']++;
         $ring['pasien'][$pasien] = true;
      }
      $jk = lb1Jk($r['patient_gender']);
      $umur = lb1Umur($r['patient_datebirth'], $tgl);
      $dihitung = [];
      $katKunjungan = [];   // status baru per kategori ditentukan sekali per kunjungan (J06.0 & J06.9 di kunjungan yang sama sama-sama baru)
      foreach ($kodeKunjungan as $kode) {
         $kat = substr($kode, 0, 3);
         $baru = $katKunjungan[$kat] ??= ($pasien === '' || !isset($pernah[$pasien][$kat]));
         if ($pasien !== '') $pernah[$pasien][$kat] = true;
         if (!$dalam) continue;
         $kunci = $p['kelompok'] === 'kategori' ? $kat : $kode;
         if (isset($dihitung[$kunci])) continue;   // satu kunjungan dihitung sekali per baris
         $dihitung[$kunci] = true;
         $b = &$baris[$kunci];
         $b ??= $kosong();
         $ring['diagnosis']++;
         if ($baru) {
            $ring['baru']++;
            $b['baru'][$jk ?? 'X']++;
            if ($umur === null) $b['umur_x']++;
            elseif ($jk) $b['umur'][$umur][$jk]++;
         } else {
            $ring['lama']++;
            $b['lama'][$jk ?? 'X']++;
         }
         unset($b);
      }
      if ($dalam && $kodeKunjungan) {
         if ($umur === null) $ring['tanpa_umur']++;
         if ($jk === null) $ring['tanpa_jk']++;
      }
   }
   $st->close();

   // nama diagnosis
   require_once __DIR__ . '/../controller/report/topDiagnosisService.php';
   ksort($baris, SORT_NATURAL);
   $nama = dgNama($k, array_keys($baris));
   $hasil = [];
   $total = $kosong();
   foreach ($baris as $kode => $b) {
      $b['kode'] = (string) $kode;
      $b['nama'] = $nama[$kode] ?? null;
      $b['bab'] = dgBab((string) $kode)[1];
      $b['jumlah'] = array_sum($b['baru']) + array_sum($b['lama']);
      foreach (['baru', 'lama'] as $j) foreach (['L', 'P', 'X'] as $g) $total[$j][$g] += $b[$j][$g];
      foreach ($b['umur'] as $i => $u) { $total['umur'][$i]['L'] += $u['L']; $total['umur'][$i]['P'] += $u['P']; }
      $total['umur_x'] += $b['umur_x'];
      $hasil[] = $b;
   }
   $total['jumlah'] = array_sum($total['baru']) + array_sum($total['lama']);
   $ring['pasien'] = count($ring['pasien']);
   return ['param' => $p, 'unit_nama' => $unitNama, 'umur' => LB1_UMUR, 'baris' => $hasil, 'total' => $total, 'ringkasan' => $ring];
}
