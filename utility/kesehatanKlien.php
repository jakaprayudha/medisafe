<?php
/**
 * Monitoring kesehatan klien (superadmin) + pengingat kontrak otomatis ke PIC klinik.
 *
 *  - kkData()            : status tiap faskes -> kunjungan 7/30 hari, kontrak, Satu Sehat (satusehat_log), BPJS (pcare_pendaftaran)
 *  - kkSetting()/kkSimpan : pengaturan pengingat (tabel kk_setting, kunci-nilai). Token/kata sandi tidak pernah dikirim ke browser.
 *  - kkJalankanPengingat(): kirim pengingat H-30/H-7 (dapat diatur) lewat WhatsApp gateway dan/atau email SMTP,
 *                          dicatat di kk_pengingat_log supaya satu tahap tidak terkirim dua kali.
 * Dipakai oleh controller/master/kesehatanKlienController.php dan cron controller/command/pengingat-kontrak.php.
 */

const KK_CACHE_DETIK = 300;
const KK_TREN_MINGGU = 12;
const KK_SETTING_BAWAAN = [
   'aktif' => '0',
   'hari' => '30,7',
   'kanal_wa' => '1',
   'kanal_email' => '1',
   'wa_provider' => 'fonnte',          // fonnte | watzap | wablas | webhook
   'wa_url' => '',                     // wablas: https://<server>.wablas.com ; webhook: URL lengkap
   'wa_token' => '',                   // fonnte/wablas: token device ; watzap: API Key ; webhook: Bearer token
   'wa_number_key' => '',              // watzap: Number Key (menu WhatsApp -> tab API), atau ALL
   'smtp_host' => '',
   'smtp_port' => '587',
   'smtp_secure' => 'tls',             // tls (STARTTLS) | ssl | none
   'smtp_user' => '',
   'smtp_pass' => '',
   'email_dari' => '',
   'email_nama' => 'MediSafe',
   'email_cc' => '',
   'cron_kunci' => '',
   'tpl_wa' => "Yth. {pic},\n\nKontrak layanan MediSafe untuk *{klinik}* akan berakhir dalam *{sisa_hari} hari* (tanggal {tanggal_berakhir}).\n{info_tagihan}\nAgar layanan tidak terputus, mohon hubungi tim MediSafe untuk perpanjangan kontrak.\n\nTerima kasih.\n— Tim MediSafe",
   'tpl_subjek' => 'Pengingat: kontrak MediSafe {klinik} berakhir {sisa_hari} hari lagi',
   'tpl_email' => "Yth. {pic},\n\nKontrak layanan MediSafe untuk {klinik} akan berakhir dalam {sisa_hari} hari, yaitu pada tanggal {tanggal_berakhir}.\n{info_tagihan}\nAgar layanan rekam medis, Satu Sehat dan BPJS tidak terputus, mohon hubungi tim MediSafe untuk perpanjangan kontrak.\n\nTerima kasih.\n\nSalam,\nTim MediSafe",
   // tagihan langganan (utility/tagihanLangganan.php)
   'tagihan_otomatis' => 'draft',      // draft | terbit | 0 (nonaktif)
   'tagihan_ppn' => '0',
   'tagihan_jatuh_tempo' => '14',
   'tagihan_penerbit' => 'MediSafe',
   'tagihan_alamat' => '',
   'tagihan_npwp' => '',
   'tagihan_rekening' => '',
   'tagihan_catatan' => 'Mohon cantumkan nomor invoice pada berita transfer.',
   'tpl_wa_tagihan' => "Yth. {pic},\n\nBerikut tagihan langganan MediSafe untuk *{klinik}*:\n\nNo. invoice: *{invoice}*\nPeriode: {periode}\nTotal: *{total_tagihan}*\nJatuh tempo: {jatuh_tempo}\n\nPembayaran ke:\n{rekening}\n\nTerima kasih.\n— Tim MediSafe",
   'tpl_subjek_tagihan' => 'Invoice {invoice} — Langganan MediSafe {klinik}',
   'tpl_email_tagihan' => "Yth. {pic},\n\nTerlampir invoice langganan MediSafe untuk {klinik}.\n\nNo. invoice : {invoice}\nPeriode     : {periode}\nTotal       : {total_tagihan}\nJatuh tempo : {jatuh_tempo}\n\nPembayaran ke:\n{rekening}\n\nTerima kasih.\n\nSalam,\nTim MediSafe",
];
const KK_RAHASIA = ['wa_token', 'smtp_pass'];
const KK_WA_PROVIDER = ['fonnte' => 'Fonnte', 'watzap' => 'Watzap', 'wablas' => 'Wablas', 'webhook' => 'Webhook'];

/* ===================== tabel & pengaturan ===================== */

function kkSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   $k->query("CREATE TABLE IF NOT EXISTS kk_setting (
      kunci VARCHAR(40) NOT NULL PRIMARY KEY,
      nilai TEXT NULL,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $k->query("CREATE TABLE IF NOT EXISTS kk_pengingat_log (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      contract_end DATE NOT NULL,
      tahap VARCHAR(10) NOT NULL,
      kanal VARCHAR(10) NOT NULL,
      tujuan VARCHAR(150) NOT NULL DEFAULT '',
      status VARCHAR(10) NOT NULL,
      pesan VARCHAR(500) NULL,
      oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_kk_log_klinik (id_customer, contract_end, tahap, kanal),
      KEY idx_kk_log_waktu (created_at)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $siap = true;
}

function kkSetting(mysqli $k): array
{
   kkSiapkan($k);
   $s = KK_SETTING_BAWAAN;
   $r = $k->query("SELECT kunci, nilai FROM kk_setting");
   if ($r) foreach ($r->fetch_all(MYSQLI_ASSOC) as $x) if (array_key_exists($x['kunci'], $s)) $s[$x['kunci']] = (string) $x['nilai'];
   if ($s['cron_kunci'] === '') {
      $s['cron_kunci'] = bin2hex(random_bytes(16));
      kkSimpan($k, ['cron_kunci' => $s['cron_kunci']]);
   }
   return $s;
}

function kkSimpan(mysqli $k, array $nilai): void
{
   kkSiapkan($k);
   $st = $k->prepare("INSERT INTO kk_setting (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)");
   foreach ($nilai as $kunci => $v) {
      if (!array_key_exists($kunci, KK_SETTING_BAWAAN)) continue;
      $v = (string) $v;
      $st->bind_param('ss', $kunci, $v);
      $st->execute();
   }
   $st->close();
}

/** Pengaturan untuk browser: rahasia diganti penanda ada/tidak. */
function kkSettingAman(array $s): array
{
   foreach (KK_RAHASIA as $r) {
      $s[$r . '_ada'] = $s[$r] !== '';
      $s[$r] = '';
   }
   return $s;
}

/** Daftar hari pengingat, mis. "30,7" -> [30, 7] (urut menurun, 0..365). */
function kkHari(string $teks): array
{
   $h = [];
   foreach (preg_split('/[^0-9]+/', $teks) as $x) if ($x !== '' && (int) $x >= 0 && (int) $x <= 365) $h[(int) $x] = true;
   $h = array_keys($h);
   rsort($h);
   return $h ?: [30, 7];
}

/* ===================== data kesehatan ===================== */

function kkAdaTabel(mysqli $k, string $t): bool
{
   $r = $k->query("SHOW TABLES LIKE '" . $k->real_escape_string($t) . "'");
   return $r && $r->num_rows > 0;
}

function kkAdaKolom(mysqli $k, string $t, string $c): bool
{
   $r = $k->query("SHOW COLUMNS FROM `$t` LIKE '" . $k->real_escape_string($c) . "'");
   return $r && $r->num_rows > 0;
}

function kkBaris(mysqli $k, string $sql, string $tipe = '', array $p = []): array
{
   if ($tipe === '') {
      $r = $k->query($sql);
      if (!$r) throw new RuntimeException($k->error);
      return $r->fetch_all(MYSQLI_ASSOC);
   }
   $st = $k->prepare($sql);
   if (!$st) throw new RuntimeException($k->error);
   $st->bind_param($tipe, ...$p);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

/** Normalisasi nomor WA ke 62xxxxxxxx. '' bila tidak valid. */
function kkNomorWa(string $no): string
{
   $no = preg_replace('/\D+/', '', $no);
   if ($no === '') return '';
   if (str_starts_with($no, '0')) $no = '62' . substr($no, 1);
   elseif (str_starts_with($no, '8')) $no = '62' . $no;
   return strlen($no) >= 10 && strlen($no) <= 15 ? $no : '';
}

/**
 * Hitung status kesehatan semua faskes. Hasil di-cache di file sementara KK_CACHE_DETIK detik ($segar=true memaksa ulang).
 * Masalah tiap faskes: [kode, tingkat (kritis|peringatan|info), judul, detail].
 */
function kkData(mysqli $k, bool $segar = false): array
{
   $file = sys_get_temp_dir() . '/medisafe_kesehatan_klien_' . md5(__DIR__) . '.json';
   if (!$segar && is_file($file) && time() - filemtime($file) < KK_CACHE_DETIK) {
      $c = json_decode((string) @file_get_contents($file), true);
      if (is_array($c)) {
         $c['cache_detik'] = time() - filemtime($file);
         return $c;
      }
   }
   $t0 = microtime(true);
   $adaBpjs = kkAdaKolom($k, 'setting_clinic', 'layanan_bpjs');
   $adaSS = kkAdaTabel($k, 'setting_satusehat');
   $klinik = kkBaris($k, "SELECT sc.id_customer, sc.clinic_name, sc.status" . ($adaBpjs ? ", sc.layanan_bpjs" : ", 1 layanan_bpjs") . ",
         mf.faskes_code, mf.faskes_city, mf.pic_name, mf.pic_phone, mf.pic_email, mf.contract_start, mf.contract_end
      FROM setting_clinic sc LEFT JOIN ms_faskes mf ON mf.id_clinic = sc.id
      WHERE sc.status != 99 ORDER BY sc.clinic_name, sc.id_customer");

   // kunjungan: 1x pemindaian pasien_visit
   $kunj = [];
   foreach (kkBaris($k, "SELECT id_customer,
            SUM(visit_date >= CURDATE() - INTERVAL 6 DAY) n7,
            SUM(visit_date >= CURDATE() - INTERVAL 29 DAY) n30,
            MAX(visit_date) akhir
         FROM pasien_visit WHERE COALESCE(visit_status, 0) <> 99 AND visit_date <= CURDATE() GROUP BY id_customer") as $x) {
      $kunj[(string) $x['id_customer']] = $x;
   }

   // tren 12 minggu: minggu ke-0 = 7 hari terakhir (sama dengan kunjungan_7), ke-11 = 78-84 hari lalu
   $tren = [];
   foreach (kkBaris($k, "SELECT id_customer, FLOOR(DATEDIFF(CURDATE(), visit_date) / 7) mg, COUNT(*) n
         FROM pasien_visit WHERE visit_date >= CURDATE() - INTERVAL " . (KK_TREN_MINGGU * 7 - 1) . " DAY AND visit_date <= CURDATE()
           AND COALESCE(visit_status, 0) <> 99 GROUP BY id_customer, mg") as $x) {
      $mg = (int) $x['mg'];
      if ($mg >= 0 && $mg < KK_TREN_MINGGU) $tren[(string) $x['id_customer']][$mg] = (int) $x['n'];
   }

   // BPJS: kunjungan BPJS 7 hari yang tidak punya pendaftaran PCare (lewati 2 jam terakhir: mungkin masih diproses)
   $bpjs = [];
   if (kkAdaTabel($k, 'pcare_pendaftaran')) {
      foreach (kkBaris($k, "SELECT pv.id_customer, COUNT(*) n,
               SUM(NOT EXISTS (SELECT 1 FROM pcare_pendaftaran pp WHERE pp.nomor_visit = pv.visit_ID)) gagal
            FROM pasien_visit pv
            WHERE pv.visit_date >= CURDATE() - INTERVAL 6 DAY AND pv.id_provider = 1 AND COALESCE(pv.visit_status, 0) <> 99
              AND TIMESTAMP(pv.visit_date, COALESCE(pv.visit_time, '00:00:00')) < NOW() - INTERVAL 2 HOUR
            GROUP BY pv.id_customer") as $x) {
         $bpjs[(string) $x['id_customer']] = $x;
      }
   }

   // Satu Sehat: satusehat_log 7 hari via batas id (tabel besar, hanya indeks PK)
   $ss = [];
   $ssTerhubung = [];
   if (kkAdaTabel($k, 'satusehat_log')) {
      $awal = date('Y-m-d 00:00:00', strtotime('-6 days'));
      $b = kkBaris($k, "SELECT id FROM satusehat_log WHERE created_at < ? ORDER BY id DESC LIMIT 1", 's', [$awal]);
      $bid = (int) ($b[0]['id'] ?? 0);
      foreach (kkBaris($k, "SELECT id_customer, SUM(status = 'success') ok, SUM(status = 'error') err, MAX(IF(status = 'success', created_at, NULL)) akhir_ok
            FROM satusehat_log WHERE id > ? GROUP BY id_customer", 'i', [$bid]) as $x) {
         $ss[(string) $x['id_customer']] = $x;
      }
   }
   if ($adaSS) {
      $kolOrg = kkAdaKolom($k, 'setting_satusehat', 'organization_id') ? 'organization_id' : (kkAdaKolom($k, 'setting_satusehat', 'client_id') ? 'client_id' : '');
      foreach (kkBaris($k, "SELECT id_customer" . ($kolOrg ? ", $kolOrg org" : ", 'x' org") . " FROM setting_satusehat") as $x) {
         if (trim((string) $x['org']) !== '') $ssTerhubung[(string) $x['id_customer']] = true;
      }
   }

   // tagihan terbit yang lewat jatuh tempo
   $telat = [];
   if (kkAdaTabel($k, 'tagihan_langganan')) {
      foreach (kkBaris($k, "SELECT id_customer, COUNT(*) n, SUM(total) total, MIN(jatuh_tempo) jt FROM tagihan_langganan
            WHERE status = 'terbit' AND jatuh_tempo < CURDATE() GROUP BY id_customer") as $x) {
         $telat[(string) $x['id_customer']] = $x;
      }
   }

   $hariIni = date('Y-m-d');
   $data = [];
   $sudah = [];
   foreach ($klinik as $x) {
      $idc = (string) $x['id_customer'];
      if (isset($sudah[$idc])) continue;
      $sudah[$idc] = true;
      $aktif = (string) $x['status'] === '1';
      $kv = $kunj[$idc] ?? ['n7' => 0, 'n30' => 0, 'akhir' => null];
      $n7 = (int) $kv['n7'];
      $n30 = (int) $kv['n30'];
      $akhir = (string) ($x['contract_end'] ?? '');
      $akhir = preg_match('/^\d{4}-\d{2}-\d{2}/', $akhir) && !str_starts_with($akhir, '0000') ? substr($akhir, 0, 10) : '';
      $sisa = $akhir === '' ? null : (int) round((strtotime($akhir) - strtotime($hariIni)) / 86400);
      $bp = $bpjs[$idc] ?? ['n' => 0, 'gagal' => 0];
      $sv = $ss[$idc] ?? ['ok' => 0, 'err' => 0, 'akhir_ok' => null];
      $ssOk = (int) $sv['ok'];
      $ssErr = (int) $sv['err'];
      $bpN = (int) $bp['n'];
      $bpGagal = (int) $bp['gagal'];
      $layananBpjs = (int) $x['layanan_bpjs'] === 1;

      // seri mingguan urut lama -> baru
      $seri = [];
      for ($i = KK_TREN_MINGGU - 1; $i >= 0; $i--) $seri[] = $tren[$idc][$i] ?? 0;
      $rata4 = array_sum(array_slice($seri, -4)) / 4;
      $rata8 = array_sum(array_slice($seri, 0, KK_TREN_MINGGU - 4)) / (KK_TREN_MINGGU - 4);
      $perubahan = $rata8 >= 1 ? (int) round(($rata4 - $rata8) / $rata8 * 100) : null; // basis < 1/minggu: persentase tidak bermakna

      $m = [];
      if ($aktif) {
         // kunjungan
         if ($n30 === 0) $m[] = ['sepi_30', 'kritis', 'Tidak ada kunjungan 30 hari', $kv['akhir'] ? 'Kunjungan terakhir ' . $kv['akhir'] : 'Belum pernah ada kunjungan'];
         elseif ($n7 === 0) $m[] = ['sepi_7', 'peringatan', 'Tidak ada kunjungan 7 hari', 'Kunjungan terakhir ' . $kv['akhir']];
         // tren menurun: rata-rata 4 minggu terakhir turun >= 40% dibanding 8 minggu sebelumnya (minimal 5 kunjungan/minggu sebelumnya)
         if ($n30 > 0 && $n7 > 0 && $rata8 >= 5 && $perubahan !== null && $perubahan <= -40) {
            $m[] = ['tren_turun', $perubahan <= -70 ? 'kritis' : 'peringatan', 'Kunjungan turun ' . abs($perubahan) . '%',
               'Rata-rata ' . round($rata4, 1) . '/minggu (4 minggu terakhir) vs ' . round($rata8, 1) . '/minggu sebelumnya'];
         }
         // kontrak
         if ($sisa === null) $m[] = ['kontrak_kosong', 'info', 'Tanggal akhir kontrak belum diisi', 'Isi di Data Faskes agar pengingat bisa dikirim'];
         elseif ($sisa < 0) $m[] = ['kontrak_habis', 'kritis', 'Kontrak sudah berakhir', 'Berakhir ' . $akhir . ' (' . abs($sisa) . ' hari lalu)'];
         elseif ($sisa <= 7) $m[] = ['kontrak_7', 'kritis', 'Kontrak berakhir ' . ($sisa === 0 ? 'hari ini' : $sisa . ' hari lagi'), 'Berakhir ' . $akhir];
         elseif ($sisa <= 30) $m[] = ['kontrak_30', 'peringatan', 'Kontrak berakhir ' . $sisa . ' hari lagi', 'Berakhir ' . $akhir];
         // Satu Sehat
         $ssTot = $ssOk + $ssErr;
         if ($ssErr >= 5 && $ssErr / max(1, $ssTot) >= 0.3) {
            $m[] = ['ss_gagal', $ssErr / max(1, $ssTot) >= 0.8 ? 'kritis' : 'peringatan', 'Pengiriman Satu Sehat banyak gagal',
               number_format($ssErr, 0, ',', '.') . ' gagal dari ' . number_format($ssTot, 0, ',', '.') . ' kiriman (7 hari)'];
         } elseif (isset($ssTerhubung[$idc]) && $n7 > 0 && $ssOk === 0) {
            $m[] = ['ss_diam', 'peringatan', 'Satu Sehat tidak mengirim data', $n7 . ' kunjungan dalam 7 hari, tidak ada kiriman yang sukses'];
         }
         // tagihan
         if (isset($telat[$idc])) {
            $tl = $telat[$idc];
            $hariTelat = (int) round((strtotime($hariIni) - strtotime($tl['jt'])) / 86400);
            $m[] = ['tagihan_telat', $hariTelat > 30 ? 'kritis' : 'peringatan', 'Tagihan lewat jatuh tempo',
               $tl['n'] . ' tagihan, ' . 'Rp ' . number_format((float) $tl['total'], 0, ',', '.') . ' (telat ' . $hariTelat . ' hari)'];
         }
         // BPJS
         if ($layananBpjs && $bpGagal >= 3 && $bpGagal / max(1, $bpN) >= 0.3) {
            $m[] = ['bpjs_gagal', $bpGagal === $bpN ? 'kritis' : 'peringatan', 'Pendaftaran PCare BPJS gagal',
               $bpGagal . ' dari ' . $bpN . ' kunjungan BPJS (7 hari) belum terdaftar di PCare'];
         }
      }
      $tingkat = 'sehat';
      foreach ($m as $z) {
         if ($z[1] === 'kritis') { $tingkat = 'kritis'; break; }
         if ($z[1] === 'peringatan') $tingkat = 'peringatan';
      }
      if (!$aktif) $tingkat = 'nonaktif';
      $data[] = [
         'id' => (int) $idc,
         'nama' => (string) $x['clinic_name'],
         'kode' => (string) $x['faskes_code'],
         'kota' => trim((string) $x['faskes_city']),
         'aktif' => $aktif,
         'bpjs' => $layananBpjs,
         'pic' => trim((string) $x['pic_name']),
         'telp' => trim((string) $x['pic_phone']),
         'email' => trim((string) $x['pic_email']),
         'kontrak_akhir' => $akhir,
         'sisa_hari' => $sisa,
         'kunjungan_7' => $n7,
         'kunjungan_30' => $n30,
         'kunjungan_akhir' => $kv['akhir'],
         'tren' => $seri,
         'tren_persen' => $perubahan,
         'ss_terhubung' => isset($ssTerhubung[$idc]),
         'ss_ok' => $ssOk,
         'ss_gagal' => $ssErr,
         'ss_akhir_ok' => $sv['akhir_ok'],
         'bpjs_kunjungan' => $bpN,
         'bpjs_gagal' => $bpGagal,
         'masalah' => array_map(fn($z) => ['kode' => $z[0], 'tingkat' => $z[1], 'judul' => $z[2], 'detail' => $z[3]], $m),
         'tingkat' => $tingkat,
      ];
   }
   $hasil = ['data' => $data, 'dibuat' => date('Y-m-d H:i:s'), 'waktu_ms' => (int) round((microtime(true) - $t0) * 1000)];
   @file_put_contents($file, json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX);
   $hasil['cache_detik'] = 0;
   return $hasil;
}

/** Ringkasan jumlah faskes per tingkat (untuk lencana menu). */
function kkRingkas(array $data): array
{
   $r = ['kritis' => 0, 'peringatan' => 0, 'sehat' => 0, 'nonaktif' => 0];
   foreach ($data as $d) $r[$d['tingkat']] = ($r[$d['tingkat']] ?? 0) + 1;
   return $r;
}

/* ===================== pengirim ===================== */

function kkHttpPost(string $url, array $header, $body, int $batas = 20): array
{
   $ch = curl_init($url);
   curl_setopt_array($ch, [
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => $body,
      CURLOPT_HTTPHEADER => $header,
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => $batas,
      CURLOPT_CONNECTTIMEOUT => 10,
   ]);
   $res = curl_exec($ch);
   $kode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
   $err = curl_error($ch);
   curl_close($ch);
   return [$kode, $res === false ? '' : (string) $res, $err];
}

/** Kirim WhatsApp. Mengembalikan [berhasil(bool), pesan]. */
function kkKirimWa(array $s, string $nomor, string $pesan): array
{
   $no = kkNomorWa($nomor);
   if ($no === '') return [false, 'Nomor WhatsApp PIC tidak valid'];
   if ($s['wa_token'] === '') return [false, 'Token WhatsApp gateway belum diisi'];
   $prov = $s['wa_provider'];
   if ($prov === 'fonnte') {
      [$kode, $res, $err] = kkHttpPost('https://api.fonnte.com/send', ['Authorization: ' . $s['wa_token']],
         ['target' => $no, 'message' => $pesan, 'countryCode' => '62']);
   } elseif ($prov === 'watzap') {
      // https://api.watzap.id/v1/send_message — HTTP selalu 200; berhasil bila JSON status "200"
      if (trim($s['wa_number_key'] ?? '') === '') return [false, 'Number Key Watzap belum diisi'];
      [$kode, $res, $err] = kkHttpPost('https://api.watzap.id/v1/send_message', ['Content-Type: application/json'],
         json_encode(['api_key' => $s['wa_token'], 'number_key' => trim($s['wa_number_key']), 'phone_no' => $no, 'message' => $pesan], JSON_UNESCAPED_UNICODE));
      if ($err !== '') return [false, 'Koneksi gagal: ' . $err];
      $j = json_decode($res, true);
      $ok = $kode >= 200 && $kode < 300 && is_array($j) && (string) ($j['status'] ?? '') === '200';
      $ket = is_array($j) ? trim((string) ($j['message'] ?? $j['ack'] ?? '')) : '';
      return [$ok, $ok ? 'Terkirim ke ' . $no : 'Gagal' . (is_array($j) && isset($j['status']) && $j['status'] !== false ? ' (' . $j['status'] . ')' : ' (HTTP ' . $kode . ')') . ($ket !== '' ? ': ' . $ket : '')];
   } elseif ($prov === 'wablas') {
      $url = rtrim($s['wa_url'], '/');
      if (!preg_match('#^https://#i', $url)) return [false, 'URL server Wablas belum diisi (https://...)'];
      [$kode, $res, $err] = kkHttpPost($url . '/api/send-message', ['Authorization: ' . $s['wa_token']],
         ['phone' => $no, 'message' => $pesan]);
   } elseif ($prov === 'webhook') {
      if (!preg_match('#^https?://#i', $s['wa_url'])) return [false, 'URL webhook belum diisi'];
      [$kode, $res, $err] = kkHttpPost($s['wa_url'], ['Content-Type: application/json', 'Authorization: Bearer ' . $s['wa_token']],
         json_encode(['phone' => $no, 'message' => $pesan], JSON_UNESCAPED_UNICODE));
   } else {
      return [false, 'Penyedia WhatsApp tidak dikenal'];
   }
   if ($err !== '') return [false, 'Koneksi gagal: ' . $err];
   $j = json_decode($res, true);
   $ok = $kode >= 200 && $kode < 300 && (!is_array($j) || !array_key_exists('status', $j) || $j['status'] === true || $j['status'] === 'success');
   $ket = is_array($j) ? (string) ($j['reason'] ?? $j['message'] ?? $j['detail'] ?? '') : '';
   return [$ok, $ok ? 'Terkirim ke ' . $no : 'Gagal (HTTP ' . $kode . ')' . ($ket !== '' ? ': ' . $ket : '')];
}

/** Klien SMTP minimal (AUTH LOGIN, STARTTLS/SSL). Mengembalikan [berhasil, pesan]. */
function kkKirimEmail(array $s, string $ke, string $subjek, string $isi, ?array $lampiran = null): array
{
   $ke = trim($ke);
   if (!filter_var($ke, FILTER_VALIDATE_EMAIL)) return [false, 'Email PIC tidak valid'];
   if ($s['smtp_host'] === '' || $s['email_dari'] === '') return [false, 'SMTP belum diatur'];
   $secure = $s['smtp_secure'];
   $port = (int) $s['smtp_port'] ?: ($secure === 'ssl' ? 465 : 587);
   $host = ($secure === 'ssl' ? 'ssl://' : '') . $s['smtp_host'];
   $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
   $fp = @stream_socket_client($host . ':' . $port, $eno, $estr, 15, STREAM_CLIENT_CONNECT, $ctx);
   if (!$fp) return [false, 'Tidak bisa terhubung ke SMTP: ' . $estr];
   stream_set_timeout($fp, 20);
   $baca = function () use ($fp): string {
      $r = '';
      while (($l = fgets($fp, 1024)) !== false) {
         $r .= $l;
         if (strlen($l) < 4 || $l[3] === ' ') break;
      }
      return $r;
   };
   $cmd = function (string $c, array $kodeOk) use ($fp, $baca): string {
      if ($c !== '') fwrite($fp, $c . "\r\n");
      $r = $baca();
      if (!in_array((int) substr($r, 0, 3), $kodeOk, true)) throw new RuntimeException(trim($r) ?: 'tidak ada jawaban');
      return $r;
   };
   $cc = array_values(array_filter(array_map('trim', explode(',', $s['email_cc'])), fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
   try {
      $cmd('', [220]);
      $nama = gethostname() ?: 'medisafe';
      $cmd('EHLO ' . $nama, [250]);
      if ($secure === 'tls') {
         $cmd('STARTTLS', [220]);
         if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('STARTTLS gagal');
         $cmd('EHLO ' . $nama, [250]);
      }
      if ($s['smtp_user'] !== '') {
         $cmd('AUTH LOGIN', [334]);
         $cmd(base64_encode($s['smtp_user']), [334]);
         $cmd(base64_encode($s['smtp_pass']), [235]);
      }
      $cmd('MAIL FROM:<' . $s['email_dari'] . '>', [250]);
      foreach (array_merge([$ke], $cc) as $r) $cmd('RCPT TO:<' . $r . '>', [250, 251]);
      $cmd('DATA', [354]);
      $enc = fn($t) => '=?UTF-8?B?' . base64_encode($t) . '?=';
      $h = [
         'Date: ' . date('r'),
         'From: ' . $enc($s['email_nama'] ?: 'MediSafe') . ' <' . $s['email_dari'] . '>',
         'To: <' . $ke . '>',
      ];
      if ($cc) $h[] = 'Cc: ' . implode(', ', array_map(fn($e) => '<' . $e . '>', $cc));
      $h[] = 'Subject: ' . $enc($subjek);
      $h[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (explode('@', $s['email_dari'])[1] ?? 'medisafe') . '>';
      $h[] = 'MIME-Version: 1.0';
      $teks = chunk_split(base64_encode(str_replace(["\r\n", "\r"], "\n", $isi)), 76, "\r\n");
      if ($lampiran) {
         // $lampiran = [nama berkas, isi biner, mime]
         $batas = 'ms_' . bin2hex(random_bytes(10));
         $nama = preg_replace('/[^A-Za-z0-9._-]/', '_', $lampiran[0]);
         $h[] = 'Content-Type: multipart/mixed; boundary="' . $batas . '"';
         $body = "--$batas\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . $teks
            . "--$batas\r\nContent-Type: " . ($lampiran[2] ?? 'application/octet-stream') . "; name=\"$nama\"\r\nContent-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename=\"$nama\"\r\n\r\n" . chunk_split(base64_encode($lampiran[1]), 76, "\r\n") . "--$batas--\r\n";
      } else {
         $h[] = 'Content-Type: text/plain; charset=UTF-8';
         $h[] = 'Content-Transfer-Encoding: base64';
         $body = $teks;
      }
      fwrite($fp, implode("\r\n", $h) . "\r\n\r\n" . $body . "\r\n.\r\n");
      $cmd('', [250]);
      @fwrite($fp, "QUIT\r\n");
      fclose($fp);
      return [true, 'Terkirim ke ' . $ke];
   } catch (Throwable $e) {
      @fclose($fp);
      return [false, 'SMTP: ' . mb_substr($e->getMessage(), 0, 200)];
   }
}

function kkIsiTemplate(string $tpl, array $d, array $tambahan = []): string
{
   $tgl = $d['kontrak_akhir'] !== '' ? date('d-m-Y', strtotime($d['kontrak_akhir'])) : '-';
   $tpl = strtr($tpl, $tambahan + ['{info_tagihan}' => '']);
   return strtr($tpl, [
      '{klinik}' => $d['nama'],
      '{pic}' => $d['pic'] !== '' ? $d['pic'] : 'Bapak/Ibu',
      '{sisa_hari}' => (string) max(0, (int) $d['sisa_hari']),
      '{tanggal_berakhir}' => $tgl,
      '{kode}' => $d['kode'],
   ]);
}

/* ===================== pengingat kontrak ===================== */

function kkSudahTerkirim(mysqli $k, int $idc, string $akhir, string $tahap, string $kanal): bool
{
   $r = kkBaris($k, "SELECT 1 FROM kk_pengingat_log WHERE id_customer = ? AND contract_end = ? AND tahap = ? AND kanal = ? AND status = 'terkirim' LIMIT 1",
      'isss', [$idc, $akhir, $tahap, $kanal]);
   return (bool) $r;
}

function kkCatat(mysqli $k, int $idc, string $akhir, string $tahap, string $kanal, string $tujuan, bool $ok, string $pesan, string $oleh): void
{
   $st = $k->prepare("INSERT INTO kk_pengingat_log (id_customer, contract_end, tahap, kanal, tujuan, status, pesan, oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
   $status = $ok ? 'terkirim' : 'gagal';
   $pesan = mb_substr($pesan, 0, 500);
   $tujuan = mb_substr($tujuan, 0, 150);
   $st->bind_param('isssssss', $idc, $akhir, $tahap, $kanal, $tujuan, $status, $pesan, $oleh);
   $st->execute();
   $st->close();
}

/** Tahap pengingat yang berlaku untuk sisa hari: tahap terkecil H dengan sisa <= H, mis. sisa 25 -> H-30, sisa 5 -> H-7. */
function kkTahap(int $sisa, array $hari): ?string
{
   if ($sisa < 0) return null;
   $pilih = null;
   foreach ($hari as $h) if ($sisa <= $h) $pilih = $h; // $hari urut menurun -> yang terakhir cocok = terkecil
   return $pilih === null ? null : 'H-' . $pilih;
}

/**
 * Jalankan pengingat kontrak.
 *  $opsi: uji (bool, tidak mengirim), abaikan_aktif (bool, untuk pratinjau), id_customer (int, hanya 1 faskes), manual (bool, abaikan jadwal & dedupe), kanal (wa|email|semua), oleh (string)
 * Mengembalikan daftar hasil per faskes/kanal.
 */
function kkJalankanPengingat(mysqli $k, array $opsi = []): array
{
   $s = kkSetting($k);
   $uji = !empty($opsi['uji']);
   $manual = !empty($opsi['manual']);
   $hanya = (int) ($opsi['id_customer'] ?? 0);
   $kanalPilih = $opsi['kanal'] ?? 'semua';
   $oleh = (string) ($opsi['oleh'] ?? 'cron');
   $hari = kkHari($s['hari']);
   $hasil = [];
   $aktif = $s['aktif'] === '1';
   if (!$manual && !$aktif && empty($opsi['abaikan_aktif'])) return ['aktif' => false, 'hasil' => []];

   require_once __DIR__ . '/tagihanLangganan.php';
   $data = kkData($k, true)['data'];
   foreach ($data as $d) {
      if ($hanya && $d['id'] !== $hanya) continue;
      if (!$d['aktif'] || $d['kontrak_akhir'] === '' || $d['sisa_hari'] === null) {
         if ($hanya) $hasil[] = ['id' => $d['id'], 'nama' => $d['nama'], 'kanal' => '-', 'status' => 'lewati', 'pesan' => 'Faskes nonaktif atau tanggal kontrak kosong'];
         continue;
      }
      $tahap = $manual ? 'manual' : kkTahap((int) $d['sisa_hari'], $hari);
      if ($tahap === null) continue;
      // tagihan: buat otomatis periode berikutnya (bila diaktifkan) lalu sertakan tagihan terbit yang belum dibayar
      $tagihan = null;
      $tambahan = [];
      $lampiran = null;
      try {
         if (!$uji) tgOtomatisPeriodeBerikut($k, $d['id'], $oleh);
         $tagihan = tgTerbuka($k, $d['id']);
         if ($tagihan) {
            $tambahan = tgVariabel($tagihan, $s);
            $tambahan['{info_tagihan}'] = "\nTagihan perpanjangan: {$tagihan['nomor']} sebesar " . tgRupiah($tagihan['total']) . ', jatuh tempo ' . tgTanggal($tagihan['jatuh_tempo']) . '.'
               . ($s['tagihan_rekening'] !== '' ? "\nPembayaran ke:\n" . trim($s['tagihan_rekening']) : '') . "\n";
         }
      } catch (Throwable $e) {
         error_log('[pengingat] tagihan ' . $d['id'] . ': ' . $e->getMessage());
      }
      $kanal = [];
      if (($kanalPilih === 'semua' || $kanalPilih === 'wa') && ($manual || $s['kanal_wa'] === '1')) $kanal['wa'] = $d['telp'];
      if (($kanalPilih === 'semua' || $kanalPilih === 'email') && ($manual || $s['kanal_email'] === '1')) $kanal['email'] = $d['email'];
      foreach ($kanal as $kn => $tujuan) {
         $baris = ['id' => $d['id'], 'nama' => $d['nama'], 'tahap' => $tahap, 'sisa_hari' => $d['sisa_hari'], 'kanal' => $kn, 'tujuan' => $tujuan];
         if (trim($tujuan) === '') { $hasil[] = $baris + ['status' => 'lewati', 'pesan' => $kn === 'wa' ? 'Nomor HP PIC kosong' : 'Email PIC kosong']; continue; }
         if (!$manual && kkSudahTerkirim($k, $d['id'], $d['kontrak_akhir'], $tahap, $kn)) { $hasil[] = $baris + ['status' => 'sudah', 'pesan' => 'Sudah terkirim sebelumnya']; continue; }
         if ($uji) { $hasil[] = $baris + ['status' => 'akan', 'pesan' => 'Akan dikirim' . ($tagihan ? ' + tagihan ' . $tagihan['nomor'] : '')]; continue; }
         if ($kn === 'email' && $tagihan && $lampiran === null) {
            $pdf = tgPdf($tagihan, tgKlinik($k, $d['id']) ?? [], $s);
            $lampiran = $pdf ? [tgNamaBerkas($tagihan), $pdf, 'application/pdf'] : false;
         }
         [$ok, $pesan] = $kn === 'wa'
            ? kkKirimWa($s, $tujuan, kkIsiTemplate($s['tpl_wa'], $d, $tambahan))
            : kkKirimEmail($s, $tujuan, kkIsiTemplate($s['tpl_subjek'], $d, $tambahan), kkIsiTemplate($s['tpl_email'], $d, $tambahan), $lampiran ?: null);
         if ($ok && $tagihan) $pesan .= ' (+ ' . $tagihan['nomor'] . ')';
         kkCatat($k, $d['id'], $d['kontrak_akhir'], $tahap, $kn, $tujuan, $ok, $pesan, $oleh);
         $hasil[] = $baris + ['status' => $ok ? 'terkirim' : 'gagal', 'pesan' => $pesan];
      }
   }
   return ['aktif' => $aktif, 'hasil' => $hasil];
}
