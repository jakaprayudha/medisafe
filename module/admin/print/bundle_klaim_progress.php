<?php
/**
 * Polling progres Bundle Klaim: GET ?t=<token 32 heks> -> JSON {tahap, langkah:[{label,status,ket}], ...}.
 * Sengaja tanpa session/DB: session sedang dipakai bundle_klaim.php dan polling harus ringan.
 * Isi hanya nama langkah (tanpa data pasien); token acak dibuat browser saat klik.
 */
require_once __DIR__ . '/bundle_klaim_progress_lib.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

$berkas = klaimProgresBerkas((string) ($_GET['t'] ?? ''));
if (!$berkas) {
   http_response_code(400);
   echo json_encode(['tahap' => 'invalid']);
   exit;
}
if (!empty($_GET['hapus'])) {
   @unlink($berkas);
   echo json_encode(['tahap' => 'dihapus']);
   exit;
}
$isi = is_file($berkas) ? @file_get_contents($berkas) : false;
echo $isi !== false && $isi !== '' ? $isi : json_encode(['tahap' => 'menunggu', 'langkah' => []]);

// bersihkan sisa berkas progres lama (> 1 jam)
if (mt_rand(1, 20) === 1) {
   foreach (glob(rtrim(sys_get_temp_dir(), '/') . '/medisafe_klaim_progres_*.json') ?: [] as $f) {
      if (@filemtime($f) < time() - 3600) @unlink($f);
   }
}
