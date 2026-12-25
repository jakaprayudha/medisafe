<?php
/**
 * RME Estetika (produk Klinik Kecantikan) — lihat utility/kecantikan.php. Semua aksi per kunjungan (no = visit_ID).
 *  GET  aksi=data no                    -> treatment kunjungan ini, riwayat, paket pasien, paket dijual, foto, opsi
 *  GET  aksi=foto no id                 -> isi file foto (milik pasien kunjungan ini)
 *  POST aksi=simpan_treatment no ...    -> fitzpatrick tipe_kulit keluhan[] area[] tindakan produk_dosis reaksi saran catatan kontrol terapis
 *  POST aksi=jual_paket no id_paket     -> paket pasien + 1 baris tagihan kunjungan
 *  POST aksi=batal_paket no id          -> batalkan penjualan (belum dipakai, belum lunas) + hapus baris tagihan
 *  POST aksi=pakai_sesi no id terapis catatan / aksi=batal_sesi no id
 *  POST aksi=unggah_foto no jenis area keterangan foto(file) / aksi=hapus_foto no id
 * Hanya untuk faskes produk Klinik Kecantikan (403 BUKAN_KLINIK_KECANTIKAN).
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/kecantikan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function reBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) reBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if (!in_array($peran, ['dokter', 'perawat', 'bidan', 'admin'], true)) reBalas(['status' => 'error', 'message' => 'Peran Anda tidak boleh membuka RME Estetika.'], 403);
lpWajibKecantikanJson($koneksi, $idc);

$metode = $_SERVER['REQUEST_METHOD'];
if ($metode === 'POST' && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
   reBalas(['status' => 'error', 'message' => 'Ukuran foto melebihi batas unggah server.'], 413);
}
$in = $metode === 'POST' ? $_POST : $_GET;
$aksi = (string) ($in['aksi'] ?? '');
$visit = trim((string) ($in['no'] ?? ''));

try {
   ksSiapkan($koneksi);
   $kj = $visit !== '' ? ksKunjungan($koneksi, $visit, $idc) : null;
   if (!$kj) reBalas(['status' => 'error', 'message' => 'Kunjungan tidak ditemukan untuk faskes ini.'], 404);
   $pasien = (string) $kj['id_patient'];
   $batal = (int) $kj['visit_status'] === 99;
   $tgl = substr((string) $kj['visit_date'], 0, 10);
   $log = fn(string $a, string $label, string $ket, ?array $lama, ?array $baru) =>
      logAktivitas($koneksi, 'klinis', $a, ['tipe' => 'rme_estetika', 'label' => $label, 'visit_ID' => $visit], $ket, $lama, $baru);

   if ($metode === 'GET') {
      if ($aksi === 'foto') {
         $f = ksFotoAmbil($koneksi, $idc, (int) ($in['id'] ?? 0));
         if (!$f || (string) $f['id_patient'] !== $pasien) { http_response_code(404); exit('Foto tidak ditemukan.'); }
         ksFotoKirim($f);
      }
      if ($aksi !== 'data') reBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
      $t = ksAmbilTreatment($koneksi, $idc, $visit);
      $terapis = array_values(array_unique(array_filter(array_merge(
         array_column(ksQ($koneksi, "SELECT fullname FROM ms_users WHERE id_customer = ? AND COALESCE(status, 1) = 1 AND roles IN ('dokter','perawat','bidan','admin') ORDER BY fullname", 'i', [$idc]), 'fullname'),
         array_column(ksQ($koneksi, "SELECT doctor_name FROM ms_doctor WHERE id_customer = ? AND COALESCE(doctor_status, 1) = 1 ORDER BY doctor_name", 'i', [$idc]), 'doctor_name')
      ))));
      reBalas([
         'status' => 'success',
         'kunjungan' => ['visit_ID' => $visit, 'tanggal' => $tgl, 'lunas' => (int) $kj['status_bayar'] === 1, 'batal' => $batal],
         'treatment' => $t ? $t['data'] + ['terapis' => (string) $t['terapis']] : null,
         'riwayat' => array_values(array_filter(ksRiwayat($koneksi, $idc, $pasien), fn($r) => $r['visit_ID'] !== $visit)),
         'paket_pasien' => ksPaketPasien($koneksi, $idc, $pasien, $tgl),
         'paket_dijual' => array_map(fn($p) => ['id' => (int) $p['id'], 'nama' => $p['nama'], 'jumlah_sesi' => (int) $p['jumlah_sesi'], 'harga' => (int) $p['harga'], 'masa_hari' => (int) $p['masa_hari']], ksPaketDaftar($koneksi, $idc, true)),
         'foto' => ksFotoDaftar($koneksi, $idc, $pasien),
         'terapis' => $terapis,
         'opsi' => ['fitzpatrick' => KS_FITZPATRICK, 'tipe_kulit' => KS_TIPE_KULIT, 'keluhan' => KS_KELUHAN, 'area' => KS_AREA, 'foto_jenis' => KS_FOTO_JENIS],
      ]);
   }

   if ($metode !== 'POST') reBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   if ($batal) reBalas(['status' => 'error', 'message' => 'Kunjungan sudah dibatalkan, RME Estetika tidak bisa diubah.'], 422);
   $paket = fn() => ksPaketPasien($koneksi, $idc, $pasien, $tgl);

   switch ($aksi) {
      case 'simpan_treatment':
         $lama = ksAmbilTreatment($koneksi, $idc, $visit);
         $r = ksSimpanTreatment($koneksi, $idc, $visit, $pasien, $in, $oleh);
         $log($lama ? 'ubah' : 'tambah', 'RME Estetika', 'Catatan treatment disimpan', $lama ? $lama['data'] + ['terapis' => $lama['terapis']] : null, $r['data'] + ['terapis' => $r['terapis']]);
         reBalas(['status' => 'success', 'message' => 'Catatan treatment disimpan', 'treatment' => $r['data'] + ['terapis' => $r['terapis']]]);
      case 'jual_paket':
         $h = ksJualPaket($koneksi, $idc, $visit, $kj, (int) ($in['id_paket'] ?? 0), $oleh);
         if ($h['id_billing']) logTagihan($koneksi, 'tambah', $h['id_billing'], $visit, null,
            ['billing_item' => 'Paket ' . $h['paket']['nama'], 'billing_category' => KS_KATEGORI_BILLING, 'billing_price' => (int) $h['paket']['harga'], 'billing_qty' => 1], 'Paket treatment');
         $log('tambah', 'Paket ' . $h['paket']['nama'], 'Paket treatment dijual' . ($h['id_billing'] ? ' dan masuk tagihan kunjungan' : ''), null,
            ['paket' => $h['paket']['nama'], 'sesi' => (int) $h['paket']['jumlah_sesi'], 'harga' => (int) $h['paket']['harga']]);
         reBalas(['status' => 'success', 'message' => $h['id_billing'] ? 'Paket dijual & masuk tagihan kunjungan' : 'Paket ditambahkan', 'paket_pasien' => $paket()]);
      case 'batal_paket':
         $id = (int) ($in['id'] ?? 0);
         $cek = ksPaketPasienAmbil($koneksi, $idc, $id);
         if (!$cek || (string) $cek['id_patient'] !== $pasien) throw new RuntimeException('Paket tidak ditemukan untuk pasien ini.');
         $h = ksBatalPaket($koneksi, $idc, $id);
         if ($h['billing']) logTagihan($koneksi, 'hapus', (int) $h['billing']['id_billing'], (string) $h['billing']['id_visit'], $h['billing'], null, 'Batal paket treatment');
         $log('ubah', 'Paket ' . $h['paket']['nama'], 'Penjualan paket dibatalkan', ['status' => 'aktif'], ['status' => 'batal']);
         reBalas(['status' => 'success', 'message' => 'Penjualan paket dibatalkan' . ($h['billing'] ? ' & baris tagihan dihapus' : ''), 'paket_pasien' => $paket()]);
      case 'pakai_sesi':
         $id = (int) ($in['id'] ?? 0);
         ksPakaiSesi($koneksi, $idc, $visit, $kj, $id, (string) ($in['terapis'] ?? ''), (string) ($in['catatan'] ?? ''), $oleh);
         $pp = ksPaketPasienAmbil($koneksi, $idc, $id);
         $log('tambah', 'Sesi paket ' . $pp['nama'], 'Sesi paket dipakai (sisa ' . $pp['sisa_sesi'] . ')', null, ['terapis' => trim((string) ($in['terapis'] ?? ''))]);
         reBalas(['status' => 'success', 'message' => 'Sesi dipakai, sisa ' . $pp['sisa_sesi'] . ' sesi', 'paket_pasien' => $paket()]);
      case 'batal_sesi':
         $s = ksBatalSesi($koneksi, $idc, $visit, (int) ($in['id'] ?? 0));
         $log('hapus', 'Sesi paket', 'Pemakaian sesi dibatalkan', ['terapis' => $s['terapis']], null);
         reBalas(['status' => 'success', 'message' => 'Pemakaian sesi dibatalkan', 'paket_pasien' => $paket()]);
      case 'unggah_foto':
         $id = ksFotoUnggah($koneksi, $idc, $visit, $pasien, $_FILES['foto'] ?? null, $in, $oleh);
         $log('tambah', 'Foto ' . ($in['jenis'] ?? ''), 'Foto treatment diunggah', null, ['jenis' => $in['jenis'] ?? '', 'area' => $in['area'] ?? '']);
         reBalas(['status' => 'success', 'message' => 'Foto diunggah', 'foto' => ksFotoDaftar($koneksi, $idc, $pasien)]);
      case 'hapus_foto':
         $f = ksFotoHapus($koneksi, $idc, $visit, (int) ($in['id'] ?? 0));
         $log('hapus', 'Foto ' . $f['jenis'], 'Foto treatment dihapus', ['jenis' => $f['jenis'], 'area' => $f['area']], null);
         reBalas(['status' => 'success', 'message' => 'Foto dihapus', 'foto' => ksFotoDaftar($koneksi, $idc, $pasien)]);
   }
   reBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[rmeEstetika] ' . $e->getMessage());
   reBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   reBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[rmeEstetika] ' . $e->getMessage());
   reBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
