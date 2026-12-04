<?php
/**
 * Pengarah cetakan: module/cetak/buka?doc=<nama>&<parameter cetakan asli>
 * Mengarahkan (302) ke berkas cetak sesuai model cetakan faskes (Setting > Faskes):
 *   model 1 -> berkas lama (module/admin/print, module/letter/print, module/print)
 *   model 2 -> module/cetak2/<nama> (bila sudah ada; bila belum, tetap model 1)
 * Parameter opsional &model=1|2 memaksa model tertentu (untuk membandingkan).
 * Semua parameter lain diteruskan apa adanya (no, rm, id_patient, download, progress, ...).
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/modelCetakan.php';

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$login = isset($_SESSION['uid_user']);
session_write_close();

function bukaGagal(int $kode, string $pesan): void
{
   http_response_code($kode);
   header('Content-Type: text/plain; charset=utf-8');
   echo $pesan;
   exit;
}

if (!$login || $idc <= 0) bukaGagal(401, 'Sesi login berakhir. Silakan login ulang.');

$doc = (string) ($_GET['doc'] ?? '');
$paksa = (int) ($_GET['model'] ?? 0);
$model = in_array($paksa, [CETAK_MODEL_STANDAR, CETAK_MODEL_TTE], true) ? $paksa : cetakModel($koneksi, $idc);
$t = cetakTentukan($doc, $model);
if (!$t) bukaGagal(404, 'Jenis cetakan tidak dikenal.');

$param = $_GET;
unset($param['doc'], $param['model']);
// model dipaksa -> diteruskan ke hook cetakan model 2 di berkas model 1 (utility/cetakModel2.php)
if (in_array($paksa, [CETAK_MODEL_STANDAR, CETAK_MODEL_TTE], true)) $param['cetak_model'] = $paksa;
$qs = http_build_query($param);

header('Cache-Control: no-store');
header('X-Model-Cetakan: ' . $t['model']);
header('Location: ../../' . $t['path'] . ($qs !== '' ? '?' . $qs : ''), true, 302);
exit;
