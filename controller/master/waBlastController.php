<?php
/**
 * WA Blast (module/administrator/wa-blast). Hanya superadmin/administrator. Lihat utility/waBlast.php.
 *  GET  aksi=faskes                 -> daftar faskes + PIC + nomor WA (untuk memilih penerima)
 *  GET  aksi=gateway                -> pengaturan gateway WA (tanpa token)
 *  GET  aksi=riwayat                -> 100 blast terakhir
 *  GET  aksi=detail id              -> blast + daftar target
 *  POST aksi=gateway_simpan         -> simpan gateway (wa_provider, wa_url, wa_number_key, wa_token; token kosong = tidak diubah)
 *  POST aksi=tes tujuan pesan?      -> kirim pesan uji ke satu nomor
 *  POST aksi=buat judul pesan jeda faskes[] manual -> buat blast (status berjalan)
 *  POST aksi=kirim id               -> kirim satu pesan berikutnya (server menjaga jeda)
 *  POST aksi=jeda|lanjut|batal id   -> ubah status
 *  POST aksi=ulang id               -> antrekan ulang nomor yang gagal
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/waBlast.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireRole(['superadmin', 'administrator']);
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? $_SESSION['uid_user'] ?? 'superadmin');
session_write_close();

function wbBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

function wbGatewayAman(array $s): array
{
   return [
      'wa_provider' => $s['wa_provider'],
      'wa_url' => $s['wa_url'],
      'wa_number_key' => $s['wa_number_key'],
      'wa_token_ada' => $s['wa_token'] !== '',
      'provider' => KK_WA_PROVIDER,
   ];
}

/** Gateway siap dipakai? '' bila siap, selain itu alasan. */
function wbGatewaySiap(array $s): string
{
   if (!array_key_exists($s['wa_provider'], KK_WA_PROVIDER)) return 'Penyedia WhatsApp belum dipilih.';
   if ($s['wa_token'] === '') return ($s['wa_provider'] === 'watzap' ? 'API Key' : 'Token') . ' WhatsApp gateway belum diisi.';
   if ($s['wa_provider'] === 'watzap' && trim($s['wa_number_key']) === '') return 'Number Key Watzap belum diisi.';
   if (in_array($s['wa_provider'], ['wablas', 'webhook'], true) && $s['wa_url'] === '') return 'URL gateway belum diisi.';
   return '';
}

$metode = $_SERVER['REQUEST_METHOD'];
$aksi = (string) ($metode === 'POST' ? ($_POST['aksi'] ?? '') : ($_GET['aksi'] ?? ''));
$id = (int) ($metode === 'POST' ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0));

try {
   wbSiapkan($koneksi);

   if ($metode === 'GET') {
      if ($aksi === 'faskes') wbBalas(['success' => true, 'data' => wbDaftarFaskes($koneksi)]);
      if ($aksi === 'gateway') {
         $s = kkSetting($koneksi);
         wbBalas(['success' => true, 'gateway' => wbGatewayAman($s), 'siap' => wbGatewaySiap($s)]);
      }
      if ($aksi === 'riwayat') {
         wbBalas(['success' => true, 'data' => kkBaris($koneksi, "SELECT id, judul, gateway, jeda_detik, total, terkirim, gagal, status, dibuat_oleh, created_at, selesai_at
            FROM wa_blast ORDER BY id DESC LIMIT 100")]);
      }
      if ($aksi === 'detail') {
         $b = wbAmbil($koneksi, $id);
         if (!$b) wbBalas(['success' => false, 'message' => 'Blast tidak ditemukan'], 404);
         $t = kkBaris($koneksi, "SELECT id, id_customer, nama, klinik, nomor, status, keterangan, dikirim_at FROM wa_blast_target WHERE id_blast = ? ORDER BY id", 'i', [$id]);
         wbBalas(['success' => true, 'blast' => $b, 'target' => $t]);
      }
      wbBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
   }

   if ($metode !== 'POST') wbBalas(['success' => false, 'message' => 'Metode tidak diizinkan'], 405);

   if ($aksi === 'gateway_simpan') {
      $lama = kkSetting($koneksi);
      $prov = (string) ($_POST['wa_provider'] ?? '');
      if (!array_key_exists($prov, KK_WA_PROVIDER)) wbBalas(['success' => false, 'message' => 'Penyedia WhatsApp tidak valid'], 422);
      $url = trim((string) ($_POST['wa_url'] ?? ''));
      if ($url !== '' && !preg_match('#^https?://#i', $url)) wbBalas(['success' => false, 'message' => 'URL gateway harus diawali http(s)://'], 422);
      $numKey = trim((string) ($_POST['wa_number_key'] ?? ''));
      if (mb_strlen($numKey) > 100 || mb_strlen($url) > 255) wbBalas(['success' => false, 'message' => 'Isian terlalu panjang'], 422);
      $baru = ['wa_provider' => $prov];
      if (array_key_exists('wa_url', $_POST)) $baru['wa_url'] = $url;                 // field yang tidak dikirim = tidak diubah
      if (array_key_exists('wa_number_key', $_POST)) $baru['wa_number_key'] = $numKey;
      $token = trim((string) ($_POST['wa_token'] ?? ''));
      if ($token !== '') $baru['wa_token'] = $token;
      if (!empty($_POST['hapus_wa_token'])) $baru['wa_token'] = '';
      kkSimpan($koneksi, $baru);
      $catLama = $catBaru = [];
      foreach ($baru as $kunci => $v) {
         if (($lama[$kunci] ?? '') === $v) continue;
         $catLama[$kunci] = $kunci === 'wa_token' ? '***' : ($lama[$kunci] ?? '');
         $catBaru[$kunci] = $kunci === 'wa_token' ? '***' : $v;
      }
      if ($catBaru) logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'kk_setting', 'label' => 'Gateway WhatsApp'], 'Ubah gateway WhatsApp (WA Blast)', $catLama, $catBaru, 0);
      $s = kkSetting($koneksi);
      wbBalas(['success' => true, 'gateway' => wbGatewayAman($s), 'siap' => wbGatewaySiap($s)]);
   }

   if ($aksi === 'tes') {
      $s = kkSetting($koneksi);
      if ($alasan = wbGatewaySiap($s)) wbBalas(['success' => false, 'message' => $alasan]);
      $pesan = trim((string) ($_POST['pesan'] ?? ''));
      $pesan = $pesan !== '' ? wbIsiPesan(mb_substr($pesan, 0, WB_MAKS_PESAN), ['nama' => 'Nama Penerima', 'klinik' => 'Klinik Contoh']) : 'Tes koneksi WhatsApp gateway MediSafe.';
      [$ok, $ket] = kkKirimWa($s, (string) ($_POST['tujuan'] ?? ''), "[UJI COBA]\n\n" . $pesan);
      wbBalas(['success' => $ok, 'message' => $ket]);
   }

   if ($aksi === 'buat') {
      $s = kkSetting($koneksi);
      if ($alasan = wbGatewaySiap($s)) wbBalas(['success' => false, 'message' => $alasan . ' Atur di tab Pengaturan Gateway.']);
      $faskes = array_filter(array_map('intval', (array) ($_POST['faskes'] ?? [])), fn($x) => $x > 0);
      [$bid, $r] = wbBuat($koneksi, (string) ($_POST['judul'] ?? ''), (string) ($_POST['pesan'] ?? ''), (int) ($_POST['jeda'] ?? WB_JEDA_BAWAAN),
         $faskes, (string) ($_POST['manual'] ?? ''), $s['wa_provider'], $oleh);
      logAktivitas($koneksi, 'pengaturan', 'tambah', ['tipe' => 'wa_blast', 'id' => $bid, 'label' => mb_substr((string) $_POST['judul'], 0, 100)],
         'WA Blast dibuat ke ' . $r['total'] . ' nomor lewat ' . (KK_WA_PROVIDER[$s['wa_provider']] ?? $s['wa_provider']), null, $r, 0);
      wbBalas(['success' => true, 'id' => $bid] + $r + ['blast' => wbAmbil($koneksi, $bid)]);
   }

   if ($aksi === 'kirim') {
      $s = kkSetting($koneksi);
      if ($alasan = wbGatewaySiap($s)) wbBalas(['success' => false, 'message' => $alasan]);
      wbBalas(['success' => true] + wbKirimBerikut($koneksi, $id, $s));
   }

   if (in_array($aksi, ['jeda', 'lanjut', 'batal'], true)) {
      $b = wbUbahStatus($koneksi, $id, $aksi);
      if ($aksi === 'batal') logAktivitas($koneksi, 'pengaturan', 'batal', ['tipe' => 'wa_blast', 'id' => $id, 'label' => $b['judul']], 'WA Blast dibatalkan', null, ['terkirim' => $b['terkirim'], 'total' => $b['total']], 0);
      wbBalas(['success' => true, 'blast' => $b]);
   }

   if ($aksi === 'ulang') {
      $n = wbUlangGagal($koneksi, $id);
      wbBalas(['success' => true, 'diulang' => $n, 'blast' => wbAmbil($koneksi, $id)]);
   }

   wbBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[waBlast] ' . $e->getMessage());
   wbBalas(['success' => false, 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   wbBalas(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[waBlast] ' . $e->getMessage());
   wbBalas(['success' => false, 'message' => 'Terjadi kesalahan server.'], 500);
}
