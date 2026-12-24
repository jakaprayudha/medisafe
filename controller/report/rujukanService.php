<?php
/**
 * Laporan rujukan keluar (module/admin/rpt_rujukan) — dipakai controller dan export Excel.
 * Kunjungan rujukan ditentukan utility/rujukanPasien.php (sama dengan tab Rujukan di detail pasien).
 * Detail tujuan (faskes, spesialis, tanggal rencana) dari pcare_kunjungan lewat pasien_visit.noKunjung (ber-index).
 * Tanggal = tanggal kunjungan.
 */
require_once __DIR__ . '/appointmentService.php'; // apGender, apOpsi, apKlinik, apTglIndo
require_once __DIR__ . '/../../utility/rujukanPasien.php';

const RJR_MAKS_HARI = 366;

function rjrParams(array $in): array
{
   $tgl = function ($v, $def) {
      $v = is_string($v) ? trim($v) : '';
      if ($v === '') return $def;
      $d = DateTime::createFromFormat('!Y-m-d', $v);
      if (!$d || $d->format('Y-m-d') !== $v) throw new InvalidArgumentException('Format tanggal tidak valid.');
      return $v;
   };
   $from = $tgl($in['fromDate'] ?? null, date('Y-m-01'));
   $to = $tgl($in['toDate'] ?? null, date('Y-m-d'));
   if ($to < $from) [$from, $to] = [$to, $from];
   $hari = (new DateTime($from))->diff(new DateTime($to))->days + 1;
   if ($hari > RJR_MAKS_HARI) throw new InvalidArgumentException('Rentang tanggal maksimal ' . RJR_MAKS_HARI . ' hari.');
   $str = fn($k) => is_string($in[$k] ?? null) ? mb_substr(trim($in[$k]), 0, 150) : '';
   $jenis = $str('jenis');
   return ['from' => $from, 'to' => $to, 'hari' => $hari, 'doctor' => $str('doctor'), 'poli' => $str('poli'),
      'jenis' => isset(RJ_JENIS[$jenis]) ? $jenis : ''];
}

function rjrLabelFilter(array $p): string
{
   $f = [];
   if ($p['jenis'] !== '') $f[] = RJ_JENIS[$p['jenis']];
   if ($p['doctor'] !== '') $f[] = 'Dokter: ' . $p['doctor'];
   if ($p['poli'] !== '') $f[] = 'Poli: ' . $p['poli'];
   return $f ? implode(' · ', $f) : 'Semua rujukan';
}

function rjrQ(mysqli $k, string $sql, string $t, array $a): array
{
   $st = $k->prepare($sql);
   if (!$st) throw new RuntimeException('Gagal menyiapkan laporan rujukan.');
   $st->bind_param($t, ...$a);
   if (!$st->execute()) throw new RuntimeException('Gagal mengambil laporan rujukan.');
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

/** Filter dokter/poli (alias pv) yang sama untuk data rujukan dan pembagi rasio. */
function rjrSaring(array $p, string &$t, array &$a): string
{
   $w = '';
   if ($p['doctor'] !== '') { $w .= ' AND pv.id_doctor = ?'; $t .= 's'; $a[] = $p['doctor']; }
   if ($p['poli'] !== '') { $w .= ' AND pv.id_poli = ?'; $t .= 's'; $a[] = $p['poli']; }
   return $w;
}

function rjrTgl(?string $v): ?string
{
   $v = substr(trim((string) $v), 0, 10);
   return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v > '1900-01-01' ? $v : null;
}

function rjrRows(mysqli $k, int $idc, array $p): array
{
   $t = 'ssi';
   $a = [$p['from'], $p['to'], $idc];
   $saring = rjrSaring($p, $t, $a);
   $rows = rjrQ($k, "SELECT pv.visit_ID, pv.visit_date, pv.visit_time, pv.id_poli, pv.id_doctor, pv.diagnosa, pv.noKunjung, pv.noKartu,
         pv.kondisi_keluar, pv.visit_out, pv.cara_keluar, mp.provider_name,
         ms.patient_name, ms.nomor_rm, ms.patient_gender, ms.patient_datebirth,
         pk.nmfaskes, pk.kdppk, pk.nmSubSpesialis1, pk.nmKategori, pk.tglEstRujuk, pk.kdDiag1, pk.nmDiag1, pk.catatan, pk.nmPoli
      FROM pasien_visit pv
      LEFT JOIN ms_patient ms ON ms.id_patient = pv.id_patient
      LEFT JOIN ms_provider mp ON mp.id_provider = pv.id_provider
      LEFT JOIN pcare_kunjungan pk ON pv.noKunjung <> '' AND pk.noKunjungan = pv.noKunjung
      WHERE pv.visit_date BETWEEN ? AND ? AND pv.id_customer = ? AND " . rjSyarat() . $saring . "
      ORDER BY pv.visit_date DESC, pv.visit_time DESC", $t, $a);
   $out = [];
   foreach ($rows as $r) {
      $jenis = rjJenisKode($r);
      if ($p['jenis'] !== '' && $jenis !== $p['jenis']) continue;
      $tgl = rjrTgl($r['visit_date']) ?? $p['from'];
      $lahir = rjrTgl($r['patient_datebirth']);
      $umur = $lahir && $lahir <= $tgl ? (new DateTime($lahir))->diff(new DateTime($tgl))->y : null;
      $kdDiag = trim((string) $r['kdDiag1']);
      $out[] = [
         'tanggal' => $tgl,
         'jam' => substr((string) $r['visit_time'], 0, 5),
         'nama' => trim((string) $r['patient_name']),
         'rm' => trim((string) $r['nomor_rm']),
         'noKartu' => trim((string) $r['noKartu']),
         'gender' => apGender($r['patient_gender']),
         'umur' => $umur,
         'poli' => trim((string) (trim((string) $r['id_poli']) !== '' ? $r['id_poli'] : $r['nmPoli'])),
         'dokter' => trim((string) $r['id_doctor']),
         'jenis' => $jenis,
         'jenis_label' => RJ_JENIS[$jenis],
         'tujuan' => trim((string) $r['nmfaskes']),
         'kdppk' => trim((string) $r['kdppk']),
         'spesialis' => trim((string) ($r['nmSubSpesialis1'] ?: $r['nmKategori'])),
         'rencana' => rjrTgl($r['tglEstRujuk']),
         'diag_kode' => $kdDiag !== '' ? $kdDiag : trim((string) $r['diagnosa']),
         'diag_nama' => $kdDiag !== '' ? trim((string) $r['nmDiag1']) : '',
         'catatan' => trim((string) $r['catatan']),
         'bayar' => trim((string) $r['provider_name']),
         'no_kunjungan' => trim((string) $r['noKunjung']),
      ];
   }
   return $out;
}

/** Jumlah kunjungan (tidak batal) pada periode & filter yang sama — pembagi rasio rujukan. */
function rjrKunjungan(mysqli $k, int $idc, array $p): int
{
   $t = 'ssi';
   $a = [$p['from'], $p['to'], $idc];
   $saring = rjrSaring($p, $t, $a);
   return (int) (rjrQ($k, "SELECT COUNT(*) n FROM pasien_visit pv WHERE pv.visit_date BETWEEN ? AND ? AND pv.id_customer = ?
      AND (pv.visit_status IS NULL OR pv.visit_status <> 99)" . $saring, $t, $a)[0]['n'] ?? 0);
}

function rjrHitung(array $rows, callable $kunci, int $maks = 10, string $kosong = 'Tidak tercatat'): array
{
   $n = [];
   foreach ($rows as $r) {
      $k = trim((string) $kunci($r));
      $k = $k === '' ? $kosong : $k;
      $n[$k] = ($n[$k] ?? 0) + 1;
   }
   arsort($n);
   $out = [];
   foreach (array_slice($n, 0, $maks, true) as $k => $v) $out[] = ['nama' => (string) $k, 'jumlah' => $v];
   $sisa = array_sum(array_slice($n, $maks));
   if ($sisa) $out[] = ['nama' => 'Lainnya', 'jumlah' => $sisa];
   return $out;
}

function rjrRingkasan(array $rows, array $p, int $kunjungan): array
{
   $total = count($rows);
   $jenis = array_fill_keys(array_keys(RJ_JENIS), 0);
   foreach ($rows as $r) $jenis[$r['jenis']]++;
   $harian = $p['hari'] <= 62;
   $tren = [];
   $c = new DateTime($p['from']);
   $akhir = new DateTime($p['to']);
   while ($c <= $akhir) {
      $tren[$harian ? $c->format('Y-m-d') : $c->format('Y-m')] = 0;
      $c->modify($harian ? '+1 day' : 'first day of next month');
   }
   foreach ($rows as $r) {
      $k = $harian ? $r['tanggal'] : substr($r['tanggal'], 0, 7);
      if (isset($tren[$k])) $tren[$k]++;
   }
   $tercatat = count(array_filter($rows, fn($r) => $r['tujuan'] !== '' || $r['kdppk'] !== ''));
   return [
      'total' => $total,
      'kunjungan' => $kunjungan,
      'rasio' => $kunjungan ? round($total / $kunjungan * 100, 2) : null,
      'jenis' => array_map(fn($k, $v) => ['kode' => $k, 'nama' => RJ_JENIS[$k], 'jumlah' => $v], array_keys($jenis), $jenis),
      'pasien' => count(array_unique(array_map(fn($r) => $r['rm'] !== '' ? $r['rm'] : $r['nama'], $rows))),
      'tujuan_tercatat' => $tercatat,
      'periode' => $harian ? 'hari' : 'bulan',
      'tren' => array_map(fn($k, $v) => ['t' => $k, 'n' => $v], array_keys($tren), $tren),
      'faskes' => rjrHitung($rows, fn($r) => $r['tujuan'] ?: ($r['kdppk'] ? 'Kode ' . $r['kdppk'] : '')),
      'spesialis' => rjrHitung($rows, fn($r) => $r['spesialis']),
      'diagnosa' => rjrHitung($rows, fn($r) => trim($r['diag_kode'] . ($r['diag_nama'] ? ' ' . $r['diag_nama'] : '')), 10, 'Tanpa diagnosa'),
      'dokter' => rjrHitung($rows, fn($r) => $r['dokter'], 10, 'Tanpa dokter'),
      'poli' => rjrHitung($rows, fn($r) => $r['poli'], 8, 'Tanpa poli'),
   ];
}
