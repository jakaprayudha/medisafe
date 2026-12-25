<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<?php
/**
 * Cetak RME Estetika (produk Klinik Kecantikan) — A4. GET ?no=<visit_ID>
 * Catatan treatment kunjungan, foto kunjungan ini (+ foto before terakhir sebagai pembanding), status paket pasien.
 */
require '../../../database/connect.php';
require_once __DIR__ . '/../../../utility/liniProduk.php';
require_once __DIR__ . '/../../../utility/kecantikan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pencetak = (string) ($_SESSION['fullname'] ?? '');
session_write_close();
$no = trim((string) ($_GET['no'] ?? ''));
if ($idc <= 0) { http_response_code(401); exit('Sesi berakhir, silakan login ulang.'); }
if (!klinikKecantikan($koneksi, $idc)) { http_response_code(403); exit(LP_PESAN_KECANTIKAN); }
if ($no === '') { http_response_code(422); exit('Parameter kunjungan tidak lengkap.'); }
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$pasien = ksQ($koneksi, "SELECT v.visit_ID, v.visit_date, v.id_patient, p.patient_name, p.nomor_rm, p.patient_gender, p.patient_datebirth, d.doctor_name
   FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient LEFT JOIN ms_doctor d ON d.id_doctor = v.id_doctor
   WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1", 'si', [$no, $idc])[0] ?? null;
if (!$pasien || (string) $pasien['id_patient'] === '') { http_response_code(404); exit('Kunjungan tidak ditemukan untuk faskes ini.'); }
$idp = (string) $pasien['id_patient'];
$tglKj = substr((string) $pasien['visit_date'], 0, 10);
$t = ksAmbilTreatment($koneksi, $idc, $no);
$d = $t['data'] ?? [];
$foto = ksFotoDaftar($koneksi, $idc, $idp);
$fotoIni = array_values(array_filter($foto, fn($f) => $f['visit_ID'] === $no));
// pembanding: foto "before" terbaru dari kunjungan sebelumnya, bila kunjungan ini tidak punya before
$pembanding = null;
if (!array_filter($fotoIni, fn($f) => $f['jenis'] === 'before')) {
   foreach ($foto as $f) if ($f['jenis'] === 'before' && $f['visit_ID'] !== $no && substr((string) $f['visit_date'], 0, 10) <= $tglKj) { $pembanding = $f; break; }
}
$paket = array_values(array_filter(ksPaketPasien($koneksi, $idc, $idp, $tglKj), fn($p) => $p['status'] !== 'batal'));
$klinik = ksQ($koneksi, "SELECT sc.clinic_name, sc.image_clinic, f.faskes_address, f.faskes_city, f.faskes_phone
   FROM setting_clinic sc LEFT JOIN ms_faskes f ON f.id_clinic = sc.id WHERE sc.id_customer = ? ORDER BY sc.id LIMIT 1", 'i', [$idc])[0] ?? [];

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tgl = fn($s) => preg_match('/^(\d{4})-(\d{2})-(\d{2})/', (string) $s, $m) ? (int) $m[3] . ' ' . $BLN[(int) $m[2]] . ' ' . $m[1] : '';
$umur = '';
if (!empty($pasien['patient_datebirth']) && ($l = date_create(substr((string) $pasien['patient_datebirth'], 0, 10)))) $umur = $l->diff(date_create($tglKj ?: 'now'))->y . ' tahun';
$logo = !empty($klinik['image_clinic']) ? '../../../uploads/' . rawurlencode($klinik['image_clinic']) : '';
$garis = '<span class="isian"></span>';
$v = fn(string $k) => isset($d[$k]) && $d[$k] !== '' && $d[$k] !== [] ? '<b>' . nl2br($h(is_array($d[$k]) ? implode(', ', $d[$k]) : $d[$k])) . '</b>' : $garis;
$src = fn(array $f) => '../../../controller/visit/rmeEstetikaController.php?' . http_build_query(['aksi' => 'foto', 'no' => $no, 'id' => $f['id']]);
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <title>RME Estetika — <?= $h($pasien['patient_name']) ?></title>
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
    .ident td { padding: 2px 4px; vertical-align: top; } .ident td:nth-child(odd) { width: 17%; color: #333; }
    .grid th, .grid td { border: 1px solid #999; padding: 4px 5px; vertical-align: top; text-align: left; }
    .grid th { background: #f1f5f9; font-size: 10px; width: 22%; }
    .isian { display: inline-block; min-width: 140px; border-bottom: 1px dotted #555; height: 11px; }
    .foto { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .foto figure { margin: 0; border: 1px solid #ccc; padding: 4px; break-inside: avoid; }
    .foto img { width: 100%; height: 55mm; object-fit: cover; display: block; }
    .foto figcaption { font-size: 9.5px; margin-top: 3px; }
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
    <h2>REKAM MEDIS ESTETIKA</h2>
    <table class="ident">
      <tr><td>Nama pasien</td><td>: <b><?= $h($pasien['patient_name']) ?></b></td><td>No. RM</td><td>: <b><?= $h($pasien['nomor_rm']) ?></b></td></tr>
      <tr><td>Jenis kelamin</td><td>: <?= $h($pasien['patient_gender']) ?></td><td>Tgl lahir / umur</td><td>: <?= $h($tgl($pasien['patient_datebirth'])) ?><?= $umur ? ' (' . $h($umur) . ')' : '' ?></td></tr>
      <tr><td>Tgl kunjungan</td><td>: <?= $h($tgl($pasien['visit_date'])) ?></td><td>No. kunjungan</td><td>: <?= $h($pasien['visit_ID']) ?></td></tr>
      <tr><td>Dokter</td><td>: <?= $pasien['doctor_name'] ? $h($pasien['doctor_name']) : $garis ?></td><td>Terapis</td><td>: <?= !empty($t['terapis']) ? $h($t['terapis']) : $garis ?></td></tr>
    </table>

    <h3>Catatan treatment</h3>
    <table class="grid">
      <tr><th>Tipe Fitzpatrick</th><td><?= !empty($d['fitzpatrick']) ? '<b>' . $h(KS_FITZPATRICK[$d['fitzpatrick']] ?? $d['fitzpatrick']) . '</b>' : $garis ?></td></tr>
      <tr><th>Tipe kulit</th><td><?= $v('tipe_kulit') ?></td></tr>
      <tr><th>Keluhan</th><td><?= $v('keluhan') ?></td></tr>
      <tr><th>Area</th><td><?= $v('area') ?></td></tr>
      <tr><th>Tindakan / treatment</th><td><?= $v('tindakan') ?></td></tr>
      <tr><th>Produk, dosis &amp; batch</th><td><?= $v('produk_dosis') ?></td></tr>
      <tr><th>Reaksi / efek samping</th><td><?= $v('reaksi') ?></td></tr>
      <tr><th>Saran perawatan di rumah</th><td><?= $v('saran') ?></td></tr>
      <tr><th>Kontrol berikutnya</th><td><?= !empty($d['kontrol']) ? '<b>' . $h($tgl($d['kontrol'])) . '</b>' : $garis ?></td></tr>
      <tr><th>Catatan</th><td><?= $v('catatan') ?></td></tr>
    </table>

    <?php if ($fotoIni || $pembanding): ?>
      <h3>Foto</h3>
      <div class="foto">
        <?php foreach (array_merge($pembanding ? [$pembanding] : [], $fotoIni) as $f): ?>
          <figure><img src="<?= $h($src($f)) ?>" alt=""><figcaption><b><?= $h(KS_FOTO_JENIS[$f['jenis']] ?? $f['jenis']) ?></b> · <?= $h($tgl($f['visit_date'])) ?><?= $f['area'] ? ' · ' . $h($f['area']) : '' ?><?= $f['keterangan'] ? '<br>' . $h($f['keterangan']) : '' ?><?= $f['visit_ID'] !== $no ? '<br><i>kunjungan sebelumnya</i>' : '' ?></figcaption></figure>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($paket): ?>
      <h3>Paket treatment</h3>
      <table class="grid">
        <tr><th style="width:auto">Paket</th><th style="width:auto">Dibeli</th><th style="width:auto">Terpakai</th><th style="width:auto">Sisa</th><th style="width:auto">Berlaku s/d</th><th style="width:auto">Status</th></tr>
        <?php foreach ($paket as $p): ?>
          <tr><td><?= $h($p['nama']) ?></td><td><?= $h($tgl($p['tanggal_beli'])) ?></td><td><?= (int) $p['jumlah_sesi'] - (int) $p['sisa_sesi'] ?> / <?= (int) $p['jumlah_sesi'] ?></td>
            <td><?= (int) $p['sisa_sesi'] ?></td><td><?= $p['kadaluarsa'] ? $h($tgl($p['kadaluarsa'])) : 'Tanpa batas' ?></td><td><?= $h(ucfirst($p['tampil'])) ?></td></tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>

    <div class="ttd"><div>
      <?= $h($klinik['faskes_city'] ?? '') ?><?= !empty($klinik['faskes_city']) ? ', ' : '' ?><?= $h($tgl($pasien['visit_date'])) ?><br>Dokter / terapis
      <div class="ruang"></div>
      <b>( <?= $pasien['doctor_name'] ? $h($pasien['doctor_name']) : (!empty($t['terapis']) ? $h($t['terapis']) : str_repeat('&nbsp;', 40)) ?> )</b>
    </div></div>
    <div class="kaki">Dicetak <?= $h(date('d-m-Y H:i')) ?><?= $pencetak ? ' oleh ' . $h($pencetak) : '' ?> · Medisafe Klinik Kecantikan</div>
  </div>
</body>

</html>
