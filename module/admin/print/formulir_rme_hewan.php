<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<?php
/**
 * Cetak RME Hewan (produk Klinik Hewan) — A4. GET ?no=<visit_ID>
 * Signalement & pemilik, pemeriksaan kunjungan, vaksin yang diberikan + riwayat vaksin (kartu vaksin), penitipan kunjungan ini.
 */
require '../../../database/connect.php';
require_once __DIR__ . '/../../../utility/liniProduk.php';
require_once __DIR__ . '/../../../utility/hewan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pencetak = (string) ($_SESSION['fullname'] ?? '');
session_write_close();
$no = trim((string) ($_GET['no'] ?? ''));
if ($idc <= 0) { http_response_code(401); exit('Sesi berakhir, silakan login ulang.'); }
if (!klinikHewan($koneksi, $idc)) { http_response_code(403); exit(LP_PESAN_HEWAN); }
if ($no === '') { http_response_code(422); exit('Parameter kunjungan tidak lengkap.'); }
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$kj = hwQ($koneksi, "SELECT v.visit_ID, v.visit_date, v.id_patient, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth, d.doctor_name
   FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient LEFT JOIN ms_doctor d ON d.id_doctor = v.id_doctor
   WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1", 'si', [$no, $idc])[0] ?? null;
if (!$kj || (string) $kj['id_patient'] === '') { http_response_code(404); exit('Kunjungan tidak ditemukan untuk faskes ini.'); }
$idp = (string) $kj['id_patient'];
$tglKj = substr((string) $kj['visit_date'], 0, 10);
$hw = hwHewanAmbil($koneksi, $idc, $idp);
$p = hwAmbilPeriksa($koneksi, $idc, $no);
$d = $p['data'] ?? [];
$vaksin = hwVaksinDaftar($koneksi, $idc, $idp);
$inap = array_values(array_filter(hwInapPasien($koneksi, $idc, $idp), fn($i) => $i['visit_ID'] === $no && $i['status'] !== 'batal'));
$klinik = hwQ($koneksi, "SELECT sc.clinic_name, sc.image_clinic, f.faskes_address, f.faskes_city, f.faskes_phone
   FROM setting_clinic sc LEFT JOIN ms_faskes f ON f.id_clinic = sc.id WHERE sc.id_customer = ? ORDER BY sc.id LIMIT 1", 'i', [$idc])[0] ?? [];

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '';
$logo = !empty($klinik['image_clinic']) ? '../../../uploads/' . rawurlencode($klinik['image_clinic']) : '';
$garis = '<span class="isian"></span>';
$v = fn(string $k) => isset($d[$k]) && $d[$k] !== '' && $d[$k] !== null ? '<b>' . nl2br($h($d[$k])) . '</b>' : $garis;
$dokter = !empty($p['dokter']) ? $p['dokter'] : (string) ($kj['doctor_name'] ?? '');
$normal = $hw ? (HW_NORMAL[$hw['spesies']] ?? null) : null;
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <title>RME Hewan — <?= $h($kj['patient_name']) ?></title>
  <style>
    @page { size: A4; margin: 12mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; margin: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .lembar { max-width: 190mm; margin: 0 auto; padding: 6mm 0; }
    .kop { display: flex; align-items: center; gap: 12px; border-bottom: 3px double #111; padding-bottom: 8px; }
    .kop img { height: 56px; } .kop h1 { font-size: 17px; margin: 0; } .kop small { display: block; color: #333; }
    h2 { text-align: center; font-size: 14px; margin: 10px 0 8px; letter-spacing: .04em; }
    h3 { font-size: 12px; margin: 12px 0 5px; border-bottom: 1px solid #999; padding-bottom: 2px; }
    table { width: 100%; border-collapse: collapse; }
    .ident td { padding: 2px 4px; vertical-align: top; } .ident td:nth-child(odd) { width: 15%; color: #333; }
    .grid th, .grid td { border: 1px solid #999; padding: 4px 5px; vertical-align: top; text-align: left; }
    .grid th { background: #f1f5f9; font-size: 10px; width: 22%; }
    .vital td { border: 1px solid #999; padding: 4px; text-align: center; } .vital td small { display: block; color: #555; font-size: 9px; }
    .isian { display: inline-block; min-width: 140px; border-bottom: 1px dotted #555; height: 11px; }
    .alergi { border: 1.5px solid #b91c1c; color: #b91c1c; padding: 3px 6px; margin-top: 6px; font-weight: bold; }
    .ttd { margin-top: 22px; display: flex; justify-content: flex-end; } .ttd div { width: 60mm; text-align: center; } .ttd .ruang { height: 55px; }
    .kaki { margin-top: 14px; font-size: 9px; color: #555; }
    .no-print { text-align: center; margin: 10px; } @media print { .no-print { display: none; } .lembar { padding: 0; } }
  </style>
</head>

<body>
  <div class="no-print"><button onclick="window.print()">Cetak</button></div>
  <div class="lembar">
    <div class="kop">
      <?php if ($logo): ?><img src="<?= $h($logo) ?>" alt=""><?php endif; ?>
      <div><h1><?= $h($klinik['clinic_name'] ?? '') ?></h1>
        <small><?= $h(trim(($klinik['faskes_address'] ?? '') . ' ' . ($klinik['faskes_city'] ?? ''))) ?></small>
        <?php if (!empty($klinik['faskes_phone'])): ?><small>Telp. <?= $h($klinik['faskes_phone']) ?></small><?php endif; ?></div>
    </div>
    <h2>REKAM MEDIS HEWAN</h2>
    <table class="ident">
      <tr><td>Nama hewan</td><td>: <b><?= $h($kj['patient_name']) ?></b></td><td>No. RM</td><td>: <b><?= $h($kj['nomor_rm']) ?></b></td></tr>
      <tr><td>Spesies / ras</td><td>: <?= $hw ? $h(implode(' · ', array_filter([$hw['spesies'], $hw['ras']]))) : $garis ?></td>
        <td>Jenis kelamin</td><td>: <?= $kj['patient_gender'] === 'Laki-laki' ? 'Jantan' : ($kj['patient_gender'] === 'Perempuan' ? 'Betina' : '-') ?><?= $hw && $hw['steril'] !== null ? ((int) $hw['steril'] ? ', steril' : ', belum steril') : '' ?></td></tr>
      <tr><td>Tgl lahir / umur</td><td>: <?= $h($tgl($kj['patient_datebirth'])) ?> (<?= $h(hwUmur($kj['patient_datebirth'], $tglKj)) ?>)</td><td>Warna</td><td>: <?= $hw && $hw['warna'] ? $h($hw['warna']) : '-' ?><?= $hw && $hw['microchip'] ? ' · chip ' . $h($hw['microchip']) : '' ?></td></tr>
      <tr><td>Pemilik</td><td>: <?= $hw ? '<b>' . $h($hw['pemilik']) . '</b>' : $garis ?></td><td>Telepon</td><td>: <?= $hw ? $h($hw['pemilik_telepon']) : $garis ?></td></tr>
      <tr><td>Tgl kunjungan</td><td>: <?= $h($tgl($kj['visit_date'])) ?></td><td>No. kunjungan</td><td>: <?= $h($kj['visit_ID']) ?></td></tr>
    </table>
    <?php if ($hw && $hw['alergi']): ?><div class="alergi">ALERGI: <?= $h($hw['alergi']) ?></div><?php endif; ?>

    <h3>Pemeriksaan</h3>
    <table class="vital">
      <tr>
        <?php foreach (HW_ANGKA as $k => [$lbl]): ?>
          <td><small><?= $h($lbl) ?></small><b><?= isset($d[$k]) && $d[$k] !== null ? $h($d[$k]) : '&nbsp;' ?></b></td>
        <?php endforeach; ?>
        <td><small>Mukosa</small><b><?= $h($d['mukosa'] ?? '') ?: '&nbsp;' ?></b></td>
        <td><small>Hidrasi</small><b><?= $h($d['hidrasi'] ?? '') ?: '&nbsp;' ?></b></td>
      </tr>
    </table>
    <?php if ($normal): ?><div class="kaki" style="margin-top:3px">Nilai normal <?= $h($hw['spesies']) ?> dewasa: suhu <?= $normal[0] ?>–<?= $normal[1] ?> °C, nadi <?= $normal[2] ?>–<?= $normal[3] ?>/menit, napas <?= $normal[4] ?>–<?= $normal[5] ?>/menit.</div><?php endif; ?>
    <table class="grid" style="margin-top:6px">
      <tr><th>Anamnesis</th><td><?= $v('anamnesis') ?></td></tr>
      <tr><th>Pemeriksaan fisik</th><td><?= $v('pemeriksaan') ?></td></tr>
      <tr><th>Diagnosis</th><td><?= $v('diagnosis') ?></td></tr>
      <tr><th>Diagnosis banding</th><td><?= $v('diagnosis_banding') ?></td></tr>
      <tr><th>Tindakan</th><td><?= $v('tindakan') ?></td></tr>
      <tr><th>Terapi / resep</th><td><?= $v('terapi') ?></td></tr>
      <tr><th>Prognosis</th><td><?= $v('prognosis') ?></td></tr>
      <tr><th>Saran untuk pemilik</th><td><?= $v('saran') ?></td></tr>
      <tr><th>Kontrol berikutnya</th><td><?= !empty($d['kontrol']) ? '<b>' . $h($tgl($d['kontrol'])) . '</b>' : $garis ?></td></tr>
    </table>

    <?php if ($vaksin): ?>
      <h3>Riwayat vaksinasi</h3>
      <table class="grid">
        <tr><th style="width:auto">Tanggal</th><th style="width:auto">Vaksin</th><th style="width:auto">No. batch</th><th style="width:auto">Jadwal berikutnya</th><th style="width:auto">Dokter</th></tr>
        <?php foreach (array_reverse($vaksin) as $x): if ($x['tanggal'] > $tglKj) continue; ?>
          <tr><td><?= $h($tgl($x['tanggal'])) ?><?= $x['visit_ID'] === $no ? ' <b>(kunjungan ini)</b>' : '' ?></td><td><?= $h($x['vaksin']) ?></td><td><?= $h($x['batch']) ?></td>
            <td><?= $x['berikutnya'] ? $h($tgl($x['berikutnya'])) : '-' ?></td><td><?= $h($x['dokter']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <?php if ($inap): ?>
      <h3>Penitipan / rawat inap</h3>
      <table class="grid">
        <tr><th style="width:auto">Jenis</th><th style="width:auto">Kandang</th><th style="width:auto">Masuk</th><th style="width:auto">Keluar</th><th style="width:auto">Malam</th><th style="width:auto">Catatan</th></tr>
        <?php foreach ($inap as $i): ?>
          <tr><td><?= $h(HW_INAP_JENIS[$i['jenis']] ?? $i['jenis']) ?></td><td><?= $h($i['kandang']) ?></td><td><?= $h($tgl($i['masuk'])) ?></td>
            <td><?= $i['keluar'] ? $h($tgl($i['keluar'])) : 'masih inap' ?></td><td><?= $i['malam'] !== null ? (int) $i['malam'] : '-' ?></td><td><?= $h($i['catatan']) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <div class="ttd"><div>
      <?= $h($klinik['faskes_city'] ?? '') ?><?= !empty($klinik['faskes_city']) ? ', ' : '' ?><?= $h($tgl($kj['visit_date'])) ?><br>Dokter hewan pemeriksa
      <div class="ruang"></div>
      <b>( <?= $dokter !== '' ? $h($dokter) : str_repeat('&nbsp;', 40) ?> )</b>
    </div></div>
    <div class="kaki">Dicetak <?= $h(date('d-m-Y H:i')) ?><?= $pencetak ? ' oleh ' . $h($pencetak) : '' ?> · Medisafe Klinik Hewan</div>
  </div>
</body>

</html>
