<?php
/**
 * Modul HRD (web): data pegawai, jadwal shift, absensi mandiri, cuti/izin, penggajian sederhana.
 *
 * Halaman kelola  : module/admin/hrd_*.php (role admin & hrd; superadmin/administrator ikut bisa)
 * Halaman pegawai : module/admin/hrd_saya.php (semua role yang akunnya ditautkan ke data pegawai)
 * API             : controller/hrd/hrdController.php
 * Tabel dibuat otomatis (sama dengan migrations/20261211_hrd.sql).
 */

const HRD_ROLE_KELOLA = ['admin', 'hrd', 'superadmin', 'administrator'];
const HRD_STATUS_KERJA = ['tetap' => 'Tetap', 'kontrak' => 'Kontrak', 'honorer' => 'Honorer', 'magang' => 'Magang/PKL', 'mitra' => 'Mitra'];
const HRD_JENIS_CUTI = ['cuti_tahunan' => 'Cuti tahunan', 'cuti_khusus' => 'Cuti khusus', 'izin' => 'Izin', 'sakit' => 'Sakit'];
const HRD_STATUS_ABSEN = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'cuti' => 'Cuti', 'alpa' => 'Alpa', 'libur' => 'Libur'];
/** pengajuan pegawai selain cuti (tabel hrd_pengajuan) */
const HRD_JENIS_PENGAJUAN = ['koreksi' => 'Koreksi absensi', 'lembur' => 'Lembur'];
/** absen pulang masih boleh menutup absen masuk sampai sekian jam (shift malam lewat tengah malam) */
const HRD_JAM_BUKA_MAKS = 20;

function hrdSiapTabel(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   $sql = [
      "CREATE TABLE IF NOT EXISTS hrd_pegawai (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_user INT NULL,
         nip VARCHAR(40) NULL,
         nama VARCHAR(120) NOT NULL,
         nik VARCHAR(20) NULL,
         jk CHAR(1) NULL,
         tempat_lahir VARCHAR(80) NULL,
         tgl_lahir DATE NULL,
         alamat VARCHAR(255) NULL,
         telp VARCHAR(30) NULL,
         email VARCHAR(120) NULL,
         jabatan VARCHAR(80) NULL,
         unit VARCHAR(80) NULL,
         status_kerja VARCHAR(20) NOT NULL DEFAULT 'tetap',
         tgl_masuk DATE NULL,
         tgl_keluar DATE NULL,
         no_str VARCHAR(60) NULL,
         str_berlaku DATE NULL,
         no_sip VARCHAR(60) NULL,
         sip_berlaku DATE NULL,
         bank VARCHAR(60) NULL,
         no_rekening VARCHAR(40) NULL,
         gaji_pokok BIGINT NOT NULL DEFAULT 0,
         kuota_cuti INT NOT NULL DEFAULT 12,
         aktif TINYINT(1) NOT NULL DEFAULT 1,
         created_by VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         updated_at DATETIME NULL,
         KEY idx_customer (id_customer, aktif),
         KEY idx_user (id_user)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_komponen (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         jenis VARCHAR(10) NOT NULL,
         nama VARCHAR(80) NOT NULL,
         nominal BIGINT NOT NULL DEFAULT 0,
         KEY idx_pegawai (id_pegawai)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_shift (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         nama VARCHAR(40) NOT NULL,
         kode VARCHAR(5) NOT NULL,
         jam_masuk TIME NOT NULL,
         jam_pulang TIME NOT NULL,
         toleransi INT NOT NULL DEFAULT 0,
         warna VARCHAR(7) NOT NULL DEFAULT '#5d87ff',
         aktif TINYINT(1) NOT NULL DEFAULT 1,
         KEY idx_customer (id_customer)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_jadwal (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         tanggal DATE NOT NULL,
         id_shift INT NULL,
         UNIQUE KEY uk_pegawai_tanggal (id_pegawai, tanggal),
         KEY idx_customer_tanggal (id_customer, tanggal)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_absensi (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         tanggal DATE NOT NULL,
         id_shift INT NULL,
         status VARCHAR(10) NOT NULL DEFAULT 'hadir',
         jam_masuk DATETIME NULL,
         jam_pulang DATETIME NULL,
         telat_menit INT NOT NULL DEFAULT 0,
         ip_masuk VARCHAR(45) NULL,
         ip_pulang VARCHAR(45) NULL,
         sumber VARCHAR(10) NOT NULL DEFAULT 'mandiri',
         keterangan VARCHAR(255) NULL,
         diubah_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         updated_at DATETIME NULL,
         UNIQUE KEY uk_pegawai_tanggal (id_pegawai, tanggal),
         KEY idx_customer_tanggal (id_customer, tanggal)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_cuti (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         jenis VARCHAR(20) NOT NULL,
         tgl_mulai DATE NOT NULL,
         tgl_selesai DATE NOT NULL,
         hari INT NOT NULL,
         alasan VARCHAR(500) NULL,
         status VARCHAR(12) NOT NULL DEFAULT 'diajukan',
         diajukan_oleh VARCHAR(100) NULL,
         diputuskan_oleh VARCHAR(100) NULL,
         diputuskan_at DATETIME NULL,
         catatan VARCHAR(255) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_customer_status (id_customer, status),
         KEY idx_pegawai (id_pegawai, tgl_mulai)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_gaji (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         periode CHAR(7) NOT NULL,
         status VARCHAR(6) NOT NULL DEFAULT 'draft',
         dibuat_oleh VARCHAR(100) NULL,
         dibuat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         final_oleh VARCHAR(100) NULL,
         final_at DATETIME NULL,
         UNIQUE KEY uk_customer_periode (id_customer, periode)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_gaji_detail (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_gaji INT NOT NULL,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         nama VARCHAR(120) NOT NULL,
         nip VARCHAR(40) NULL,
         jabatan VARCHAR(80) NULL,
         gaji_pokok BIGINT NOT NULL DEFAULT 0,
         rincian TEXT NULL,
         total_tunjangan BIGINT NOT NULL DEFAULT 0,
         total_potongan BIGINT NOT NULL DEFAULT 0,
         gaji_bersih BIGINT NOT NULL DEFAULT 0,
         kehadiran TEXT NULL,
         bank VARCHAR(60) NULL,
         no_rekening VARCHAR(40) NULL,
         UNIQUE KEY uk_gaji_pegawai (id_gaji, id_pegawai),
         KEY idx_pegawai (id_pegawai)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_setting (
         id_customer INT PRIMARY KEY,
         ip_absen TEXT NULL,
         kuota_cuti INT NOT NULL DEFAULT 12,
         updated_at DATETIME NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_absensi_bukti (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_absensi INT NOT NULL,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         tipe VARCHAR(6) NOT NULL,
         foto VARCHAR(120) NULL,
         wajah TINYINT(1) NULL,
         lat DECIMAL(10,7) NULL,
         lng DECIMAL(10,7) NULL,
         akurasi INT NULL,
         jarak INT NULL,
         dalam_area TINYINT(1) NULL,
         perangkat_id VARCHAR(64) NULL,
         perangkat VARCHAR(160) NULL,
         user_agent VARCHAR(255) NULL,
         ip VARCHAR(45) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         UNIQUE KEY uk_absensi_tipe (id_absensi, tipe),
         KEY idx_pegawai (id_pegawai, id),
         KEY idx_perangkat (id_customer, perangkat_id)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_setting_lokasi (
         id_customer INT PRIMARY KEY,
         lat DECIMAL(10,7) NULL,
         lng DECIMAL(10,7) NULL,
         radius INT NOT NULL DEFAULT 100,
         wajib_foto TINYINT(1) NOT NULL DEFAULT 1,
         tolak_luar TINYINT(1) NOT NULL DEFAULT 0,
         updated_at DATETIME NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_pengajuan (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_pegawai INT NOT NULL,
         jenis VARCHAR(10) NOT NULL,
         tanggal DATE NOT NULL,
         jam_mulai DATETIME NULL,
         jam_selesai DATETIME NULL,
         menit INT NOT NULL DEFAULT 0,
         alasan VARCHAR(500) NULL,
         status VARCHAR(12) NOT NULL DEFAULT 'diajukan',
         diajukan_oleh VARCHAR(100) NULL,
         diputuskan_oleh VARCHAR(100) NULL,
         diputuskan_at DATETIME NULL,
         catatan VARCHAR(255) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_customer_status (id_customer, status),
         KEY idx_pegawai (id_pegawai, tanggal)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hrd_setting_gaji (
         id_customer INT PRIMARY KEY,
         upah_lembur_jam BIGINT NOT NULL DEFAULT 0,
         potongan_alpa_hari BIGINT NOT NULL DEFAULT 0,
         potongan_telat_menit BIGINT NOT NULL DEFAULT 0,
         updated_at DATETIME NULL
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
   ];
   foreach ($sql as $q) $db->query($q);
}

// ---------- bukti absensi: lokasi klinik, foto, perangkat ----------
/** tambahan jarak yang masih ditoleransi karena GPS HP tidak presisi (meter) */
const HRD_AKURASI_MAKS = 50;
const HRD_FOLDER_FOTO = __DIR__ . '/../uploads/absensi';

function hrdKoordinat($lat, $lng): ?array
{
   $lat = str_replace(',', '.', trim((string) $lat));
   $lng = str_replace(',', '.', trim((string) $lng));
   if (!is_numeric($lat) || !is_numeric($lng)) return null;
   $lat = (float) $lat;
   $lng = (float) $lng;
   if (($lat == 0.0 && $lng == 0.0) || abs($lat) > 90 || abs($lng) > 180) return null;
   return ['lat' => $lat, 'lng' => $lng];
}

/** Lokasi absen faskes: titik dari pengaturan HRD, bila kosong koordinat klinik di Master Satu Sehat. */
function hrdLokasiKlinik(mysqli $db, int $idc): array
{
   $s = hrdSatu($db, "SELECT lat, lng, radius, wajib_foto, tolak_luar FROM hrd_setting_lokasi WHERE id_customer = ?", 'i', [$idc]);
   $sendiri = $s ? hrdKoordinat($s['lat'], $s['lng']) : null;
   $ss = null;
   foreach (hrdQ($db, "SELECT latitude, longitude FROM setting_satusehat WHERE id_customer = ?", 'i', [$idc]) as $x) {
      if ($ss = hrdKoordinat($x['latitude'], $x['longitude'])) break;
   }
   $titik = $sendiri ?: $ss;
   return [
      'lat' => $titik['lat'] ?? null,
      'lng' => $titik['lng'] ?? null,
      'sumber' => $sendiri ? 'hrd' : ($ss ? 'satusehat' : null),
      'satusehat' => $ss,
      'radius' => (int) ($s['radius'] ?? 100),
      'wajib_foto' => (bool) ($s['wajib_foto'] ?? 1),
      'tolak_luar' => (bool) ($s['tolak_luar'] ?? 0),
      'nama' => (string) (hrdSatu($db, "SELECT clinic_name FROM setting_clinic WHERE id_customer = ? LIMIT 1", 'i', [$idc])['clinic_name'] ?? 'Klinik'),
   ];
}

/** jarak dua titik dalam meter (haversine) */
function hrdJarak(float $lat1, float $lng1, float $lat2, float $lng2): int
{
   $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
   return (int) round(6371000 * 2 * asin(min(1, sqrt($a))));
}

/** Simpan foto absen sebagai JPEG kecil (metadata foto asli dibuang). Kembalikan path relatif, null bila bukan gambar. */
function hrdSimpanFoto(string $sumber, int $idc, int $idPegawai, string $tipe): ?string
{
   $info = @getimagesize($sumber);
   if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 25000000) return null;
   $img = @imagecreatefromstring((string) file_get_contents($sumber));
   if (!$img) return null;
   $skala = 480 / max(imagesx($img), imagesy($img));
   if ($skala < 1) $img = imagescale($img, (int) round(imagesx($img) * $skala), (int) round(imagesy($img) * $skala));
   $sub = $idc . '/' . date('Y-m');
   $dir = HRD_FOLDER_FOTO . '/' . $sub;
   if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) return null;
   $nama = $sub . '/' . $idPegawai . '_' . $tipe . '_' . bin2hex(random_bytes(12)) . '.jpg';
   return @imagejpeg($img, HRD_FOLDER_FOTO . '/' . $nama, 75) ? $nama : null;
}

/** path lengkap foto absen, null bila path tidak wajar atau berkasnya tidak ada */
function hrdPathFoto(?string $nama): ?string
{
   if (!$nama || !preg_match('#^\d+/\d{4}-\d{2}/[a-z0-9_]+\.jpg$#', $nama)) return null;
   $p = HRD_FOLDER_FOTO . '/' . $nama;
   return is_file($p) ? $p : null;
}

/** jalankan prepared statement, kembalikan semua baris (assoc) */
function hrdQ(mysqli $db, string $sql, string $tipe = '', array $nilai = []): array
{
   $st = $db->prepare($sql);
   if (!$st) return [];
   if ($tipe !== '') $st->bind_param($tipe, ...$nilai);
   $st->execute();
   $r = $st->get_result();
   $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $rows;
}

function hrdSatu(mysqli $db, string $sql, string $tipe = '', array $nilai = []): ?array
{
   return hrdQ($db, $sql, $tipe, $nilai)[0] ?? null;
}

/** INSERT/UPDATE/DELETE; kembalikan insert_id (atau affected_rows bila bukan insert), -1 bila gagal */
function hrdX(mysqli $db, string $sql, string $tipe = '', array $nilai = []): int
{
   $st = $db->prepare($sql);
   if (!$st) return -1;
   if ($tipe !== '') $st->bind_param($tipe, ...$nilai);
   $ok = $st->execute();
   $id = $ok ? ($st->insert_id ?: $st->affected_rows) : -1;
   $st->close();
   return (int) $id;
}

/** halaman kelola HRD: selain admin/hrd dikembalikan ke dashboard */
function hrdHalamanKelola(): void
{
   if (!in_array((string) ($_SESSION['roles'] ?? ''), HRD_ROLE_KELOLA, true)) {
      header('Location: ../admin/');
      exit;
   }
}

function hrdSetting(mysqli $db, int $idc): array
{
   $s = hrdSatu($db, "SELECT ip_absen, kuota_cuti FROM hrd_setting WHERE id_customer = ?", 'i', [$idc]);
   return ['ip_absen' => (string) ($s['ip_absen'] ?? ''), 'kuota_cuti' => (int) ($s['kuota_cuti'] ?? 12)];
}

/** tarif yang dipakai draft gaji; 0 = tidak dihitung otomatis */
function hrdSettingGaji(mysqli $db, int $idc): array
{
   $s = hrdSatu($db, "SELECT upah_lembur_jam, potongan_alpa_hari, potongan_telat_menit FROM hrd_setting_gaji WHERE id_customer = ?", 'i', [$idc]);
   return ['upah_lembur_jam' => (int) ($s['upah_lembur_jam'] ?? 0), 'potongan_alpa_hari' => (int) ($s['potongan_alpa_hari'] ?? 0), 'potongan_telat_menit' => (int) ($s['potongan_telat_menit'] ?? 0)];
}

/** "2 jam 30 menit" */
function hrdDurasi(int $menit): string
{
   return trim((intdiv($menit, 60) ? intdiv($menit, 60) . ' jam ' : '') . ($menit % 60 || $menit < 60 ? ($menit % 60) . ' menit' : ''));
}

/**
 * IP pemakai. X-Forwarded-For hanya dipercaya bila koneksi datang dari proxy di jaringan privat/lokal
 * (kalau server langsung terbuka ke internet, header itu bisa dipalsukan untuk melewati batas IP absensi).
 */
function hrdIpKlien(): string
{
   $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
   $publik = filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
   if ($publik === false) {
      $xff = trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
      if ($xff !== '' && filter_var($xff, FILTER_VALIDATE_IP)) return $xff;
   }
   return $remote;
}

/** daftar IP diizinkan: satu per baris/koma; boleh pola "192.168.1.*". Kosong = semua IP boleh. */
function hrdIpDiizinkan(string $daftar, string $ip): bool
{
   $pola = array_filter(array_map('trim', preg_split('/[\s,;]+/', $daftar) ?: []));
   if (!$pola) return true;
   foreach ($pola as $p) {
      if ($p === $ip) return true;
      if (str_ends_with($p, '*') && str_starts_with($ip, rtrim($p, '*'))) return true;
   }
   return false;
}

/** jumlah hari kalender (inklusif) */
function hrdHari(string $mulai, string $selesai): int
{
   return (int) ((strtotime($selesai) - strtotime($mulai)) / 86400) + 1;
}

/** cuti tahunan yang sudah dipakai (disetujui) + yang menunggu, pada tahun tertentu */
function hrdCutiTerpakai(mysqli $db, int $idPegawai, int $tahun, ?int $kecualiId = null): array
{
   $r = hrdSatu(
      $db,
      "SELECT COALESCE(SUM(CASE WHEN status='disetujui' THEN hari END),0) AS pakai,
              COALESCE(SUM(CASE WHEN status='diajukan' THEN hari END),0) AS tunggu
         FROM hrd_cuti WHERE id_pegawai = ? AND jenis = 'cuti_tahunan' AND YEAR(tgl_mulai) = ? AND id <> ?",
      'iii',
      [$idPegawai, $tahun, (int) $kecualiId]
   );
   return ['pakai' => (int) ($r['pakai'] ?? 0), 'tunggu' => (int) ($r['tunggu'] ?? 0)];
}

/**
 * Rekap kehadiran satu bulan untuk pegawai (semua bila $idPegawai null).
 * alpa = hari berjadwal (sudah lewat) tanpa absensi dan tanpa cuti/izin disetujui. Jadwal setelah tgl_keluar diabaikan.
 * Pegawai nonaktif ikut bila punya absensi pada bulan itu. lupa_pulang = hadir tanpa absen pulang (hari yang sudah lewat).
 */
function hrdRekap(mysqli $db, int $idc, string $bulan, ?int $idPegawai = null): array
{
   $awal = $bulan . '-01';
   $akhir = date('Y-m-t', strtotime($awal));
   $batasAlpa = min($akhir, date('Y-m-d', strtotime('-1 day')));
   $fp = $idPegawai ? ' AND id_pegawai = ' . (int) $idPegawai : '';
   $peg = hrdQ($db, "SELECT id, nama, nip, jabatan, unit, aktif, tgl_keluar FROM hrd_pegawai p WHERE id_customer = ?"
      . ($idPegawai ? ' AND id = ' . (int) $idPegawai : " AND (aktif = 1 OR EXISTS (SELECT 1 FROM hrd_absensi a WHERE a.id_pegawai = p.id AND a.tanggal BETWEEN '$awal' AND '$akhir'))") . " ORDER BY nama", 'i', [$idc]);
   $hasil = [];
   foreach ($peg as $p) {
      $hasil[$p['id']] = $p + ['jadwal' => 0, 'hadir' => 0, 'telat_kali' => 0, 'telat_menit' => 0, 'izin' => 0, 'sakit' => 0, 'cuti' => 0, 'alpa' => 0, 'menit_kerja' => 0, 'lupa_pulang' => 0, 'lembur_menit' => 0];
   }
   if (!$hasil) return [];
   $absen = [];
   foreach (hrdQ($db, "SELECT id_pegawai, tanggal, status, jam_masuk, jam_pulang, telat_menit FROM hrd_absensi WHERE id_customer = ? AND tanggal BETWEEN ? AND ?$fp", 'iss', [$idc, $awal, $akhir]) as $a) {
      if (!isset($hasil[$a['id_pegawai']])) continue;
      $absen[$a['id_pegawai']][$a['tanggal']] = true;
      $h = &$hasil[$a['id_pegawai']];
      if ($a['status'] === 'hadir') {
         $h['hadir']++;
         if ((int) $a['telat_menit'] > 0) { $h['telat_kali']++; $h['telat_menit'] += (int) $a['telat_menit']; }
         if ($a['jam_masuk'] && $a['jam_pulang']) $h['menit_kerja'] += max(0, (int) ((strtotime($a['jam_pulang']) - strtotime($a['jam_masuk'])) / 60));
         elseif ($a['jam_masuk'] && $a['tanggal'] <= $batasAlpa && strtotime($a['jam_masuk']) < time() - HRD_JAM_BUKA_MAKS * 3600) $h['lupa_pulang']++;
      } elseif (isset($h[$a['status']])) {
         $h[$a['status']]++;
      }
      unset($h);
   }
   $libur = [];
   foreach (hrdQ($db, "SELECT id_pegawai, jenis, tgl_mulai, tgl_selesai FROM hrd_cuti WHERE id_customer = ? AND status = 'disetujui' AND tgl_mulai <= ? AND tgl_selesai >= ?$fp", 'iss', [$idc, $akhir, $awal]) as $c) {
      if (!isset($hasil[$c['id_pegawai']])) continue;
      $kunci = in_array($c['jenis'], ['izin', 'sakit'], true) ? $c['jenis'] : 'cuti';
      for ($t = max($awal, $c['tgl_mulai']); $t <= min($akhir, $c['tgl_selesai']); $t = date('Y-m-d', strtotime($t . ' +1 day'))) {
         if (!empty($absen[$c['id_pegawai']][$t])) continue; // sudah tercatat di absensi
         $libur[$c['id_pegawai']][$t] = true;
         $hasil[$c['id_pegawai']][$kunci]++;
      }
   }
   foreach (hrdQ($db, "SELECT id_pegawai, tanggal FROM hrd_jadwal WHERE id_customer = ? AND id_shift IS NOT NULL AND tanggal BETWEEN ? AND ?$fp", 'iss', [$idc, $awal, $akhir]) as $j) {
      if (!isset($hasil[$j['id_pegawai']])) continue;
      if ($hasil[$j['id_pegawai']]['tgl_keluar'] && $j['tanggal'] > $hasil[$j['id_pegawai']]['tgl_keluar']) continue;
      $hasil[$j['id_pegawai']]['jadwal']++;
      if ($j['tanggal'] <= $batasAlpa && empty($absen[$j['id_pegawai']][$j['tanggal']]) && empty($libur[$j['id_pegawai']][$j['tanggal']])) {
         $hasil[$j['id_pegawai']]['alpa']++;
      }
   }
   foreach (hrdQ($db, "SELECT id_pegawai, SUM(menit) m FROM hrd_pengajuan WHERE id_customer = ? AND jenis = 'lembur' AND status = 'disetujui' AND tanggal BETWEEN ? AND ?$fp GROUP BY id_pegawai", 'iss', [$idc, $awal, $akhir]) as $l) {
      if (isset($hasil[$l['id_pegawai']])) $hasil[$l['id_pegawai']]['lembur_menit'] = (int) $l['m'];
   }
   return array_values($hasil);
}

/**
 * Rincian kehadiran per tanggal (urut pegawai, tanggal) dengan aturan yang sama dengan hrdRekap(): hari berabsensi, cuti/izin
 * disetujui, dan hari berjadwal yang terlewat. Hari libur dan hari yang belum terjadi tidak ditampilkan.
 */
function hrdRincian(mysqli $db, int $idc, string $dari, string $sampai, ?int $idPegawai = null): array
{
   $hariIni = date('Y-m-d');
   $fp = $idPegawai ? ' AND id_pegawai = ' . (int) $idPegawai : '';
   $isi = [];
   foreach (hrdQ($db, "SELECT a.*, s.nama AS shift FROM hrd_absensi a LEFT JOIN hrd_shift s ON s.id = a.id_shift WHERE a.id_customer = ? AND a.tanggal BETWEEN ? AND ?" . str_replace('id_pegawai', 'a.id_pegawai', $fp), 'iss', [$idc, $dari, $sampai]) as $a) {
      $isi[$a['id_pegawai']][$a['tanggal']] = $a;
   }
   $jarak = [];
   foreach (hrdQ($db, "SELECT b.id_absensi, b.tipe, b.jarak, b.dalam_area FROM hrd_absensi_bukti b JOIN hrd_absensi a ON a.id = b.id_absensi WHERE a.id_customer = ? AND a.tanggal BETWEEN ? AND ?", 'iss', [$idc, $dari, $sampai]) as $b) {
      $jarak[$b['id_absensi']][$b['tipe']] = $b;
   }
   $jadwal = [];
   foreach (hrdQ($db, "SELECT j.id_pegawai, j.tanggal, s.nama FROM hrd_jadwal j JOIN hrd_shift s ON s.id = j.id_shift WHERE j.id_customer = ? AND j.tanggal BETWEEN ? AND ?" . str_replace('id_pegawai', 'j.id_pegawai', $fp), 'iss', [$idc, $dari, $sampai]) as $j) {
      $jadwal[$j['id_pegawai']][$j['tanggal']] = $j['nama'];
   }
   $cuti = [];
   foreach (hrdQ($db, "SELECT id_pegawai, jenis, tgl_mulai, tgl_selesai, alasan FROM hrd_cuti WHERE id_customer = ? AND status = 'disetujui' AND tgl_mulai <= ? AND tgl_selesai >= ?$fp", 'iss', [$idc, $sampai, $dari]) as $c) {
      for ($t = max($dari, $c['tgl_mulai']); $t <= min($sampai, $c['tgl_selesai']); $t = date('Y-m-d', strtotime($t . ' +1 day'))) $cuti[$c['id_pegawai']][$t] = $c;
   }
   $lembur = [];
   foreach (hrdQ($db, "SELECT id_pegawai, tanggal, SUM(menit) m FROM hrd_pengajuan WHERE id_customer = ? AND jenis = 'lembur' AND status = 'disetujui' AND tanggal BETWEEN ? AND ?$fp GROUP BY id_pegawai, tanggal", 'iss', [$idc, $dari, $sampai]) as $l) {
      $lembur[$l['id_pegawai']][$l['tanggal']] = (int) $l['m'];
   }
   $hasil = [];
   foreach (hrdQ($db, "SELECT id, nama, nip, jabatan, unit, aktif, tgl_keluar FROM hrd_pegawai WHERE id_customer = ?" . ($idPegawai ? ' AND id = ' . (int) $idPegawai : '') . " ORDER BY nama, id", 'i', [$idc]) as $p) {
      $id = $p['id'];
      if (!$idPegawai && !(int) $p['aktif'] && empty($isi[$id])) continue;
      for ($t = $dari; $t <= $sampai; $t = date('Y-m-d', strtotime($t . ' +1 day'))) {
         $a = $isi[$id][$t] ?? null;
         $c = $cuti[$id][$t] ?? null;
         $s = $jadwal[$id][$t] ?? null;
         if ($s && $p['tgl_keluar'] && $t > $p['tgl_keluar']) $s = null;
         $menitLembur = $lembur[$id][$t] ?? 0;
         if (!$a && !$c && !($s && $t <= $hariIni) && !$menitLembur) continue;
         $b = ['nama' => $p['nama'], 'nip' => $p['nip'], 'jabatan' => $p['jabatan'], 'unit' => $p['unit'], 'tanggal' => $t, 'shift' => $a['shift'] ?? $s,
            'status' => '', 'kunci' => '', 'jam_masuk' => null, 'jam_pulang' => null, 'telat_menit' => 0, 'menit_kerja' => 0, 'lembur_menit' => $menitLembur, 'lokasi' => '', 'keterangan' => ''];
         if ($a) {
            $b['kunci'] = $a['status'];
            $b['status'] = HRD_STATUS_ABSEN[$a['status']] ?? $a['status'];
            $b['jam_masuk'] = $a['jam_masuk'];
            $b['jam_pulang'] = $a['jam_pulang'];
            $b['telat_menit'] = $a['status'] === 'hadir' ? (int) $a['telat_menit'] : 0;
            if ($a['status'] === 'hadir' && $a['jam_masuk'] && $a['jam_pulang']) $b['menit_kerja'] = max(0, (int) ((strtotime($a['jam_pulang']) - strtotime($a['jam_masuk'])) / 60));
            $lupa = $a['status'] === 'hadir' && $a['jam_masuk'] && !$a['jam_pulang'] && $t < $hariIni && strtotime($a['jam_masuk']) < time() - HRD_JAM_BUKA_MAKS * 3600;
            $b['keterangan'] = implode('; ', array_filter([$lupa ? 'Belum absen pulang' : '', (string) $a['keterangan']]));
            $luar = [];
            foreach (['masuk', 'pulang'] as $tp) if (isset($jarak[$a['id']][$tp]) && $jarak[$a['id']][$tp]['jarak'] !== null) $luar[] = (int) $jarak[$a['id']][$tp]['dalam_area'] ? 'Di area' : 'Luar ' . number_format((int) $jarak[$a['id']][$tp]['jarak'], 0, ',', '.') . ' m';
            $b['lokasi'] = implode(' / ', array_unique($luar)) ?: ($a['sumber'] === 'manual' ? 'Diisi HRD' : '');
         } elseif ($c) {
            $b['kunci'] = in_array($c['jenis'], ['izin', 'sakit'], true) ? $c['jenis'] : 'cuti';
            $b['status'] = HRD_JENIS_CUTI[$c['jenis']] ?? $c['jenis'];
            $b['keterangan'] = (string) $c['alasan'];
         } elseif ($s && $t <= $hariIni) {
            $b['kunci'] = $t < $hariIni ? 'alpa' : 'belum';
            $b['status'] = $t < $hariIni ? 'Alpa' : 'Belum absen';
         } else {
            $b['status'] = 'Lembur';
         }
         $hasil[] = $b;
      }
   }
   return $hasil;
}

function hrdRupiah($n): string
{
   return 'Rp ' . number_format((float) $n, 0, ',', '.');
}
