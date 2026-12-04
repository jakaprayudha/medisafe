<?php
/**
 * Triase Gawat Darurat — MODEL 2 (tata letak baru + TTE).
 * Dijalankan oleh hook utility/cetakModel2.php saat module/admin/print/formulir_triase dibuka faskes model 2,
 * atau oleh bundle klaim model 2. Data sama dengan model 1 (module/admin/print/formulir_triase.php).
 */
require_once __DIR__ . '/inc/ui.php';
m2WajibLewatHook('formulir_triase');
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../admin/print/qr_local.php';

$m2t = (function (mysqli $db): array {
   $idc = (int) ($_SESSION['id_customer'] ?? 0);
   $no = (string) ($_GET['no'] ?? '');
   $d = ['triase' => null, 'pasien' => null, 'terapi' => '', 'banding' => ''];
   if ($no === '' || $idc <= 0) return $d;
   $satu = function (string $sql, string $t, array $p) use ($db): ?array {
      try {
         $st = $db->prepare($sql);
         if (!$st) return null;
         $st->bind_param($t, ...$p);
         $st->execute();
         $r = $st->get_result()->fetch_assoc();
         $st->close();
         return $r ?: null;
      } catch (Throwable $e) {
         error_log('[triase m2] ' . $e->getMessage());
         return null;
      }
   };
   // hanya kunjungan milik faskes sesi
   $d['pasien'] = $satu("SELECT v.visit_ID, v.visit_date, v.id_doctor, v.diagnosa, v.diagnosa_sekunder, pt.patient_name, pt.nomor_rm,
         pt.patient_datebirth, pt.patient_gender
      FROM pasien_visit v LEFT JOIN ms_patient pt ON pt.id_patient = v.id_patient
      WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1", 'si', [$no, $idc]);
   if (!$d['pasien']) return $d;
   $d['triase'] = $satu("SELECT t.* FROM pasien_triase t WHERE t.visit_ID = ? ORDER BY t.id_triase DESC LIMIT 1", 's', [$no]);
   $d['riwayat'] = $satu("SELECT riwayat_penyakit_sekarang, riwayat_pengobatan, riwayat_penyakit_pribadi, riwayat_alergi
      FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1", 'si', [$no, $idc]) ?? [];
   $d['terapi'] = (string) ($satu("SELECT tindakan FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1", 'si', [$no, $idc])['tindakan'] ?? '');
   $icd = fn(string $k) => $k === '' ? '' : (($r = $satu("SELECT code, icd10 FROM icd_10 WHERE code = ? LIMIT 1", 's', [$k])) ? $r['code'] . ' - ' . $r['icd10'] : $k);
   $d['kerja'] = $icd(trim((string) $d['pasien']['diagnosa']));
   $d['banding'] = $icd(trim((string) $d['pasien']['diagnosa_sekunder']));
   return $d;
})($koneksi);

$tr = $m2t['triase'] ?? [];
$ps = $m2t['pasien'] ?? [];
$rw = $m2t['riwayat'] ?? [];
$ref = [];
if (!empty($tr['referensi_triase'])) {
   $dec = json_decode((string) $tr['referensi_triase'], true);
   if (is_array($dec)) $ref = array_map(fn($v) => strtolower(trim((string) $v)), $dec);
}
$ada = fn(string $l) => in_array(strtolower(trim($l)), $ref, true);

$PETA = [
   'Airway'      => ['Sumbatan Jalan Nafas', 'Tidak ada sumbatan'],
   'Breathing'   => ['Henti Nafas', 'RR < 10 x/menit, distress napas berat', 'Takipnea / distress sedang', 'Dipsnea ringan'],
   'Circulation' => ['Henti Jantung', 'Sistolik < 80 mmHg', 'Gangguan sirkulasi (akral dingin, nadi <50 atau>150)', 'Muntah / diare tanda dehidrasi ringan'],
   'Disability'  => ['Nyeri sedang', 'Nyeri berat tidak respon obat', 'Cedera kepala ringan'],
   'Exposure'    => ['Kejang berkelanjutan', 'Nyeri dada tipikal', 'Luka kecil', 'Multiple trauma', 'Defisit neurologis', 'Nyeri hebat'],
   'Psikiatri'   => ['Gangguan perilaku berat mengancam diri & orang lain', 'Datang dengan restrain', 'Agresif fisik', 'Ancaman bunuh diri', 'Keluhan minor'],
];

$ats = strtoupper(trim((string) ($tr['triase'] ?? '')));
$atsInfo = [
   'ATS 1' => ['#dc2626', 'Resusitasi · segera'],
   'ATS 2' => ['#ea580c', 'Emergensi · ≤ 10 menit'],
   'ATS 3' => ['#16a34a', 'Urgen · ≤ 30 menit'],
   'ATS 4' => ['#1f2937', 'Semi urgen · ≤ 60 menit'],
   'ATS 5' => ['#6b7280', 'Tidak urgen · ≤ 120 menit'],
][$ats] ?? ['#0f766e', ''];

$anam = strtolower((string) ($tr['anamnesa_choice'] ?? ''));
$nyeri = max(0, min(10, (int) ($tr['skala_nyeri'] ?? 0)));
$nyeriKet = $nyeri === 0 ? 'Tidak nyeri' : ($nyeri <= 3 ? 'Ringan' : ($nyeri <= 6 ? 'Sedang' : 'Berat'));
$gcsE = (string) ($tr['gcs_e'] ?? '');
$gcsV = (string) ($tr['gcs_v'] ?? '');
$gcsM = (string) ($tr['gcs_m'] ?? '');
$gcsTot = is_numeric($gcsE) && is_numeric($gcsV) && is_numeric($gcsM) ? (int) $gcsE + (int) $gcsV + (int) $gcsM : '';
$masuk = trim(m2Tgl($tr['tanggal_masuk'] ?? ($ps['visit_date'] ?? '')) . ' ' . substr((string) ($tr['jam_masuk'] ?? ''), 0, 5));

if (!function_exists('m2WajahNyeri')) {
   function m2WajahNyeri(int $n): string
   {
      [$isi, $garis, $mulut] = $n <= 2 ? ['#fde047', '#ca8a04', '<path d="M7 14s2 2.5 5 2.5 5-2.5 5-2.5" stroke="#000" stroke-width="1.5" stroke-linecap="round" fill="none"/>']
         : ($n <= 4 ? ['#fef08a', '#ca8a04', '<line x1="8" y1="15" x2="16" y2="15" stroke="#000" stroke-width="1.5" stroke-linecap="round"/>']
         : ($n <= 6 ? ['#fdba74', '#c2410c', '<path d="M8 16s2-2.5 5-2.5 5 2.5 5 2.5" stroke="#000" stroke-width="1.5" stroke-linecap="round" fill="none"/>']
         : ['#fca5a5', '#b91c1c', '<path d="M8 16s2-2.5 5-2.5 5 2.5 5 2.5" stroke="#000" stroke-width="1.5" stroke-linecap="round" fill="none"/>']));
      $mata = $n >= 7 ? '<path d="M7 9l2 2m0-2l-2 2M17 9l-2 2m0-2l2 2" stroke="#000" stroke-width="1.5" stroke-linecap="round"/>'
         : '<circle cx="8" cy="9.5" r="1.5" fill="#000"/><circle cx="16" cy="9.5" r="1.5" fill="#000"/>';
      $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="26" height="26"><circle cx="12" cy="12" r="10" fill="' . $isi . '" stroke="' . $garis . '" stroke-width="1"/>' . $mata . $mulut . '</svg>';
      return '<img src="data:image/svg+xml;base64,' . base64_encode($svg) . '" width="19" height="19" style="display:block;margin:0 auto;">';
   }
}
?>
<!DOCTYPE html>
<html lang="id" data-m2-asli="1">
<head>
   <meta charset="UTF-8">
   <title>Triase Gawat Darurat</title>
   <?= m2Css() ?>
   <style>
      .tr-atas { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #d3e5e2; border-radius: 8px; margin: 2px 0 2px; }
      .tr-atas td { vertical-align: middle; padding: 8px 10px; border: 0; }
      .tr-ats { border-radius: 7px 0 0 7px; color: #fff; text-align: center; width: 150px; }
      .tr-ats .l { font-size: 6.8pt; letter-spacing: .8px; text-transform: uppercase; opacity: .9; }
      .tr-ats .v { font-size: 17pt; font-weight: bold; line-height: 1.15; }
      .tr-ats .k { font-size: 6.8pt; opacity: .95; }
      .tr-meta .l { font-size: 6.8pt; color: #6b7280; text-transform: uppercase; letter-spacing: .5px; }
      .tr-meta .v { font-size: 9.5pt; font-weight: bold; color: #0f3d3a; margin-bottom: 3px; }
      .tr-nyeri { width: 100%; border-collapse: separate; border-spacing: 3px 0; margin: 0 -3px; }
      .tr-nyeri td { text-align: center; border: 1px solid #e3eeec; border-radius: 6px; padding: 4px 0 3px; width: 9%; }
      .tr-nyeri td.on { border: 1.5px solid #dc2626; background: #fef2f2; }
      .tr-nyeri .n { font-size: 7.5pt; color: #6b7280; margin-top: 2px; }
      .tr-nyeri td.on .n { color: #dc2626; font-weight: bold; }
      /* lebih padat agar triase (termasuk tanda tangan) muat satu halaman A4 */
      .m2-judul { margin: 8px 0 4px; }
      .m2-info td { padding: 3px 8px; }
      .m2-cek { margin-bottom: 1px; }
      .m2-kartu .kj { margin-bottom: 3px; }
      .m2-vital td { padding: 4px 3px; }
      .m2-vital .v { font-size: 11pt; }
      .m2-ttd { margin-top: 8px; }
   </style>
</head>
<body>
<div class="m2-hal">
   <?= m2KopFormulir('Triase Gawat Darurat', 'Asesmen medis awal pasien IGD', [
      ['Nama', $ps['patient_name'] ?? ''],
      ['No. RM', $ps['nomor_rm'] ?? ''],
      ['Tgl lahir', trim(m2Tgl($ps['patient_datebirth'] ?? '') . (($u = m2Usia($ps['patient_datebirth'] ?? '', $ps['visit_date'] ?? null)) !== '' ? " ($u)" : ''))],
      ['JK', m2JenisKelamin($ps['patient_gender'] ?? '')],
      ['Dokter', $ps['id_doctor'] ?? ''],
   ]) ?>

   <table class="tr-atas">
      <tr>
         <td class="tr-ats" style="background:<?= m2E($atsInfo[0]) ?>;">
            <div class="l">Kategori triase</div>
            <div class="v"><?= m2E($ats !== '' ? $ats : '-') ?></div>
            <?php if ($atsInfo[1] !== ''): ?><div class="k"><?= m2E($atsInfo[1]) ?></div><?php endif; ?>
         </td>
         <td class="tr-meta" style="padding-left:14px;">
            <div class="l">Waktu masuk IGD</div>
            <div class="v"><?= m2E($masuk !== '' ? $masuk : '-') ?></div>
            <div class="l">No. kunjungan</div>
            <div class="v" style="margin-bottom:0;"><?= m2E($ps['visit_ID'] ?? ($_GET['no'] ?? '')) ?></div>
         </td>
         <td class="tr-meta">
            <div class="l">Anamnesis</div>
            <div style="margin-top:3px;">
               <span class="m2-chip<?= str_contains($anam, 'auto') ? ' on' : '' ?>">Auto anamnesis</span>
               <span class="m2-chip<?= str_contains($anam, 'allo') ? ' on' : '' ?>">Allo anamnesis</span>
            </div>
         </td>
         <td style="width:70px;text-align:right;">
            <?php if (!empty($ps['visit_ID'])): ?><img src="<?= qrDataUri((string) $ps['visit_ID'], 90) ?>" style="width:56px;height:56px;" alt="QR kunjungan"><?php endif; ?>
         </td>
      </tr>
   </table>

   <?= m2Judul('Penilaian Primer', 'Airway · Breathing · Circulation · Disability · Exposure · Psikiatri') ?>
   <?php foreach (array_chunk($PETA, 3, true) as $i => $baris): ?>
      <table class="m2-kartu" style="<?= $i ? 'margin-top:5px;' : '' ?>">
         <tr>
            <?php foreach ($baris as $kat => $opsi): ?>
               <td style="width:33.3%;">
                  <div class="kj"><?= m2E($kat) ?></div>
                  <?php foreach ($opsi as $o) echo m2Cek($ada($o), $o); ?>
               </td>
            <?php endforeach; ?>
         </tr>
      </table>
   <?php endforeach; ?>

   <?= m2Judul('Tanda Vital & Kesadaran') ?>
   <table class="m2-vital">
      <tr>
         <td><div class="k">Tekanan darah</div><div class="v"><?= m2E($tr['tekanan_darah'] ?? '') ?: '-' ?></div><div class="s">mmHg</div></td>
         <td><div class="k">Nadi</div><div class="v"><?= m2E($tr['nadi'] ?? '') ?: '-' ?></div><div class="s">x/menit</div></td>
         <td><div class="k">Respirasi</div><div class="v"><?= m2E($tr['rr'] ?? '') ?: '-' ?></div><div class="s">x/menit</div></td>
         <td><div class="k">Suhu</div><div class="v"><?= m2E($tr['suhu'] ?? '') ?: '-' ?></div><div class="s">&deg;C</div></td>
         <td><div class="k">SpO2</div><div class="v"><?= m2E($tr['spo2'] ?? '') ?: '-' ?></div><div class="s">%</div></td>
         <td><div class="k">GCS</div><div class="v"><?= m2E($gcsTot) ?: '-' ?></div><div class="s">E<?= m2E($gcsE ?: '-') ?> V<?= m2E($gcsV ?: '-') ?> M<?= m2E($gcsM ?: '-') ?></div></td>
      </tr>
   </table>

   <?= m2Judul('Anamnesis') ?>
   <?= m2Info([
      ['Keluhan utama', m2V($tr['keluhan_utama'] ?? '')],
      ['Riwayat penyakit sekarang', m2V($rw['riwayat_penyakit_sekarang'] ?? '')],
      ['Riwayat penyakit dahulu', m2V($rw['riwayat_penyakit_pribadi'] ?? '')],
      ['Riwayat pengobatan', m2V($rw['riwayat_pengobatan'] ?? '')],
      ['Riwayat alergi', m2V($rw['riwayat_alergi'] ?? '')],
   ]) ?>

   <div style="page-break-inside:avoid;">
      <?= m2Judul('Skala Nyeri', $nyeri . '/10 · ' . $nyeriKet) ?>
      <table class="tr-nyeri">
         <tr>
            <?php for ($i = 0; $i <= 10; $i++): ?>
               <td class="<?= $i === $nyeri ? 'on' : '' ?>"><?= m2WajahNyeri($i) ?><div class="n"><?= $i ?></div></td>
            <?php endfor; ?>
         </tr>
      </table>
   </div>

   <div style="page-break-inside:avoid;">
   <?= m2Judul('Diagnosa & Tata Laksana') ?>
   <table style="width:100%;" cellpadding="0" cellspacing="0"><tr>
   <td style="vertical-align:top;padding:0 12px 0 0;border:0;">
   <?= m2Info([
      ['Diagnosa kerja', m2V($m2t['kerja'] ?? '')],
      ['Diagnosa banding', m2V($m2t['banding'] ?? '')],
      ['Terapi / tindakan', m2V($m2t['terapi'] ?? '')],
      ['Perawatan lanjutan', '<span class="m2-chip on">Rawat inap</span>'],
      ['Catatan tambahan', m2V($tr['catatan'] ?? '')],
   ]) ?>
   </td>
   <td class="m2-ttd-isi" style="width:280px;vertical-align:bottom;border:0;padding:0;">
      <?= m2IsiTtd('Dokter Pemeriksa', (string) ($ps['id_doctor'] ?? ''), m2Tgl($tr['tanggal_masuk'] ?? ($ps['visit_date'] ?? '')), 'Dokter IGD') ?>
   </td>
   </tr></table>
   </div>

   <!--m2-verif-->
   <div class="m2-noprint"><button onclick="window.print()">Cetak</button></div>
</div>
</body>
</html>
