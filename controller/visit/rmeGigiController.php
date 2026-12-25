<?php
/**
 * RME Gigi (produk Klinik Gigi) — lihat utility/rmeGigi.php. Semua aksi per kunjungan (no = visit_ID) faskes sesi.
 *  GET  aksi=data no                         -> status gigi terkini, isian kunjungan ini, pemeriksaan, DMF, rencana, tarif, kode
 *  POST aksi=simpan_gigi no no_gigi isi(JSON) -> ganti kondisi satu gigi pada kunjungan ini (isi [] = hapus isian kunjungan ini)
 *  POST aksi=simpan_periksa no ...            -> pemeriksaan intraoral (+ snapshot DMF-T)
 *  POST aksi=rencana_tambah no no_gigi permukaan id_tarif tindakan diagnosa catatan
 *  POST aksi=rencana_selesai no id tagih=1|0  -> tandai selesai pada kunjungan ini (+ masuk tagihan kunjungan)
 *  POST aksi=rencana_batal no id / aksi=rencana_hapus no id (hapus hanya rencana yang dibuat di kunjungan ini & belum selesai)
 * Hanya untuk faskes produk Klinik Gigi (403 BUKAN_KLINIK_GIGI).
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/rmeGigi.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function rgBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) rgBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if (!in_array($peran, ['dokter', 'perawat', 'bidan', 'admin'], true)) rgBalas(['status' => 'error', 'message' => 'Peran Anda tidak boleh membuka RME Gigi.'], 403);
lpWajibGigiJson($koneksi, $idc);

$metode = $_SERVER['REQUEST_METHOD'];
$in = $metode === 'POST' ? $_POST : $_GET;
$aksi = (string) ($in['aksi'] ?? '');
$visit = trim((string) ($in['no'] ?? ''));

try {
   rgSiapkan($koneksi);
   $kj = $visit !== '' ? rgKunjungan($koneksi, $visit, $idc) : null;
   if (!$kj) rgBalas(['status' => 'error', 'message' => 'Kunjungan tidak ditemukan untuk faskes ini.'], 404);
   $pasien = (string) $kj['id_patient'];
   $batal = (int) $kj['visit_status'] === 99;

   if ($metode === 'GET') {
      if ($aksi !== 'data') rgBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
      $status = rgStatusTerkini($koneksi, $idc, $pasien);
      $st = $koneksi->prepare("SELECT no_gigi, permukaan, kode, catatan FROM gigi_status WHERE id_customer = ? AND visit_ID = ? ORDER BY no_gigi, id");
      $st->bind_param('is', $idc, $visit);
      $st->execute();
      $ini = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      $periksa = rgAmbilPeriksa($koneksi, $idc, $visit);
      rgBalas([
         'status' => 'success',
         'kunjungan' => ['visit_ID' => $visit, 'tanggal' => $kj['visit_date'], 'lunas' => (int) $kj['status_bayar'] === 1, 'batal' => $batal],
         'gigi' => $status,
         'isian_kunjungan' => $ini,
         'periksa' => $periksa ? $periksa['data'] : null,
         'dmf' => rgDmf($status),
         'rencana' => rgRencana($koneksi, $idc, $pasien),
         'tarif' => rgTarif($koneksi, $idc),
         'kode' => RG_KODE,
         'permukaan' => RG_PERMUKAAN,
         'opsi_periksa' => RG_PERIKSA,
      ]);
   }

   if ($metode !== 'POST') rgBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   if ($batal) rgBalas(['status' => 'error', 'message' => 'Kunjungan sudah dibatalkan, RME Gigi tidak bisa diubah.'], 422);
   $log = fn(string $a, string $label, string $ket, ?array $lama, ?array $baru) =>
      logAktivitas($koneksi, 'klinis', $a, ['tipe' => 'rme_gigi', 'label' => $label, 'visit_ID' => $visit], $ket, $lama, $baru);

   if ($aksi === 'simpan_gigi') {
      $no = (int) ($in['no_gigi'] ?? 0);
      $isi = json_decode((string) ($in['isi'] ?? '[]'), true);
      if (!is_array($isi)) rgBalas(['status' => 'error', 'message' => 'Isian gigi tidak valid.'], 422);
      $st = $koneksi->prepare("SELECT permukaan, kode, catatan FROM gigi_status WHERE id_customer = ? AND visit_ID = ? AND no_gigi = ? ORDER BY id");
      $st->bind_param('isi', $idc, $visit, $no);
      $st->execute();
      $lama = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      rgSimpanGigi($koneksi, $idc, $visit, $pasien, $no, $isi, $oleh);
      $ringkas = fn(array $r) => implode(', ', array_map(fn($x) => $x['kode'] . ($x['permukaan'] ? '-' . $x['permukaan'] : ''), $r));
      $log($isi ? 'ubah' : 'hapus', "Odontogram gigi $no", $isi ? 'Kondisi gigi disimpan' : 'Isian gigi pada kunjungan ini dihapus',
         $lama ? ['kondisi' => $ringkas($lama)] : null, $isi ? ['kondisi' => $ringkas(rgBersihkanIsi($isi))] : null);
      $status = rgStatusTerkini($koneksi, $idc, $pasien);
      rgBalas(['status' => 'success', 'message' => $isi ? "Gigi $no disimpan" : "Isian gigi $no dihapus", 'gigi' => $status, 'dmf' => rgDmf($status)]);
   }

   if ($aksi === 'simpan_periksa') {
      $lama = rgAmbilPeriksa($koneksi, $idc, $visit);
      $r = rgSimpanPeriksa($koneksi, $idc, $visit, $pasien, $in, $oleh);
      $log($lama ? 'ubah' : 'tambah', 'Pemeriksaan intraoral', 'Pemeriksaan intraoral disimpan', $lama ? $lama['data'] : null, $r['data']);
      rgBalas(['status' => 'success', 'message' => 'Pemeriksaan intraoral disimpan'] + $r);
   }

   if ($aksi === 'rencana_tambah') {
      $id = rgRencanaTambah($koneksi, $idc, $visit, $pasien, $in, $oleh);
      $r = rgRencanaAmbil($koneksi, $idc, $id);
      $log('tambah', 'Rencana perawatan gigi ' . ($r['no_gigi'] ?: 'umum'), 'Rencana perawatan ditambahkan', null,
         ['gigi' => $r['no_gigi'], 'tindakan' => $r['tindakan'], 'harga' => $r['harga'], 'diagnosa' => $r['diagnosa']]);
      rgBalas(['status' => 'success', 'message' => 'Rencana perawatan ditambahkan', 'rencana' => rgRencana($koneksi, $idc, $pasien)]);
   }

   if (in_array($aksi, ['rencana_selesai', 'rencana_batal', 'rencana_hapus'], true)) {
      $id = (int) ($in['id'] ?? 0);
      $r = rgRencanaAmbil($koneksi, $idc, $id);
      if (!$r || (string) $r['id_patient'] !== $pasien) rgBalas(['status' => 'error', 'message' => 'Rencana perawatan tidak ditemukan.'], 404);
      $label = 'Rencana perawatan gigi ' . ($r['no_gigi'] ?: 'umum');
      if ($aksi === 'rencana_selesai') {
         $h = rgRencanaSelesai($koneksi, $idc, $id, $visit, $kj, ($in['tagih'] ?? '1') === '1');
         if ($h['id_billing']) logTagihan($koneksi, 'tambah', $h['id_billing'], $visit, null, ['billing_item' => $r['tindakan'], 'billing_price' => $r['harga']], 'RME Gigi');
         $log('ubah', $label, 'Rencana perawatan selesai' . ($h['id_billing'] ? ' dan masuk tagihan kunjungan' : ''), ['status' => 'rencana'], ['status' => 'selesai', 'tindakan' => $r['tindakan']]);
         $pesan = $h['id_billing'] ? 'Selesai & masuk tagihan kunjungan (menu Tindakan)' : 'Ditandai selesai';
      } elseif ($aksi === 'rencana_batal') {
         if ($r['status'] !== 'rencana') rgBalas(['status' => 'error', 'message' => 'Hanya rencana yang belum selesai yang bisa dibatalkan.'], 422);
         $st = $koneksi->prepare("UPDATE gigi_rencana SET status = 'batal' WHERE id = ? AND id_customer = ? AND status = 'rencana'");
         $st->bind_param('ii', $id, $idc);
         $st->execute();
         $st->close();
         $log('ubah', $label, 'Rencana perawatan dibatalkan', ['status' => 'rencana'], ['status' => 'batal']);
         $pesan = 'Rencana dibatalkan';
      } else {
         if ($r['status'] === 'selesai' || $r['visit_dibuat'] !== $visit) rgBalas(['status' => 'error', 'message' => 'Hanya rencana yang dibuat di kunjungan ini dan belum selesai yang bisa dihapus. Rencana lama cukup dibatalkan.'], 422);
         $st = $koneksi->prepare("DELETE FROM gigi_rencana WHERE id = ? AND id_customer = ? AND status <> 'selesai'");
         $st->bind_param('ii', $id, $idc);
         $st->execute();
         $st->close();
         $log('hapus', $label, 'Rencana perawatan dihapus', ['tindakan' => $r['tindakan'], 'status' => $r['status']], null);
         $pesan = 'Rencana dihapus';
      }
      rgBalas(['status' => 'success', 'message' => $pesan, 'rencana' => rgRencana($koneksi, $idc, $pasien)]);
   }

   rgBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[rmeGigi] ' . $e->getMessage());
   rgBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   rgBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[rmeGigi] ' . $e->getMessage());
   rgBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
