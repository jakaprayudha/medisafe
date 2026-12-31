<?php
/**
 * Dokumen yang pernah diterbitkan / ditandatangani untuk satu pasien (tab Dokumen di module/admin/patient_details).
 *   GET ?pt=<id_patient> -> {surat: [...], tte: [...], unggah: [...]}
 * surat: enam jenis surat bernomor (module/letter/*), terhubung lewat pasien_visit.id_visit; ditambah surat per kunjungan
 *        tanpa nomor: SPP & Surat Rujukan (dari pcare_kunjungan), Surat Pernyataan Peserta (pasien_visit.signature_path),
 *        Surat Persetujuan Opname (pasien_visit.signature_opname).
 * tte:   cetakan bertanda tangan elektronik QR (cetak_dokumen + cetak_tte, utility/cetakTte.php); setiap cetak ulang
 *        menambah satu terbitan, jadi dikelompokkan per kunjungan + jenis dengan terbitan terakhir di depan.
 * unggah: berkas yang diunggah per kunjungan — SEP/FKPP/Informed Consent (kolom pasien_visit), Dokumen klaim lainnya
 *        (judul bebas; di sinilah KTP, KK, dan kartu BPJS biasanya diunggah), dokumen/foto perawatan (pasien_dokumen),
 *        dan Buku KIA. Jenis KTP/KK/BPJS ditebak dari judul. path = lokasi file relatif ke root aplikasi.
 * Hanya membaca. Tabel yang belum ada di faskes dilewati.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function dtJawab(array $d, int $code = 200): void
{
   http_response_code($code);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

function dtSemua(mysqli $k, string $sql, string $t, array $p): array
{
   $st = $k->prepare($sql);
   $st->bind_param($t, ...$p);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$role = (string) ($_SESSION['roles'] ?? '');
$pt = (int) ($_GET['pt'] ?? 0);
session_write_close();
if ($idc <= 0) dtJawab(['success' => false, 'message' => 'Session tidak valid / expired'], 401);
if ($pt <= 0 || !dtSemua($koneksi, "SELECT 1 FROM ms_patient WHERE id_patient = ? AND id_customer = ? LIMIT 1", 'ii', [$pt, $idc])) {
   dtJawab(['success' => false, 'message' => 'Pasien tidak ditemukan.'], 404);
}
$ptS = (string) $pt;
// halaman cetak surat menolak role klinis (cetak oleh admin), jadi tombolnya tidak ditawarkan
$bolehCetak = !in_array($role, ['dokter', 'perawat', 'bidan'], true);

// jenis => [tabel, judul, halaman cetak]
const DT_SURAT = [
   'sakit' => ['surat_sakit', 'Surat Keterangan Sakit', 'surat-keterangan-sakit'],
   'sehat' => ['surat_sehat', 'Surat Keterangan Sehat', 'surat-keterangan-sehat'],
   'berobat' => ['surat_berobat', 'Surat Keterangan Berobat', 'surat-keterangan-berobat'],
   'rawatinap' => ['surat_rawat_inap', 'Surat Keterangan Rawat Inap', 'surat-keterangan-rawat-inap'],
   'mata' => ['surat_pemeriksaan_mata', 'Surat Hasil Pemeriksaan Mata', 'surat-pemeriksaan-mata'],
   'kematian' => ['surat_kematian', 'Surat Keterangan Kematian', 'surat-keterangan-kematian'],
];

$surat = [];
foreach (DT_SURAT as $jenis => [$tabel, $judul, $cetak]) {
   try {
      $rows = dtSemua($koneksi, "SELECT ss.id, ss.nomor_surat, ss.tanggal_surat, ss.created_by, pv.visit_ID, pv.visit_date, pv.id_poli
         FROM $tabel ss INNER JOIN pasien_visit pv ON pv.id_visit = ss.id_visit
         WHERE pv.id_patient = ? AND pv.id_customer = ?", 'si', [$ptS, $idc]);
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1146) error_log('[dokumenTerbitPasien] ' . $tabel . ': ' . $e->getMessage()); // 1146 = tabel belum ada
      continue;
   }
   foreach ($rows as $r) {
      $surat[] = [
         'jenis' => $jenis,
         'judul' => $judul,
         'nomor' => $r['nomor_surat'],
         'tanggal' => substr((string) $r['tanggal_surat'], 0, 10),
         'oleh' => $r['created_by'],
         'visit' => $r['visit_ID'],
         'tgl_kunjungan' => substr((string) $r['visit_date'], 0, 10),
         'poli' => $r['id_poli'],
         'cetak' => $bolehCetak ? 'module/letter/print/' . $cetak . '?id=' . (int) $r['id'] : null,
      ];
   }
}
// Surat/formulir per kunjungan tanpa tabel bernomor: ada bila datanya ada (tanda tangan / kunjungan PCare).
$rmPasien = (string) (dtSemua($koneksi, "SELECT nomor_rm FROM ms_patient WHERE id_patient = ? LIMIT 1", 'i', [$pt])[0]['nomor_rm'] ?? '');
$buka = fn(string $doc, string $visit) => 'module/cetak/buka?' . http_build_query(['doc' => $doc, 'no' => $visit, 'rm' => $rmPasien]);
$formulir = [];
try {
   $formulir = dtSemua($koneksi, "SELECT pv.visit_ID, pv.visit_date, pv.id_poli, pv.id_doctor, pv.noKunjung, pv.signature_path, pv.signature_opname,
         pv.opname_keluarga_name, pk.noKunjungan, pk.kdStatusPulang
      FROM pasien_visit pv
      LEFT JOIN pcare_kunjungan pk ON pv.noKunjung <> '' AND pk.noKunjungan = pv.noKunjung
      WHERE pv.id_patient = ? AND pv.id_customer = ? AND (pv.visit_status IS NULL OR pv.visit_status <> 99)
        AND (pk.noKunjungan IS NOT NULL OR (pv.signature_path IS NOT NULL AND pv.signature_path <> '') OR (pv.signature_opname IS NOT NULL AND pv.signature_opname <> ''))",
      'si', [$ptS, $idc]);
} catch (Throwable $e) {
   if ((int) $e->getCode() !== 1146) error_log('[dokumenTerbitPasien] formulir: ' . $e->getMessage());
}
foreach ($formulir as $r) {
   $dasar = ['tanggal' => substr((string) $r['visit_date'], 0, 10), 'visit' => $r['visit_ID'], 'tgl_kunjungan' => substr((string) $r['visit_date'], 0, 10), 'poli' => $r['id_poli']];
   $noKj = (string) $r['noKunjungan'];
   if ($noKj !== '') {
      $surat[] = $dasar + ['jenis' => 'spp', 'judul' => 'Surat Pernyataan Pelayanan di FKTP (SPP)', 'nomor' => $noKj, 'oleh' => $r['id_doctor'],
         'ket' => 'Dari data kunjungan PCare', 'cetak' => 'controller/doctor/cetakan-spp.php?id=' . rawurlencode($noKj)];
      if (in_array((string) $r['kdStatusPulang'], ['4', '6'], true)) {
         $surat[] = $dasar + ['jenis' => 'rujukan', 'judul' => 'Surat Rujukan (PCare)', 'nomor' => $noKj, 'oleh' => $r['id_doctor'],
            'ket' => 'Dari data kunjungan PCare', 'cetak' => 'controller/doctor/cetakan-rujukan.php?id=' . rawurlencode($noKj)];
      }
   }
   if (trim((string) $r['signature_path']) !== '') {
      $surat[] = $dasar + ['jenis' => 'pernyataan', 'judul' => 'Surat Pernyataan Peserta', 'nomor' => null, 'oleh' => null,
         'ket' => 'Ditandatangani pasien', 'cetak' => $buka('formulir_pernyataan', (string) $r['visit_ID'])];
   }
   if (trim((string) $r['signature_opname']) !== '') {
      $nm = trim((string) $r['opname_keluarga_name']);
      $surat[] = $dasar + ['jenis' => 'opname', 'judul' => 'Surat Persetujuan Opname', 'nomor' => null, 'oleh' => null,
         'ket' => 'Ditandatangani' . ($nm !== '' ? ' ' . $nm : ' pasien/keluarga'), 'cetak' => $buka('formulir_surat_persetujuan', (string) $r['visit_ID'])];
   }
}
usort($surat, fn($a, $b) => strcmp($b['tanggal'], $a['tanggal']));

$tte = [];
try {
   $dok = dtSemua($koneksi, "SELECT d.id_dokumen, d.jenis, d.judul, d.visit_ID, d.dibuat_oleh, d.dibuat_pada, d.jumlah_halaman, pv.visit_date
      FROM cetak_dokumen d INNER JOIN pasien_visit pv ON pv.visit_ID = d.visit_ID AND pv.id_customer = d.id_customer
      WHERE d.id_customer = ? AND pv.id_patient = ?
      ORDER BY d.dibuat_pada DESC, d.id_dokumen DESC LIMIT 1000", 'is', [$idc, $ptS]);
   $kelompok = [];
   foreach ($dok as $d) {
      $kunci = $d['visit_ID'] . '|' . $d['jenis'];
      if (isset($kelompok[$kunci])) {
         $kelompok[$kunci]['jumlah']++;
         continue;
      }
      $kelompok[$kunci] = [
         'id' => (int) $d['id_dokumen'],
         'judul' => $d['judul'],
         'visit' => $d['visit_ID'],
         'tgl_kunjungan' => substr((string) $d['visit_date'], 0, 10),
         'terbit' => $d['dibuat_pada'],
         'oleh' => $d['dibuat_oleh'],
         'halaman' => $d['jumlah_halaman'] !== null ? (int) $d['jumlah_halaman'] : null,
         'jumlah' => 1,
         'penanda' => [],
      ];
   }
   $tte = array_values($kelompok);
   if ($tte) {
      require_once __DIR__ . '/../../utility/cetakTte.php';
      $ids = array_column($tte, 'id');
      $ttd = dtSemua($koneksi, "SELECT id_dokumen, kode, nama, peran, status_ekyc FROM cetak_tte
         WHERE id_customer = ? AND id_dokumen IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY id_tte",
         'i' . str_repeat('i', count($ids)), [$idc, ...$ids]);
      $per = [];
      foreach ($ttd as $t) {
         $per[(int) $t['id_dokumen']][] = ['nama' => $t['nama'], 'peran' => $t['peran'], 'ekyc' => tteLabelEkyc($t['status_ekyc'])[0],
            'url' => 'module/verify/verifikasi-tte?k=' . rawurlencode($t['kode'])];
      }
      foreach ($tte as &$x) $x['penanda'] = $per[$x['id']] ?? [];
      unset($x);
   }
} catch (Throwable $e) {
   if ((int) $e->getCode() !== 1146) error_log('[dokumenTerbitPasien] cetak_dokumen: ' . $e->getMessage());
}

// ---------- berkas unggahan per kunjungan ----------
const DT_KATEGORI = ['ktp' => 'KTP', 'kk' => 'Kartu Keluarga', 'bpjs' => 'Kartu BPJS', 'sep' => 'SEP', 'fkpp' => 'FKPP',
   'informed' => 'Informed Consent', 'kia' => 'Buku KIA', 'perawatan' => 'Foto perawatan', 'lain' => 'Lainnya'];

/** Tebak jenis dari judul dokumen yang diketik petugas. */
function dtKategori(string $judul): string
{
   $j = ' ' . strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $judul)) . ' ';
   if (preg_match('/ (e )?ktp | kartu tanda penduduk | identitas /', $j)) return 'ktp';
   if (preg_match('/ kk | kartu keluarga /', $j)) return 'kk';
   if (preg_match('/ sep | surat eligibilitas /', $j)) return 'sep';
   if (preg_match('/ fkpp /', $j)) return 'fkpp';
   if (preg_match('/ informed | inform consent | persetujuan tindakan /', $j)) return 'informed';
   if (preg_match('/ bpjs | jkn | kis | kartu indonesia sehat | kartu peserta /', $j)) return 'bpjs';
   return 'lain';
}

/** Path relatif root aplikasi ("uploads/..."), atau null bila tidak wajar. */
function dtPath(?string $v, string $folder): ?string
{
   $v = str_replace('\\', '/', trim((string) $v));
   if ($v === '') return null;
   $v = preg_replace('#^(\.\./)+|^/+#', '', $v);
   if (strpos($v, '/') === false) $v = $folder . $v;
   if (strpos($v, '..') !== false || strpos($v, 'uploads/') !== 0) return null;
   return $v;
}

$root = dirname(__DIR__, 2);
$unggah = [];
$tambah = function (string $kat, string $judul, ?string $path, array $pv, ?string $waktu, string $sumber) use (&$unggah, $root) {
   if ($path === null) return;
   $ada = is_file("$root/$path");
   $unggah[] = [
      'kategori' => $kat,
      'label' => DT_KATEGORI[$kat],
      'judul' => $judul,
      'path' => $path,
      'url' => implode('/', array_map('rawurlencode', explode('/', $path))),
      'ada' => $ada,
      'ukuran' => $ada ? filesize("$root/$path") : null,
      'ext' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
      'waktu' => $waktu ?: ($ada ? date('Y-m-d H:i', filemtime("$root/$path")) : null),
      'visit' => $pv['visit_ID'],
      'tgl_kunjungan' => substr((string) $pv['visit_date'], 0, 10),
      'poli' => $pv['id_poli'],
      'sumber' => $sumber,
   ];
};
$waktuNama = fn(string $f) => preg_match('/_(\d{10})\.[a-z]+$/i', $f, $m) ? date('Y-m-d H:i', (int) $m[1]) : null;

$kunjungan = [];
try {
   $kunjungan = dtSemua($koneksi, "SELECT visit_ID, visit_date, id_poli, file_spp, file_fkpp, file_informed, sep_file, fkpp_file
      FROM pasien_visit WHERE id_patient = ? AND id_customer = ?", 'si', [$ptS, $idc]);
} catch (Throwable $e) {
   error_log('[dokumenTerbitPasien] pasien_visit file: ' . $e->getMessage());
   try { $kunjungan = dtSemua($koneksi, "SELECT visit_ID, visit_date, id_poli FROM pasien_visit WHERE id_patient = ? AND id_customer = ?", 'si', [$ptS, $idc]); }
   catch (Throwable $e2) { error_log('[dokumenTerbitPasien] pasien_visit: ' . $e2->getMessage()); }
}
$perVisit = [];
foreach ($kunjungan as $pv) {
   if ((string) $pv['visit_ID'] === '') continue;
   $perVisit[(string) $pv['visit_ID']] = $pv;
   foreach ([['sep', 'file_spp', 'uploads/dokumen/'], ['fkpp', 'file_fkpp', 'uploads/dokumen/'], ['informed', 'file_informed', 'uploads/dokumen/'],
      ['sep', 'sep_file', 'uploads/sep/'], ['fkpp', 'fkpp_file', 'uploads/fkpp/']] as [$kat, $kol, $dir]) {
      if (empty($pv[$kol])) continue;
      if ($kol === 'sep_file' && !empty($pv['file_spp'])) continue;   // kolom lama hanya cadangan
      if ($kol === 'fkpp_file' && !empty($pv['file_fkpp'])) continue;
      $tambah($kat, DT_KATEGORI[$kat], dtPath(basename((string) $pv[$kol]), $dir), $pv, $waktuNama((string) $pv[$kol]), 'Dokumen klaim');
   }
}

if ($perVisit) {
   $ids = array_keys($perVisit);
   $tanda = implode(',', array_fill(0, count($ids), '?'));
   $tipe = str_repeat('s', count($ids));
   $sumber = [
      ["SELECT visit_ID, judul_dokumen judul, dokumen_path path, COALESCE(created_at, tanggal) waktu FROM pasien_dokumen_klaim_lainnya
         WHERE id_customer = ? AND visit_ID IN ($tanda)", 's' . $tipe, [(string) $idc, ...$ids], 'uploads/lainnya/', 'Dokumen klaim lainnya', null],
      ["SELECT visit_ID, jenis_dokumen judul, foto_path path, rilis waktu FROM pasien_dokumen WHERE visit_ID IN ($tanda)",
         $tipe, $ids, 'uploads/dokumen/', 'Dokumen pasien', null],
      ["SELECT nomor_visit visit_ID, 'Buku KIA' judul, file_path path, created_at waktu FROM buku_kia WHERE nomor_visit IN ($tanda)",
         $tipe, $ids, 'uploads/bukukia/', 'Buku KIA', 'kia'],
   ];
   foreach ($sumber as [$sql, $t, $p, $dir, $nama, $katTetap]) {
      try {
         $rows = dtSemua($koneksi, $sql, $t, $p);
      } catch (Throwable $e) {
         if ((int) $e->getCode() !== 1146) error_log('[dokumenTerbitPasien] ' . $nama . ': ' . $e->getMessage());
         continue;
      }
      foreach ($rows as $r) {
         $pv = $perVisit[(string) $r['visit_ID']] ?? null;
         if (!$pv) continue;
         $judul = trim((string) $r['judul']);
         $perawatan = strtoupper($judul) === 'FOTO_PERAWATAN';
         $kat = $katTetap ?? ($perawatan ? 'perawatan' : dtKategori($judul));
         $tambah($kat, $perawatan ? DT_KATEGORI['perawatan'] : ($judul !== '' ? $judul : DT_KATEGORI[$kat]),
            dtPath($r['path'], $perawatan ? 'uploads/perawatan/' : $dir), $pv, $r['waktu'] ? substr((string) $r['waktu'], 0, 16) : null, $nama);
      }
   }
}
usort($unggah, fn($a, $b) => strcmp($b['tgl_kunjungan'] . $b['waktu'], $a['tgl_kunjungan'] . $a['waktu']));

dtJawab(['success' => true, 'surat' => $surat, 'tte' => $tte, 'unggah' => $unggah]);
