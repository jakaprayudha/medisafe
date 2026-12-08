<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<?php
/**
 * Cetak Rekam Anestesi & Sedasi — A4.
 *   GET ?no=<visit_ID>&id=<id_anestesi>[&tahap=pra|izin|induksi|intra|pasca]   rekam tertentu (semua tahap / satu tahap)
 *   GET ?no=<visit_ID>                       semua rekam yang Selesai / Ditunda (dipakai Bundle Klaim); bila belum ada: rekam terakhir
 *   GET ?no=<visit_ID>&kosong=1[&tahap=..]   formulir kosong (identitas pasien terisi) untuk diisi manual
 * Definisi field dari controller/visit/anestesiSchema.php (sama dengan form di module/admin/anestesi).
 * Juga di-include oleh bundle klaim (dompdf): tanpa exit, tanpa deklarasi fungsi, grafik berupa <img> SVG.
 */
require_once __DIR__ . '/../../../database/connect.php';
require_once __DIR__ . '/../../../controller/visit/anestesiSchema.php';
require_once __DIR__ . '/helper_ttd_dokter.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$anIdc = (int) ($_SESSION['id_customer'] ?? 0);
$anPencetak = (string) ($_SESSION['fullname'] ?? '');
$anNo = trim((string) ($_GET['no'] ?? ''));
$anId = (int) ($_GET['id'] ?? 0);
$anKosong = !empty($_GET['kosong']);
$anTahapMinta = in_array($_GET['tahap'] ?? '', AN_TAHAP_URUT, true) ? (string) $_GET['tahap'] : '';
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$anGalat = '';
$anPasien = null;
$anRekam = [];

if ($anIdc <= 0) $anGalat = 'Sesi berakhir, silakan login ulang.';
elseif ($anNo === '') $anGalat = 'Parameter kunjungan tidak lengkap.';
else {
   $st = $koneksi->prepare("SELECT v.visit_ID, v.visit_date, v.id_poli, v.id_doctor, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth, p.patient_address
      FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
   $st->bind_param('si', $anNo, $anIdc);
   $st->execute();
   $anPasien = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$anPasien) $anGalat = 'Kunjungan tidak ditemukan untuk faskes ini.';
   elseif ($anKosong) $anRekam = [['id_anestesi' => 0, 'status' => '', 'data' => [], 'tahap' => []]];
   elseif ($koneksi->query("SHOW TABLES LIKE 'pasien_anestesi'")->fetch_row()) {
      if ($anId > 0) {
         $st = $koneksi->prepare("SELECT * FROM pasien_anestesi WHERE id_anestesi = ? AND visit_ID = ? AND id_customer = ? LIMIT 1");
         $st->bind_param('isi', $anId, $anNo, $anIdc);
      } else {
         // tanpa id: semua rekam final; bila belum ada yang final, rekam terakhir
         $st = $koneksi->prepare("SELECT * FROM pasien_anestesi WHERE visit_ID = ? AND id_customer = ?
            AND (status <> 'Draft' OR id_anestesi = (SELECT MAX(id_anestesi) FROM pasien_anestesi x WHERE x.visit_ID = ? AND x.id_customer = ?
               AND NOT EXISTS (SELECT 1 FROM pasien_anestesi y WHERE y.visit_ID = x.visit_ID AND y.id_customer = x.id_customer AND y.status <> 'Draft')))
            ORDER BY tanggal_tindakan, id_anestesi");
         $st->bind_param('sisi', $anNo, $anIdc, $anNo, $anIdc);
      }
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
         $r['data'] = json_decode((string) $r['data'], true) ?: [];
         $r['tahap'] = json_decode((string) $r['tahap'], true) ?: [];
         $anRekam[] = $r;
      }
      $st->close();
   }
   if (!$anGalat && !$anRekam) $anGalat = 'Belum ada rekam anestesi untuk kunjungan ini. Untuk formulir kosong gunakan tombol "Formulir kosong" di halaman Rekam Anestesi.';
}
if ($anGalat !== '' && !headers_sent()) http_response_code(str_starts_with($anGalat, 'Sesi') ? 401 : 404);

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '';
$wkt = fn($s) => preg_match('/^(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2})/', (string) $s, $m) ? $tgl($m[1]) . ' ' . $m[2] : '';
$titik = '<span class="isian"></span>';
$skema = anSkema();
$ttdCache = [];
$ttd = function ($nama) use (&$ttdCache, $koneksi, $anIdc) {
   $nama = trim((string) $nama);
   if ($nama === '') return null;
   if (!array_key_exists($nama, $ttdCache)) {
      $f = cariTtdDokter($koneksi, $nama, $anIdc);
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
/** Grafik tanda vital -> <img> SVG (tampil di browser & dompdf). */
$grafik = function (array $rows) use ($h): string {
   $rows = array_values(array_filter($rows, fn($r) => preg_match('/^\d{2}:\d{2}$/', (string) ($r['jam'] ?? ''))));
   if (count($rows) < 2) return '';
   $W = 780; $H = 200; $kiri = 34; $bawah = 22; $atas = 8; $kanan = 22;
   $maks = 220;
   foreach ($rows as $r) foreach (['sistol', 'nadi'] as $k) if (is_numeric($r[$k] ?? null)) $maks = max($maks, ceil(((float) $r[$k]) / 20) * 20);
   $x = fn($i) => $kiri + ($W - $kiri - $kanan) * ($i / max(1, count($rows) - 1));
   $y = fn($v) => $atas + ($H - $atas - $bawah) * (1 - $v / $maks);
   $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $W . '" height="' . $H . '" viewBox="0 0 ' . $W . ' ' . $H . '" font-family="Arial" font-size="10">';
   for ($v = 0; $v <= $maks; $v += 40) {
      $svg .= '<line x1="' . $kiri . '" x2="' . ($W - $kanan) . '" y1="' . $y($v) . '" y2="' . $y($v) . '" stroke="#ddd"/><text x="' . ($kiri - 4) . '" y="' . ($y($v) + 3) . '" text-anchor="end" fill="#444">' . $v . '</text>';
   }
   $lompat = max(1, (int) ceil(count($rows) / 14));
   foreach ($rows as $i => $r) if ($i % $lompat === 0 || $i === count($rows) - 1) $svg .= '<text x="' . $x($i) . '" y="' . ($H - 6) . '" text-anchor="middle" fill="#444">' . $h($r['jam']) . '</text>';
   $seri = [['sistol', '#dc2626', 'Sistol'], ['diastol', '#f97316', 'Diastol'], ['nadi', '#2563eb', 'Nadi'], ['spo2', '#16a34a', 'SpO2']];
   $lx = $kiri + 6;
   foreach ($seri as [$k, $warna, $nama]) {
      $titikSeri = [];
      foreach ($rows as $i => $r) if (is_numeric($r[$k] ?? null)) $titikSeri[] = [$x($i), $y((float) $r[$k])];
      if (!$titikSeri) continue;
      $svg .= '<polyline fill="none" stroke="' . $warna . '" stroke-width="1.8" points="' . implode(' ', array_map(fn($p) => round($p[0], 1) . ',' . round($p[1], 1), $titikSeri)) . '"/>';
      foreach ($titikSeri as $p) $svg .= '<circle cx="' . round($p[0], 1) . '" cy="' . round($p[1], 1) . '" r="2.6" fill="' . $warna . '"/>';
      $svg .= '<rect x="' . $lx . '" y="' . ($atas + 2) . '" width="10" height="4" fill="' . $warna . '"/><text x="' . ($lx + 13) . '" y="' . ($atas + 7) . '" fill="#222">' . $nama . '</text>';
      $lx += 62;
   }
   $svg .= '</svg>';
   return '<img class="grafik" src="data:image/svg+xml;base64,' . base64_encode($svg) . '" alt="Grafik tanda vital">';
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
if ($anPasien && !empty($anPasien['patient_datebirth']) && ($l = date_create(substr((string) $anPasien['patient_datebirth'], 0, 10)))) {
   $u = $l->diff(new DateTime());
   $umur = $u->y > 0 ? $u->y . ' tahun' : $u->m . ' bulan';
}
defined('AN_COL4') || define('AN_COL4', '<colgroup><col style="width:17%"><col style="width:33%"><col style="width:17%"><col style="width:33%"></colgroup>');
defined('AN_COL2') || define('AN_COL2', '<colgroup><col style="width:17%"><col style="width:83%"></colgroup>');
$judulTahapCetak = [
   'pra' => 'ASESMEN PRA-ANESTESI & PRA-SEDASI', 'izin' => 'PERSETUJUAN TINDAKAN ANESTESI / SEDASI',
   'induksi' => 'ASESMEN PRA-INDUKSI & SIGN IN', 'intra' => 'LAPORAN ANESTESI DURANTE OPERASI', 'pasca' => 'PEMANTAUAN PASCA ANESTESI & INSTRUKSI',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="UTF-8">
   <title>Rekam Anestesi — <?= $h($anPasien['patient_name'] ?? '') ?></title>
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
      .grafik { width: 100%; height: auto; border: 1px solid #000; border-top: 0; display: block; }
      .pernyataan { border: 1px solid #000; padding: 6px 8px; margin-top: 5px; font-size: 9pt; text-align: justify; }
      .ttd { margin-top: 8px; page-break-inside: avoid; }
      .ttd td { text-align: center; vertical-align: top; padding: 0 8px; font-size: 8.8pt; }
      .ttd .ruang { height: 52px; }
      .ttd .ruang img { height: 48px; max-width: 150px; }
      .ttd .nama { border-top: 1px solid #000; display: inline-block; min-width: 150px; padding-top: 2px; font-weight: 700; }
      .selesai-info { font-size: 7.8pt; color: #333; margin-top: 3px; }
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
<?php if ($anGalat !== ''): ?>
   <div class="galat"><?= $h($anGalat) ?></div>
<?php else: ?>
   <div class="toolbar noprint"><button type="button" onclick="window.print()">Cetak</button> <button type="button" class="alt" onclick="window.close()">Tutup</button></div>
   <?php foreach ($anRekam as $ri => $rk):
      $d = $rk['data'];
      $tahapCetak = $anTahapMinta !== '' ? [$anTahapMinta] : ($anKosong ? AN_TAHAP_URUT : array_values(array_filter(AN_TAHAP_URUT, fn($t) => !empty($rk['tahap'][$t]['rev']) || $t === 'pra')));
      $sc = ($d['kategori'] ?? '') === 'Sectio caesarea (SC)';
      $teknik = (string) (($d['teknik_final'] ?? '') ?: ($d['rencana_teknik'] ?? ''));
      ?>
      <div class="<?= $ri > 0 ? 'pisah' : '' ?>">
         <?php include 'kopsurat.php'; ?>
         <table class="judul"><tr>
            <td><h1>REKAM ANESTESI &amp; SEDASI</h1><?php if (count($tahapCetak) === 1): ?><div style="font-size:9pt"><?= $h($judulTahapCetak[$tahapCetak[0]]) ?></div><?php endif; ?></td>
            <td class="kode"><?php if ($rk['id_anestesi']): ?><span class="st"><?= $h(strtoupper($rk['status'])) ?></span><br>No. dokumen: AN-<?= (int) $rk['id_anestesi'] ?><?php else: ?><span class="st">FORMULIR KOSONG</span><?php endif; ?></td>
         </tr></table>

         <table class="ident">
            <tr><td class="l">Nama pasien</td><td><b><?= $h($anPasien['patient_name']) ?></b></td><td class="l">No. RM</td><td><?= $h($anPasien['nomor_rm']) ?></td></tr>
            <tr><td class="l">Tgl. lahir / Umur</td><td><?= $h($tgl($anPasien['patient_datebirth'])) ?><?= $umur ? ' / ' . $h($umur) : '' ?></td><td class="l">Jenis kelamin</td><td><?= $h($anPasien['patient_gender']) ?></td></tr>
            <tr><td class="l">No. kunjungan</td><td><?= $h($anPasien['visit_ID']) ?></td><td class="l">Ruang</td><td><?= ($d['ruang'] ?? '') !== '' ? $h($d['ruang']) : $h($anPasien['id_poli']) ?></td></tr>
            <tr><td class="l">Tanggal tindakan</td><td><?= $nilai($d, 'tanggal_tindakan', ['tipe' => 'date']) ?></td><td class="l">Kategori / sifat</td><td><?= ($d['kategori'] ?? '') !== '' ? '<b>' . $h($d['kategori']) . '</b>' . (($d['sifat'] ?? '') !== '' ? ' · ' . $h($d['sifat']) : '') : $titik ?></td></tr>
            <tr><td class="l">Tindakan</td><td><?= $nilai($d, 'tindakan', ['tipe' => 'text']) ?></td><td class="l">Diagnosis pra-bedah</td><td><?= $nilai($d, 'diagnosis_pra', ['tipe' => 'text']) ?></td></tr>
            <tr><td class="l">Dokter operator</td><td><?= $nilai($d, 'dokter_operator', ['tipe' => 'text']) ?></td><td class="l">Dokter anestesi</td><td><?= $nilai($d, 'dokter_anestesi', ['tipe' => 'text']) ?><?= ($d['penata_anestesi'] ?? '') !== '' ? '<br>Penata: ' . $h($d['penata_anestesi']) : '' ?></td></tr>
         </table>

         <?php foreach ($tahapCetak as $ti => $t):
            [, , , $bagian] = $skema[$t];
            $info = $rk['tahap'][$t] ?? [];
            ?>
            <div class="tahap-h"><?= ($ti + 1) . '. ' . $h($judulTahapCetak[$t]) ?>
               <span class="ket"><?= $anKosong ? '' : (!empty($info['selesai']) ? 'Selesai · ' . $h($info['selesai']['oleh'] ?? '') . ' · ' . $h($wkt($info['selesai']['waktu'] ?? '')) : 'BELUM SELESAI') ?></span>
            </div>
            <?php foreach ($bagian as $kode => $bg):
               [$bJudul, $fields] = $bg;
               // bagian bersyarat yang kosong tidak dicetak (kecuali formulir kosong)
               $adaIsi = (bool) array_filter(array_keys($fields), fn($k) => ($d[$k] ?? '') !== '' && ($d[$k] ?? []) !== []);
               if (!$anKosong && !$adaIsi && in_array($kode, ['O', 'K', 'G', 'L'], true)) continue;
               if (!$anKosong && $kode === 'O' && !$sc && !$adaIsi) continue;
               $skor = (string) ($d['skor_dipakai'] ?? '');
               $grupPakai = str_starts_with($skor, 'Aldrete') ? 'aldrete' : (str_starts_with($skor, 'Bromage') ? 'bromage' : (str_starts_with($skor, 'Steward') ? 'steward' : ''));
               ?>
               <div class="sec">
                  <div class="h"><?= $h($kode . '. ' . $bJudul) ?></div>
                  <?php
                  $sel = [];
                  $flush = function () use (&$sel) {
                     if (!$sel) return '';
                     $html = '<table class="grid">' . AN_COL4 . '<tr>';
                     if (count($sel) === 1) $html .= '<td class="l">' . $sel[0][0] . '</td><td colspan="3">' . $sel[0][1] . '</td>';
                     else foreach ($sel as [$lbl, $val]) $html .= '<td class="l">' . $lbl . '</td><td>' . $val . '</td>';
                     $sel = [];
                     return $html . '</tr></table>';
                  };
                  foreach ($fields as $key => $def):
                     if (!$anKosong && !empty($def['grup']) && $grupPakai !== '' && $def['grup'] !== $grupPakai) continue;
                     $label = $h($def['label']);
                     switch ($def['tipe']):
                        case 'radio':
                        case 'select':
                           $isi = ($def['tipe'] === 'radio' || count($def['opsi']) <= 4) && $anKosong ? $kotak($def['opsi'], '') : (($d[$key] ?? '') !== '' ? '<b>' . $h($d[$key]) . '</b>' : ($def['tipe'] === 'radio' || count($def['opsi']) <= 4 ? $kotak($def['opsi'], '') : $titik));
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
                           echo $flush(), '<table class="grid">' . AN_COL2 . '<tr><td class="l">' . $label . '</td><td class="kotak-teks">' . (($d[$key] ?? '') !== '' ? nl2br($h($d[$key])) : '') . '</td></tr></table>';
                           break;
                        case 'checks':
                           echo $flush(), '<table class="grid">' . AN_COL2 . '<tr><td class="l">' . $label . '</td><td>' . $kotak($def['opsi'], $d[$key] ?? []) . '</td></tr></table>';
                           break;
                        case 'tabel':
                           $rows = (array) ($d[$key] ?? []);
                           $min = $anKosong ? (!empty($def['grafik']) ? 12 : 6) : (count($rows) ? 0 : 2);
                           echo $flush(), '<table class="tb"><tr>';
                           foreach ($def['kolom'] as $c) echo '<th>' . $h($c[0]) . '</th>';
                           echo '</tr>';
                           for ($i = 0; $i < max($min, count($rows)); $i++) {
                              echo '<tr>';
                              foreach ($def['kolom'] as $ck => $c) echo '<td>' . $h($rows[$i][$ck] ?? '') . '</td>';
                              echo '</tr>';
                           }
                           echo '</table>';
                           if (!empty($def['grafik']) && !$anKosong) echo $grafik($rows);
                           break;
                     endswitch;
                     if (count($sel) === 2) echo $flush();
                  endforeach;
                  echo $flush();
                  ?>
               </div>
            <?php endforeach; ?>

            <?php
            $dokAn = (string) ($d['dokter_anestesi'] ?? '');
            if ($t === 'izin'):
               $setuju = ($d['keputusan'] ?? '') === 'Setuju';
               $menolak = ($d['keputusan'] ?? '') === 'Menolak';
               ?>
               <div class="pernyataan">
                  Saya yang bertanda tangan di bawah ini, <b><?= ($d['penerima_info'] ?? '') !== '' ? $h($d['penerima_info']) : '...............................' ?></b>
                  (<?= ($d['hubungan'] ?? '') !== '' ? $h($d['hubungan']) : '...............' ?>), menyatakan telah menerima dan memahami penjelasan dari dokter mengenai
                  tindakan anestesi/sedasi yang akan dilakukan beserta tujuan, risiko, komplikasi, dan alternatifnya, serta telah diberi kesempatan bertanya.
                  Dengan ini saya menyatakan <b><?= $setuju ? 'SETUJU' : ($menolak ? 'MENOLAK' : 'SETUJU / MENOLAK*') ?></b> dilakukan tindakan anestesi
                  <b><?= ($d['teknik_disetujui'] ?? '') !== '' ? $h($d['teknik_disetujui']) : '...............................' ?></b>
                  untuk tindakan <b><?= ($d['tindakan'] ?? '') !== '' ? $h($d['tindakan']) : '...............................' ?></b> terhadap pasien di atas.
                  <?= ($setuju || $menolak) ? '' : '<br><span style="font-size:7.6pt">*coret yang tidak perlu</span>' ?>
               </div>
               <?= $kolomTtd([
                  ['Yang menyatakan<br>(pasien / wali)', (string) ($d['penerima_info'] ?? ''), false],
                  ['Saksi 1<br>(keluarga)', (string) ($d['saksi_1'] ?? ''), false],
                  ['Saksi 2<br>(petugas)', (string) ($d['saksi_2'] ?? ''), false],
                  [($d['tanggal_izin'] ?? '') !== '' ? $h($tgl($d['tanggal_izin'])) . (($d['jam_izin'] ?? '') !== '' ? ' ' . $h($d['jam_izin']) : '') . '<br>Dokter pemberi informasi' : 'Tanggal ...........<br>Dokter pemberi informasi', (string) ($d['pemberi_info'] ?? ''), true],
               ]) ?>
            <?php elseif ($t === 'induksi'): ?>
               <?= $kolomTtd([['Perawat sirkuler', (string) ($d['perawat_sirkuler'] ?? ''), false], ['Penata anestesi', (string) ($d['penata_anestesi'] ?? ''), false], ['Dokter anestesi', $dokAn, true]]) ?>
            <?php elseif ($t === 'intra'): ?>
               <?= $kolomTtd([['Penata anestesi', (string) ($d['penata_anestesi'] ?? ''), false], ['Dokter anestesi', $dokAn, true]]) ?>
            <?php elseif ($t === 'pasca'): ?>
               <?= $kolomTtd([['Perawat penerima', (string) ($d['serah_terima'] ?? ''), false], ['Penata / perawat ruang pulih', (string) ($d['penata_anestesi'] ?? ''), false], ['Dokter anestesi', $dokAn, true]]) ?>
            <?php else: ?>
               <?= $kolomTtd([[($d['tanggal_pra'] ?? '') !== '' ? $h($tgl($d['tanggal_pra'])) . '<br>Dokter anestesi' : 'Tanggal ...........<br>Dokter anestesi', $dokAn, true]]) ?>
            <?php endif; ?>
         <?php endforeach; ?>

         <div class="kaki"><?= $h($anPasien['patient_name']) ?> · RM <?= $h($anPasien['nomor_rm']) ?> · <?= $h($anPasien['visit_ID']) ?> · Dicetak <?= $h(date('d/m/Y H:i')) ?><?= $anPencetak !== '' ? ' oleh ' . $h($anPencetak) : '' ?></div>
      </div>
   <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
