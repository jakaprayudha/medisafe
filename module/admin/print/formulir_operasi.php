<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<?php
/**
 * Cetak Rekam Operasi — A4.
 *   GET ?no=<visit_ID>&id=<id_operasi>[&tahap=pra|izin|persiapan|timeout|laporan|signout]   rekam tertentu (semua / satu tahap)
 *   GET ?no=<visit_ID>                       semua rekam yang Selesai / Batal (dipakai Bundle Klaim); bila belum ada: rekam terakhir
 *   GET ?no=<visit_ID>&kosong=1[&tahap=..]   formulir kosong (identitas pasien terisi) untuk diisi manual
 * Definisi field dari controller/visit/operasiSchema.php (sama dengan form di module/admin/operasi).
 * Juga di-include oleh bundle klaim (dompdf): tanpa exit, tanpa deklarasi fungsi.
 */
require_once __DIR__ . '/../../../database/connect.php';
require_once __DIR__ . '/../../../utility/rmeTahap.php';
require_once __DIR__ . '/../../../controller/visit/operasiSchema.php';
require_once __DIR__ . '/helper_ttd_dokter.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$opIdc = (int) ($_SESSION['id_customer'] ?? 0);
$opPencetak = (string) ($_SESSION['fullname'] ?? '');
$opNo = trim((string) ($_GET['no'] ?? ''));
$opId = (int) ($_GET['id'] ?? 0);
$opKosong = !empty($_GET['kosong']);
$opTahapMinta = in_array($_GET['tahap'] ?? '', OP_TAHAP_URUT, true) ? (string) $_GET['tahap'] : '';
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$opGalat = '';
$opPasien = null;
$opRekam = [];

if ($opIdc <= 0) $opGalat = 'Sesi berakhir, silakan login ulang.';
elseif ($opNo === '') $opGalat = 'Parameter kunjungan tidak lengkap.';
else {
   $st = $koneksi->prepare("SELECT v.visit_ID, v.visit_date, v.id_poli, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth
      FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
   $st->bind_param('si', $opNo, $opIdc);
   $st->execute();
   $opPasien = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$opPasien) $opGalat = 'Kunjungan tidak ditemukan untuk faskes ini.';
   elseif ($opKosong) $opRekam = [['id_operasi' => 0, 'status' => '', 'data' => [], 'tahap' => []]];
   elseif ($koneksi->query("SHOW TABLES LIKE 'pasien_operasi'")->fetch_row()) {
      if ($opId > 0) {
         $st = $koneksi->prepare("SELECT * FROM pasien_operasi WHERE id_operasi = ? AND visit_ID = ? AND id_customer = ? LIMIT 1");
         $st->bind_param('isi', $opId, $opNo, $opIdc);
      } else {
         // tanpa id: semua rekam final; bila belum ada yang final, rekam terakhir
         $st = $koneksi->prepare("SELECT * FROM pasien_operasi WHERE visit_ID = ? AND id_customer = ?
            AND (status <> 'Draft' OR id_operasi = (SELECT MAX(id_operasi) FROM pasien_operasi x WHERE x.visit_ID = ? AND x.id_customer = ?
               AND NOT EXISTS (SELECT 1 FROM pasien_operasi y WHERE y.visit_ID = x.visit_ID AND y.id_customer = x.id_customer AND y.status <> 'Draft')))
            ORDER BY tanggal_tindakan, id_operasi");
         $st->bind_param('sisi', $opNo, $opIdc, $opNo, $opIdc);
      }
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
         $r['data'] = json_decode((string) $r['data'], true) ?: [];
         $r['tahap'] = json_decode((string) $r['tahap'], true) ?: [];
         $opRekam[] = $r;
      }
      $st->close();
   }
   if (!$opGalat && !$opRekam) $opGalat = 'Belum ada rekam operasi untuk kunjungan ini. Untuk formulir kosong gunakan tombol "Formulir kosong" di halaman Rekam Operasi.';
}
if ($opGalat !== '' && !headers_sent()) http_response_code(str_starts_with($opGalat, 'Sesi') ? 401 : 404);

// status Sign In dari rekam anestesi terkait
$opSignIn = [];
if ($opRekam && !$opKosong && $koneksi->query("SHOW TABLES LIKE 'pasien_anestesi'")->fetch_row()) {
   $ids = array_values(array_filter(array_map(fn($r) => (int) ($r['id_anestesi'] ?? 0), $opRekam)));
   if ($ids) {
      $st = $koneksi->prepare("SELECT id_anestesi, tahap, JSON_UNQUOTE(JSON_EXTRACT(data, '$.jam_sign_in')) AS jam FROM pasien_anestesi WHERE id_customer = ? AND id_anestesi IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
      $st->bind_param('i' . str_repeat('i', count($ids)), $opIdc, ...$ids);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
         $t = json_decode((string) $r['tahap'], true) ?: [];
         $opSignIn[(int) $r['id_anestesi']] = ['selesai' => $t['induksi']['selesai'] ?? null, 'jam' => $r['jam'] !== 'null' ? (string) $r['jam'] : ''];
      }
      $st->close();
   }
}

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '';
$wkt = fn($s) => preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})/', (string) $s, $m) ? $tgl($m[1]) . ' ' . $m[2] : '';
$titik = '<span class="isian"></span>';
$skema = opSkema();
$ttdCache = [];
$ttd = function ($nama) use (&$ttdCache, $koneksi, $opIdc) {
   $nama = trim((string) $nama);
   if ($nama === '') return null;
   if (!array_key_exists($nama, $ttdCache)) {
      $f = cariTtdDokter($koneksi, $nama, $opIdc);
      $ttdCache[$nama] = $f && is_file(__DIR__ . '/../../../uploads/ttd_faskes/' . basename($f)) ? '../../../uploads/ttd_faskes/' . rawurlencode(basename($f)) : null;
   }
   return $ttdCache[$nama];
};
/** Nilai field atau garis isian. */
$nilai = function (array $d, string $key, array $def) use ($h, $tgl, $titik): string {
   $v = $d[$key] ?? '';
   if ($v === '' || $v === null || $v === []) return $titik;
   if ($def['tipe'] === 'date') return '<b>' . $h($tgl($v)) . '</b>';
   $u = !empty($def['unit']) ? ' ' . $h($def['unit']) : '';
   return '<b>' . nl2br($h($v)) . '</b>' . $u;
};
$kotak = function (array $opsi, $terpilih) use ($h): string {
   $terpilih = is_array($terpilih) ? $terpilih : [$terpilih];
   return implode('', array_map(fn($o) => '<span class="cb">' . (in_array($o, $terpilih, true) ? '&#9745;' : '&#9744;') . ' ' . $h($o) . '</span>', $opsi));
};
/** Kolom tanda tangan: [judul, nama, pakai ttd dokter?]. */
$kolomTtd = function (array $kolom) use ($h, $ttd): string {
   $lebar = round(100 / count($kolom), 2);
   $isi = '';
   foreach ($kolom as [$judul, $nama, $pakaiTtd]) {
      $img = $pakaiTtd ? $ttd($nama) : null;
      $isi .= '<td style="width:' . $lebar . '%">' . $judul . '<div class="ruang">' . ($img ? '<img src="' . $h($img) . '" alt="Tanda tangan">' : '') . '</div><span class="nama">' . ($nama !== '' ? $h($nama) : '&nbsp;') . '</span></td>';
   }
   return '<table class="ttd"><tr>' . $isi . '</tr></table>';
};
$umur = '';
if ($opPasien && !empty($opPasien['patient_datebirth']) && ($l = date_create(substr((string) $opPasien['patient_datebirth'], 0, 10)))) {
   $u = $l->diff(new DateTime());
   $umur = $u->y > 0 ? $u->y . ' tahun' : $u->m . ' bulan';
}
defined('OP_COL4') || define('OP_COL4', '<colgroup><col style="width:17%"><col style="width:33%"><col style="width:17%"><col style="width:33%"></colgroup>');
defined('OP_COL2') || define('OP_COL2', '<colgroup><col style="width:17%"><col style="width:83%"></colgroup>');
$judulTahapCetak = [
   'pra' => 'ASESMEN PRA-BEDAH', 'izin' => 'PERSETUJUAN TINDAKAN KEDOKTERAN (PEMBEDAHAN)', 'persiapan' => 'PERSIAPAN & SERAH TERIMA PASIEN KE KAMAR OPERASI',
   'timeout' => 'TIME OUT (WHO SURGICAL SAFETY CHECKLIST)', 'laporan' => 'LAPORAN OPERASI', 'signout' => 'SIGN OUT & INSTRUKSI PASCA BEDAH',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="UTF-8">
   <title>Rekam Operasi — <?= $h($opPasien['patient_name'] ?? '') ?></title>
   <style>
      @page { size: A4; margin: 11mm 11mm 13mm; }
      * { box-sizing: border-box; }
      body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #000; margin: 0; line-height: 1.32; }
      table { border-collapse: collapse; width: 100%; }
      .judul td { vertical-align: bottom; padding: 4px 0; }
      .judul h1 { font-size: 12.5pt; margin: 0; letter-spacing: .04em; }
      .judul .kode { font-size: 8pt; text-align: right; }
      .st { display: inline-block; border: 1px solid #000; padding: 1px 6px; font-weight: 700; font-size: 8pt; }
      .ident td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
      .ident td.l { width: 15%; background: #f1f1f1; font-weight: 700; font-size: 8.4pt; }
      .tahap-h { margin-top: 10px; background: #1f2937; color: #fff; padding: 4px 7px; font-weight: 700; font-size: 10pt; }
      .tahap-h .ket { float: right; font-weight: 400; font-size: 8pt; }
      .sec { margin-top: 5px; }
      .sec > .h { background: #e4e4e4; border: 1px solid #000; border-bottom: 0; padding: 2px 6px; font-weight: 700; font-size: 9pt; }
      .grid { table-layout: fixed; }
      .grid td { border: 1px solid #000; padding: 2px 5px; vertical-align: top; word-wrap: break-word; }
      .grid td.l { background: #f7f7f7; font-size: 8.4pt; }
      .grid + .grid, .grid + .tb, .tb + .grid, .tb + .tb { margin-top: -1px; }
      .tb th, .tb td { border: 1px solid #000; padding: 2px 4px; text-align: left; vertical-align: top; font-size: 8.4pt; }
      .tb th { background: #f1f1f1; }
      .tb td { height: 16px; }
      .cb { display: inline-block; margin-right: 10px; white-space: nowrap; }
      .isian { display: inline-block; min-width: 100px; border-bottom: 1px dotted #555; height: 1em; }
      .kotak-teks { min-height: 30px; }
      .kotak-teks.panjang { min-height: 160px; }
      .catatan { border: 1px solid #000; border-top: 0; padding: 3px 6px; font-size: 8.4pt; }
      .pernyataan { border: 1px solid #000; padding: 6px 8px; margin-top: 5px; font-size: 9pt; text-align: justify; }
      .ttd { margin-top: 8px; page-break-inside: avoid; }
      .ttd td { text-align: center; vertical-align: top; padding: 0 8px; font-size: 8.8pt; }
      .ttd .ruang { height: 52px; }
      .ttd .ruang img { height: 48px; max-width: 150px; }
      .ttd .nama { border-top: 1px solid #000; display: inline-block; min-width: 150px; padding-top: 2px; font-weight: 700; }
      .kaki { margin-top: 8px; font-size: 7.4pt; color: #444; border-top: 1px solid #999; padding-top: 3px; }
      .pisah { page-break-before: always; }
      .toolbar { position: fixed; top: 10px; right: 10px; }
      .toolbar button { font: 600 13px Arial; padding: 7px 14px; border-radius: 6px; border: 1px solid #0f172a; background: #0f172a; color: #fff; cursor: pointer; }
      .toolbar button.alt { background: #fff; color: #0f172a; }
      .galat { font: 14px Arial; padding: 40px; text-align: center; }
      @media screen { body { max-width: 820px; margin: 24px auto; padding: 0 12px; background: #fff; } html { background: #e5e7eb; } }
      @media print { .toolbar { display: none; } }
   </style>
</head>
<body>
<?php if ($opGalat !== ''): ?>
   <div class="galat"><?= $h($opGalat) ?></div>
<?php else: ?>
   <div class="toolbar noprint"><button type="button" onclick="window.print()">Cetak</button> <button type="button" class="alt" onclick="window.close()">Tutup</button></div>
   <?php foreach ($opRekam as $ri => $rk):
      $d = $rk['data'];
      $tahapCetak = $opTahapMinta !== '' ? [$opTahapMinta] : ($opKosong ? OP_TAHAP_URUT : array_values(array_filter(OP_TAHAP_URUT, fn($t) => !empty($rk['tahap'][$t]['rev']) || $t === 'pra')));
      $sc = ($d['kategori'] ?? '') === 'Sectio caesarea (SC)';
      $idAn = (int) ($d['id_anestesi'] ?? 0);
      $dokOp = (string) ($d['dokter_operator'] ?? '');
      $dokAn = (string) ($d['dokter_anestesi'] ?? '');
      ?>
      <div class="<?= $ri > 0 ? 'pisah' : '' ?>">
         <?php include 'kopsurat.php'; ?>
         <table class="judul"><tr>
            <td><h1>REKAM OPERASI</h1><?php if (count($tahapCetak) === 1): ?><div style="font-size:9pt"><?= $h($judulTahapCetak[$tahapCetak[0]]) ?></div><?php endif; ?></td>
            <td class="kode"><?php if ($rk['id_operasi']): ?><span class="st"><?= $h(strtoupper($rk['status'])) ?></span><br>No. dokumen: OP-<?= (int) $rk['id_operasi'] ?><?php else: ?><span class="st">FORMULIR KOSONG</span><?php endif; ?></td>
         </tr></table>

         <table class="ident">
            <tr><td class="l">Nama pasien</td><td><b><?= $h($opPasien['patient_name']) ?></b></td><td class="l">No. RM</td><td><?= $h($opPasien['nomor_rm']) ?></td></tr>
            <tr><td class="l">Tgl. lahir / Umur</td><td><?= $h($tgl($opPasien['patient_datebirth'])) ?><?= $umur ? ' / ' . $h($umur) : '' ?></td><td class="l">Jenis kelamin</td><td><?= $h($opPasien['patient_gender']) ?></td></tr>
            <tr><td class="l">No. kunjungan</td><td><?= $h($opPasien['visit_ID']) ?></td><td class="l">Ruang</td><td><?= ($d['ruang'] ?? '') !== '' ? $h($d['ruang']) : $h($opPasien['id_poli']) ?></td></tr>
            <tr><td class="l">Tanggal tindakan</td><td><?= $nilai($d, 'tanggal_tindakan', ['tipe' => 'date']) ?></td><td class="l">Kategori / sifat</td><td><?= ($d['kategori'] ?? '') !== '' ? '<b>' . $h($d['kategori']) . '</b>' . (($d['sifat'] ?? '') !== '' ? ' · ' . $h($d['sifat']) : '') : $titik ?></td></tr>
            <tr><td class="l">Tindakan</td><td><?= $nilai($d, 'tindakan', ['tipe' => 'text']) ?></td><td class="l">Diagnosis pra-bedah</td><td><?= $nilai($d, 'diagnosis_pra', ['tipe' => 'text']) ?></td></tr>
            <tr><td class="l">Dokter operator</td><td><?= $nilai($d, 'dokter_operator', ['tipe' => 'text']) ?></td><td class="l">Anestesi</td><td><?= $dokAn !== '' ? '<b>' . $h($dokAn) . '</b>' : ($opKosong ? $titik : '-') ?><?= ($d['teknik_anestesi'] ?? '') !== '' ? '<br>' . $h($d['teknik_anestesi']) : '' ?><?= $idAn ? ' · rekam AN-' . $idAn : '' ?></td></tr>
         </table>

         <?php foreach ($tahapCetak as $ti => $t):
            [, , , $bagian] = $skema[$t];
            $info = $rk['tahap'][$t] ?? [];
            ?>
            <div class="tahap-h"><?= ($ti + 1) . '. ' . $h($judulTahapCetak[$t]) ?>
               <span class="ket"><?= $opKosong ? '' : (!empty($info['selesai']) ? 'Selesai · ' . $h($info['selesai']['oleh'] ?? '') . ' · ' . $h($wkt($info['selesai']['waktu'] ?? '')) : 'BELUM SELESAI') ?></span>
            </div>
            <?php foreach ($bagian as $kode => $bg):
               [$bJudul, $fields] = $bg;
               // bagian bersyarat yang kosong tidak dicetak (kecuali formulir kosong)
               $adaIsi = (bool) array_filter(array_keys($fields), fn($k) => ($d[$k] ?? '') !== '' && ($d[$k] ?? []) !== []);
               if (!$opKosong && !$adaIsi && in_array($kode, ['O', 'L', 'N'], true)) continue;
               ?>
               <div class="sec">
                  <div class="h"><?= $h($kode . '. ' . $bJudul) ?></div>
                  <?php
                  $sel = [];
                  $flush = function () use (&$sel) {
                     if (!$sel) return '';
                     $html = '<table class="grid">' . OP_COL4 . '<tr>';
                     if (count($sel) === 1) $html .= '<td class="l">' . $sel[0][0] . '</td><td colspan="3">' . $sel[0][1] . '</td>';
                     else foreach ($sel as [$lbl, $val]) $html .= '<td class="l">' . $lbl . '</td><td>' . $val . '</td>';
                     $sel = [];
                     return $html . '</tr></table>';
                  };
                  foreach ($fields as $key => $def):
                     $label = $h($def['label']);
                     switch ($def['tipe']):
                        case 'radio':
                        case 'select':
                           $pendek = $def['tipe'] === 'radio' || count($def['opsi']) <= 4;
                           $isi = ($d[$key] ?? '') !== '' && !$opKosong ? '<b>' . $h($d[$key]) . '</b>' : ($pendek ? $kotak($def['opsi'], '') : $titik);
                           $sel[] = [$label, $isi];
                           break;
                        case 'date':
                        case 'time':
                        case 'text':
                        case 'number':
                        case 'calc':
                           $sel[] = [$label, $nilai($d, $key, $def)];
                           break;
                        case 'textarea':
                           echo $flush(), '<table class="grid">' . OP_COL2 . '<tr><td class="l">' . $label . '</td><td class="kotak-teks' . ($key === 'uraian' ? ' panjang' : '') . '">' . (($d[$key] ?? '') !== '' ? nl2br($h($d[$key])) : '') . '</td></tr></table>';
                           break;
                        case 'checks':
                           echo $flush(), '<table class="grid">' . OP_COL2 . '<tr><td class="l">' . $label . '</td><td>' . $kotak($def['opsi'], $d[$key] ?? []) . '</td></tr></table>';
                           break;
                        case 'tabel':
                           $rows = (array) ($d[$key] ?? []);
                           $min = $opKosong ? ($key === 'hitung_alat' ? 5 : 3) : (count($rows) ? 0 : 2);
                           echo $flush(), '<table class="tb"><tr>';
                           foreach ($def['kolom'] as $c) echo '<th>' . $h($c[0]) . '</th>';
                           echo '</tr>';
                           for ($i = 0; $i < max($min, count($rows)); $i++) {
                              echo '<tr>';
                              foreach ($def['kolom'] as $ck => $c) echo '<td>' . $h($rows[$i][$ck] ?? '') . '</td>';
                              echo '</tr>';
                           }
                           echo '</table>';
                           break;
                     endswitch;
                     if (count($sel) === 2) echo $flush();
                  endforeach;
                  echo $flush();
                  if ($kode === 'N' && $idAn && !$opKosong) echo '<div class="catatan">Sign In dicatat pada rekam anestesi AN-' . $idAn . '.</div>';
                  ?>
               </div>
            <?php endforeach; ?>

            <?php
            if ($t === 'timeout' && !$opKosong && $idAn):
               $si = $opSignIn[$idAn] ?? null;
               ?>
               <div class="catatan" style="border-top:1px solid #000;margin-top:5px">Sign In (rekam anestesi AN-<?= $idAn ?>):
                  <b><?= $si && $si['selesai'] ? 'selesai' . ($si['jam'] !== '' ? ' jam ' . $h($si['jam']) : '') . ' — ' . $h($si['selesai']['oleh'] ?? '') . ', ' . $h($wkt($si['selesai']['waktu'] ?? '')) : 'belum selesai' ?></b></div>
            <?php endif; ?>

            <?php if ($t === 'izin'):
               $setuju = ($d['keputusan'] ?? '') === 'Setuju';
               $menolak = ($d['keputusan'] ?? '') === 'Menolak';
               ?>
               <div class="pernyataan">
                  Saya yang bertanda tangan di bawah ini, <b><?= ($d['penerima_info'] ?? '') !== '' ? $h($d['penerima_info']) : '...............................' ?></b>
                  (<?= ($d['hubungan'] ?? '') !== '' ? $h($d['hubungan']) : '...............' ?>), menyatakan telah menerima dan memahami penjelasan dari dokter mengenai
                  diagnosis, tindakan pembedahan yang akan dilakukan beserta indikasi, tata cara, tujuan, risiko, komplikasi, prognosis, dan alternatifnya,
                  serta telah diberi kesempatan bertanya. Dengan ini saya menyatakan <b><?= $setuju ? 'SETUJU' : ($menolak ? 'MENOLAK' : 'SETUJU / MENOLAK*') ?></b>
                  dilakukan tindakan <b><?= ($d['tindakan'] ?? '') !== '' ? $h($d['tindakan']) : '...............................' ?></b>
                  terhadap pasien di atas, termasuk tindakan lain yang diperlukan untuk menyelamatkan jiwa pasien selama operasi.
                  <?= ($setuju || $menolak) ? '' : '<br><span style="font-size:7.6pt">*coret yang tidak perlu</span>' ?>
               </div>
               <?= $kolomTtd([
                  ['Yang menyatakan<br>(pasien / wali)', (string) ($d['penerima_info'] ?? ''), false],
                  ['Saksi 1<br>(keluarga)', (string) ($d['saksi_1'] ?? ''), false],
                  ['Saksi 2<br>(petugas)', (string) ($d['saksi_2'] ?? ''), false],
                  [($d['tanggal_izin'] ?? '') !== '' ? $h($tgl($d['tanggal_izin'])) . (($d['jam_izin'] ?? '') !== '' ? ' ' . $h($d['jam_izin']) : '') . '<br>Dokter pemberi informasi' : 'Tanggal ...........<br>Dokter pemberi informasi', (string) ($d['pemberi_info'] ?? ''), true],
               ]) ?>
            <?php elseif ($t === 'persiapan'): ?>
               <?= $kolomTtd([['Perawat yang menyerahkan', (string) ($d['perawat_ruangan'] ?? ''), false], ['Perawat kamar operasi', (string) ($d['perawat_ok'] ?? ''), false]]) ?>
            <?php elseif ($t === 'timeout' || $t === 'signout'): ?>
               <?= $kolomTtd(array_merge(
                  [['Perawat sirkuler', (string) ($d['perawat_sirkuler'] ?? ''), false]],
                  $dokAn !== '' || $opKosong ? [['Dokter anestesi', $dokAn, true]] : [],
                  [['Dokter operator', $dokOp, true]]
               )) ?>
            <?php elseif ($t === 'laporan'): ?>
               <?= $kolomTtd([['Perawat instrumen', (string) ($d['perawat_instrumen'] ?? ''), false], ['Dokter operator', $dokOp, true]]) ?>
            <?php else: ?>
               <?= $kolomTtd([[($d['tanggal_pra'] ?? '') !== '' ? $h($tgl($d['tanggal_pra'])) . '<br>Dokter operator' : 'Tanggal ...........<br>Dokter operator', $dokOp, true]]) ?>
            <?php endif; ?>
         <?php endforeach; ?>

         <div class="kaki"><?= $h($opPasien['patient_name']) ?> · RM <?= $h($opPasien['nomor_rm']) ?> · <?= $h($opPasien['visit_ID']) ?> · Dicetak <?= $h(date('d/m/Y H:i')) ?><?= $opPencetak !== '' ? ' oleh ' . $h($opPencetak) : '' ?></div>
      </div>
   <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
