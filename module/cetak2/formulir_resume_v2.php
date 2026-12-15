<?php
/**
 * Resume Medis Rawat Inap — MODEL 2 (tata letak baru + TTE).
 * Dijalankan oleh hook utility/cetakModel2.php saat module/admin/print/formulir_resume_v2 dibuka faskes model 2,
 * atau oleh bundle klaim model 2. Sumber data sama dengan model 1 (module/admin/print/formulir_resume_v2.php).
 */
require_once __DIR__ . '/inc/ui.php';
m2WajibLewatHook('formulir_resume_v2');
require_once __DIR__ . '/../../database/connect.php';

$m2r = (function (mysqli $db): array {
   $idc = (int) ($_SESSION['id_customer'] ?? 0);
   $no = (string) ($_GET['no'] ?? '');
   $d = ['r' => [], 'masuk' => '', 'sekunder' => '', 'terapi' => '', 'pulang' => ''];
   if ($no === '' || $idc <= 0) return $d;
   $q = function (string $sql, string $t, array $p) use ($db): array {
      try {
         $st = $db->prepare($sql);
         if (!$st) return [];
         $st->bind_param($t, ...$p);
         $st->execute();
         $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
         $st->close();
         return $r;
      } catch (Throwable $e) {
         error_log('[resume m2] ' . $e->getMessage());
         return [];
      }
   };
   // sama dengan model 1: kunjungan + pasien + ranap + resume terbaru (milik faskes sesi)
   // alias di akhir wajib: resume_medis.diagnosa (berisi diagnosa utama) dan pasien_triase.nomor_rm bernama sama,
   // sehingga SELECT * saja menimpa diagnosa masuk kunjungan dan nomor RM pasien
   $r = $q("SELECT *, pasien_visit.diagnosa AS diagnosa_masuk, ms_patient.nomor_rm AS nomor_rm_pasien FROM pasien_visit
         LEFT JOIN ms_patient ON ms_patient.id_patient = pasien_visit.id_patient
         INNER JOIN permintaan_ranap ON permintaan_ranap.visit_ID_inpatient = pasien_visit.visit_ID
         LEFT JOIN ms_room ON ms_room.id_room = permintaan_ranap.id_room
         LEFT JOIN ms_room_bed ON ms_room_bed.id_bed = permintaan_ranap.id_bed
         LEFT JOIN ms_provider ON ms_provider.id_provider = pasien_visit.id_provider
         LEFT JOIN icd_10 ON icd_10.code = pasien_visit.diagnosa
         LEFT JOIN resume_medis ON resume_medis.id_resume = (SELECT MAX(r2.id_resume) FROM resume_medis r2 WHERE r2.visit_ID = pasien_visit.visit_ID)
         LEFT JOIN pasien_triase ON pasien_triase.visit_ID = pasien_visit.visit_ID
      WHERE pasien_visit.visit_ID = ? AND pasien_visit.id_customer = ? LIMIT 1", 'si', [$no, $idc])[0] ?? [];
   $d['r'] = $r;
   if (!$r) return $d;

   $icd = function (string $kode) use ($q): string {
      $kode = trim($kode);
      if ($kode === '' || str_contains($kode, ' - ')) return $kode;
      $x = $q("SELECT code, icd10 FROM icd_10 WHERE code = ? LIMIT 1", 's', [$kode])[0] ?? null;
      return $x ? $x['code'] . ' - ' . $x['icd10'] : $kode;
   };
   $d['masuk'] = $icd((string) ($r['diagnosa_masuk'] ?? ''));
   $d['utama'] = $icd(trim(explode(';', (string) ($r['diagnosa_utama'] ?? ''))[0]));
   $sek = trim((string) ($r['diagnosa_sekunder'] ?? ''));
   if ($sek !== '') {
      $bag = str_contains($sek, ' - ') ? preg_split('/\s*;\s*/', $sek) : preg_split('/[\s,;]+/', $sek);
      $d['sekunder'] = implode("\n", array_unique(array_map($icd, array_filter(array_map('trim', $bag)))));
   }
   // terapi dihitung dari farmasi hanya bila resume belum berisi (sama dengan model 1)
   $obat = function (int $pulang) use ($q, $no, $idc): string {
      $t = '';
      foreach ($q("SELECT COALESCE(NULLIF(m.pharmacy_name_generic, ''), d.item_name) AS nama, d.qty, d.signa
            FROM permintaan_pharmacy t
            JOIN permintaan_pharmacy_details d ON d.id_permintaan_farmasi = t.id_permintaan_farmasi
            LEFT JOIN ms_pharmacy m ON m.id_pharmacy = d.id_pharmacy
            WHERE t.id_visit = ? AND t.id_customer = ? AND t.status_obat_pulang = ?", 'sii', [$no, $idc, $pulang]) as $o) {
         $t .= "- {$o['nama']} {$o['qty']} {$o['signa']}\n";
      }
      return trim($t);
   };
   $d['terapi'] = array_key_exists('pemeriksaan_penunjang', $r) && $r['pemeriksaan_penunjang'] !== null ? (string) $r['pemeriksaan_penunjang'] : $obat(0);
   $d['pulang'] = array_key_exists('instruksi', $r) && $r['instruksi'] !== null ? (string) $r['instruksi'] : $obat(1);
   return $d;
})($koneksi);

$r = $m2r['r'];
$tglPulang = !empty($r['tanggal_pulang']) ? $r['tanggal_pulang'] : ($r['visit_date_out'] ?? date('Y-m-d'));
$masuk = trim(m2Tgl($r['visit_date'] ?? '') . ' ' . substr((string) ($r['jam_masuk'] ?? ''), 0, 5));
$keluar = trim(m2Tgl($r['tanggal_pulang'] ?? '') . ' ' . substr((string) ($r['jam_pulang'] ?? ''), 0, 5));
$usia = m2Usia($r['patient_datebirth'] ?? '', $r['visit_date'] ?? null);
?>
<!DOCTYPE html>
<html lang="id" data-m2-asli="1">
<head>
   <meta charset="UTF-8">
   <title>Resume Medis</title>
   <?= m2Css() ?>
   <style>
      .rs-judul { width: 100%; margin: 4px 0 2px; }
      .rs-judul td { border: 0; vertical-align: bottom; padding: 0; }
      .rs-judul .t { font-size: 15pt; font-weight: bold; color: #0f3d3a; letter-spacing: .6px; }
      .rs-judul .s { font-size: 8pt; color: #0f766e; margin-top: 1px; }
      .rs-judul .m { text-align: right; font-size: 7.5pt; color: #6b7280; line-height: 1.5; }
      .rs-judul .m b { color: #0f3d3a; }
      .rs-diag { font-weight: bold; color: #0f3d3a; }
   </style>
</head>
<body>
<div class="m2-hal">
   <?= m2KopSurat() ?>

   <table class="rs-judul">
      <tr>
         <td>
            <div class="t">RESUME MEDIS</div>
            <div class="s">Ringkasan pulang pasien rawat inap</div>
         </td>
         <td class="m">
            No. kunjungan <b><?= m2E($r['visit_ID'] ?? ($_GET['no'] ?? '')) ?></b><br>
            No. RM <b><?= m2E($r['nomor_rm_pasien'] ?? '') ?></b>
         </td>
      </tr>
   </table>

   <?= m2Judul('Identitas Pasien & Perawatan') ?>
   <?= m2Info([
      ['Nama pasien', '<b>' . m2E($r['patient_name'] ?? '') . '</b>'],
      ['Tanggal masuk', m2V($masuk)],
      ['Jenis kelamin', m2V(m2JenisKelamin($r['patient_gender'] ?? ''))],
      ['Tanggal keluar', m2V($keluar)],
      ['Tanggal lahir', m2V(trim(m2Tgl($r['patient_datebirth'] ?? '') . ($usia !== '' ? " ($usia)" : '')))],
      ['Ruang / kelas', m2V(trim(($r['room_name'] ?? '') . (!empty($r['bed_name']) ? ' / ' . $r['bed_name'] : '')))],
      ['Cara bayar', m2V($r['provider_name'] ?? '')],
      ['DPJP', m2V($r['id_doctor'] ?? '')],
   ], 2) ?>

   <?= m2Judul('Diagnosa') ?>
   <?= m2Info([
      ['Diagnosa masuk', m2V($m2r['masuk'] ?? '')],
      ['Diagnosa utama', '<span class="rs-diag">' . m2V($m2r['utama'] ?? '') . '</span>'],
      ['Diagnosa sekunder', m2V($m2r['sekunder'] ?? '')],
   ]) ?>

   <?= m2Judul('Riwayat Klinis') ?>
   <?= m2Info([
      ['Indikasi rawat inap', m2V($r['anamnesa'] ?? '')],
      ['Pemeriksaan fisik', m2V($r['pemeriksaan_fisik'] ?? '')],
      ['Alergi obat', m2V($r['alergi_obat'] ?? '')],
   ]) ?>

   <?= m2Judul('Terapi') ?>
   <?= m2Info([
      ['Terapi selama di klinik', m2V($m2r['terapi'] ?? '')],
      ['Terapi pulang', m2V($m2r['pulang'] ?? '')],
   ]) ?>

   <div style="page-break-inside:avoid;">
      <?= m2Judul('Kondisi Pulang & Tindak Lanjut') ?>
      <?= m2Info([
         ['Kondisi saat pulang', m2V($r['kondisi_pulang'] ?? '')],
         ['Cara keluar', m2V($r['cara_keluar'] ?? '')],
         ['Rencana tindak lanjut', m2V($r['rencana_tindak_lanjut'] ?? '')],
      ]) ?>
      <?= m2BlokTtd('Dokter yang Merawat', (string) ($r['id_doctor'] ?? ''), m2Tgl($tglPulang), 'Dokter Penanggung Jawab Pelayanan') ?>
   </div>

   <!--m2-verif-->
   <div class="m2-noprint"><button onclick="window.print()">Cetak</button></div>
</div>
</body>
</html>
