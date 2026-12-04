<?php
/**
 * Laporan detail kunjungan (satu baris per kunjungan): pasien, no. BPJS, anamnesa, tanda vital,
 * diagnosa (ICD-10 utama + sekunder), terapi obat (resep) dan terapi/tindakan non-obat.
 * Dipakai bersama oleh:
 *   - controller/report/kunjunganDetailController.php (halaman module/admin/rpt_kunjungan_detail)
 *   - module/report/export_kunjungan_detail.php        (Excel)
 *
 * Sumber: pasien_visit (+ ms_patient, ms_provider, icd_10), permintaan_pharmacy (+ details, ms_pharmacy),
 * visit_terapi (+ ms_therapi). Periode = tanggal kunjungan (visit_date). Kunjungan batal (status 99) tidak ikut
 * kecuali difilter "batal".
 */

const KD_MAKS_HARI = 31;

/** Validasi & normalisasi filter. Melempar InvalidArgumentException bila tidak valid. */
function kdParams(array $g): array
{
   $hariIni = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
   $tgl = function ($v) {
      $v = (string) $v;
      $d = DateTime::createFromFormat('!Y-m-d', $v);
      return ($d && $d->format('Y-m-d') === $v) ? $v : null;
   };
   $from = $tgl($g['from'] ?? '') ?? $hariIni;
   $to = $tgl($g['to'] ?? '') ?? $from;
   if ($to < $from) [$from, $to] = [$to, $from];
   if ((new DateTime($from))->diff(new DateTime($to))->days + 1 > KD_MAKS_HARI) {
      throw new InvalidArgumentException('Rentang tanggal maksimal ' . KD_MAKS_HARI . ' hari.');
   }
   $str = fn($k) => mb_substr(trim((string) ($g[$k] ?? '')), 0, 150);
   $status = (string) ($g['status'] ?? '');
   return [
      'from' => $from, 'to' => $to,
      'status' => in_array($status, ['selesai', 'proses', 'batal'], true) ? $status : '',
      'poli' => $str('poli'),
      'dokter' => $str('dokter'),
      'penjamin' => preg_match('/^\d{1,5}$/', (string) ($g['penjamin'] ?? '')) ? (string) $g['penjamin'] : '',
   ];
}

function kdStatus(int $s): string
{
   return match ($s) {
      4 => 'Selesai',
      99 => 'Batal',
      10 => 'Belum check-in',
      1 => 'Menunggu',
      2 => 'Dipanggil',
      3 => 'Dilayani',
      default => 'Belum dilayani',
   };
}

/** Teks rapi: trim, spasi/baris berlebih dibuang, nilai kosong / "-" / "null" -> ''. */
function kdTeks($v): string
{
   $v = trim(preg_replace("/[ \t]+/", ' ', str_replace("\r", '', (string) $v)));
   $v = preg_replace("/\n{2,}/", "\n", $v);
   return in_array(strtolower($v), ['-', 'null', '0', '[]'], true) ? '' : $v;
}

/**
 * Status pulang / tindak lanjut. Dokter menyimpan kode status pulang PCare (kdStatusPulang) ke
 * pasien_visit.kondisi_keluar & visit_out; form RME rawat inap/persalinan menyimpan teks (mis. "Rujuk").
 * Arti kode sama dengan controller/visit/historyLabels.php & form dokter (controller/doctor/kunjunganrj.js).
 */
const KD_STATUS_PULANG = [
   '0' => 'Berobat Jalan',
   '1' => 'Meninggal',
   '3' => 'Berobat Jalan',
   '4' => 'Rujuk Vertikal (rujuk lanjut ke FKRTL)',
   '5' => 'Rujuk Internal',
   '6' => 'Rujuk Horizontal',
   'A' => 'Rujuk Atas Permintaan Sendiri (APS)',
];

function kdStatusPulang(array $r): string
{
   foreach (['kondisi_keluar', 'visit_out', 'tindak_lanjut'] as $kol) {
      $v = trim((string) ($r[$kol] ?? ''));
      if ($v === '' || $v === '-') continue;
      if (isset(KD_STATUS_PULANG[strtoupper($v)])) return KD_STATUS_PULANG[strtoupper($v)];
      return ctype_digit($v) ? 'Kode ' . $v : $v; // kode lain tampil apa adanya, teks (form RME) tetap teks
   }
   return '';
}

function kdUsia(?string $lahir, string $acuan): string
{
   if (!$lahir || str_starts_with($lahir, '0000') || !strtotime($lahir)) return '';
   try {
      $d = (new DateTime($lahir))->diff(new DateTime($acuan));
      return $d->y > 0 ? $d->y . ' th' : ($d->m > 0 ? $d->m . ' bln' : $d->d . ' hr');
   } catch (Throwable $e) {
      return '';
   }
}

function kdGender(?string $g): string
{
   $g = strtolower(trim((string) $g));
   if (in_array($g, ['l', 'pria', 'laki-laki', 'laki laki'], true)) return 'L';
   if (in_array($g, ['p', 'wanita', 'perempuan'], true)) return 'P';
   return '';
}

/** Angka tampil: "36.50" -> "36,5", kosong/0 -> ''. */
function kdAngka($v): string
{
   $v = trim((string) $v);
   if ($v === '' || !is_numeric(str_replace(',', '.', $v))) return kdTeks($v);
   $n = (float) str_replace(',', '.', $v);
   if ($n == 0) return '';
   return str_replace('.', ',', rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.'));
}

/** Nama ICD-10 untuk daftar kode (kode tanpa nama dicoba memakai induknya, mis. K30.1 -> K30). */
function kdNamaIcd(mysqli $k, array $kode): array
{
   $cari = [];
   foreach ($kode as $c) {
      $cari[$c] = true;
      if (strlen($c) > 3) $cari[substr($c, 0, 3)] = true;
   }
   $nama = [];
   foreach (array_chunk(array_keys($cari), 500) as $blok) {
      $st = $k->prepare("SELECT UPPER(TRIM(code)) c, icd10 n FROM icd_10 WHERE code IN (" . implode(',', array_fill(0, count($blok), '?')) . ")");
      $st->bind_param(str_repeat('s', count($blok)), ...$blok);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_NUM) as [$c, $n]) if (trim((string) $n) !== '' && !isset($nama[$c])) $nama[$c] = trim($n);
      $st->close();
   }
   $out = [];
   foreach ($kode as $c) $out[$c] = $nama[$c] ?? $nama[substr($c, 0, 3)] ?? '';
   return $out;
}

/** Pecah teks diagnosa ("K30, J06.9" / "K30 - Dispepsia; J06.9 - ...") menjadi kode ICD-10 unik. */
function kdKodeIcd(string $s): array
{
   preg_match_all('/\b([A-Z][0-9]{2}(?:\.[0-9A-Z]{1,4})?)\b/', strtoupper($s), $m);
   return array_values(array_unique($m[1]));
}

/**
 * Baris kunjungan lengkap. Mengembalikan [baris[], total sebelum dipotong].
 * pv.* dipakai (bukan daftar kolom) karena sebagian kolom anamnesa hanya ada di sebagian instalasi.
 */
function kdData(mysqli $k, string $idc, array $p): array
{
   $sql = "SELECT pv.*, ms.patient_name, ms.nomor_rm AS rm_pasien, ms.patient_bpjs, ms.patient_nik, ms.patient_gender,
                  ms.patient_datebirth, ms.patient_address, prv.provider_name
           FROM pasien_visit pv
           LEFT JOIN ms_patient ms ON ms.id_patient = pv.id_patient
           LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
           WHERE pv.visit_date BETWEEN ? AND ? AND pv.id_customer = ?";
   $tipe = 'sss';
   $arg = [$p['from'], $p['to'], $idc];
   if ($p['status'] === 'batal') $sql .= ' AND pv.visit_status = 99';
   else {
      $sql .= ' AND (pv.visit_status IS NULL OR pv.visit_status <> 99)';
      if ($p['status'] === 'selesai') $sql .= ' AND pv.visit_status = 4';
      elseif ($p['status'] === 'proses') $sql .= ' AND (pv.visit_status IS NULL OR pv.visit_status <> 4)';
   }
   foreach (['poli' => 'pv.id_poli', 'dokter' => 'pv.id_doctor', 'penjamin' => 'pv.id_provider'] as $f => $kol) {
      if ($p[$f] === '') continue;
      $sql .= " AND $kol = ?";
      $tipe .= 's';
      $arg[] = $p[$f];
   }
   $sql .= ' ORDER BY pv.visit_date, pv.visit_time, pv.visit_ID';
   $st = $k->prepare($sql);
   $st->bind_param($tipe, ...$arg);
   $st->execute();
   $hasil = $st->get_result();
   $kunj = [];
   while ($r = $hasil->fetch_assoc()) $kunj[] = $r;
   $hasil->free();
   $st->close();
   if (!$kunj) return [];

   $ids = array_values(array_unique(array_map(fn($r) => (string) $r['visit_ID'], $kunj)));
   $obat = kdObat($k, $idc, $ids);
   $terapi = kdTerapi($k, $ids);

   // nama ICD-10 sekali untuk semua kode
   $semuaKode = [];
   foreach ($kunj as &$r) {
      $r['_utama'] = kdKodeIcd((string) ($r['diagnosa'] ?? ''));
      $r['_sek'] = array_values(array_diff(kdKodeIcd((string) ($r['diagnosa_sekunder'] ?? '')), $r['_utama']));
      foreach (array_merge($r['_utama'], $r['_sek']) as $c) $semuaKode[$c] = true;
   }
   unset($r);
   $namaIcd = $semuaKode ? kdNamaIcd($k, array_keys($semuaKode)) : [];
   $fmtIcd = fn(array $kode) => implode("\n", array_map(fn($c) => $c . (($namaIcd[$c] ?? '') !== '' ? ' - ' . $namaIcd[$c] : ''), $kode));

   $out = [];
   foreach ($kunj as $r) {
      $id = (string) $r['visit_ID'];
      $td = kdTeks($r['tekanan_darah'] ?? '');
      if (($td === '' || !str_contains($td, '/')) && kdAngka($r['sistole'] ?? '') !== '') $td = kdAngka($r['sistole']) . '/' . kdAngka($r['diastole'] ?? '');
      $diagTeks = kdTeks($r['diagnosa'] ?? '');
      $out[] = [
         'visit_ID' => $id,
         'tanggal' => (string) $r['visit_date'],
         'jam' => substr((string) ($r['visit_time'] ?? ''), 0, 5),
         'status' => kdStatus((int) ($r['visit_status'] ?? 0)),
         'pasien' => kdTeks($r['patient_name'] ?? '') ?: kdTeks($r['patient_name_pcare'] ?? '') ?: '-',
         'nomor_rm' => kdTeks($r['rm_pasien'] ?? '') ?: kdTeks($r['nomor_rm'] ?? ''),
         'nik' => kdTeks($r['patient_nik'] ?? ''),
         'bpjs' => kdTeks($r['noKartu'] ?? '') ?: kdTeks($r['patient_bpjs'] ?? ''),
         'jk' => kdGender($r['patient_gender'] ?? ''),
         'tgl_lahir' => (string) ($r['patient_datebirth'] ?? ''),
         'usia' => kdUsia($r['patient_datebirth'] ?? null, (string) $r['visit_date']),
         'alamat' => kdTeks($r['patient_address'] ?? ''),
         'poli' => kdTeks($r['id_poli'] ?? ''),
         'dokter' => kdTeks($r['id_doctor'] ?? ''),
         'penjamin' => kdTeks($r['provider_name'] ?? '') ?: 'Lainnya',
         'jenis' => kdTeks($r['source_hub'] ?? ''),
         // anamnesa & pemeriksaan
         'keluhan' => kdTeks($r['anamnesa'] ?? ''),
         'rps' => kdTeks($r['riwayat_penyakit_sekarang'] ?? ''),
         'rpd' => kdTeks($r['riwayat_penyakit_pribadi'] ?? ''),
         'alergi' => kdTeks($r['alergi_obat'] ?? '') ?: kdTeks($r['riwayat_alergi'] ?? ''),
         'pemeriksaan_fisik' => kdTeks($r['pemeriksaan_fisik'] ?? ''),
         // tanda vital
         'td' => $td === '/' ? '' : $td,
         'nadi' => kdAngka($r['nadi'] ?? ''),
         'rr' => kdAngka($r['respirasi'] ?? ''),
         'suhu' => kdAngka($r['suhu'] ?? ''),
         'spo2' => kdAngka($r['saturasi'] ?? ''),
         'bb' => kdAngka($r['berat_badan'] ?? ''),
         'tb' => kdAngka($r['tinggi_badan'] ?? ''),
         'lp' => kdAngka($r['lingkar_perut'] ?? ''),
         'imt' => trim(kdAngka($r['bmi'] ?? '') . (kdTeks($r['bmi_keterangan'] ?? '') !== '' ? ' (' . kdTeks($r['bmi_keterangan']) . ')' : '')),
         // diagnosa: kode ICD bila ada, selain itu teks apa adanya
         'diagnosa' => $r['_utama'] ? $fmtIcd($r['_utama']) : $diagTeks,
         'diagnosa_sekunder' => $fmtIcd($r['_sek']),
         'obat' => implode("\n", $obat[$id] ?? []),
         'terapi' => implode("\n", $terapi[$id] ?? []),
         'tindak_lanjut' => kdStatusPulang($r),
      ];
   }
   return $out;
}

/** Obat per kunjungan: "Paracetamol 500 mg · 10 tab · 3x1" ; racikan dikelompokkan. */
function kdObat(mysqli $k, string $idc, array $ids): array
{
   $tiket = [];
   foreach (array_chunk($ids, 2000) as $potong) {
      $st = $k->prepare("SELECT id_permintaan_farmasi, id_visit, tipe_obat, rck_nama, rck_jumlah, rck_satuan, rck_signa
         FROM permintaan_pharmacy WHERE id_customer = ? AND id_visit IN (" . implode(',', array_fill(0, count($potong), '?')) . ")
         ORDER BY id_permintaan_farmasi");
      $st->bind_param('s' . str_repeat('s', count($potong)), $idc, ...$potong);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $t) $tiket[(int) $t['id_permintaan_farmasi']] = $t;
      $st->close();
   }
   if (!$tiket) return [];

   $item = [];
   foreach (array_chunk(array_keys($tiket), 5000) as $potong) {
      $st = $k->prepare("SELECT d.id_permintaan_farmasi, d.qty, d.signa,
            COALESCE(NULLIF(TRIM(m.pharmacy_name_generic), ''), NULLIF(TRIM(m.pharmacy_name_trade), ''), '(obat tidak ada di master)') nama,
            m.pharmacy_unit satuan
         FROM permintaan_pharmacy_details d LEFT JOIN ms_pharmacy m ON m.id_pharmacy = d.id_pharmacy
         WHERE d.id_permintaan_farmasi IN (" . implode(',', array_fill(0, count($potong), '?')) . ")");
      $st->bind_param(str_repeat('i', count($potong)), ...$potong);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $d) $item[(int) $d['id_permintaan_farmasi']][] = $d;
      $st->close();
   }

   $out = [];
   foreach ($tiket as $id => $t) {
      $baris = $item[$id] ?? [];
      if (!$baris) continue;
      $satuan = fn($u) => preg_match('/\p{L}/u', (string) $u) ? ' ' . trim((string) $u) : '';
      if (strcasecmp(trim((string) $t['tipe_obat']), 'Racikan') === 0) {
         $isi = implode(', ', array_map(fn($d) => trim($d['nama'] . ' ' . kdAngka($d['qty'])), $baris));
         $jml = trim(kdAngka($t['rck_jumlah'] ?? '') . ' ' . kdTeks($t['rck_satuan'] ?? ''));
         $out[$t['id_visit']][] = 'Racikan' . (kdTeks($t['rck_nama'] ?? '') !== '' ? ' ' . kdTeks($t['rck_nama']) : '') . ': ' . $isi
            . ($jml !== '' ? ' · ' . $jml : '') . (kdTeks($t['rck_signa'] ?? '') !== '' ? ' · ' . kdTeks($t['rck_signa']) : '');
         continue;
      }
      foreach ($baris as $d) {
         $q = kdAngka($d['qty']);
         $out[$t['id_visit']][] = $d['nama'] . ($q !== '' ? ' · ' . $q . $satuan($d['satuan']) : '') . (kdTeks($d['signa']) !== '' ? ' · ' . kdTeks($d['signa']) : '');
      }
   }
   return $out;
}

/** Terapi / tindakan non-obat dari form pemeriksaan (visit_terapi + ms_therapi). */
function kdTerapi(mysqli $k, array $ids): array
{
   $out = [];
   foreach (array_chunk($ids, 2000) as $potong) {
      $st = $k->prepare("SELECT vt.nomor_visit, mt.terapi_name, vt.detail FROM visit_terapi vt
         LEFT JOIN ms_therapi mt ON mt.id_terapi = vt.id_terapi
         WHERE vt.nomor_visit IN (" . implode(',', array_fill(0, count($potong), '?')) . ")");
      $st->bind_param(str_repeat('s', count($potong)), ...$potong);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $t) {
         $n = kdTeks($t['terapi_name'] ?? '');
         $d = kdTeks($t['detail'] ?? '');
         if ($n === '' && $d === '') continue;
         $out[$t['nomor_visit']][] = $n !== '' && $d !== '' && strcasecmp($n, $d) !== 0 ? "$n: $d" : ($n ?: $d);
      }
      $st->close();
   }
   return $out;
}

/** Ringkasan kecil untuk kartu halaman. */
function kdRingkasan(array $rows): array
{
   $pasien = $bpjs = [];
   $r = ['kunjungan' => count($rows), 'pasien' => 0, 'bpjs' => 0, 'ttv' => 0, 'diagnosa' => 0, 'obat' => 0];
   foreach ($rows as $x) {
      $pasien[$x['nomor_rm'] ?: $x['visit_ID']] = true;
      if (stripos($x['penjamin'], 'bpjs') !== false || $x['bpjs'] !== '') $r['bpjs']++;
      if ($x['td'] !== '' || $x['nadi'] !== '' || $x['suhu'] !== '') $r['ttv']++;
      if ($x['diagnosa'] !== '') $r['diagnosa']++;
      if ($x['obat'] !== '') $r['obat']++;
   }
   $r['pasien'] = count($pasien);
   return $r;
}

/** Pilihan filter: poli & dokter yang pernah dipakai faskes, penjamin dari master. */
function kdOpsi(mysqli $k, string $idc): array
{
   $ambil = function (string $kol) use ($k, $idc): array {
      $st = $k->prepare("SELECT DISTINCT TRIM($kol) v FROM pasien_visit WHERE id_customer = ? AND visit_date >= CURDATE() - INTERVAL 180 DAY
         AND $kol IS NOT NULL AND TRIM($kol) <> '' ORDER BY v LIMIT 300");
      $st->bind_param('s', $idc);
      $st->execute();
      $v = array_column($st->get_result()->fetch_all(MYSQLI_NUM), 0);
      $st->close();
      return $v;
   };
   $penjamin = [];
   foreach ($k->query("SELECT id_provider, provider_name FROM ms_provider ORDER BY provider_name")->fetch_all(MYSQLI_NUM) as [$id, $n]) $penjamin[] = ['id' => (string) $id, 'nama' => $n];
   return ['poli' => $ambil('id_poli'), 'dokter' => $ambil('id_doctor'), 'penjamin' => $penjamin];
}

function kdKlinik(mysqli $k, string $idc): string
{
   $st = $k->prepare("SELECT clinic_name FROM setting_clinic WHERE id_customer = ? LIMIT 1");
   $st->bind_param('s', $idc);
   $st->execute();
   $n = ($st->get_result()->fetch_assoc() ?: [])['clinic_name'] ?? 'Klinik';
   $st->close();
   return (string) $n;
}

function kdTglIndo(string $ymd): string
{
   $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
   [$y, $m, $d] = explode('-', $ymd);
   return (int) $d . ' ' . $b[(int) $m] . ' ' . $y;
}
