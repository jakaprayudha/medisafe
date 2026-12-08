<?php
/**
 * Catatan RME per kunjungan: asesmen keperawatan, edukasi terintegrasi, rekonsiliasi obat, perencanaan pulang,
 * serah terima / transfer (skema controller/visit/catatanSchema.php). Tabel rme_catatan
 * (migrations/20261209_rme_catatan.sql; juga dibuat otomatis).
 *
 *   GET    ?jenis=..&no=<visit_ID>     -> { status, data:[catatan...], kunjungan:{batal, hari_ini, prefill}, saran:{nakes} }
 *   POST   ?jenis=..&no=..  JSON {id?, data:{..}}   -> simpan (baru / ubah)
 *   DELETE ?jenis=..&no=..&id=..                    -> hapus
 * Field divalidasi terhadap skema (rtIsi); skor & kategori dihitung ulang di server; semua perubahan tercatat di log klinis.
 */
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/rmeTahap.php';
require_once __DIR__ . '/catatanSchema.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pengguna = (string) ($_SESSION['fullname'] ?? ($_SESSION['username'] ?? ''));
session_write_close();

if ($idc <= 0) rtTolak('Sesi berakhir, silakan login ulang.', null, 401);
$jenis = (string) ($_GET['jenis'] ?? '');
$skema = rcSkema($jenis);
if (!$skema) rtTolak('Jenis catatan tidak dikenal.', null, 400);

try {
   rcSiapDb($koneksi);
   $no = trim((string) ($_GET['no'] ?? ''));
   $k = rtKunjungan($koneksi, $no, $idc);
   if (!$k) rtTolak('Kunjungan tidak ditemukan untuk faskes ini.', null, 404);
   switch ($_SERVER['REQUEST_METHOD']) {
      case 'GET':
         rcList($koneksi, $jenis, $no, $k, $idc, $pengguna);
         break;
      case 'POST':
         rcSimpan($koneksi, $jenis, $skema, $no, $k, $idc, $pengguna);
         break;
      case 'DELETE':
         rcHapus($koneksi, $jenis, $skema, (int) ($_GET['id'] ?? 0), $no, $idc);
         break;
      default:
         rtTolak('Method tidak diizinkan.', null, 405);
   }
} catch (Throwable $e) {
   error_log('[visit/catatanController] ' . $e->getMessage() . ' @' . $e->getLine());
   rtTolak('Terjadi kesalahan pada server.', null, 500);
}

function rcSiapDb(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS `rme_catatan` (
      `id_catatan` INT NOT NULL AUTO_INCREMENT,
      `id_customer` INT NOT NULL,
      `visit_ID` VARCHAR(40) NOT NULL,
      `id_patient` INT DEFAULT NULL,
      `jenis` VARCHAR(30) NOT NULL,
      `waktu` DATETIME NOT NULL,
      `petugas` VARCHAR(150) DEFAULT NULL,
      `ringkasan` VARCHAR(255) DEFAULT NULL,
      `data` JSON NOT NULL,
      `created_by` VARCHAR(150) DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_by` VARCHAR(150) DEFAULT NULL,
      `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id_catatan`),
      KEY `idx_catatan_visit` (`visit_ID`, `id_customer`, `jenis`),
      KEY `idx_catatan_patient` (`id_patient`, `id_customer`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function rcCari(mysqli $db, string $jenis, int $id, string $no, int $idc, bool $kunci = false): ?array
{
   $st = $db->prepare("SELECT * FROM rme_catatan WHERE id_catatan = ? AND visit_ID = ? AND id_customer = ? AND jenis = ? LIMIT 1" . ($kunci ? ' FOR UPDATE' : ''));
   $st->bind_param('isis', $id, $no, $idc, $jenis);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$r) return null;
   $r['data'] = json_decode((string) $r['data'], true) ?: [];
   return $r;
}

/** Data asesmen keperawatan terakhir kunjungan (prefill serah terima). */
function rcAsesmenTerakhir(mysqli $db, string $no, int $idc): array
{
   $st = $db->prepare("SELECT data FROM rme_catatan WHERE visit_ID = ? AND id_customer = ? AND jenis = 'asesmen_kep' ORDER BY waktu DESC, id_catatan DESC LIMIT 1");
   $st->bind_param('si', $no, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_row();
   $st->close();
   return $r ? (json_decode((string) $r[0], true) ?: []) : [];
}

function rcList(mysqli $db, string $jenis, string $no, array $k, int $idc, string $pengguna): void
{
   $st = $db->prepare("SELECT id_catatan, waktu, petugas, ringkasan, data, created_by, created_at, updated_by, updated_at
      FROM rme_catatan WHERE visit_ID = ? AND id_customer = ? AND jenis = ? ORDER BY waktu DESC, id_catatan DESC");
   $st->bind_param('sis', $no, $idc, $jenis);
   $st->execute();
   $data = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   foreach ($data as &$r) $r['data'] = (object) (json_decode((string) $r['data'], true) ?: []);
   unset($r);
   $x = ['pengguna' => $pengguna, 'asesmen' => $jenis === 'serah_terima' ? rcAsesmenTerakhir($db, $no, $idc) : []];
   rtBalas(200, ['status' => 'success', 'data' => $data, 'kunjungan' => [
      'batal' => (int) $k['visit_status'] === 99,
      'hari_ini' => date('Y-m-d'),
      'masuk' => substr((string) $k['visit_date'], 0, 10),
      'prefill' => (object) rcPrefill($jenis, $k, $x),
   ], 'saran' => ['nakes' => rtSaranNama($db, $idc, ['dokter', 'perawat', 'bidan', 'apoteker', 'farmasi', 'gizi'])]]);
}

function rcSimpan(mysqli $db, string $jenis, array $skema, string $no, array $k, int $idc, string $pengguna): void
{
   $body = json_decode((string) file_get_contents('php://input', false, null, 0, 1024 * 1024), true);
   if (!is_array($body) || !is_array($body['data'] ?? null)) rtTolak('Data tidak valid.', null, 400);
   $id = (int) ($body['id'] ?? 0);
   $fields = rcField($skema);

   $d = rtIsi($fields, $body['data']);
   // bagian yang syaratnya tidak terpenuhi tidak disimpan (mis. Humpty Dumpty saat skala Morse)
   $aktif = rcBagianAktif($skema, $d);
   foreach (array_diff_key($skema['bagian'], $aktif) as $b) foreach ($b['f'] as $key => $def) unset($d[$key]);
   foreach ($aktif as $b) {
      foreach ($b['f'] as $key => $def) {
         if (!empty($def['wajib']) && (($d[$key] ?? '') === '' || ($d[$key] ?? null) === [])) rtTolak($def['label'] . ' wajib diisi.', $key);
      }
   }
   $d = rcHitung($skema, $d, fn($pesan, $field) => rtTolak($pesan, $field));
   foreach (array_diff_key($skema['bagian'], $aktif) as $b) foreach ($b['f'] as $key => $def) unset($d[$key]);

   $hariIni = date('Y-m-d');
   if ($d['tanggal'] > $hariIni) rtTolak('Tanggal tidak boleh di masa depan.', 'tanggal');
   $masuk = substr((string) $k['visit_date'], 0, 10);
   if ($masuk !== '' && $d['tanggal'] < $masuk) rtTolak('Tanggal tidak boleh sebelum tanggal kunjungan (' . date('d-m-Y', strtotime($masuk)) . ').', 'tanggal');
   if ($d['tanggal'] === $hariIni && $d['jam'] > date('H:i', time() + 300)) rtTolak('Jam tidak boleh di masa depan.', 'jam');
   rcCek($jenis, $d, $k);

   $waktu = $d['tanggal'] . ' ' . $d['jam'] . ':00';
   $petugas = mb_substr((string) ($d['petugas'] ?? ''), 0, 150);
   $ringkas = mb_substr(rcRingkas($jenis, $d), 0, 255);
   $json = json_encode($d, JSON_UNESCAPED_UNICODE);

   $db->begin_transaction();
   try {
      $lama = $id > 0 ? rcCari($db, $jenis, $id, $no, $idc, true) : null;
      if ($id > 0 && !$lama) rtTolak('Catatan tidak ditemukan atau sudah dihapus.', null, 404);
      if (!$lama && (int) $k['visit_status'] === 99) rtTolak('Kunjungan sudah dibatalkan.');
      $logLama = $lama ? logAmbilBaris($db, 'rme_catatan', 'id_catatan', $id) : null;
      if ($lama) {
         $st = $db->prepare("UPDATE rme_catatan SET waktu = ?, petugas = ?, ringkasan = ?, data = ?, updated_by = ? WHERE id_catatan = ? AND visit_ID = ? AND id_customer = ?");
         $nilai = [$waktu, $petugas, $ringkas, $json, $pengguna, $id, $no, $idc];
         $st->bind_param('sssssisi', ...$nilai);
      } else {
         $st = $db->prepare("INSERT INTO rme_catatan (id_customer, visit_ID, id_patient, jenis, waktu, petugas, ringkasan, data, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
         $idp = (int) $k['id_patient'];
         $nilai = [$idc, $no, $idp, $jenis, $waktu, $petugas, $ringkas, $json, $pengguna];
         $st->bind_param('isissssss', ...$nilai);
      }
      $st->execute();
      if (!$lama) $id = (int) $st->insert_id;
      $st->close();
      $db->commit();
   } catch (Throwable $e) {
      $db->rollback();
      throw $e;
   }
   logBaris($db, 'klinis', 'rme_catatan', 'id_catatan', $id, $logLama, ['label' => $skema['singkat'] . ' ' . date('d-m-Y H:i', strtotime($waktu)), 'visit_ID' => $no],
      $skema['singkat'] . ($lama ? ' diubah' : ' ditambahkan'));
   rtBalas(200, ['status' => 'success', 'message' => $skema['singkat'] . ' tersimpan.', 'id' => $id]);
}

function rcHapus(mysqli $db, string $jenis, array $skema, int $id, string $no, int $idc): void
{
   $r = $id > 0 ? rcCari($db, $jenis, $id, $no, $idc) : null;
   if (!$r) rtTolak('Catatan tidak ditemukan atau sudah dihapus.', null, 404);
   $lama = logAmbilBaris($db, 'rme_catatan', 'id_catatan', $id);
   $st = $db->prepare("DELETE FROM rme_catatan WHERE id_catatan = ? AND visit_ID = ? AND id_customer = ? AND jenis = ?");
   $st->bind_param('isis', $id, $no, $idc, $jenis);
   $st->execute();
   $st->close();
   logBaris($db, 'klinis', 'rme_catatan', 'id_catatan', $id, $lama, ['label' => $skema['singkat'] . ' ' . date('d-m-Y H:i', strtotime($r['waktu'])), 'visit_ID' => $no], $skema['singkat'] . ' dihapus');
   rtBalas(200, ['status' => 'success', 'message' => $skema['singkat'] . ' dihapus.']);
}
