<?php
/**
 * Unduh laporan HRD (isi: utility/hrdLaporan.php), dipakai web dan aplikasi mobile.
 *
 * GET jenis=rekap|rincian|cuti|lembur|jadwal|pegawai|gaji, format=pdf|xlsx
 *   rekap, jadwal          : bulan=YYYY-MM
 *   rincian, cuti, lembur  : dari, sampai (maks. 92 hari)
 *   gaji                   : id=<id penggajian>
 *   id_pegawai             : opsional untuk rekap, rincian, cuti, lembur
 *   saya=1                 : rincian absensi milik sendiri (semua role); selain itu khusus pengelola HRD
 *
 * Gagal: JSON {success:false, message} dengan HTTP 200 (server produksi mengganti isi respons 4xx/5xx).
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/hrdLaporan.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Cache-Control: no-store');

function lGagal(string $pesan, int $kode = 422): void
{
   header('Content-Type: application/json; charset=utf-8');
   echo json_encode(['success' => false, 'message' => $pesan, 'kode' => $kode], JSON_UNESCAPED_UNICODE);
   exit;
}
function lTgl(string $k): string
{
   $v = (string) ($_GET[$k] ?? '');
   $d = DateTime::createFromFormat('!Y-m-d', $v);
   if (!$d || $d->format('Y-m-d') !== $v) lGagal('Tanggal tidak valid.');
   return $v;
}

if (empty($_SESSION['uid_user'])) lGagal('Sesi berakhir, silakan login lagi.', 401);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$kelola = in_array((string) ($_SESSION['roles'] ?? ''), HRD_ROLE_KELOLA, true);
$uid = (string) $_SESSION['uid_user'];
$oleh = (string) (($_SESSION['fullname'] ?? '') ?: ($_SESSION['username'] ?? ''));
session_write_close();
if ($idc <= 0) lGagal('Akun ini tidak terikat ke faskes.', 403);
hrdSiapTabel($koneksi);

$jenis = (string) ($_GET['jenis'] ?? '');
$format = (string) ($_GET['format'] ?? 'pdf');
if (!in_array($format, ['pdf', 'xlsx'], true)) lGagal('Format tidak dikenal.');
$pegawai = null;
if (!empty($_GET['saya'])) {
   if ($jenis !== 'rincian') lGagal('Laporan ini khusus HRD.', 403);
   $pegawai = hrdSatu($koneksi, "SELECT p.* FROM hrd_pegawai p JOIN ms_users u ON u.id_user = p.id_user AND u.id_customer = p.id_customer WHERE u.uid_user = ? AND p.id_customer = ? AND p.aktif = 1 LIMIT 1", 'si', [$uid, $idc]);
   if (!$pegawai) lGagal('Akun Anda belum ditautkan ke data pegawai. Hubungi HRD.', 403);
} else {
   if (!$kelola) lGagal('Akses ditolak.', 403);
   if (!empty($_GET['id_pegawai'])) {
      $pegawai = hrdSatu($koneksi, "SELECT * FROM hrd_pegawai WHERE id = ? AND id_customer = ?", 'ii', [(int) $_GET['id_pegawai'], $idc]);
      if (!$pegawai) lGagal('Pegawai tidak ditemukan di faskes ini.', 404);
   }
}
$idp = $pegawai ? (int) $pegawai['id'] : null;
$bulan = $dari = $sampai = '';
if (in_array($jenis, ['rekap', 'jadwal'], true)) {
   $bulan = (string) ($_GET['bulan'] ?? '');
   if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) lGagal('Bulan tidak valid.');
} elseif (in_array($jenis, ['rincian', 'cuti', 'lembur'], true)) {
   $dari = lTgl('dari');
   $sampai = lTgl('sampai');
   if ($sampai < $dari) lGagal('Tanggal selesai tidak boleh sebelum tanggal mulai.');
   if (hrdHari($dari, $sampai) > 92) lGagal('Rentang laporan maksimal 92 hari.');
}
$l = match ($jenis) {
   'rekap' => hlRekap($koneksi, $idc, $bulan, $idp),
   'rincian' => hlRincian($koneksi, $idc, $dari, $sampai, $pegawai),
   'cuti' => hlCuti($koneksi, $idc, $dari, $sampai, $idp),
   'lembur' => hlLembur($koneksi, $idc, $dari, $sampai, $idp),
   'jadwal' => hlJadwal($koneksi, $idc, $bulan),
   'pegawai' => hlPegawai($koneksi, $idc),
   'gaji' => hlGaji($koneksi, $idc, (int) ($_GET['id'] ?? 0)),
   default => lGagal('Jenis laporan tidak dikenal.'),
};
if (!$l) lGagal('Data laporan tidak ditemukan.', 404);
if ($format === 'pdf' && count($l['baris']) > HL_PDF_MAKS) lGagal('Laporan ini ' . number_format(count($l['baris']), 0, ',', '.') . ' baris, terlalu besar untuk PDF. Persempit tanggalnya, pilih satu pegawai, atau unduh Excel.');

$klinik = hlKlinik($koneksi, $idc);
if (empty($_GET['saya'])) logAktivitas($koneksi, 'hrd', 'laporan_unduh', ['tipe' => 'laporan', 'label' => $l['judul']], $l['judul'] . ', ' . $l['periode'] . " ($format)", null, null, $idc);
if ($format === 'xlsx') {
   hlXlsx($l, $klinik);
   exit;
}
@set_time_limit(120);
$pdf = hlPdf($l, $klinik, $oleh);
if ($pdf === null) lGagal('PDF gagal dibuat. Coba lagi, atau unduh Excel.', 500);
header('Content-Type: application/pdf');
header('Content-Disposition: ' . (empty($_GET['lihat']) ? 'attachment' : 'inline') . '; filename="' . $l['berkas'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
header('X-Content-Type-Options: nosniff');
echo $pdf;
