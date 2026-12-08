<?php
/**
 * Isi cetak catatan RME (A4) — di-include oleh formulir_<halaman>.php yang mengisi $rcJenis.
 *   GET ?no=<visit_ID>[&id=<id_catatan>]   semua catatan jenis ini (urut waktu) atau satu catatan
 *   GET ?no=<visit_ID>&kosong=1            formulir kosong (identitas pasien terisi) untuk diisi manual
 * Juga dirender bundle klaim (dompdf, di dalam fungsi): tanpa exit, tanpa deklarasi fungsi, konstanta lewat require_once.
 */
require_once __DIR__ . '/../../../database/connect.php';
require_once __DIR__ . '/../../../controller/visit/catatanSchema.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$rcS = rcSkema((string) ($rcJenis ?? ''));
$rcIdc = (int) ($_SESSION['id_customer'] ?? 0);
$rcNo = trim((string) ($_GET['no'] ?? ''));
$rcId = (int) ($_GET['id'] ?? 0);
$rcKosong = !empty($_GET['kosong']);
// font inti dompdf (bundle) tidak punya simbol berikut -> padanan ASCII
$h = fn($v) => htmlspecialchars(strtr((string) ($v ?? ''), ['≥' => '>=', '≤' => '<=', '☐' => '[  ]', '→' => '->', '₂' => '2']), ENT_QUOTES, 'UTF-8');
$rcGalat = '';
$rcPasien = null;
$rcData = [];

if (!$rcS) $rcGalat = 'Jenis catatan tidak dikenal.';
elseif ($rcIdc <= 0) $rcGalat = 'Sesi berakhir, silakan login ulang.';
elseif ($rcNo === '') $rcGalat = 'Parameter kunjungan tidak lengkap.';
else {
   $st = $koneksi->prepare("SELECT v.visit_ID, v.visit_date, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth
      FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
   $st->bind_param('si', $rcNo, $rcIdc);
   $st->execute();
   $rcPasien = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$rcPasien) $rcGalat = 'Kunjungan tidak ditemukan untuk faskes ini.';
   elseif ($rcKosong) $rcData = [['id_catatan' => 0, 'waktu' => '', 'data' => []]];
   elseif ($koneksi->query("SHOW TABLES LIKE 'rme_catatan'")->fetch_row()) {
      $sql = "SELECT id_catatan, waktu, data, created_by, updated_by FROM rme_catatan WHERE visit_ID = ? AND id_customer = ? AND jenis = ?";
      if ($rcId > 0) {
         $st = $koneksi->prepare($sql . " AND id_catatan = ? LIMIT 1");
         $st->bind_param('sisi', $rcNo, $rcIdc, $rcJenis, $rcId);
      } else {
         $st = $koneksi->prepare($sql . " ORDER BY waktu ASC, id_catatan ASC");
         $st->bind_param('sis', $rcNo, $rcIdc, $rcJenis);
      }
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
         $r['data'] = json_decode((string) $r['data'], true) ?: [];
         $rcData[] = $r;
      }
      $st->close();
   }
   if (!$rcGalat && !$rcData) $rcGalat = $rcId > 0 ? 'Catatan tidak ditemukan.' : 'Belum ada catatan untuk kunjungan ini. Untuk diisi manual gunakan tombol "Formulir kosong".';
}
if ($rcGalat !== '' && !headers_sent()) http_response_code(str_starts_with($rcGalat, 'Sesi') ? 401 : 404);

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '';
// nilai siap cetak: tanggal -> teks, checks -> daftar, satuan ditambahkan
$rcNilai = function (array $def, $v) use ($tgl) {
   if (is_array($v)) return implode(', ', array_map('strval', $v));
   $v = trim((string) ($v ?? ''));
   if ($v === '') return '';
   if ($def['tipe'] === 'date') return $tgl($v);
   return $v . (!empty($def['unit']) ? ' ' . $def['unit'] : '');
};
?>
<!doctype html>
<html lang="id">

<head>
   <meta charset="utf-8">
   <title><?= $h($rcS['judul'] ?? 'Catatan RME') ?> <?= $h($rcPasien['patient_name'] ?? '') ?></title>
   <style>
      @page { size: A4; margin: 12mm 14mm; }
      body { font-family: Arial, Helvetica, sans-serif; font-size: 9pt; color: #000; margin: 0; line-height: 1.3; }
      .halaman { page-break-after: always; }
      .halaman:last-child { page-break-after: auto; }
      .judul { text-align: center; font-size: 12.5pt; font-weight: bold; margin: 6px 0 2px; text-transform: uppercase; }
      .subjudul { text-align: center; font-size: 9pt; margin-bottom: 6px; }
      table { border-collapse: collapse; width: 100%; }
      table.id td { padding: 1px 4px 1px 0; vertical-align: top; }
      .bag { font-weight: bold; background: #e5e7eb; border: 1px solid #000; padding: 2px 6px; margin-top: 5px; }
      table.isi td, table.obat td, table.obat th { border: 1px solid #000; padding: 2px 5px; vertical-align: top; }
      table.isi td.l { width: 24%; background: #f8fafc; }
      table.isi td.v { width: 26%; }
      table.isi td.kosong { height: 14px; }
      table.obat th { background: #f1f5f9; font-size: 8pt; text-align: left; }
      table.obat td { height: 14px; }
      .opsi { font-size: 8pt; }
      table.ttd { margin-top: 8px; page-break-inside: avoid; }
      table.ttd td { text-align: center; vertical-align: bottom; padding: 0 8px; }
      table.ttd .ruang { height: 18mm; }
      table.ttd b { display: block; border-top: 1px solid #000; padding-top: 2px; }
      .kaki { font-size: 7.5pt; color: #444; margin-top: 4px; }
      .pesan { text-align: center; margin-top: 40px; font-style: italic; }
      @media screen { body { max-width: 190mm; margin: 12px auto; padding: 0 8px; } .halaman { margin-bottom: 24px; } }
   </style>
</head>

<body>
   <?php if ($rcGalat !== ''): ?>
      <div class="halaman">
         <?php if ($rcPasien) include 'kopsurat.php'; ?>
         <div class="judul"><?= $h($rcS['judul'] ?? 'Catatan RME') ?></div>
         <div class="pesan"><?= $h($rcGalat) ?></div>
      </div>
   <?php endif; ?>
   <?php foreach ($rcData as $r):
      $d = $r['data'];
      $wkt = $r['waktu'] !== '' ? $tgl($r['waktu']) . ', ' . substr((string) $r['waktu'], 11, 5) : '';
      $bagianCetak = $rcKosong ? $rcS['bagian'] : rcBagianAktif($rcS, $d);
   ?>
      <div class="halaman">
         <?php include 'kopsurat.php'; ?>
         <div class="judul"><?= $h($rcS['judul']) ?></div>
         <div class="subjudul"><?= $wkt !== '' ? 'Tanggal / jam: ' . $h($wkt) : 'Tanggal: ____________ Jam: ______' ?></div>
         <table class="id">
            <tr>
               <td style="width:26mm">Nama Pasien</td><td>: <b><?= $h($rcPasien['patient_name']) ?></b></td>
               <td style="width:26mm">Tanggal Lahir</td><td>: <?= $h($tgl($rcPasien['patient_datebirth'])) ?></td>
            </tr>
            <tr>
               <td>No. Rekam Medis</td><td>: <?= $h($rcPasien['nomor_rm']) ?></td>
               <td>Jenis Kelamin</td><td>: <?= $h($rcPasien['patient_gender']) ?></td>
            </tr>
         </table>

         <?php foreach ($bagianCetak as $kode => $b):
            // baris: [label, nilai, lebar penuh?]; formulir kosong: semua field (pilihan dicetak sebagai kotak centang)
            $baris = [];
            $tabel = null;
            foreach ($b['f'] as $key => $def) {
               if (in_array($key, ['tanggal', 'jam'], true)) continue;
               if ($def['tipe'] === 'tabel') { $tabel = [$key, $def]; continue; }
               if ($rcKosong) {
                  $v = in_array($def['tipe'], ['select', 'radio', 'checks'], true) ? implode('   ', array_map(fn($o) => '☐ ' . $o, $def['opsi'])) : '';
                  $baris[] = [$def['label'], $v, in_array($def['tipe'], ['select', 'radio', 'checks', 'textarea'], true) && mb_strlen($v) > 40];
                  continue;
               }
               $v = $rcNilai($def, $d[$key] ?? '');
               if ($v !== '') $baris[] = [$def['label'], $v, $def['tipe'] === 'textarea' || $def['tipe'] === 'checks' || mb_strlen($v) > 45];
            }
            if (!$baris && !$tabel) continue;
         ?>
            <div class="bag"><?= $h($b['judul']) ?><?= $rcKosong && !empty($b['syarat']) ? ' <span style="font-weight:normal">(bila ' . $h($b['syarat'][0] === 'skala_jatuh' ? 'skala sesuai' : implode(' / ', $b['syarat'][1])) . ')</span>' : '' ?></div>
            <?php if ($baris): ?>
               <table class="isi">
                  <?php
                  $antri = null;
                  $sel = fn($v) => $rcKosong ? '<td class="v kosong opsi">' . $h($v) . '</td>' : '<td class="v">' . nl2br($h($v)) . '</td>';
                  foreach ($baris as [$l, $v, $lebar]) {
                     if ($lebar) {
                        if ($antri) { echo '<tr><td class="l">' . $h($antri[0]) . '</td><td colspan="3"' . ($rcKosong ? ' class="kosong opsi"' : '') . '>' . nl2br($h($antri[1])) . '</td></tr>'; $antri = null; }
                        echo '<tr><td class="l">' . $h($l) . '</td><td colspan="3"' . ($rcKosong ? ' class="kosong opsi"' : '') . '>' . nl2br($h($v)) . '</td></tr>';
                     } elseif ($antri) {
                        echo '<tr><td class="l">' . $h($antri[0]) . '</td>' . $sel($antri[1]) . '<td class="l">' . $h($l) . '</td>' . $sel($v) . '</tr>';
                        $antri = null;
                     } else $antri = [$l, $v];
                  }
                  if ($antri) echo '<tr><td class="l">' . $h($antri[0]) . '</td><td colspan="3"' . ($rcKosong ? ' class="kosong opsi"' : '') . '>' . nl2br($h($antri[1])) . '</td></tr>';
                  ?>
               </table>
            <?php endif; ?>
            <?php if ($tabel): [$tKey, $tDef] = $tabel; $rows = $rcKosong ? array_fill(0, 8, []) : ($d[$tKey] ?? []); ?>
               <table class="obat">
                  <tr><th style="width:5mm">#</th><?php foreach ($tDef['kolom'] as $c) echo '<th>' . $h($c[0]) . '</th>'; ?></tr>
                  <?php foreach ($rows as $i => $row): ?>
                     <tr><td><?= $i + 1 ?></td><?php foreach ($tDef['kolom'] as $ck => $c) echo '<td>' . $h($row[$ck] ?? '') . '</td>'; ?></tr>
                  <?php endforeach; ?>
               </table>
            <?php endif; ?>
         <?php endforeach; ?>

         <table class="ttd">
            <tr>
               <?php foreach ($rcS['ttd'] as [$tLabel, $tKey]): ?>
                  <td style="width:<?= round(100 / count($rcS['ttd']), 2) ?>%"><?= $h($tLabel) ?><div class="ruang"></div><b><?= $h(($d[$tKey] ?? '') !== '' ? $d[$tKey] : ' ') ?>&nbsp;</b></td>
               <?php endforeach; ?>
            </tr>
         </table>
         <?php if (!$rcKosong && !empty($r['created_by'])): ?>
            <div class="kaki">Dicatat oleh <?= $h($r['created_by']) ?><?= !empty($r['updated_by']) ? ' · diubah oleh ' . $h($r['updated_by']) : '' ?>.</div>
         <?php endif; ?>
      </div>
   <?php endforeach; ?>
</body>

</html>
