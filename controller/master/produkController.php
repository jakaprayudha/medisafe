<?php
/**
 * Produk & harga MediSafe (superadmin / administrator) — lihat utility/produkHarga.php.
 *  GET  aksi=daftar                         -> produk (lini) + jumlah faskes + paket harga
 *  POST aksi=simpan id(0=baru) lini nama_paket periode(bulan|tahun|sekali) harga keterangan aktif urutan
 *  POST aksi=hapus id
 *  GET  aksi=faskes lini                    -> faskes nyata yang memakai produk ini + akun user aktifnya (untuk "Buka aplikasi")
 *  POST aksi=demo lini                      -> (superadmin) siapkan faskes demo produk (utility/produkDemo.php) lalu masuk sebagai admin demo
 *  POST aksi=masuk lini uid_user            -> (superadmin) masuk sebagai user faskes yang memakai produk ini
 * Masuk memakai utility/sesiSwitch.php (sama dengan "masuk sebagai" di navbar): tercatat di log & audit akses, kembali lewat navbar.
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/produkHarga.php';
require_once __DIR__ . '/../../utility/produkDemo.php';
require_once __DIR__ . '/../../utility/sesiSwitch.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function phBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

requireRole(['superadmin', 'administrator']);
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
$superadmin = ($_SESSION['roles'] ?? '') === 'superadmin' && !isset($_SESSION['switch_dari']);
$aksi = (string) ($_REQUEST['aksi'] ?? 'daftar');
$pindah = $_SERVER['REQUEST_METHOD'] === 'POST' && in_array($aksi, ['demo', 'masuk'], true);
if (!$pindah) session_write_close();   // demo / masuk mengubah session

try {
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      if ($aksi === 'daftar') phBalas(['status' => 'success', 'data' => phProduk($koneksi), 'periode' => PH_PERIODE, 'boleh_masuk' => $superadmin]);
      if ($aksi === 'faskes') {
         $lini = (string) ($_GET['lini'] ?? '');
         if (!isset(LP_DAFTAR[$lini])) throw new RuntimeException('Produk ini belum bisa dibuka (masih dalam pengembangan).');
         lpSiapkanKolom($koneksi);
         phSiapkan($koneksi);
         $fk = [];
         // lini_produk tidak dikenal / kosong dihitung klinik (lpNormal)
         $syaratLini = $lini === LP_KLINIK ? "(sc.lini_produk = ? OR sc.lini_produk IS NULL OR sc.lini_produk NOT IN ('" . implode("','", array_keys(LP_DAFTAR)) . "'))" : 'sc.lini_produk = ?';
         foreach (phQ($koneksi, "SELECT sc.id_customer, MIN(sc.clinic_name) clinic_name, MAX(COALESCE(sc.status, 1) = 1) aktif FROM setting_clinic sc
               WHERE COALESCE(sc.status, 1) <> 99 AND $syaratLini AND sc.id_customer NOT IN (SELECT id_customer FROM produk_demo)
               GROUP BY sc.id_customer ORDER BY clinic_name LIMIT 300", 's', [$lini]) as $r) {
            $fk[(int) $r['id_customer']] = ['id_customer' => (int) $r['id_customer'], 'nama' => $r['clinic_name'], 'aktif' => (int) $r['aktif'], 'user' => []];
         }
         if ($fk) {
            $ids = implode(',', array_keys($fk));   // angka hasil cast (int)
            foreach (phQ($koneksi, "SELECT uid_user, fullname, username, roles, id_customer FROM ms_users
                  WHERE id_customer IN ($ids) AND status = '1' AND roles NOT IN ('superadmin', 'administrator')
                  ORDER BY roles <> 'admin', roles <> 'dokter', fullname") as $u) {
               $fk[(int) $u['id_customer']]['user'][] = ['uid_user' => $u['uid_user'], 'nama' => $u['fullname'], 'username' => $u['username'], 'roles' => $u['roles']];
            }
         }
         phBalas(['status' => 'success', 'data' => array_values($fk), 'demo' => pdAmbil($koneksi, $lini) ? true : false]);
      }
      phBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') phBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   $ringkas = fn(?array $p) => $p ? ['produk' => phNama($p['lini']), 'nama_paket' => $p['nama_paket'], 'periode' => $p['periode'], 'harga' => (float) $p['harga'],
      'keterangan' => $p['keterangan'], 'aktif' => (int) $p['aktif'], 'urutan' => (int) $p['urutan']] : null;
   if ($aksi === 'simpan') {
      $id = (int) ($_POST['id'] ?? 0);
      $lama = $id > 0 ? phHargaAmbil($koneksi, $id) : null;
      $id = phHargaSimpan($koneksi, $_POST, $oleh);
      $baru = phHargaAmbil($koneksi, $id);
      logAktivitas($koneksi, 'pengaturan', $lama ? 'ubah' : 'tambah', ['tipe' => 'produk_harga', 'id' => $id, 'label' => phNama($baru['lini']) . ' · ' . $baru['nama_paket']],
         $lama ? 'Harga produk diubah' : 'Paket harga produk ditambahkan', $ringkas($lama), $ringkas($baru));
      phBalas(['status' => 'success', 'message' => $lama ? 'Harga diperbarui' : 'Paket harga ditambahkan', 'data' => phProduk($koneksi)]);
   }
   if ($pindah) {
      if (!$superadmin) phBalas(['status' => 'error', 'message' => 'Hanya superadmin yang bisa membuka aplikasi faskes.'], 403);
      $lini = (string) ($_POST['lini'] ?? '');
      if (!isset(LP_DAFTAR[$lini])) throw new RuntimeException('Produk ini belum bisa dibuka (masih dalam pengembangan).');
      $produk = phNama($lini);
      if ($aksi === 'demo') {
         [$d, $baru, $poli] = pdSiapkan($koneksi, $lini, $oleh);
         if ($baru) {
            logAktivitas($koneksi, 'pengaturan', 'tambah', ['tipe' => 'faskes', 'id' => (int) $d['id_customer'], 'label' => 'Faskes demo · ' . $produk],
               'Faskes demo produk disiapkan untuk Buka aplikasi', null, ['lini' => $lini, 'id_customer' => (int) $d['id_customer'], 'username' => $d['username']], (int) $d['id_customer']);
         }
         if ((string) ($d['status'] ?? '1') !== '1') throw new RuntimeException('Akun admin faskes demo nonaktif.');
         suMasuk($koneksi, $d, 'controller/master/produkController.php', 'Buka aplikasi ' . $produk . ' (demo)');
         phBalas(['status' => 'success', 'message' => ($baru ? 'Faskes demo ' . $produk . ' dibuat. ' : '') . 'Pasien contoh terdaftar hari ini di ' . implode(', ', $poli) . '.',
            'redirect' => 'module/doctor/pemeriksaan']);
      }
      $uid = trim((string) ($_POST['uid_user'] ?? ''));
      $u = phQ($koneksi, "SELECT uid_user, username, fullname, roles, id_customer, status, kdDokter FROM ms_users WHERE uid_user = ? AND status = '1' LIMIT 1", 's', [$uid])[0] ?? null;
      if (!$u) phBalas(['status' => 'error', 'message' => 'User tidak ditemukan / nonaktif.'], 404);
      if (in_array($u['roles'], ['superadmin', 'administrator'], true)) phBalas(['status' => 'error', 'message' => 'Tidak boleh masuk sebagai akun ' . $u['roles'] . '.'], 403);
      $idc = (int) $u['id_customer'];
      if (lpBaca($koneksi, $idc) !== $lini) phBalas(['status' => 'error', 'message' => 'User ini bukan dari faskes ' . $produk . '.'], 422);
      if (!phQ($koneksi, "SELECT 1 x FROM setting_clinic WHERE id_customer = ? AND COALESCE(status, 1) <> 99 LIMIT 1", 'i', [$idc])) phBalas(['status' => 'error', 'message' => 'Faskes sudah dihapus.'], 422);
      suMasuk($koneksi, $u, 'controller/master/produkController.php', 'Buka aplikasi ' . $produk);
      phBalas(['status' => 'success', 'message' => 'Masuk sebagai ' . $u['fullname'], 'redirect' => 'module/admin']);
   }
   if ($aksi === 'hapus') {
      $p = phHargaHapus($koneksi, (int) ($_POST['id'] ?? 0));
      logAktivitas($koneksi, 'pengaturan', 'hapus', ['tipe' => 'produk_harga', 'id' => (int) $p['id'], 'label' => phNama($p['lini']) . ' · ' . $p['nama_paket']],
         'Paket harga produk dihapus', $ringkas($p), null);
      phBalas(['status' => 'success', 'message' => 'Paket harga dihapus', 'data' => phProduk($koneksi)]);
   }
   phBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   // HTTP 200 + status error: server produksi mengganti isi respons 500 dengan halaman HTML, pesan JSON jadi tidak terbaca
   error_log('[produk] ' . $aksi . ': ' . $e->getMessage());
   phBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database (' . $e->getCode() . ').']);
} catch (RuntimeException $e) {
   phBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[produk] ' . $aksi . ': ' . $e->getMessage());
   phBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.']);
}
