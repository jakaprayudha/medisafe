<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<?php
/**
 * Cetak RME Gigi (produk Klinik Gigi) — A4.
 *   GET ?no=<visit_ID>   odontogram kondisi gigi sampai kunjungan itu, pemeriksaan intraoral, DMF-T/def-t, rencana perawatan.
 * Data dari utility/rmeGigi.php (halaman module/admin/rme_gigi).
 */
require '../../../database/connect.php';
require_once __DIR__ . '/../../../utility/liniProduk.php';
require_once __DIR__ . '/../../../utility/rmeGigi.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pencetak = (string) ($_SESSION['fullname'] ?? '');
session_write_close();
$no = trim((string) ($_GET['no'] ?? ''));
if ($idc <= 0) { http_response_code(401); exit('Sesi berakhir, silakan login ulang.'); }
if (!rmeGigiAktif($koneksi, $idc)) { http_response_code(403); exit(LP_PESAN_GIGI); }
if ($no === '') { http_response_code(422); exit('Parameter kunjungan tidak lengkap.'); }
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$st = $koneksi->prepare("SELECT v.visit_ID, v.visit_date, v.id_patient, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth, d.doctor_name
   FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient LEFT JOIN ms_doctor d ON d.id_doctor = v.id_doctor
   WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
$st->bind_param('si', $no, $idc);
$st->execute();
$pasien = $st->get_result()->fetch_assoc();
$st->close();
if (!$pasien || (string) $pasien['id_patient'] === '') { http_response_code(404); exit('Kunjungan tidak ditemukan untuk faskes ini.'); }

rgSiapkan($koneksi);
$status = rgStatusTerkini($koneksi, $idc, (string) $pasien['id_patient'], $no);
$dmf = rgDmf($status);
$periksa = rgAmbilPeriksa($koneksi, $idc, $no);
$pd = $periksa['data'] ?? [];
$rencana = array_values(array_filter(rgRencana($koneksi, $idc, (string) $pasien['id_patient']), fn($r) => $r['status'] !== 'batal'));

$st = $koneksi->prepare("SELECT sc.clinic_name, sc.image_clinic, f.faskes_address, f.faskes_city, f.faskes_phone
   FROM setting_clinic sc LEFT JOIN ms_faskes f ON f.id_clinic = sc.id WHERE sc.id_customer = ? ORDER BY sc.id LIMIT 1");
$st->bind_param('i', $idc);
$st->execute();
$klinik = $st->get_result()->fetch_assoc() ?: [];
$st->close();

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '';
$umur = '';
if (!empty($pasien['patient_datebirth']) && ($l = date_create(substr((string) $pasien['patient_datebirth'], 0, 10)))) {
   $u = $l->diff(date_create(substr((string) $pasien['visit_date'], 0, 10) ?: 'now'));
   $umur = $u->y > 0 ? $u->y . ' tahun' : $u->m . ' bulan';
}
$logo = !empty($klinik['image_clinic']) ? '../../../uploads/' . rawurlencode($klinik['image_clinic']) : '';
$garis = '<span class="isian"></span>';
$val = fn(string $k) => isset($pd[$k]) && $pd[$k] !== '' ? '<b>' . nl2br($h($pd[$k])) . '</b>' : $garis;

/** Huruf permukaan -> posisi gambar (kebalikan pemetaan di halaman RME Gigi). */
function rgPos(int $n, string $hrf): string
{
   $q = intdiv($n, 10);
   $atas = in_array($q, [1, 2, 5, 6], true);
   $kanan = in_array($q, [1, 4, 5, 8], true);
   return match ($hrf) {
      'O' => 'tengah',
      'B' => $atas ? 'atas' : 'bawah',
      'L' => $atas ? 'bawah' : 'atas',
      'M' => $kanan ? 'kanan' : 'kiri',
      default => $kanan ? 'kiri' : 'kanan',
   };
}
/** SVG satu gigi dengan warna kondisi. */
function rgSvg(int $n, array $isi): string
{
   $isi = $isi ?: [];
   $fill = ['atas' => '#fff', 'bawah' => '#fff', 'kiri' => '#fff', 'kanan' => '#fff', 'tengah' => '#fff'];
   $ring = '';
   $x = '';
   foreach ($isi as $e) {
      $w = RG_KODE[$e['kode']][2] ?? '#fff';
      if ($e['permukaan'] !== '') { $fill[rgPos($n, $e['permukaan'])] = $w; continue; }
      if ($e['kode'] === 'mis' || $e['kode'] === 'rrx') { $x = $e['kode'] === 'mis' ? '#6b7280' : '#dc2626'; continue; }
      if ($e['kode'] === 'sou') continue;
      if ((RG_KODE[$e['kode']][1] ?? '') === 'permukaan') { $fill = array_fill_keys(array_keys($fill), $w); continue; }
      $ring = $w === '#ffffff' ? '#94a3b8' : $w;
   }
   $s = '<svg viewBox="0 0 44 44" width="30" height="30">'
      . '<polygon points="0,0 44,0 32,12 12,12" fill="' . $fill['atas'] . '"/>'
      . '<polygon points="0,44 44,44 32,32 12,32" fill="' . $fill['bawah'] . '"/>'
      . '<polygon points="0,0 12,12 12,32 0,44" fill="' . $fill['kiri'] . '"/>'
      . '<polygon points="44,0 32,12 32,32 44,44" fill="' . $fill['kanan'] . '"/>'
      . '<rect x="12" y="12" width="20" height="20" fill="' . $fill['tengah'] . '"/>';
   if ($ring) $s .= '<rect x="1.5" y="1.5" width="41" height="41" rx="4" fill="none" stroke="' . $ring . '" stroke-width="3"/>';
   if ($x) $s .= '<line x1="5" y1="5" x2="39" y2="39" stroke="' . $x . '" stroke-width="3.5"/><line x1="39" y1="5" x2="5" y2="39" stroke="' . $x . '" stroke-width="3.5"/>';
   return $s . '</svg>';
}
$baris = [
   [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28],
   [55, 54, 53, 52, 51, 61, 62, 63, 64, 65],
   [85, 84, 83, 82, 81, 71, 72, 73, 74, 75],
   [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38],
];
$dipakai = [];
foreach ($status as $s) foreach ($s['isi'] as $e) $dipakai[$e['kode']] = true;
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <title>RME Gigi — <?= $h($pasien['patient_name']) ?></title>
  <style>
    @page { size: A4; margin: 12mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .lembar { max-width: 190mm; margin: 0 auto; padding: 6mm 0; }
    .kop { display: flex; align-items: center; gap: 12px; border-bottom: 3px double #111; padding-bottom: 8px; }
    .kop img { height: 56px; }
    .kop h1 { font-size: 17px; margin: 0; }
    .kop div small { display: block; color: #333; }
    h2 { text-align: center; font-size: 14px; margin: 10px 0 8px; letter-spacing: .04em; }
    h3 { font-size: 12px; margin: 12px 0 5px; border-bottom: 1px solid #999; padding-bottom: 2px; }
    table { width: 100%; border-collapse: collapse; }
    .ident td { padding: 2px 4px; vertical-align: top; }
    .ident td:nth-child(odd) { width: 17%; color: #333; }
    .isian { display: inline-block; min-width: 120px; border-bottom: 1px dotted #555; height: 11px; }
    .odo { border: 1px solid #999; padding: 6px 2px; }
    .odo .br { display: flex; justify-content: center; gap: 1px; }
    .odo .br + .br { margin-top: 3px; }
    .odo .br.pisah { border-top: 1px dashed #999; margin-top: 6px; padding-top: 6px; }
    .odo .g { width: 41px; text-align: center; }
    .odo .g b { display: block; font-size: 9px; }
    .odo .g svg polygon, .odo .g svg rect:not([fill="none"]) { stroke: #555; stroke-width: 1.2; }
    .odo .g .k { font-family: Menlo, Consolas, monospace; font-size: 7.5px; min-height: 9px; line-height: 1; }
    .legend { font-size: 9px; margin-top: 5px; display: flex; flex-wrap: wrap; gap: 2px 10px; }
    .legend i { display: inline-block; width: 9px; height: 9px; border: 1px solid #555; vertical-align: -1px; margin-right: 2px; }
    .grid td { border: 1px solid #999; padding: 4px 5px; vertical-align: top; }
    .grid th { border: 1px solid #999; padding: 4px 5px; background: #f1f5f9; font-size: 10px; text-align: left; }
    .dmf td { text-align: center; }
    .dmf td b { font-size: 13px; }
    .ttd { margin-top: 22px; display: flex; justify-content: flex-end; }
    .ttd div { width: 60mm; text-align: center; }
    .ttd .ruang { height: 55px; }
    .kaki { margin-top: 14px; font-size: 9px; color: #555; }
    .no-print { text-align: center; margin: 10px; }
    @media print { .no-print { display: none; } .lembar { padding: 0; } }
  </style>
</head>

<body>
  <div class="no-print"><button onclick="window.print()">Cetak</button></div>
  <div class="lembar">
    <div class="kop">
      <?php if ($logo): ?><img src="<?= $h($logo) ?>" alt=""><?php endif; ?>
      <div>
        <h1><?= $h($klinik['clinic_name'] ?? '') ?></h1>
        <small><?= $h(trim(($klinik['faskes_address'] ?? '') . ' ' . ($klinik['faskes_city'] ?? ''))) ?></small>
        <?php if (!empty($klinik['faskes_phone'])): ?><small>Telp. <?= $h($klinik['faskes_phone']) ?></small><?php endif; ?>
      </div>
    </div>

    <h2>REKAM MEDIS GIGI (ODONTOGRAM)</h2>
    <table class="ident">
      <tr><td>Nama pasien</td><td>: <b><?= $h($pasien['patient_name']) ?></b></td><td>No. RM</td><td>: <b><?= $h($pasien['nomor_rm']) ?></b></td></tr>
      <tr><td>Jenis kelamin</td><td>: <?= $h($pasien['patient_gender']) ?></td><td>Tgl lahir / umur</td><td>: <?= $h($tgl($pasien['patient_datebirth'])) ?><?= $umur ? ' (' . $h($umur) . ')' : '' ?></td></tr>
      <tr><td>Tgl kunjungan</td><td>: <?= $h($tgl($pasien['visit_date'])) ?></td><td>No. kunjungan</td><td>: <?= $h($pasien['visit_ID']) ?></td></tr>
      <tr><td>Dokter gigi</td><td colspan="3">: <?= $pasien['doctor_name'] ? $h($pasien['doctor_name']) : $garis ?></td></tr>
    </table>

    <h3>Odontogram <span style="font-weight:normal;font-size:10px">(kondisi terakhir tiap gigi sampai kunjungan ini)</span></h3>
    <div class="odo">
      <?php foreach ($baris as $i => $gigi): ?>
        <div class="br<?= $i === 2 ? ' pisah' : '' ?>">
          <?php foreach ($gigi as $g): $isi = $status[$g]['isi'] ?? [];
            $kd = implode(' ', array_map(fn($e) => $e['kode'] . $e['permukaan'], array_filter($isi, fn($e) => $e['kode'] !== 'sou'))); ?>
            <div class="g">
              <?php if ($i < 2): ?><b><?= $g ?></b><?= rgSvg($g, $isi) ?><div class="k"><?= $h($kd) ?></div>
              <?php else: ?><div class="k"><?= $h($kd) ?></div><?= rgSvg($g, $isi) ?><b><?= $g ?></b><?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
      <div class="legend">
        <?php foreach (RG_KODE as $k => [$l, , $w]): if (empty($dipakai[$k]) || $k === 'sou') continue; ?>
          <span><i style="background:<?= $h($w) ?>"></i><b><?= $h($k) ?></b> <?= $h($l) ?></span>
        <?php endforeach; ?>
        <span>Permukaan: M mesial · D distal · O oklusal/insisal · L lingual/palatal · B bukal/labial</span>
      </div>
    </div>

    <?php $catatanGigi = [];
    foreach ($status as $g => $s) foreach ($s['isi'] as $e) if ($e['catatan'] !== '') $catatanGigi[] = [$g, $e];
    if ($catatanGigi): ?>
      <table class="grid" style="margin-top:6px">
        <tr><th style="width:12%">Gigi</th><th style="width:30%">Kondisi</th><th>Catatan</th></tr>
        <?php foreach ($catatanGigi as [$g, $e]): ?>
          <tr><td><?= $g ?></td><td><?= $h(RG_KODE[$e['kode']][0] ?? $e['kode']) ?><?= $e['permukaan'] ? ' (' . $h($e['permukaan']) . ')' : '' ?></td><td><?= $h($e['catatan']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <h3>Pemeriksaan intraoral</h3>
    <table class="grid">
      <?php $sel = array_map(fn($k, $v) => [$v[0], $val($k)], array_keys(RG_PERIKSA), RG_PERIKSA);
      $sel[] = ['OHI-S (debris / kalkulus)', (isset($pd['ohis_debris']) && $pd['ohis_debris'] !== '' ? '<b>' . $h($pd['ohis_debris']) . '</b>' : '-') . ' / ' . (isset($pd['ohis_kalkulus']) && $pd['ohis_kalkulus'] !== '' ? '<b>' . $h($pd['ohis_kalkulus']) . '</b>' : '-')];
      $sel[] = ['Diastema', $val('diastema')];
      $sel[] = ['Gigi anomali', $val('gigi_anomali')];
      $sel[] = ['Foto / rontgen', 'Foto intraoral ' . $val('foto') . ' · Periapikal ' . $val('rontgen_periapikal') . ' · Panoramik ' . $val('rontgen_panoramik')];
      $sel[] = ['Lain-lain', $val('lain')];
      foreach (array_chunk($sel, 2) as $p): ?>
        <tr><th style="width:18%"><?= $h($p[0][0]) ?></th><td style="width:32%"><?= $p[0][1] ?></td>
          <?php if (isset($p[1])): ?><th style="width:18%"><?= $h($p[1][0]) ?></th><td><?= $p[1][1] ?></td><?php else: ?><td colspan="2"></td><?php endif; ?></tr>
      <?php endforeach; ?>
      <tr><th>Catatan</th><td colspan="3"><?= $val('catatan') ?></td></tr>
    </table>

    <h3>Indeks karies</h3>
    <table class="grid dmf">
      <tr><th>D</th><th>M</th><th>F</th><th>DMF-T</th><th>d</th><th>e</th><th>f</th><th>def-t</th></tr>
      <tr><td><b><?= $dmf['dmft_d'] ?></b></td><td><b><?= $dmf['dmft_m'] ?></b></td><td><b><?= $dmf['dmft_f'] ?></b></td><td><b><?= $dmf['dmft_d'] + $dmf['dmft_m'] + $dmf['dmft_f'] ?></b></td>
        <td><b><?= $dmf['deft_d'] ?></b></td><td><b><?= $dmf['deft_e'] ?></b></td><td><b><?= $dmf['deft_f'] ?></b></td><td><b><?= $dmf['deft_d'] + $dmf['deft_e'] + $dmf['deft_f'] ?></b></td></tr>
    </table>

    <h3>Rencana perawatan</h3>
    <table class="grid">
      <tr><th style="width:9%">Gigi</th><th style="width:25%">Diagnosa</th><th>Tindakan</th><th style="width:14%">Status</th><th style="width:16%">Tanggal</th></tr>
      <?php if (!$rencana): ?><tr><td colspan="5" style="text-align:center;color:#555">Belum ada rencana perawatan.</td></tr><?php endif; ?>
      <?php foreach ($rencana as $r): ?>
        <tr><td><?= (int) $r['no_gigi'] ?: 'Umum' ?><?= $r['permukaan'] ? ' ' . $h($r['permukaan']) : '' ?></td><td><?= $h($r['diagnosa'] ?: '-') ?></td>
          <td><?= $h($r['tindakan']) ?></td><td><?= $r['status'] === 'selesai' ? 'Selesai' : 'Direncanakan' ?></td>
          <td><?= $h($tgl($r['status'] === 'selesai' ? $r['selesai_at'] : $r['tanggal_dibuat'])) ?></td></tr>
      <?php endforeach; ?>
    </table>

    <div class="ttd"><div>
      <?= $h($klinik['faskes_city'] ?? '') ?><?= !empty($klinik['faskes_city']) ? ', ' : '' ?><?= $h($tgl($pasien['visit_date'])) ?><br>Dokter gigi pemeriksa
      <div class="ruang"></div>
      <b>( <?= $pasien['doctor_name'] ? $h($pasien['doctor_name']) : str_repeat('&nbsp;', 40) ?> )</b>
    </div></div>
    <div class="kaki">Dicetak <?= $h(date('d-m-Y H:i')) ?><?= $pencetak ? ' oleh ' . $h($pencetak) : '' ?> · Medisafe RME Gigi</div>
  </div>
</body>

</html>
