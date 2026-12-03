<?php
require '../../database/connect.php';

$id_customer = (int) ($_SESSION['id_customer'] ?? 0);
$no_antrian  = trim((string) ($_GET['no_antrian'] ?? '-'));
$layanan     = trim((string) ($_GET['layanan'] ?? 'Layanan Admisi'));
$nama        = trim((string) ($_GET['nama'] ?? ''));
$poli        = trim((string) ($_GET['poli'] ?? ''));
$dokter      = trim((string) ($_GET['dokter'] ?? ''));
$isEmbed     = isset($_GET['embed']) && $_GET['embed'] === '1';

$clinicName = 'KLINIK';
if ($id_customer > 0 && ($stClinic = $koneksi->prepare("SELECT clinic_name FROM setting_clinic WHERE id_customer = ? LIMIT 1"))) {
  $stClinic->bind_param('i', $id_customer);
  $stClinic->execute();
  if ($rowClinic = $stClinic->get_result()->fetch_assoc()) {
    if (!empty($rowClinic['clinic_name'])) {
      $clinicName = $rowClinic['clinic_name'];
    }
  }
  $stClinic->close();
}

if ($poli !== '' && ctype_digit($poli)) {
  $idPoli = (int) $poli;
  $poli = '';
  if ($idPoli > 0 && ($stPoli = $koneksi->prepare("SELECT poli_name FROM ms_poli WHERE id_poli = ? LIMIT 1"))) {
    $stPoli->bind_param('i', $idPoli);
    $stPoli->execute();
    if ($rowPoli = $stPoli->get_result()->fetch_assoc()) {
      $poli = (string) ($rowPoli['poli_name'] ?? '');
    }
    $stPoli->close();
  }
}

if ($nama === '-') $nama = '';
if ($poli === '-' || $poli === '0') $poli = '';
if ($dokter === '-') $dokter = '';

session_write_close();
date_default_timezone_set('Asia/Jakarta');
$tanggal = date('d-m-Y');
$jam     = date('H:i');
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Cetak Tiket Antrean</title>

<style>
  @media print {
    body {
      margin: 0;
    }
  }
  body {
    width: 58mm;
    font-family: Arial, sans-serif;
    font-size: 12px;
    text-align: center;
  }
  .title {
    font-size: 14px;
    font-weight: bold;
  }
  .queue {
    font-size: 40px;
    font-weight: bold;
    margin: 10px 0;
  }
  .line {
    border-top: 1px dashed #000;
    margin: 8px 0;
  }
  .footer {
    font-size: 10px;
    margin-top: 8px;
  }
</style>
</head>

<body<?= $isEmbed ? '' : ' onload="window.print()"' ?>>

<div class="title"><?= htmlspecialchars($clinicName, ENT_QUOTES, 'UTF-8') ?></div>
<div><?= htmlspecialchars($layanan, ENT_QUOTES, 'UTF-8') ?></div>

<div class="line"></div>

<div>Nomor Antrean</div>
<div class="queue"><?= htmlspecialchars($no_antrian, ENT_QUOTES, 'UTF-8') ?></div>

<?php if ($nama !== ''): ?>
<div class="line"></div>
<div>Nama</div>
<strong><?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?></strong>
<?php endif; ?>

<?php if ($poli !== ''): ?>
<div class="line"></div>
<div>Poli</div>
<strong><?= htmlspecialchars($poli, ENT_QUOTES, 'UTF-8') ?></strong>
<?php endif; ?>

<?php if ($dokter !== ''): ?>
<div class="line"></div>
<div>Dokter</div>
<strong><?= htmlspecialchars($dokter, ENT_QUOTES, 'UTF-8') ?></strong>
<?php endif; ?>

<div class="line"></div>

<div><?= $tanggal ?> | <?= $jam ?></div>

<div class="footer">
  Harap menunggu panggilan<br>
  Terima kasih
</div>

</body>
</html>
