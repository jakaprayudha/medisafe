<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<?php
/**
 * Cetak hasil pemeriksaan USG — A4, satu halaman per pemeriksaan.
 *   GET ?no=<visit_ID>[&id=<id_usg>]   semua pemeriksaan kunjungan, atau satu pemeriksaan
 * Isian terstruktur (obstetri / ginekologi / abdomen / lainnya) dari controller/visit/usgSchema.php; rekam lama
 * (sebelum RME USG terstruktur) tetap tercetak: usia kandungan + interpretasi + foto.
 * Juga di-include oleh bundle klaim (dompdf): tanpa exit, tanpa deklarasi fungsi.
 */
require_once __DIR__ . '/../../../database/connect.php';
require_once __DIR__ . '/../../../controller/visit/usgSchema.php';
require_once __DIR__ . '/helper_ttd_dokter.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$usIdc = (int) ($_SESSION['id_customer'] ?? 0);
$usNo = trim((string) ($_GET['no'] ?? ''));
$usId = (int) ($_GET['id'] ?? 0);
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$usGalat = '';
$usPasien = null;
$usData = [];

if ($usIdc <= 0) $usGalat = 'Sesi berakhir, silakan login ulang.';
elseif ($usNo === '') $usGalat = 'Parameter kunjungan tidak lengkap.';
else {
   $st = $koneksi->prepare("SELECT v.visit_ID, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth FROM pasien_visit v
      LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
   $st->bind_param('si', $usNo, $usIdc);
   $st->execute();
   $usPasien = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$usPasien) $usGalat = 'Kunjungan tidak ditemukan untuk faskes ini.';
   elseif ($koneksi->query("SHOW TABLES LIKE 'usg_results'")->fetch_row()) {
      // kolom terstruktur mungkin belum ada (migrasi belum jalan) -> SELECT *
      if ($usId > 0) {
         $st = $koneksi->prepare("SELECT * FROM usg_results WHERE visit_ID = ? AND id_usg = ? LIMIT 1");
         $st->bind_param('si', $usNo, $usId);
      } else {
         $st = $koneksi->prepare("SELECT * FROM usg_results WHERE visit_ID = ? ORDER BY tanggal_pemeriksaan ASC, id_usg ASC");
         $st->bind_param('s', $usNo);
      }
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
         $r['data'] = json_decode((string) ($r['data'] ?? ''), true) ?: [];
         $r['jenis'] = isset(USG_JENIS[$r['jenis'] ?? '']) ? $r['jenis'] : 'obstetri';
         $usData[] = $r;
      }
      $st->close();
   }
   if (!$usGalat && !$usData) $usGalat = $usId > 0 ? 'Pemeriksaan USG tidak ditemukan.' : 'Belum ada pemeriksaan USG untuk kunjungan ini.';
}
if ($usGalat !== '' && !headers_sent()) http_response_code(str_starts_with($usGalat, 'Sesi') ? 401 : 404);

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '-';
$usFoto = fn($p) => preg_match('#^uploads/usg/([^/]+)$#', (string) $p, $m) && is_file(__DIR__ . '/../../../uploads/usg/' . $m[1]) ? '../../../uploads/usg/' . rawurlencode($m[1]) : null;
$usTtdCache = [];
$usTtd = function ($dokter) use (&$usTtdCache, $koneksi, $usIdc) {
   if (!array_key_exists($dokter, $usTtdCache)) {
      $f = $dokter !== '' ? cariTtdDokter($koneksi, $dokter, $usIdc) : null;
      $usTtdCache[$dokter] = $f && is_file(__DIR__ . '/../../../uploads/ttd_faskes/' . basename($f)) ? '../../../uploads/ttd_faskes/' . rawurlencode(basename($f)) : null;
   }
   return $usTtdCache[$dokter];
};
// nilai field siap cetak (tanggal -> teks, tambahkan satuan); '' bila kosong
$usNilai = function (array $def, $v) use ($tgl) {
   $v = trim((string) ($v ?? ''));
   if ($v === '') return '';
   if ($def['tipe'] === 'date') return $tgl($v);
   return $v . (!empty($def['unit']) ? ' ' . $def['unit'] : '');
};
$usSkema = usgSkema();
?>
<!doctype html>
<html lang="id">

<head>
   <meta charset="utf-8">
   <title>Hasil USG <?= $h($usPasien['patient_name'] ?? '') ?></title>
   <style>
      @page { size: A4; margin: 12mm 15mm; }
      body { font-family: "Times New Roman", serif; font-size: 11pt; color: #000; margin: 0; }
      .halaman { page-break-after: always; }
      .halaman:last-child { page-break-after: auto; }
      .judul { text-align: center; font-size: 14pt; font-weight: bold; margin: 6px 0 2px; text-decoration: underline; }
      .subjudul { text-align: center; font-size: 10.5pt; margin-bottom: 8px; }
      table { border-collapse: collapse; width: 100%; }
      table.id td { padding: 1px 4px 1px 0; vertical-align: top; }
      .bag { font-weight: bold; background: #e5e7eb; border: 1px solid #000; padding: 2px 6px; margin-top: 6px; font-size: 10.5pt; }
      table.isi { margin-bottom: 2px; }
      table.isi td { border: 1px solid #000; padding: 2px 5px; vertical-align: top; font-size: 10pt; }
      table.isi td.l { width: 26%; background: #f8fafc; }
      table.isi td.v { width: 24%; }
      table.foto { margin: 6px 0; table-layout: fixed; }
      table.foto td { border: 1px solid #000; background: #000; text-align: center; vertical-align: middle; padding: 0; position: relative; }
      table.foto img { max-width: 100%; display: block; margin: 0 auto; }
      table.foto .no { color: #fff; font-size: 8pt; text-align: left; padding: 1px 4px; background: #000; }
      .kotak { border: 1px solid #000; padding: 5px 8px; white-space: pre-line; margin-top: 2px; min-height: 12mm; }
      .ttd { margin-top: 6px; margin-left: auto; width: 70mm; text-align: center; page-break-inside: avoid; }
      .ttd img { height: 18mm; max-width: 60mm; display: block; margin: 3px auto; }
      .ttd .ruang { height: 16mm; }
      .ttd b { display: block; border-top: 1px solid #000; padding-top: 2px; }
      .kosong { text-align: center; margin-top: 40px; font-style: italic; }
      /* dompdf (bundle klaim) juga membaca gaya screen: cukup batasi lebar, tanpa latar / bayangan */
      @media screen { body { max-width: 190mm; margin: 12px auto; padding: 0 8px; } .halaman { margin-bottom: 24px; } }
   </style>
</head>

<body>
   <?php if ($usGalat !== ''): ?>
      <div class="halaman">
         <?php if ($usPasien) include 'kopsurat.php'; ?>
         <div class="judul">HASIL PEMERIKSAAN USG</div>
         <div class="kosong"><?= $h($usGalat) ?></div>
      </div>
   <?php endif; ?>
   <?php foreach ($usData as $r):
      $d = $r['data'];
      $foto = [];
      foreach (USG_SLOT as $i => $s) if ($src = $usFoto($r[$s] ?? '')) $foto[$i + 1] = $src;
      $ttd = $usTtd((string) $r['dokter']);
      // bagian isian sesuai jenis, hanya baris yang terisi
      $bagian = [];
      foreach ($usSkema as $kode => $bg) {
         [$bJudul, $bJenis, $fields] = $bg;
         if ($kode === 'U' || $kode === 'Z' || ($bJenis !== null && $bJenis !== $r['jenis'])) continue;
         $baris = [];
         foreach ($fields as $k => $def) {
            $v = $usNilai($def, $d[$k] ?? '');
            if ($v !== '') $baris[] = [$def['label'], $v, in_array($def['tipe'], ['textarea'], true) || mb_strlen($v) > 45];
         }
         if ($baris) $bagian[] = [$bJudul, $baris];
      }
      $ukKolom = trim((string) ($r['usia_kandungan'] ?? ''));
   ?>
      <div class="halaman">
         <?php include 'kopsurat.php'; ?>
         <div class="judul">HASIL PEMERIKSAAN ULTRASONOGRAFI (USG)</div>
         <div class="subjudul"><?= $h(USG_JENIS[$r['jenis']]) ?><?= !empty($d['cara']) ? ' · ' . $h($d['cara']) : '' ?></div>
         <table class="id">
            <tr>
               <td style="width:30mm">Nama Pasien</td><td>: <b><?= $h($usPasien['patient_name']) ?></b></td>
               <td style="width:36mm">Tgl. Pemeriksaan</td><td>: <?= $h($tgl($r['tanggal_pemeriksaan'])) ?></td>
            </tr>
            <tr>
               <td>No. Rekam Medis</td><td>: <?= $h($usPasien['nomor_rm']) ?></td>
               <td>Dokter Pemeriksa</td><td>: <?= $h($r['dokter']) ?></td>
            </tr>
            <tr>
               <td>Tanggal Lahir</td><td>: <?= $h($tgl($usPasien['patient_datebirth'])) ?></td>
               <td><?= $r['jenis'] === 'obstetri' ? 'Usia Kehamilan' : 'Indikasi' ?></td>
               <td>: <?= $h($r['jenis'] === 'obstetri' ? ($ukKolom !== '' ? $ukKolom : '-') : (($d['indikasi'] ?? '') !== '' ? $d['indikasi'] : '-')) ?></td>
            </tr>
            <?php if ($r['jenis'] === 'obstetri' && ($d['indikasi'] ?? '') !== ''): ?>
               <tr><td>Indikasi</td><td colspan="3">: <?= $h($d['indikasi']) ?></td></tr>
            <?php endif; ?>
         </table>

         <?php foreach ($bagian as [$bJudul, $baris]): ?>
            <div class="bag"><?= $h($bJudul) ?></div>
            <table class="isi">
               <?php
               // dua pasang label-nilai per baris; nilai panjang satu baris penuh
               $antri = null;
               foreach ($baris as [$l, $v, $lebar]) {
                  if ($lebar) {
                     if ($antri) { echo '<tr><td class="l">' . $h($antri[0]) . '</td><td class="v" colspan="3">' . $h($antri[1]) . '</td></tr>'; $antri = null; }
                     echo '<tr><td class="l">' . $h($l) . '</td><td colspan="3">' . nl2br($h($v)) . '</td></tr>';
                  } elseif ($antri) {
                     echo '<tr><td class="l">' . $h($antri[0]) . '</td><td class="v">' . $h($antri[1]) . '</td><td class="l">' . $h($l) . '</td><td class="v">' . $h($v) . '</td></tr>';
                     $antri = null;
                  } else $antri = [$l, $v];
               }
               if ($antri) echo '<tr><td class="l">' . $h($antri[0]) . '</td><td class="v" colspan="3">' . $h($antri[1]) . '</td></tr>';
               ?>
            </table>
         <?php endforeach; ?>

         <?php if ($foto):
            $jml = count($foto);
            [$kol, $tinggi] = [1 => [1, 85], 2 => [2, 60], 3 => [3, 42], 4 => [2, 48]][$jml] ?? [3, 40];   // kolom, tinggi maks (mm)
            // isian panjang (mis. obstetri lengkap): perkecil foto agar kesimpulan & TTD tetap satu halaman
            $nBaris = array_sum(array_map(fn($b) => count($b[1]), $bagian));
            if ($nBaris > 8) $tinggi = (int) round($tinggi * max(0.6, 1 - ($nBaris - 8) * 0.03));
         ?>
            <table class="foto">
               <?php foreach (array_chunk($foto, $kol, true) as $brs): ?>
                  <tr>
                     <?php foreach ($brs as $n => $src): ?>
                        <td style="width:<?= round(100 / $kol, 2) ?>%"><div class="no">USG <?= $n ?></div><img src="<?= $h($src) ?>" alt="USG <?= $n ?>" style="max-height:<?= $tinggi ?>mm"></td>
                     <?php endforeach; ?>
                     <?php for ($i = count($brs); $i < $kol; $i++): ?><td style="background:#fff;border:0"></td><?php endfor; ?>
                  </tr>
               <?php endforeach; ?>
            </table>
         <?php endif; ?>

         <div class="bag" style="background:none;border:0;padding-left:0">Kesimpulan</div>
         <div class="kotak"><?= $h($r['interpretasi']) ?></div>
         <?php if (trim((string) ($r['saran'] ?? '')) !== ''): ?>
            <div class="bag" style="background:none;border:0;padding-left:0">Saran</div>
            <div class="kotak" style="min-height:0"><?= $h($r['saran']) ?></div>
         <?php endif; ?>
         <div class="ttd">
            Dokter Pemeriksa
            <?php if ($ttd): ?><img src="<?= $h($ttd) ?>" alt="TTD dokter"><?php else: ?><div class="ruang"></div><?php endif; ?>
            <b><?= $h($r['dokter']) ?></b>
         </div>
      </div>
   <?php endforeach; ?>
</body>

</html>
