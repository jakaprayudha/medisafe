<?php
/**
 * Rujukan keluar pasien (tab Rujukan di module/admin/patient_details, data: controller/master/rujukanPasien.php).
 * Kunjungan dianggap dirujuk keluar bila:
 *   - status pulang dokter rawat jalan = kode PCare 4 (vertikal), 6 (horizontal) atau A (APS) di pasien_visit.kondisi_keluar / visit_out
 *     (detail rujukan ada di pcare_kunjungan, lewat pasien_visit.noKunjung);
 *   - form RME rawat inap / persalinan menyimpan teks "Rujuk" (kondisi_keluar);
 *   - status pulang rawat inap = "Dirujuk Ke RS" (cara_keluar).
 * Rujuk internal (kode 5, ke poli lain di klinik sendiri) bukan rujukan keluar.
 */
const RJ_KODE = ['4' => 'Rujuk vertikal (FKRTL)', '6' => 'Rujuk horizontal', 'A' => 'Rujuk atas permintaan sendiri'];

/** Potongan WHERE untuk alias pasien_visit "pv" (tanpa parameter). */
function rjSyarat(): string
{
   return "(pv.kondisi_keluar IN ('4','6','A','a','Rujuk') OR pv.visit_out IN ('4','6','A','a') OR pv.cara_keluar LIKE 'Dirujuk%')
      AND (pv.visit_status IS NULL OR pv.visit_status <> 99)";
}

function rjJumlah(mysqli $db, int $idPasien, int $idc): int
{
   try {
      $st = $db->prepare("SELECT COUNT(*) FROM pasien_visit pv WHERE pv.id_patient = ? AND pv.id_customer = ? AND " . rjSyarat());
      $s = (string) $idPasien;
      $st->bind_param('si', $s, $idc);
      $st->execute();
      $n = (int) $st->get_result()->fetch_row()[0];
      $st->close();
      return $n;
   } catch (Throwable $e) {
      error_log('[rujukanPasien] ' . $e->getMessage());
      return 0;
   }
}

/** Kode jenis rujukan (dipakai laporan rujukan): vertikal | horizontal | aps | ranap | rme. */
const RJ_JENIS = ['vertikal' => 'Rujuk vertikal (FKRTL)', 'horizontal' => 'Rujuk horizontal', 'aps' => 'Rujuk atas permintaan sendiri',
   'ranap' => 'Dirujuk ke RS (rawat inap)', 'rme' => 'Rujuk (dari RME)'];

function rjJenisKode(array $r): string
{
   foreach (['kondisi_keluar', 'visit_out'] as $k) {
      $v = strtoupper(trim((string) ($r[$k] ?? '')));
      if ($v === '4') return 'vertikal';
      if ($v === '6') return 'horizontal';
      if ($v === 'A') return 'aps';
   }
   return stripos((string) ($r['cara_keluar'] ?? ''), 'dirujuk') === 0 ? 'ranap' : 'rme';
}

/** Jenis rujukan dari satu baris pasien_visit. */
function rjJenis(array $r): string
{
   $k = rjJenisKode($r);
   return $k === 'rme' ? 'Rujuk' : RJ_JENIS[$k];
}
