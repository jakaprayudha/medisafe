<?php
/**
 * Laporan LB1 Puskesmas (data kesakitan bulanan) — lihat utility/puskesmas.php → lb1Laporan().
 * GET format=json|excel|print  bulan=YYYY-MM  unit=(''|induk|id unit)  jenis=semua|utama  kelompok=kode|kategori
 * Hanya admin faskes produk Puskesmas.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/puskesmas.php';
require_once __DIR__ . '/appointmentService.php'; // apKlinik
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
session_write_close();

$format = (string) ($_GET['format'] ?? 'json');
if (!in_array($format, ['json', 'excel', 'print'], true)) { http_response_code(400); exit('Format laporan tidak valid.'); }
$gagal = function (string $msg, int $code) use ($format): void {
   http_response_code($code);
   if ($format === 'json') {
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['status' => 'error', 'message' => $msg], JSON_UNESCAPED_UNICODE);
   } else {
      header('Content-Type: text/plain; charset=utf-8');
      echo $msg;
   }
   exit;
};
if ($idc <= 0) $gagal('Sesi berakhir, silakan login ulang.', 401);
if ($peran !== 'admin') $gagal('Laporan LB1 hanya untuk admin faskes.', 403);
if (!puskesmas($koneksi, $idc)) $gagal(LP_PESAN_PUSKESMAS, 403);

try {
   $rep = lb1Laporan($koneksi, $idc, $_GET);
} catch (InvalidArgumentException $e) {
   $gagal($e->getMessage(), 422);
} catch (Throwable $e) {
   error_log('[lb1] ' . $e->getMessage());
   $gagal('Gagal menyusun laporan LB1.', 500);
}

$BLN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
[$th, $bl] = explode('-', $rep['param']['bulan']);
$periode = $BLN[(int) $bl] . ' ' . $th;
$ket = $rep['unit_nama'] . ' · ' . ($rep['param']['jenis'] === 'semua' ? 'Diagnosis utama + sekunder' : 'Diagnosis utama saja')
   . ' · ' . ($rep['param']['kelompok'] === 'kategori' ? 'Per kategori ICD (3 karakter)' : 'Per kode ICD-10');

if ($format === 'json') {
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   $unit = array_map(fn($u) => ['id' => (int) $u['id'], 'nama' => $u['jenis'] . ' ' . $u['nama'], 'poli' => $u['poli'], 'aktif' => (int) $u['aktif']], pjDaftar($koneksi, $idc));
   echo json_encode(['status' => 'success', 'periode' => $periode, 'keterangan' => $ket, 'unit' => $unit] + $rep, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$klinik = apKlinik($koneksi, $idc);
$t = $rep['total'];

if ($format === 'excel') {
   require_once __DIR__ . '/xlsxRingan.php';
   $x = new XlsxRingan();
   $x->sheet('LB1', array_merge([5, 10, 42], array_fill(0, 24, 6.5), [8, 8, 8, 8, 8, 8, 9]));
   $x->row([['v' => 'LAPORAN BULANAN DATA KESAKITAN (LB1) — ' . mb_strtoupper($klinik['nama']), 's' => 3]]);
   $x->row([['v' => 'Bulan: ' . $periode . ' · ' . $ket, 's' => 4]]);
   $x->row([['v' => 'Kolom umur = kasus baru menurut kelompok umur & jenis kelamin. Kasus baru = pertama kali pada tahun berjalan untuk kategori ICD yang sama. Kunjungan batal tidak dihitung. Dibuat ' . date('d-m-Y H:i'), 's' => 4]]);
   $x->kosong();
   $kepala = ['No', 'Kode ICD-10', 'Nama penyakit'];
   foreach (LB1_UMUR as $u) { $kepala[] = $u . ' L'; $kepala[] = $u . ' P'; }
   array_push($kepala, 'Baru L', 'Baru P', 'Baru jml', 'Lama L', 'Lama P', 'Lama jml', 'Total');
   $x->row($kepala, 1);
   $isi = function (array $b): array {
      $r = [];
      foreach ($b['umur'] as $u) { $r[] = $u['L']; $r[] = $u['P']; }
      array_push($r, $b['baru']['L'], $b['baru']['P'], array_sum($b['baru']), $b['lama']['L'], $b['lama']['P'], array_sum($b['lama']), $b['jumlah']);
      return $r;
   };
   foreach ($rep['baris'] as $i => $b) {
      $x->row(array_merge([$i + 1, ['v' => $b['kode'], 't' => 'str', 's' => 5], $b['nama'] ?? '(nama tidak ditemukan)'], $isi($b)), 5);
   }
   $x->row(array_merge(['', ['v' => 'JUMLAH', 's' => 7], ''], array_map(fn($v) => ['v' => $v, 's' => 7], $isi($t))));
   $x->kosong();
   $r = $rep['ringkasan'];
   $x->row([['v' => 'Ringkasan', 's' => 7]]);
   foreach ([['Kunjungan berdiagnosis', $r['kunjungan']], ['Pasien unik', $r['pasien']], ['Diagnosis dihitung', $r['diagnosis']], ['Kasus baru', $r['baru']], ['Kasus lama', $r['lama']],
      ['Kunjungan tanpa tanggal lahir (tidak masuk kolom umur)', $r['tanpa_umur']], ['Kunjungan tanpa jenis kelamin (tidak masuk kolom L/P)', $r['tanpa_jk']]] as [$k, $v]) {
      $x->row(['', '', $k, $v]);
   }
   $x->kirim('LB1_' . $rep['param']['bulan'] . '.xlsx');
   exit;
}

/* ---------- cetak (A4 landscape) ---------- */
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$z = fn($v) => $v ? (string) $v : '';
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <title>LB1 <?= $e($periode) ?></title>
  <style>
    @page { size: A4 landscape; margin: 8mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 8.5px; color: #111; margin: 0; }
    h1 { font-size: 13px; margin: 0; text-align: center; }
    .sub { text-align: center; font-size: 10px; margin: 2px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #555; padding: 2px 2px; text-align: center; }
    th { background: #e5e7eb; -webkit-print-color-adjust: exact; print-color-adjust: exact; font-size: 8px; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; }
    td.nm { text-align: left; max-width: 170px; }
    td.kd { font-family: Menlo, Consolas, monospace; white-space: nowrap; }
    tr.jml td { font-weight: bold; background: #f3f4f6; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .ket { margin-top: 6px; font-size: 8px; color: #333; }
    .tools { position: fixed; top: 6px; right: 6px; }
    @media print { .tools { display: none; } }
  </style>
</head>

<body>
  <div class="tools"><button onclick="window.print()">Cetak</button></div>
  <h1>LAPORAN BULANAN DATA KESAKITAN (LB1)</h1>
  <div class="sub"><b><?= $e(mb_strtoupper($klinik['nama'])) ?></b> · Bulan <?= $e($periode) ?><br><?= $e($ket) ?></div>
  <table>
    <thead>
      <tr>
        <th rowspan="3">No</th><th rowspan="3">Kode ICD-10</th><th rowspan="3">Nama penyakit</th>
        <th colspan="<?= count(LB1_UMUR) * 2 ?>">Kasus baru menurut golongan umur</th>
        <th colspan="3" rowspan="2">Kasus baru</th><th colspan="3" rowspan="2">Kasus lama</th><th rowspan="3">Total</th>
      </tr>
      <tr><?php foreach (LB1_UMUR as $u): ?><th colspan="2"><?= $e($u) ?></th><?php endforeach; ?></tr>
      <tr><?php foreach (LB1_UMUR as $u): ?><th>L</th><th>P</th><?php endforeach; ?><th>L</th><th>P</th><th>Jml</th><th>L</th><th>P</th><th>Jml</th></tr>
    </thead>
    <tbody>
      <?php if (!$rep['baris']): ?><tr><td colspan="<?= 3 + count(LB1_UMUR) * 2 + 7 ?>">Tidak ada kunjungan berdiagnosis pada bulan ini.</td></tr><?php endif; ?>
      <?php foreach ($rep['baris'] as $i => $b): ?>
        <tr>
          <td><?= $i + 1 ?></td><td class="kd"><?= $e($b['kode']) ?></td><td class="nm"><?= $e($b['nama'] ?? '(nama tidak ditemukan)') ?></td>
          <?php foreach ($b['umur'] as $u): ?><td><?= $z($u['L']) ?></td><td><?= $z($u['P']) ?></td><?php endforeach; ?>
          <td><?= $z($b['baru']['L']) ?></td><td><?= $z($b['baru']['P']) ?></td><td><b><?= $z(array_sum($b['baru'])) ?></b></td>
          <td><?= $z($b['lama']['L']) ?></td><td><?= $z($b['lama']['P']) ?></td><td><b><?= $z(array_sum($b['lama'])) ?></b></td>
          <td><b><?= $b['jumlah'] ?></b></td>
        </tr>
      <?php endforeach; ?>
      <tr class="jml">
        <td colspan="3">JUMLAH</td>
        <?php foreach ($t['umur'] as $u): ?><td><?= $u['L'] ?></td><td><?= $u['P'] ?></td><?php endforeach; ?>
        <td><?= $t['baru']['L'] ?></td><td><?= $t['baru']['P'] ?></td><td><?= array_sum($t['baru']) ?></td>
        <td><?= $t['lama']['L'] ?></td><td><?= $t['lama']['P'] ?></td><td><?= array_sum($t['lama']) ?></td><td><?= $t['jumlah'] ?></td>
      </tr>
    </tbody>
  </table>
  <div class="ket">
    Kasus baru = pertama kali pasien didiagnosis penyakit itu (kategori ICD 3 karakter) pada tahun <?= $e($th) ?>; kunjungan berikutnya = kasus lama. Kunjungan batal tidak dihitung.
    <?php if ($rep['ringkasan']['tanpa_umur'] || $rep['ringkasan']['tanpa_jk']): ?>
      <br>Data pasien belum lengkap: <?= (int) $rep['ringkasan']['tanpa_umur'] ?> kunjungan tanpa tanggal lahir (tidak masuk kolom umur), <?= (int) $rep['ringkasan']['tanpa_jk'] ?> kunjungan tanpa jenis kelamin (tidak masuk kolom L/P, tetap masuk Jml &amp; Total).
    <?php endif; ?>
    <br>Dicetak <?= date('d-m-Y H:i') ?> · Medisafe Puskesmas
  </div>
</body>

</html>
