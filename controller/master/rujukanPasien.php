<?php
/**
 * Riwayat rujukan keluar satu pasien (tab Rujukan di module/admin/patient_details). Aturan: utility/rujukanPasien.php.
 *   GET ?pt=<id_patient> -> {data: [...]}
 * Hanya membaca.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../../utility/rujukanPasien.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function rjpJawab(array $d, int $code = 200): void
{
   http_response_code($code);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pt = (int) ($_GET['pt'] ?? 0);
session_write_close();
if ($idc <= 0) rjpJawab(['success' => false, 'message' => 'Session tidak valid / expired'], 401);

try {
   $st = $koneksi->prepare("SELECT 1 FROM ms_patient WHERE id_patient = ? AND id_customer = ? LIMIT 1");
   $st->bind_param('ii', $pt, $idc);
   $st->execute();
   $ada = (bool) $st->get_result()->fetch_row();
   $st->close();
   if ($pt <= 0 || !$ada) rjpJawab(['success' => false, 'message' => 'Pasien tidak ditemukan.'], 404);

   $ptS = (string) $pt;
   $st = $koneksi->prepare("SELECT pv.visit_ID, pv.visit_date, pv.visit_date_out, pv.id_poli, pv.id_doctor, pv.diagnosa, pv.noKunjung,
         pv.kondisi_keluar, pv.visit_out, pv.cara_keluar,
         pk.nmfaskes, pk.kdppk, pk.nmSubSpesialis1, pk.nmKategori, pk.tglEstRujuk, pk.kdDiag1, pk.nmDiag1, pk.catatan, pk.nmPoli
      FROM pasien_visit pv
      LEFT JOIN pcare_kunjungan pk ON pv.noKunjung <> '' AND pk.noKunjungan = pv.noKunjung
      WHERE pv.id_patient = ? AND pv.id_customer = ? AND " . rjSyarat() . "
      ORDER BY pv.visit_date DESC, pv.id_visit DESC LIMIT 500");
   $st->bind_param('si', $ptS, $idc);
   $st->execute();
   $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
} catch (Throwable $e) {
   error_log('[rujukanPasien] ' . $e->getMessage());
   rjpJawab(['success' => false, 'message' => 'Gagal memuat data rujukan.'], 500);
}

$tgl = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v) && substr((string) $v, 0, 4) > '1900' ? substr((string) $v, 0, 10) : null;
$data = [];
foreach ($rows as $r) {
   $diag = trim((string) $r['kdDiag1']) !== '' ? trim($r['kdDiag1'] . ' - ' . $r['nmDiag1'], ' -') : trim((string) $r['diagnosa']);
   $pcare = trim((string) $r['nmfaskes']) !== '' || trim((string) $r['kdppk']) !== '';
   $data[] = [
      'visit' => $r['visit_ID'],
      'tanggal' => $tgl($r['visit_date']),
      'tgl_keluar' => $tgl($r['visit_date_out']),
      'jenis' => rjJenis($r),
      'poli' => trim((string) ($r['nmPoli'] ?: $r['id_poli'])),
      'dokter' => trim((string) $r['id_doctor']),
      'diagnosa' => $diag,
      'tujuan' => trim((string) $r['nmfaskes']) ?: (trim((string) $r['kdppk']) ? 'Kode faskes ' . trim($r['kdppk']) : ''),
      'spesialis' => trim((string) ($r['nmSubSpesialis1'] ?: $r['nmKategori'])),
      'rencana' => $tgl($r['tglEstRujuk']),
      'catatan' => trim((string) $r['catatan']),
      'no_kunjungan' => $pcare ? trim((string) $r['noKunjung']) : '',
      // surat rujukan PCare (form dokter memakai halaman yang sama); hanya bila data rujukan PCare ada
      'cetak' => $pcare && trim((string) $r['noKunjung']) !== '' ? 'controller/doctor/cetakan-rujukan.php?id=' . rawurlencode(trim($r['noKunjung'])) : null,
   ];
}
rjpJawab(['success' => true, 'data' => $data]);
