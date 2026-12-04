<?php
/**
 * TTE cetakan model 2 (QR verifikasi + eKYC, tanpa scan tanda tangan).
 *
 * Setiap terbitan dokumen (mis. bundle klaim) dicatat di cetak_dokumen dengan kode acak (tidak bisa ditebak,
 * beda dengan module/verify/{lab,cpo,dokumen} yang memakai visit_ID). Setiap penandatangan dalam dokumen
 * dicatat di cetak_tte dengan kode sendiri; QR di tempat tanda tangan menunjuk module/verify/verifikasi-tte?k=<kode>
 * (halaman publik: nama berkas harus ada di \$public_pages database/connect.php).
 * Status eKYC penandatangan (tte_ekyc, dicocokkan lewat nama) direkam saat dokumen diterbitkan.
 *
 * Tabel dibuat otomatis (migrations/20261204_cetak_tte.sql).
 */

require_once __DIR__ . '/../module/admin/print/helper_ttd_dokter.php'; // normalisasiNamaDokter()

const TTE_ALFABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar mudah dibaca

function tteSiapkan(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   try {
      $db->query("CREATE TABLE IF NOT EXISTS cetak_dokumen (
         id_dokumen BIGINT AUTO_INCREMENT PRIMARY KEY,
         kode CHAR(20) NOT NULL,
         id_customer INT NOT NULL,
         jenis VARCHAR(50) NOT NULL,
         judul VARCHAR(150) NOT NULL,
         visit_ID VARCHAR(64) NULL,
         nomor_rm VARCHAR(64) NULL,
         nama_pasien VARCHAR(150) NULL,
         jumlah_halaman INT NULL,
         sha256 CHAR(64) NULL,
         uid_user VARCHAR(64) NULL,
         dibuat_oleh VARCHAR(150) NULL,
         dibuat_pada DATETIME NOT NULL,
         selesai_pada DATETIME NULL,
         UNIQUE KEY uk_cetak_dokumen_kode (kode),
         KEY idx_cetak_dokumen_visit (id_customer, visit_ID)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
      $db->query("CREATE TABLE IF NOT EXISTS cetak_tte (
         id_tte BIGINT AUTO_INCREMENT PRIMARY KEY,
         kode CHAR(20) NOT NULL,
         id_dokumen BIGINT NOT NULL,
         id_customer INT NOT NULL,
         uid_user VARCHAR(64) NULL,
         nama VARCHAR(150) NOT NULL,
         peran VARCHAR(80) NULL,
         id_ekyc INT NULL,
         status_ekyc VARCHAR(20) NULL,
         ekyc_verified_at DATETIME NULL,
         dibuat_pada DATETIME NOT NULL,
         UNIQUE KEY uk_cetak_tte_kode (kode),
         UNIQUE KEY uk_cetak_tte_penanda (id_dokumen, nama),
         KEY idx_cetak_tte_dokumen (id_dokumen)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   } catch (Throwable $e) {
      error_log('[cetakTte] ' . $e->getMessage());
   }
}

function tteKodeBaru(): string
{
   $a = TTE_ALFABET;
   $k = '';
   foreach (str_split(random_bytes(20)) as $b) $k .= $a[ord($b) & 31];
   return $k;
}

/** Kode untuk dibaca manusia: XXXXX-XXXXX-XXXXX-XXXXX */
function tteKodeTampil(string $k): string
{
   return implode('-', str_split($k, 5));
}

/** Kode dari input bebas (spasi/tanda hubung/huruf kecil diabaikan); '' bila formatnya salah. */
function tteKodeBersih(string $k): string
{
   $k = strtoupper(preg_replace('/[\s\-]+/', '', $k));
   return preg_match('/^[' . TTE_ALFABET . ']{20}$/', $k) ? $k : '';
}

/** URL dasar aplikasi (http(s)://host/<subfolder>/), dari lokasi skrip yang berjalan di bawah /module/. */
function tteUrlDasar(): string
{
   $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
      || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
   $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
   if (!preg_match('/^[A-Za-z0-9.\-:\[\]]+$/', $host)) $host = 'localhost';
   $skrip = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
   $pos = strpos($skrip, '/module/');
   $sub = $pos === false ? '' : substr($skrip, 0, $pos);
   return ($https ? 'https://' : 'http://') . $host . rtrim($sub, '/') . '/';
}

/** Alamat halaman verifikasi tanpa .php (URL rapi; server memetakan ke verifikasi-tte.php lewat .htaccess / Herd). */
function tteUrlCek(): string
{
   return tteUrlDasar() . 'module/verify/verifikasi-tte';
}

function tteUrlVerifikasi(string $kode): string
{
   return tteUrlCek() . '?k=' . rawurlencode($kode);
}

/** Catat terbitan dokumen baru. Mengembalikan ['id' => int, 'kode' => string] atau null bila gagal. */
function tteDokumenBaru(mysqli $db, int $idc, string $jenis, string $judul, array $info = []): ?array
{
   tteSiapkan($db);
   $sekarang = date('Y-m-d H:i:s');
   $visit = $info['visit_ID'] ?? null;
   $rm = $info['nomor_rm'] ?? null;
   $pasien = $info['nama_pasien'] ?? null;
   $uid = $info['uid_user'] ?? null;
   $oleh = $info['dibuat_oleh'] ?? null;
   for ($coba = 0; $coba < 3; $coba++) {
      $kode = tteKodeBaru();
      try {
         $st = $db->prepare("INSERT INTO cetak_dokumen (kode, id_customer, jenis, judul, visit_ID, nomor_rm, nama_pasien, uid_user, dibuat_oleh, dibuat_pada)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
         if (!$st) return null;
         $st->bind_param('sissssssss', $kode, $idc, $jenis, $judul, $visit, $rm, $pasien, $uid, $oleh, $sekarang);
         $ok = $st->execute();
         $id = (int) $st->insert_id;
         $st->close();
         if ($ok) return ['id' => $id, 'kode' => $kode];
      } catch (Throwable $e) {
         if ((int) $e->getCode() !== 1062) { error_log('[cetakTte] ' . $e->getMessage()); return null; }
      }
   }
   return null;
}

/** Tandai terbitan selesai: jumlah halaman + sidik jari SHA-256 berkas PDF akhir. */
function tteDokumenSelesai(mysqli $db, int $idDok, ?int $halaman, ?string $isiPdf, ?string $judul = null): void
{
   try {
      $hash = $isiPdf !== null ? hash('sha256', $isiPdf) : null; // cetakan HTML (dicetak dari browser) tanpa sidik jari berkas
      $now = date('Y-m-d H:i:s');
      $judul = $judul !== null ? mb_substr(trim($judul), 0, 150) : null;
      $st = $db->prepare("UPDATE cetak_dokumen SET jumlah_halaman = ?, sha256 = ?, selesai_pada = ?, judul = COALESCE(NULLIF(?, ''), judul) WHERE id_dokumen = ?");
      $st->bind_param('isssi', $halaman, $hash, $now, $judul, $idDok);
      $st->execute();
      $st->close();
   } catch (Throwable $e) {
      error_log('[cetakTte] ' . $e->getMessage());
   }
}

/** Data eKYC aktif untuk nama penandatangan (dicocokkan seperti cariTtdDokter: tanpa gelar/titik/spasi). */
function tteCariEkyc(mysqli $db, int $idc, string $nama): ?array
{
   $target = normalisasiNamaDokter($nama);
   if ($target === '') return null;
   try {
      $st = $db->prepare("SELECT id_ekyc, nama, status_verifikasi, verified_at FROM tte_ekyc
         WHERE id_customer = ? AND status = 1 ORDER BY (status_verifikasi = 'terverifikasi') DESC, id_ekyc DESC");
      if (!$st) return null;
      $s = (string) $idc;
      $st->bind_param('s', $s);
      $st->execute();
      $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
   } catch (Throwable $e) {
      return null; // tabel eKYC belum ada
   }
   foreach ($rows as $r) {
      if (normalisasiNamaDokter($r['nama']) === $target) return $r;
   }
   return null;
}

/** Pengguna faskes berdasarkan nama (cocok tanpa gelar) atau berkas tanda tangan. */
function tteCariPengguna(mysqli $db, int $idc, ?string $nama = null, ?string $berkasTtd = null): ?array
{
   try {
      if ($berkasTtd !== null) {
         $st = $db->prepare("SELECT uid_user, fullname, roles FROM ms_users WHERE id_customer = ? AND signature_user = ? LIMIT 1");
         $st->bind_param('is', $idc, $berkasTtd);
         $st->execute();
         $u = $st->get_result()->fetch_assoc();
         $st->close();
         return $u ?: null;
      }
      $target = normalisasiNamaDokter($nama);
      if ($target === '') return null;
      $st = $db->prepare("SELECT uid_user, fullname, roles FROM ms_users WHERE id_customer = ?");
      $st->bind_param('i', $idc);
      $st->execute();
      $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      foreach ($rows as $u) {
         if (normalisasiNamaDokter($u['fullname']) === $target) return $u;
      }
   } catch (Throwable $e) {
      error_log('[cetakTte] ' . $e->getMessage());
   }
   return null;
}

function tteLabelPeran(?string $roles): string
{
   $r = strtolower(trim((string) $roles));
   $peta = ['doctor' => 'Dokter', 'dokter' => 'Dokter', 'nurse' => 'Perawat', 'perawat' => 'Perawat', 'bidan' => 'Bidan',
      'midwife' => 'Bidan', 'laboratorium' => 'Petugas Laboratorium', 'lab' => 'Petugas Laboratorium', 'apoteker' => 'Apoteker',
      'pharmacy' => 'Apoteker', 'farmasi' => 'Apoteker', 'admin' => 'Admin Faskes'];
   return $peta[$r] ?? ($r !== '' ? ucwords($r) : 'Petugas');
}

/**
 * Penandatangan dalam satu terbitan dokumen (dibuat sekali per nama, berikutnya diambil dari cache).
 * $nama wajib; $uid/$peran opsional. Mengembalikan baris cetak_tte + 'url' atau null.
 */
function tteTandaTangan(mysqli $db, array $dok, int $idc, string $nama, ?string $uid = null, ?string $peran = null): ?array
{
   static $cache = [];
   $nama = trim(preg_replace('/\s+/', ' ', $nama));
   if ($nama === '') return null;
   $kunci = $dok['id'] . '|' . (normalisasiNamaDokter($nama) ?: strtolower($nama));
   if (isset($cache[$kunci])) return $cache[$kunci];

   $ek = tteCariEkyc($db, $idc, $nama);
   $idEk = $ek ? (int) $ek['id_ekyc'] : null;
   $stEk = $ek['status_verifikasi'] ?? null;
   $vAt = $ek['verified_at'] ?? null;
   $now = date('Y-m-d H:i:s');
   for ($coba = 0; $coba < 3; $coba++) {
      $kode = tteKodeBaru();
      try {
         $st = $db->prepare("INSERT INTO cetak_tte (kode, id_dokumen, id_customer, uid_user, nama, peran, id_ekyc, status_ekyc, ekyc_verified_at, dibuat_pada)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
         if (!$st) return null;
         $st->bind_param('siisssisss', $kode, $dok['id'], $idc, $uid, $nama, $peran, $idEk, $stEk, $vAt, $now);
         $st->execute();
         $st->close();
         return $cache[$kunci] = ['kode' => $kode, 'nama' => $nama, 'peran' => $peran, 'status_ekyc' => $stEk,
            'ekyc_verified_at' => $vAt, 'dibuat_pada' => $now, 'url' => tteUrlVerifikasi($kode)];
      } catch (Throwable $e) {
         if ((int) $e->getCode() !== 1062) { error_log('[cetakTte] ' . $e->getMessage()); return null; }
         // nama sama dalam dokumen yang sama (beda ejaan gelar) -> pakai baris yang sudah ada
         $st = $db->prepare("SELECT kode, nama, peran, status_ekyc, ekyc_verified_at, dibuat_pada FROM cetak_tte WHERE id_dokumen = ? AND nama = ? LIMIT 1");
         $st->bind_param('is', $dok['id'], $nama);
         $st->execute();
         $ada = $st->get_result()->fetch_assoc();
         $st->close();
         if ($ada) return $cache[$kunci] = $ada + ['url' => tteUrlVerifikasi($ada['kode'])];
      }
   }
   return null;
}

/** Label status eKYC untuk ditampilkan. */
function tteLabelEkyc(?string $status): array
{
   return match ($status) {
      'terverifikasi' => ['Identitas terverifikasi eKYC', 'ok'],
      'ktp_terverifikasi', 'menunggu', 'ktp_menunggu' => ['eKYC dalam proses verifikasi', 'proses'],
      'ditolak' => ['eKYC ditolak', 'tolak'],
      default => ['Belum terdaftar eKYC', 'belum'],
   };
}

/* =============================================================================
 * KONTEKS PENANDATANGANAN (satu terbitan dokumen per request)
 * Dipakai bundle klaim model 2 dan hook cetakan model 2 (utility/cetakModel2.php).
 * ========================================================================== */

/** Set/ambil konteks: ['db' => mysqli, 'dok' => ['id','kode'], 'idc' => int, 'berkas' => [], 'sampah' => []] */
function &tteKonteks(): array
{
   static $k = ['db' => null, 'dok' => null, 'idc' => 0, 'berkas' => [], 'sampah' => []];
   return $k;
}

function tteKonteksMulai(mysqli $db, array $dok, int $idc): void
{
   $k = &tteKonteks();
   $k['db'] = $db;
   $k['dok'] = $dok;
   $k['idc'] = $idc;
   static $daftar = false;
   if (!$daftar) {
      $daftar = true;
      register_shutdown_function('tteBersihkanSementara');
   }
}

/**
 * Penandatangan berdasarkan nama (mis. dokter dari teks kunjungan). Hanya bila nama dikenali sebagai
 * pengguna faskes atau terdaftar eKYC; selain itu null (tanda tangan tidak dibubuhkan).
 */
function tteDariNama(string $nama, ?string $peranDefault = 'Dokter'): ?array
{
   $k = &tteKonteks();
   $nama = trim($nama);
   if ($nama === '' || !$k['dok']) return null;
   $u = tteCariPengguna($k['db'], $k['idc'], $nama);
   if (!$u && !tteCariEkyc($k['db'], $k['idc'], $nama)) return null;
   return tteTandaTangan($k['db'], $k['dok'], $k['idc'], $u['fullname'] ?? $nama, $u['uid_user'] ?? null, $u ? tteLabelPeran($u['roles']) : $peranDefault);
}

/** Penandatangan berdasarkan berkas scan tanda tangan (uploads/ttd_faskes/<berkas>). */
function tteDariBerkas(string $berkas): ?array
{
   $k = &tteKonteks();
   if (!$k['dok']) return null;
   if (array_key_exists($berkas, $k['berkas'])) return $k['berkas'][$berkas];
   $u = tteCariPengguna($k['db'], $k['idc'], null, $berkas);
   return $k['berkas'][$berkas] = $u ? tteTandaTangan($k['db'], $k['dok'], $k['idc'], $u['fullname'], $u['uid_user'], tteLabelPeran($u['roles'])) : null;
}

/**
 * Untuk formulir yang memakai cariTtdDokter(): buat berkas QR sementara uploads/ttd_faskes/tte_<kode>.png
 * (formulir memeriksa file_exists) dan kembalikan nama berkasnya; dihapus otomatis di akhir request.
 * Tag <img>-nya kemudian diganti QR + keterangan oleh tteGantiTtdHtml().
 */
function tteBerkasQr(?array $p): ?string
{
   if (!$p) return null;
   $k = &tteKonteks();
   $berkas = 'tte_' . $p['kode'] . '.png';
   $path = dirname(__DIR__) . '/uploads/ttd_faskes/' . $berkas;
   if (!is_file($path)) {
      require_once dirname(__DIR__) . '/module/admin/print/qr_local.php';
      $uri = qrDataUri($p['url'], 180);
      $png = $uri !== '' ? base64_decode(substr($uri, strpos($uri, ',') + 1)) : '';
      if ($png === '' || @file_put_contents($path, $png) === false) return null;
      $k['sampah'][] = $path;
   }
   $k['berkas'][$berkas] = $p;
   return $berkas;
}

function tteBersihkanSementara(): void
{
   $k = &tteKonteks();
   foreach ($k['sampah'] as $p) if (is_file($p)) @unlink($p);
   $k['sampah'] = [];
}

/**
 * Ganti setiap <img> tanda tangan petugas (uploads/ttd_faskes/<berkas>) dengan QR TTE + keterangan.
 * Tag dibiarkan bila berkas tidak terkait pengguna faskes.
 */
function tteGantiTtdHtml(string $html): string
{
   require_once dirname(__DIR__) . '/module/admin/print/qr_local.php';
   return preg_replace_callback(
      '/<img\b[^>]*?\bsrc\s*=\s*(["\'])[^"\']*?uploads\/ttd_faskes\/([^"\'?#]+)[^"\']*\1[^>]*>/i',
      function ($m) {
         $p = tteDariBerkas(html_entity_decode(rawurldecode($m[2]), ENT_QUOTES));
         if (!$p) return $m[0];
         $stempel = tteStempelUntukImg($p, $m[0]);
         return $stempel !== '' ? $stempel : $m[0];
      },
      $html
   ) ?? $html;
}

/* =============================================================================
 * STEMPEL TTE (tampilan tanda tangan elektronik) — aman untuk browser & dompdf (tabel + gaya inline)
 * ========================================================================== */

function tteWaktuTampil(?string $t): string
{
   if (!$t || !strtotime($t)) return '';
   $b = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
   $s = strtotime($t);
   return date('j', $s) . ' ' . $b[(int) date('n', $s)] . ' ' . date('Y H:i', $s) . ' WIB';
}

/**
 * Kartu TTE (desain sama dengan blok tanda tangan resume medis model 2):
 * QR | "Ditandatangani secara elektronik" + nama + peran + waktu + status eKYC.
 * $lebar null = menyesuaikan isi (untuk kolom tanda tangan formulir).
 */
function tteKartu(array $p, string $peran = '', int $qr = 66, ?int $lebar = 272, bool $kanan = true): string
{
   require_once dirname(__DIR__) . '/module/admin/print/qr_local.php';
   $src = qrDataUri($p['url'], 220);
   $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
   [$lbl, $kls] = tteLabelEkyc($p['status_ekyc'] ?? null);
   $warna = ['ok' => ['#dcfce7', '#166534'], 'proses' => ['#fef9c3', '#854d0e']][$kls] ?? ['#f1f5f9', '#475569'];
   $r = 'border:0 !important;padding:0 !important;background:none;';
   $f = 'font-family:Helvetica,Arial,sans-serif !important;';
   $k = $qr / 66; // skala huruf mengikuti ukuran QR
   $pt = fn(float $v) => round($v * max(.85, $k), 2) . 'pt';
   $peranTampil = $peran !== '' ? $peran : (string) ($p['peran'] ?? '');
   return '<table class="m2-tte-besar" cellpadding="0" cellspacing="0" style="' . ($lebar ? 'width:' . $lebar . 'px !important;' : 'width:auto !important;display:inline-table;')
      . 'border-collapse:separate !important;border:1.2px solid #0f766e !important;border-radius:8px;background:#ffffff;'
      . ($kanan ? 'margin:0 0 0 auto !important;' : 'margin:2px auto !important;') . '">'
      . '<tr><td style="' . $r . 'width:' . ($qr + 8) . 'px;padding:6px 4px 6px 6px !important;vertical-align:middle;">'
      . ($src !== '' ? '<img src="' . $src . '" alt="QR TTE" style="width:' . $qr . 'px;height:' . $qr . 'px;display:block;border:0;max-width:none;">' : '') . '</td>'
      . '<td style="' . $r . 'padding:6px 9px 6px 4px !important;vertical-align:middle;text-align:left;' . $f . '">'
      . '<div style="' . $f . 'font-size:' . $pt(5.6) . ';font-weight:bold;color:#0f766e;letter-spacing:.15px;text-transform:uppercase;white-space:nowrap;line-height:1.3;">Ditandatangani secara elektronik</div>'
      . '<div style="' . $f . 'font-size:' . $pt(9.5) . ';font-weight:bold;color:#111827;margin-top:2px;line-height:1.2;">' . $e($p['nama']) . '</div>'
      . ($peranTampil !== '' ? '<div style="' . $f . 'font-size:' . $pt(7) . ';color:#4b5563;line-height:1.3;">' . $e($peranTampil) . '</div>' : '')
      . '<div style="' . $f . 'font-size:' . $pt(6.5) . ';color:#6b7280;margin-top:1px;line-height:1.3;white-space:nowrap;">' . $e(tteWaktuTampil($p['dibuat_pada'] ?? null)) . '</div>'
      . '<div style="margin-top:3px;line-height:1;"><span style="' . $f . 'display:inline-block;font-size:' . $pt(6.2) . ';font-weight:bold;padding:1px 6px;border-radius:7px;white-space:nowrap;background:' . $warna[0] . ';color:' . $warna[1] . ';">'
      . $e($lbl) . '</span></div>'
      . '</td></tr></table>';
}

/** Stempel besar untuk blok tanda tangan utama (resume, triase). */
function tteStempelBesar(array $p, string $peran = ''): string
{
   return tteKartu($p, $peran, 66, 272, true);
}

/** Stempel pengganti gambar tanda tangan di formulir: desain kartu yang sama, lebar menyesuaikan isi. */
function tteStempelSedang(array $p): string
{
   return tteKartu($p, '', 58, null, false);
}

/**
 * Versi kolom sempit (paraf di tabel CPPT/CPO): kartu tegak dengan gaya sama —
 * QR, label "Ditandatangani elektronik", waktu, status eKYC. Nama tetap ditulis formulir.
 */
function tteStempelParaf(array $p): string
{
   require_once dirname(__DIR__) . '/module/admin/print/qr_local.php';
   $src = qrDataUri($p['url'], 180);
   if ($src === '') return '';
   [$lbl, $kls] = tteLabelEkyc($p['status_ekyc'] ?? null);
   $warna = ['ok' => ['#dcfce7', '#166534'], 'proses' => ['#fef9c3', '#854d0e']][$kls] ?? ['#f1f5f9', '#475569'];
   $lbl = $kls === 'ok' ? 'eKYC ✓' : ($kls === 'proses' ? 'eKYC proses' : 'TTE');
   $r = 'border:0 !important;background:none;text-align:center;';
   $f = 'font-family:Helvetica,Arial,sans-serif !important;';
   $t = tteWaktuTampil($p['dibuat_pada'] ?? null);
   $t = preg_replace('/\s+WIB$/', '', $t);
   return '<table class="m2-tte" cellpadding="0" cellspacing="0" style="display:inline-table;width:auto !important;border-collapse:separate !important;'
      . 'border:1.2px solid #0f766e !important;border-radius:7px;background:#ffffff;margin:2px auto !important;">'
      . '<tr><td style="' . $r . 'padding:4px 5px 1px 5px !important;' . $f . 'font-size:4.8pt;font-weight:bold;color:#0f766e;letter-spacing:.2px;text-transform:uppercase;white-space:nowrap;line-height:1.2;">TTE Elektronik</td></tr>'
      . '<tr><td style="' . $r . 'padding:1px 5px !important;"><img src="' . $src . '" alt="QR TTE" class="m2-tte-qr" style="width:44px;height:44px;display:block;margin:0 auto;border:0;max-width:none;"></td></tr>'
      . '<tr><td style="' . $r . 'padding:1px 5px 0 5px !important;' . $f . 'font-size:4.8pt;color:#6b7280;white-space:nowrap;line-height:1.2;">' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</td></tr>'
      . '<tr><td style="' . $r . 'padding:2px 5px 4px 5px !important;line-height:1;"><span style="' . $f . 'display:inline-block;font-size:5pt;font-weight:bold;padding:1px 5px;border-radius:6px;white-space:nowrap;background:' . $warna[0] . ';color:' . $warna[1] . ';">'
      . str_replace('✓', '<span class="m2-sym">&#10003;</span>', htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8')) . '</span></td></tr></table>';
}

/** Pilih varian stempel untuk tag <img> tanda tangan: kolom paraf -> tegak, selain itu -> kartu. */
function tteStempelUntukImg(array $p, string $tag): string
{
   return preg_match('/paraf|small|kecil|cppt-ttd|ttd-sm|mini/i', $tag) ? tteStempelParaf($p) : tteStempelSedang($p);
}
