<?php
/**
 * Indikator kepatuhan: pemanfaatan antrean Mobile JKN (module/admin/kepatuhan_mjkn). JSON.
 *
 * Rumus: kunjungan dengan antrean dari Mobile JKN (pasien_visit.created_user = 'MobileJKN')
 *        dibagi total kunjungan rawat jalan pada periode yang sama, x 100%.
 *  - Hanya kunjungan selesai (visit_status 3/4, sama dengan kunjunganSelesai()) yang dihitung, di pembilang
 *    maupun pembagi: booking belum check-in, pasien belum dilayani, batal, dan rawat inap tidak dihitung.
 *  - Pembagi "semua" = seluruh kunjungan rawat jalan; "bpjs" = hanya kunjungan peserta BPJS
 *    (penjamin BPJS atau antrean Mobile JKN / JKN onsite / JKN sehat).
 *  - Target bawaan 30% (ketentuan BPJS saat ini); bisa diubah per faskes oleh admin.
 *
 * GET  ?aksi=data&bulan=YYYY-MM[&id_customer=]  -> ringkasan bulan, harian, per poli, tren 12 bulan
 * POST aksi=target, target, pembagi             -> simpan target (admin / superadmin / administrator)
 * GET  ?aksi=faskes                              -> daftar faskes (superadmin)
 */
ob_start();
require_once __DIR__ . '/../../database/connect.php';
ob_end_clean();
require_once __DIR__ . '/../../utility/activityLog.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const KP_KODE = 'mjkn';
const KP_TARGET_BAWAAN = 30.0;
const KP_ROLE = ['admin', 'superadmin', 'administrator'];

function kpJawab(array $d, int $kode = 200): void
{
   http_response_code($kode);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

function kpQ(mysqli $db, string $sql, string $tipe = '', array $p = []): array
{
   $st = $db->prepare($sql);
   if (!$st) {
      error_log('[kepatuhan] ' . $db->error);
      kpJawab(['success' => false, 'message' => 'Gagal memuat data.'], 500);
   }
   if ($p) $st->bind_param($tipe, ...$p);
   $st->execute();
   $r = $st->get_result();
   $out = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $out;
}

function kpAdaTabel(mysqli $db): bool
{
   $r = $db->query("SHOW TABLES LIKE 'kepatuhan_target'");
   return $r && $r->num_rows > 0;
}

/** Target faskes; tabel belum ada / belum diatur -> bawaan. Membaca tidak pernah membuat tabel. */
function kpTarget(mysqli $db, int $idc): array
{
   if (kpAdaTabel($db)) {
      $r = kpQ($db, "SELECT target, pembagi, diubah_oleh, diubah_at FROM kepatuhan_target WHERE id_customer = ? AND kode = ?", 'is', [$idc, KP_KODE]);
      if ($r) return ['target' => (float) $r[0]['target'], 'pembagi' => $r[0]['pembagi'] === 'bpjs' ? 'bpjs' : 'semua', 'diubah_oleh' => $r[0]['diubah_oleh'], 'diubah_at' => $r[0]['diubah_at'], 'bawaan' => false];
   }
   return ['target' => KP_TARGET_BAWAAN, 'pembagi' => 'semua', 'diubah_oleh' => null, 'diubah_at' => null, 'bawaan' => true];
}

/** Persentase 1 desimal; null bila pembagi 0. */
function kpPersen(int $m, int $n): ?float
{
   return $n > 0 ? round($m * 100 / $n, 1) : null;
}

/** Tambahan kunjungan MJKN yang dibutuhkan (dari total yang sama) agar mencapai target. */
function kpKurang(int $m, int $n, float $target): int
{
   return $n > 0 ? max(0, (int) ceil(round($target * $n / 100, 6)) - $m) : 0;
}

$roles = (string) ($_SESSION['roles'] ?? '');
$isSuper = $roles === 'superadmin';
$sesiIdc = (int) ($_SESSION['id_customer'] ?? 0);
if (empty($_SESSION['uid_user']) || !in_array($roles, KP_ROLE, true)) kpJawab(['success' => false, 'message' => 'Akses tidak diizinkan.'], 403);
$idc = $isSuper && !empty($_REQUEST['id_customer']) ? (int) $_REQUEST['id_customer'] : $sesiIdc;
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();

$aksi = (string) ($_REQUEST['aksi'] ?? 'data');

if ($aksi === 'faskes') {
   if (!$isSuper) kpJawab(['success' => false, 'message' => 'Akses tidak diizinkan.'], 403);
   kpJawab(['success' => true, 'data' => kpQ($koneksi, "SELECT id_customer, clinic_name FROM setting_clinic ORDER BY clinic_name")]);
}

if ($idc <= 0) kpJawab(['success' => false, 'message' => 'Pilih faskes terlebih dahulu.'], 422);

if ($aksi === 'target') {
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') kpJawab(['success' => false, 'message' => 'Method tidak diizinkan.'], 405);
   $t = str_replace(',', '.', trim((string) ($_POST['target'] ?? '')));
   if (!is_numeric($t) || (float) $t < 1 || (float) $t > 100) kpJawab(['success' => false, 'message' => 'Target harus angka 1–100 (%).'], 422);
   $t = round((float) $t, 2);
   $pembagi = ($_POST['pembagi'] ?? 'semua') === 'bpjs' ? 'bpjs' : 'semua';
   $koneksi->query("CREATE TABLE IF NOT EXISTS kepatuhan_target (
      id_customer INT NOT NULL, kode VARCHAR(30) NOT NULL, target DECIMAL(5,2) NOT NULL,
      pembagi VARCHAR(10) NOT NULL DEFAULT 'semua', diubah_oleh VARCHAR(100) NULL, diubah_at DATETIME NULL,
      PRIMARY KEY (id_customer, kode)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $lama = kpTarget($koneksi, $idc);
   $kode = KP_KODE;
   $st = $koneksi->prepare("INSERT INTO kepatuhan_target (id_customer, kode, target, pembagi, diubah_oleh, diubah_at) VALUES (?, ?, ?, ?, ?, NOW())
      ON DUPLICATE KEY UPDATE target = VALUES(target), pembagi = VALUES(pembagi), diubah_oleh = VALUES(diubah_oleh), diubah_at = VALUES(diubah_at)");
   $st->bind_param('isdss', $idc, $kode, $t, $pembagi, $oleh);
   if (!$st->execute()) kpJawab(['success' => false, 'message' => 'Gagal menyimpan target.'], 500);
   $st->close();
   logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'kepatuhan_target', 'label' => 'Target indikator Mobile JKN'],
      'Target indikator Mobile JKN ' . $lama['target'] . '% → ' . $t . '%, pembagi ' . $pembagi,
      ['target' => $lama['target'], 'pembagi' => $lama['pembagi']], ['target' => $t, 'pembagi' => $pembagi], $idc);
   kpJawab(['success' => true, 'message' => 'Target disimpan.', 'target' => kpTarget($koneksi, $idc)]);
}

if ($aksi !== 'data') kpJawab(['success' => false, 'message' => 'Aksi tidak dikenal.'], 400);

$bulan = (string) ($_GET['bulan'] ?? date('Y-m'));
if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulan)) kpJawab(['success' => false, 'message' => 'Format bulan tidak valid (YYYY-MM).'], 422);
$awal = $bulan . '-01';
$akhir = date('Y-m-t', strtotime($awal));
$awalTren = date('Y-m-01', strtotime($awal . ' -11 months'));

$cfg = kpTarget($koneksi, $idc);
if (isset($_GET['pembagi']) && in_array($_GET['pembagi'], ['semua', 'bpjs'], true)) $cfg['pembagi'] = $_GET['pembagi'];
$target = $cfg['target'];

// kunjungan rawat jalan yang sudah selesai; kolom "bpjs" menandai kunjungan peserta BPJS
$dasar = "FROM pasien_visit pv
   WHERE pv.id_customer = ? AND pv.visit_date BETWEEN ? AND ?
     AND pv.visit_status IN (3, 4)
     AND (pv.source_hub IS NULL OR pv.source_hub <> 'Rawat Inap')";
$bpjs = "(pv.id_provider = 1 OR pv.created_user IN ('MobileJKN', 'JKNOnsite', 'JKNSehat'))";
$pembagiSql = $cfg['pembagi'] === 'bpjs' ? "AND $bpjs" : '';
$mjkn = "SUM(pv.created_user = 'MobileJKN')";

$ringkas = kpQ($koneksi, "SELECT COUNT(*) total, $mjkn mjkn, SUM($bpjs) bpjs $dasar $pembagiSql", 'iss', [$idc, $awal, $akhir])[0];
$harian = kpQ($koneksi, "SELECT pv.visit_date tanggal, COUNT(*) total, $mjkn mjkn $dasar $pembagiSql GROUP BY pv.visit_date ORDER BY pv.visit_date", 'iss', [$idc, $awal, $akhir]);
$poli = kpQ($koneksi, "SELECT COALESCE(NULLIF(TRIM(pv.id_poli), ''), '(tanpa poli)') poli, COUNT(*) total, $mjkn mjkn $dasar $pembagiSql GROUP BY 1 ORDER BY mjkn DESC, total DESC", 'iss', [$idc, $awal, $akhir]);
$tren = kpQ($koneksi, "SELECT DATE_FORMAT(pv.visit_date, '%Y-%m') bulan, COUNT(*) total, $mjkn mjkn $dasar $pembagiSql GROUP BY 1 ORDER BY 1", 'iss', [$idc, $awalTren, $akhir]);

$baris = function (array $r) use ($target) {
   $m = (int) $r['mjkn'];
   $n = (int) $r['total'];
   $p = kpPersen($m, $n);
   return ['mjkn' => $m, 'total' => $n, 'persen' => $p, 'tercapai' => $p !== null && $p >= $target];
};

$m = (int) $ringkas['mjkn'];
$n = (int) $ringkas['total'];
$p = kpPersen($m, $n);
$klinik = kpQ($koneksi, "SELECT clinic_name FROM setting_clinic WHERE id_customer = ? LIMIT 1", 'i', [$idc]);

// lengkapi tren 12 bulan (bulan tanpa kunjungan tetap tampil)
$trenMap = array_column($tren, null, 'bulan');
$trenLengkap = [];
for ($i = 0; $i < 12; $i++) {
   $b = date('Y-m', strtotime($awalTren . " +$i months"));
   $trenLengkap[] = ['bulan' => $b] + $baris($trenMap[$b] ?? ['mjkn' => 0, 'total' => 0]);
}

kpJawab([
   'success' => true,
   'faskes' => ['id_customer' => $idc, 'nama' => $klinik[0]['clinic_name'] ?? ''],
   'periode' => ['bulan' => $bulan, 'awal' => $awal, 'akhir' => $akhir],
   'target' => $cfg,
   'ringkasan' => [
      'mjkn' => $m,
      'total' => $n,
      'non_mjkn' => $n - $m,
      'kunjungan_bpjs' => (int) $ringkas['bpjs'],
      'persen' => $p,
      'tercapai' => $p !== null && $p >= $target,
      'kurang' => kpKurang($m, $n, $target),
   ],
   'harian' => array_map(fn($r) => ['tanggal' => $r['tanggal']] + $baris($r), $harian),
   'poli' => array_map(fn($r) => ['poli' => $r['poli']] + $baris($r), $poli),
   'tren' => $trenLengkap,
]);
