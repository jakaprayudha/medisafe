<?php
/**
 * Status koneksi BPJS per faskes (PCare & Antrean Online) untuk indikator di navbar dan halaman
 * module/admin/bpjs_status. API: controller/master/bpjsStatusController.php.
 *
 * Pemeriksaan memanggil endpoint baca yang ringan (sama dengan tombol "Tes Koneksi" di Setting BPJS):
 *   PCare  : GET {base_url}/{service_name}/dokter/0/1
 *   Antrean: GET {base_url}/{service}/ref/poli/tanggal/{hari ini}
 * Hasil di-cache per faskes (BS_CACHE_DETIK) supaya banyak pengguna tidak membanjiri server BPJS,
 * dan dicatat di bpjs_status_log (riwayat 30 hari) untuk halaman pemeriksaan.
 */

require_once __DIR__ . '/layananBpjs.php';

const BS_CACHE_DETIK = 300;
const BS_TIMEOUT = 12;
const BS_LAYANAN = ['pcare' => 'PCare', 'antrol' => 'Antrean Online'];

function bsSiapTabel(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   $db->query("CREATE TABLE IF NOT EXISTS bpjs_status (
      id_customer INT NOT NULL,
      layanan VARCHAR(10) NOT NULL,
      status VARCHAR(12) NOT NULL,
      kode VARCHAR(10) NULL,
      pesan VARCHAR(500) NULL,
      ms INT NULL,
      dicek_at DATETIME NOT NULL,
      PRIMARY KEY (id_customer, layanan)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $db->query("CREATE TABLE IF NOT EXISTS bpjs_status_log (
      id BIGINT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      layanan VARCHAR(10) NOT NULL,
      status VARCHAR(12) NOT NULL,
      kode VARCHAR(10) NULL,
      pesan VARCHAR(500) NULL,
      ms INT NULL,
      oleh VARCHAR(100) NULL,
      dicek_at DATETIME NOT NULL,
      KEY idx_customer_waktu (id_customer, dicek_at)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** kredensial tiap layanan; null bila belum diatur lengkap */
function bsKredensial(mysqli $db, int $idc): array
{
   $hasil = ['pcare' => null, 'antrol' => null];
   $st = $db->prepare("SELECT base_url, service_name, cons_id, secret_key, user_key, username, password FROM setting_pcare WHERE id_customer = ? LIMIT 1");
   if ($st) {
      $st->bind_param('i', $idc);
      $st->execute();
      $p = $st->get_result()->fetch_assoc();
      $st->close();
      if ($p && $p['base_url'] && $p['cons_id'] && $p['secret_key'] && $p['user_key']) $hasil['pcare'] = $p;
   }
   $st = $db->prepare("SELECT base_url, service, constid, secretkey, userkey FROM setting_antrol WHERE id_customer = ? LIMIT 1");
   if ($st) {
      $st->bind_param('i', $idc);
      $st->execute();
      $a = $st->get_result()->fetch_assoc();
      $st->close();
      if ($a && $a['base_url'] && $a['constid'] && $a['secretkey'] && $a['userkey']) $hasil['antrol'] = $a;
   }
   return $hasil;
}

/**
 * Satu permintaan bertanda tangan ke BPJS. Kembalikan
 * ['status' => ok|lambat|error, 'kode' => kode BPJS / HTTP / curl, 'pesan' => penjelasan, 'ms' => waktu respons]
 */
function bsPanggil(string $url, array $header, string $kunciMeta): array
{
   $t0 = microtime(true);
   $ch = curl_init();
   curl_setopt_array($ch, [
      CURLOPT_URL => $url,
      CURLOPT_HTTPHEADER => $header,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => BS_TIMEOUT,
      CURLOPT_CONNECTTIMEOUT => 8,
      CURLOPT_SSL_VERIFYPEER => false, // sama dengan pemanggilan BPJS yang ada
   ]);
   $body = curl_exec($ch);
   $errno = curl_errno($ch);
   $err = curl_error($ch);
   $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
   curl_close($ch);
   $ms = (int) round((microtime(true) - $t0) * 1000);

   if ($errno) {
      $pesan = match ($errno) {
         CURLE_OPERATION_TIMEDOUT => 'Server BPJS tidak merespons dalam ' . BS_TIMEOUT . ' detik (timeout). Biasanya gangguan di sisi BPJS atau jaringan.',
         CURLE_COULDNT_RESOLVE_HOST => 'Alamat server BPJS tidak ditemukan (DNS). Periksa koneksi internet server / Base URL.',
         CURLE_COULDNT_CONNECT => 'Tidak bisa terhubung ke server BPJS (koneksi ditolak / diblokir).',
         default => 'Gagal terhubung ke server BPJS: ' . $err,
      };
      return ['status' => 'error', 'kode' => 'curl' . $errno, 'pesan' => $pesan, 'ms' => $ms];
   }
   if ($http >= 500) {
      return ['status' => 'error', 'kode' => 'HTTP' . $http, 'pesan' => "Server BPJS sedang gangguan (HTTP $http).", 'ms' => $ms];
   }
   $json = json_decode((string) $body, true);
   $meta = is_array($json) ? ($json[$kunciMeta] ?? $json['metaData'] ?? $json['metadata'] ?? null) : null;
   if (!is_array($meta)) {
      return ['status' => 'error', 'kode' => 'HTTP' . $http, 'pesan' => 'Respons server BPJS tidak dikenali' . ($http ? " (HTTP $http)" : '') . '.', 'ms' => $ms];
   }
   $kode = (string) ($meta['code'] ?? '');
   $msg = trim((string) ($meta['message'] ?? ''));
   // PCare: 200/201 = sukses; Antrean: hanya 200 (201 dipakai untuk penolakan/aturan bisnis)
   if ($kode === '200' || ($kunciMeta === 'metaData' && $kode === '201')) {
      return ['status' => $ms > 5000 ? 'lambat' : 'ok', 'kode' => $kode, 'pesan' => $ms > 5000 ? "Terhubung, tetapi lambat ({$ms} ms)." : 'Terhubung.', 'ms' => $ms];
   }
   // beberapa endpoint referensi menjawab "tidak ada data" (201/204) -> koneksi & kredensial tetap sah
   if ($kode === '204' || preg_match('/tidak ada data|no content|(data|poli|jadwal|referensi)\b.{0,20}tidak (ditemukan|ada)/i', $msg)) {
      return ['status' => 'ok', 'kode' => $kode, 'pesan' => 'Terhubung (tidak ada data referensi hari ini).', 'ms' => $ms];
   }
   $petunjuk = '';
   $kecil = strtolower($msg);
   if ($kode === '401' || str_contains($kecil, 'authentication') || str_contains($kecil, 'unauthorized') || str_contains($kecil, 'signature') || str_contains($kecil, 'user key')) {
      $petunjuk = ' Kemungkinan kredensial (cons id / secret key / user key / user PCare) salah, kedaluwarsa, atau akun PCare terkunci.';
   } elseif (str_contains($kecil, 'timestamp')) {
      $petunjuk = ' Jam server klinik mungkin tidak sinkron.';
   }
   return ['status' => 'error', 'kode' => $kode ?: ('HTTP' . $http), 'pesan' => 'BPJS menolak: ' . ($msg ?: 'tanpa pesan') . '.' . $petunjuk, 'ms' => $ms];
}

function bsTandaTangan(string $consId, string $secret): array
{
   $ts = (string) time();
   return [$ts, base64_encode(hash_hmac('sha256', $consId . '&' . $ts, $secret, true))];
}

function bsCekPcare(array $c): array
{
   [$ts, $sig] = bsTandaTangan($c['cons_id'], $c['secret_key']);
   $url = rtrim($c['base_url'], '/') . '/' . trim((string) $c['service_name'], '/') . '/dokter/0/1';
   return bsPanggil($url, [
      'X-cons-id: ' . $c['cons_id'],
      'X-timestamp: ' . $ts,
      'X-signature: ' . $sig,
      'X-authorization: Basic ' . base64_encode($c['username'] . ':' . $c['password'] . ':095'),
      'user_key: ' . $c['user_key'],
      'Content-Type: application/json; charset=utf-8',
   ], 'metaData');
}

function bsCekAntrol(array $c): array
{
   [$ts, $sig] = bsTandaTangan($c['constid'], $c['secretkey']);
   $url = rtrim($c['base_url'], '/') . '/' . trim((string) $c['service'], '/') . '/ref/poli/tanggal/' . date('Y-m-d');
   return bsPanggil($url, [
      'X-cons-id: ' . $c['constid'],
      'X-timestamp: ' . $ts,
      'X-signature: ' . $sig,
      'user_key: ' . $c['userkey'],
   ], 'metadata');
}

/**
 * Status semua layanan faskes. Hasil tersimpan dipakai bila belum lewat BS_CACHE_DETIK, kecuali $paksa.
 * Pemeriksaan ulang dikunci (GET_LOCK) agar hanya satu permintaan per faskes yang memanggil BPJS.
 */
function bsStatus(mysqli $db, int $idc, bool $paksa = false, string $oleh = ''): array
{
   bsSiapTabel($db);
   if (!bpjsAktif($db, $idc)) return ['dipakai' => false, 'alasan' => 'nonaktif', 'layanan' => []];
   $kred = bsKredensial($db, $idc);
   if (!$kred['pcare'] && !$kred['antrol']) return ['dipakai' => false, 'alasan' => 'belum_diatur', 'layanan' => []];

   $simpan = [];
   $st = $db->prepare("SELECT layanan, status, kode, pesan, ms, dicek_at, TIMESTAMPDIFF(SECOND, dicek_at, NOW()) AS umur FROM bpjs_status WHERE id_customer = ?");
   $st->bind_param('i', $idc);
   $st->execute();
   foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) $simpan[$r['layanan']] = $r;
   $st->close();

   $perluCek = [];
   foreach ($kred as $lay => $c) {
      if (!$c) continue;
      if ($paksa || !isset($simpan[$lay]) || (int) $simpan[$lay]['umur'] >= BS_CACHE_DETIK) $perluCek[] = $lay;
   }
   if ($perluCek) {
      $kunci = 'bpjs_status_' . $idc;
      $r = $db->query("SELECT GET_LOCK('" . $db->real_escape_string($kunci) . "', 0)");
      $dapat = $r && (int) $r->fetch_row()[0] === 1;
      if ($dapat) {
         foreach ($perluCek as $lay) {
            $h = $lay === 'pcare' ? bsCekPcare($kred['pcare']) : bsCekAntrol($kred['antrol']);
            $pesan = mb_substr($h['pesan'], 0, 500);
            $st = $db->prepare("INSERT INTO bpjs_status (id_customer, layanan, status, kode, pesan, ms, dicek_at) VALUES (?,?,?,?,?,?,NOW())
               ON DUPLICATE KEY UPDATE status = VALUES(status), kode = VALUES(kode), pesan = VALUES(pesan), ms = VALUES(ms), dicek_at = NOW()");
            $st->bind_param('issssi', $idc, $lay, $h['status'], $h['kode'], $pesan, $h['ms']);
            $st->execute();
            $st->close();
            $st = $db->prepare("INSERT INTO bpjs_status_log (id_customer, layanan, status, kode, pesan, ms, oleh, dicek_at) VALUES (?,?,?,?,?,?,?,NOW())");
            $olehS = mb_substr($oleh ?: 'otomatis', 0, 100);
            $st->bind_param('issssis', $idc, $lay, $h['status'], $h['kode'], $pesan, $h['ms'], $olehS);
            $st->execute();
            $st->close();
            $simpan[$lay] = ['layanan' => $lay, 'status' => $h['status'], 'kode' => $h['kode'], 'pesan' => $pesan, 'ms' => $h['ms'], 'dicek_at' => date('Y-m-d H:i:s'), 'umur' => 0];
         }
         $db->query("SELECT RELEASE_LOCK('" . $db->real_escape_string($kunci) . "')");
         if (random_int(1, 50) === 1) $db->query("DELETE FROM bpjs_status_log WHERE dicek_at < NOW() - INTERVAL 30 DAY");
      }
   }

   $layanan = [];
   foreach (BS_LAYANAN as $lay => $nama) {
      if (!$kred[$lay]) {
         $layanan[] = ['layanan' => $lay, 'nama' => $nama, 'status' => 'belum_diatur', 'pesan' => 'Kredensial belum diatur.', 'ms' => null, 'kode' => null, 'dicek_at' => null];
         continue;
      }
      $s = $simpan[$lay] ?? null;
      $layanan[] = ['layanan' => $lay, 'nama' => $nama, 'status' => $s['status'] ?? 'memeriksa', 'pesan' => $s['pesan'] ?? 'Sedang diperiksa…',
         'ms' => isset($s['ms']) ? (int) $s['ms'] : null, 'kode' => $s['kode'] ?? null, 'dicek_at' => $s['dicek_at'] ?? null];
   }
   $st = array_column(array_filter($layanan, fn($l) => $l['status'] !== 'belum_diatur'), 'status');
   $ringkas = in_array('error', $st, true) ? 'error' : (in_array('lambat', $st, true) ? 'lambat' : (in_array('memeriksa', $st, true) ? 'memeriksa' : 'ok'));
   return ['dipakai' => true, 'ringkas' => $ringkas, 'layanan' => $layanan];
}
