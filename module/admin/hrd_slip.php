<?php
/**
 * Slip gaji (cetak). ?id=<detail> satu pegawai, ?gaji=<id penggajian> semua pegawai (HRD).
 * HRD/admin: semua slip faskesnya (draft juga, ditandai DRAFT). Pegawai: hanya slip miliknya yang sudah final.
 */
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/hrd.php';
hrdSiapTabel($koneksi);

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$kelola = in_array((string) ($_SESSION['roles'] ?? ''), HRD_ROLE_KELOLA, true);
$tolak = function (string $pesan) {
  http_response_code(403);
  die('<p style="padding:20px;font-family:sans-serif">' . htmlspecialchars($pesan) . '</p>');
};
if (empty($_SESSION['uid_user']) || $idc <= 0) $tolak('Silakan login terlebih dahulu.');

$sql = "SELECT d.*, g.periode, g.status, p.id_user FROM hrd_gaji_detail d JOIN hrd_gaji g ON g.id = d.id_gaji
  LEFT JOIN hrd_pegawai p ON p.id = d.id_pegawai WHERE d.id_customer = ?";
if (!empty($_GET['gaji'])) {
  if (!$kelola) $tolak('Akses ditolak.');
  $rows = hrdQ($koneksi, $sql . " AND d.id_gaji = ? ORDER BY d.nama", 'ii', [$idc, (int) $_GET['gaji']]);
} else {
  $rows = hrdQ($koneksi, $sql . " AND d.id = ?", 'ii', [$idc, (int) ($_GET['id'] ?? 0)]);
  if ($rows && !$kelola) {
    $saya = (int) (hrdSatu($koneksi, "SELECT id_user FROM ms_users WHERE uid_user = ? AND id_customer = ?", 'si', [(string) $_SESSION['uid_user'], $idc])['id_user'] ?? 0);
    if ($saya <= 0 || (int) $rows[0]['id_user'] !== $saya || $rows[0]['status'] !== 'final') $tolak('Slip tidak ditemukan.');
  }
}
if (!$rows) $tolak('Slip tidak ditemukan.');

// kolom alamat/kota ada di setting_clinic atau ms_faskes (sama seperti kop surat)
$klinik = hrdSatu($koneksi, "SELECT * FROM setting_clinic LEFT JOIN ms_faskes ON ms_faskes.id_clinic = setting_clinic.id WHERE setting_clinic.id_customer = ? LIMIT 1", 'i', [$idc]) ?? [];
$e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$namaPeriode = fn($p) => $bulan[(int) substr($p, 5, 2)] . ' ' . substr($p, 0, 4);
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <title>Slip Gaji <?= $e($namaPeriode($rows[0]['periode'])) ?></title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #1f2937; margin: 0; background: #f1f5f9; }
    .toolbar { text-align: center; padding: 12px; }
    .toolbar button { padding: 8px 18px; border: 0; border-radius: 6px; background: #5d87ff; color: #fff; font-size: 13px; cursor: pointer; }
    .slip { width: 190mm; margin: 0 auto 12px; background: #fff; padding: 12mm 14mm; position: relative; page-break-after: always; }
    .slip:last-child { page-break-after: auto; }
    .kop { display: flex; justify-content: space-between; border-bottom: 2px solid #1f2937; padding-bottom: 8px; margin-bottom: 12px; }
    .kop h1 { font-size: 16px; margin: 0 0 2px; }
    .kop .judul { text-align: right; }
    .kop .judul b { font-size: 15px; letter-spacing: .05em; }
    table { width: 100%; border-collapse: collapse; }
    .id td { padding: 2px 0; }
    .id td:first-child { width: 110px; color: #6b7280; }
    .rinci { margin-top: 12px; }
    .rinci th { text-align: left; background: #f3f4f6; padding: 6px 8px; font-size: 11px; text-transform: uppercase; }
    .rinci td { padding: 5px 8px; border-bottom: 1px solid #f1f5f9; }
    .rinci td.n { text-align: right; white-space: nowrap; }
    .total td { font-weight: bold; border-top: 1px solid #d1d5db; }
    .bersih { margin-top: 12px; display: flex; justify-content: space-between; background: #ecf2ff; padding: 10px 12px; font-size: 14px; font-weight: bold; }
    .hadir { margin-top: 10px; color: #4b5563; }
    .ttd { margin-top: 26px; display: flex; justify-content: space-between; text-align: center; }
    .ttd div { width: 40%; }
    .ttd .garis { margin-top: 50px; border-top: 1px solid #9ca3af; padding-top: 3px; }
    .draft { position: absolute; top: 40%; left: 0; right: 0; text-align: center; font-size: 70px; color: rgba(220, 38, 38, .12); transform: rotate(-20deg); font-weight: bold; pointer-events: none; }
    @media print { body { background: #fff; } .toolbar { display: none; } .slip { margin: 0; width: auto; } @page { size: A4; margin: 10mm; } }
  </style>
</head>

<body>
  <div class="toolbar"><button onclick="window.print()">🖨 Cetak</button></div>
  <?php foreach ($rows as $d):
    $rinci = json_decode((string) $d['rincian'], true) ?: [];
    $h = json_decode((string) $d['kehadiran'], true) ?: [];
    $tun = array_filter($rinci, fn($r) => ($r['jenis'] ?? '') !== 'potongan');
    $pot = array_filter($rinci, fn($r) => ($r['jenis'] ?? '') === 'potongan');
  ?>
    <div class="slip">
      <?php if ($d['status'] !== 'final'): ?><div class="draft">DRAFT</div><?php endif; ?>
      <div class="kop">
        <div>
          <h1><?= $e($klinik['clinic_name'] ?? '') ?></h1>
          <div><?= $e(trim(($klinik['faskes_address'] ?? '') . (!empty($klinik['faskes_city']) ? ', ' . $klinik['faskes_city'] : ''), ', ')) ?></div>
          <?php if (!empty($klinik['pic_phone'])): ?><div>Telp. <?= $e($klinik['pic_phone']) ?></div><?php endif; ?>
        </div>
        <div class="judul"><b>SLIP GAJI</b><div>Periode <?= $e($namaPeriode($d['periode'])) ?></div></div>
      </div>
      <table class="id">
        <tr><td>Nama</td><td>: <b><?= $e($d['nama']) ?></b></td><td style="width:110px;color:#6b7280">Bank</td><td>: <?= $e($d['bank'] ?: '-') ?></td></tr>
        <tr><td>NIP</td><td>: <?= $e($d['nip'] ?: '-') ?></td><td style="color:#6b7280">No. rekening</td><td>: <?= $e($d['no_rekening'] ?: '-') ?></td></tr>
        <tr><td>Jabatan</td><td colspan="3">: <?= $e($d['jabatan'] ?: '-') ?></td></tr>
      </table>
      <table class="rinci">
        <tr><th colspan="2">Pendapatan</th><th colspan="2">Potongan</th></tr>
        <?php
        $kiri = array_merge([['nama' => 'Gaji pokok', 'nominal' => $d['gaji_pokok']]], array_values($tun));
        $kanan = array_values($pot);
        for ($i = 0, $n = max(count($kiri), count($kanan)); $i < $n; $i++): ?>
          <tr>
            <td><?= $e($kiri[$i]['nama'] ?? '') ?></td><td class="n"><?= isset($kiri[$i]) ? hrdRupiah($kiri[$i]['nominal']) : '' ?></td>
            <td><?= $e($kanan[$i]['nama'] ?? '') ?></td><td class="n"><?= isset($kanan[$i]) ? hrdRupiah($kanan[$i]['nominal']) : '' ?></td>
          </tr>
        <?php endfor; ?>
        <tr class="total">
          <td>Total pendapatan</td><td class="n"><?= hrdRupiah((int) $d['gaji_pokok'] + (int) $d['total_tunjangan']) ?></td>
          <td>Total potongan</td><td class="n"><?= hrdRupiah($d['total_potongan']) ?></td>
        </tr>
      </table>
      <div class="bersih"><span>GAJI BERSIH DITERIMA</span><span><?= hrdRupiah($d['gaji_bersih']) ?></span></div>
      <div class="hadir">
        Kehadiran: <?= (int) ($h['hadir'] ?? 0) ?> hadir dari <?= (int) ($h['jadwal'] ?? 0) ?> hari berjadwal ·
        telat <?= (int) ($h['telat_kali'] ?? 0) ?>x · izin <?= (int) ($h['izin'] ?? 0) ?> · sakit <?= (int) ($h['sakit'] ?? 0) ?> ·
        cuti <?= (int) ($h['cuti'] ?? 0) ?> · alpa <?= (int) ($h['alpa'] ?? 0) ?><?= !empty($h['lembur_menit']) ? ' · lembur ' . hrdDurasi((int) $h['lembur_menit']) : '' ?>
      </div>
      <div class="ttd">
        <div>Penerima<div class="garis"><?= $e($d['nama']) ?></div></div>
        <div>HRD / Bagian Keuangan<div class="garis">&nbsp;</div></div>
      </div>
    </div>
  <?php endforeach; ?>
</body>

</html>
