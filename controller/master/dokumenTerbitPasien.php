<?php
/**
 * Dokumen yang pernah diterbitkan / ditandatangani untuk satu pasien (tab Dokumen di module/admin/patient_details).
 *   GET ?pt=<id_patient> -> {surat: [...], tte: [...]}
 * surat: enam jenis surat bernomor (module/letter/*), terhubung lewat pasien_visit.id_visit.
 * tte:   cetakan bertanda tangan elektronik QR (cetak_dokumen + cetak_tte, utility/cetakTte.php); setiap cetak ulang
 *        menambah satu terbitan, jadi dikelompokkan per kunjungan + jenis dengan terbitan terakhir di depan.
 * Hanya membaca. Tabel yang belum ada di faskes dilewati.
 */
require_once __DIR__ . '/../../database/connect.php';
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

dtJawab(['success' => true, 'surat' => $surat, 'tte' => $tte]);
