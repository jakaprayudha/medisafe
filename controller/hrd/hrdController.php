<?php
/**
 * API modul HRD (lihat utility/hrd.php). Semua respons JSON {success, message?, ...}.
 *
 * Pegawai sendiri (semua role, akun harus ditautkan ke data pegawai):
 *   GET  aksi=saya                         -> profil, absensi hari ini, riwayat bulan, jadwal 7 hari, cuti, slip
 *   Dari aplikasi mobile (header X-Requested-With: medisafe-mobile): akun yang belum punya data pegawai ditautkan
 *   otomatis (pegawai tanpa akun dengan nama sama, atau dibuat baru); absen tercatat dengan sumber 'mobile'.
 *   POST aksi=absen       tipe=masuk|pulang [foto (file), wajah, lat, lng, akurasi, perangkat_id, perangkat]
 *   GET  aksi=absensi_foto id=<bukti>      -> JPEG (foto sendiri; HRD: semua pegawai faskes ini)
 *   POST aksi=cuti_ajukan jenis, tgl_mulai, tgl_selesai, alasan  [id_pegawai: hanya HRD]
 *   POST aksi=cuti_batal  id
 *   GET  aksi=riwayat     bulan            -> riwayat & rekap absensi sendiri bulan tertentu
 *   POST aksi=pengajuan_ajukan jenis=koreksi|lembur, tanggal, jam_mulai, jam_selesai, alasan  [id_pegawai: hanya HRD]
 *   POST aksi=pengajuan_batal  id
 *
 * Kelola (admin, hrd, superadmin, administrator):
 *   ringkasan | pegawai_list | pegawai_get | pegawai_simpan | pegawai_hapus | akun_list
 *   shift_list | shift_simpan | shift_hapus | jadwal_get | jadwal_simpan | jadwal_massal
 *   absensi_harian | absensi_simpan | absensi_hapus | rekap | setting_get | setting_simpan
 *   cuti_list | cuti_putus | cuti_cabut | pengajuan_list | pengajuan_putus | pengajuan_cabut | gaji_list | gaji_buat | gaji_get | gaji_detail_simpan | gaji_final | gaji_hapus
 *
 * Laporan PDF/Excel: controller/hrd/laporan.php
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/hrd.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

// Selalu HTTP 200: server produksi mengganti isi respons 4xx/5xx dengan halaman HTML sehingga pesan JSON hilang
// (web HRD dan aplikasi mobile membaca "success"/"message"). Status asli dikirim di field "kode".
function hBalas(array $d, int $c = 200): void
{
   http_response_code(200);
   echo json_encode(['success' => true] + $d + ($c !== 200 ? ['kode' => $c] : []), JSON_UNESCAPED_UNICODE);
   exit;
}
function hGagal(string $pesan, int $c = 422): void
{
   http_response_code(200);
   echo json_encode(['success' => false, 'message' => $pesan, 'kode' => $c], JSON_UNESCAPED_UNICODE);
   exit;
}

if (!isset($_SESSION['uid_user'])) hGagal('Session tidak valid / expired', 401);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$role = (string) ($_SESSION['roles'] ?? '');
$uidUser = (string) ($_SESSION['uid_user'] ?? '');
$namaUser = (string) (($_SESSION['fullname'] ?? '') ?: ($_SESSION['username'] ?? ''));
session_write_close();
if ($idc <= 0) hGagal('Akun ini tidak terikat ke faskes.', 403);
hrdSiapTabel($koneksi);
// sesi login hanya menyimpan uid_user; id_user dipakai untuk menautkan akun ke data pegawai
$idUser = (int) (hrdSatu($koneksi, "SELECT id_user FROM ms_users WHERE uid_user = ? AND id_customer = ? LIMIT 1", 'si', [$uidUser, $idc])['id_user'] ?? 0);

$kelola = in_array($role, HRD_ROLE_KELOLA, true);
$dariMobile = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'medisafe-mobile';
$metode = $_SERVER['REQUEST_METHOD'];
$in = $metode === 'POST' ? $_POST : $_GET;
$aksi = (string) ($in['aksi'] ?? '');

const AKSI_SAYA = ['saya', 'absen', 'absensi_foto', 'cuti_ajukan', 'cuti_batal', 'riwayat', 'pengajuan_ajukan', 'pengajuan_batal'];
const AKSI_POST = ['absen', 'cuti_ajukan', 'cuti_batal', 'pengajuan_ajukan', 'pengajuan_batal', 'pengajuan_putus', 'pengajuan_cabut', 'cuti_cabut', 'pegawai_simpan', 'pegawai_hapus', 'shift_simpan', 'shift_hapus', 'jadwal_simpan',
   'jadwal_massal', 'absensi_simpan', 'absensi_hapus', 'setting_simpan', 'cuti_putus', 'gaji_buat', 'gaji_detail_simpan', 'gaji_final', 'gaji_hapus'];
if (!in_array($aksi, AKSI_SAYA, true) && !$kelola) hGagal('Akses ditolak', 403);
if (in_array($aksi, AKSI_POST, true) && $metode !== 'POST') hGagal('Metode tidak diizinkan', 405);

/** Lokasi & perangkat dari permintaan absen. Jarak dan status area selalu dihitung server. */
function buktiAbsen(array $in, array $klinik): array
{
   $t = hrdKoordinat($in['lat'] ?? '', $in['lng'] ?? '');
   $akurasi = $t && is_numeric($in['akurasi'] ?? null) ? (int) min(99999, max(0, round((float) $in['akurasi']))) : null;
   $jarak = $t && $klinik['lat'] !== null ? hrdJarak($t['lat'], $t['lng'], $klinik['lat'], $klinik['lng']) : null;
   $pid = (string) ($in['perangkat_id'] ?? '');
   return [
      'lat' => $t['lat'] ?? null, 'lng' => $t['lng'] ?? null, 'akurasi' => $akurasi, 'jarak' => $jarak,
      'dalam_area' => $jarak === null ? null : (int) ($jarak <= $klinik['radius'] + min($akurasi ?? 0, HRD_AKURASI_MAKS)),
      'perangkat_id' => preg_match('/^[A-Za-z0-9-]{8,64}$/', $pid) ? $pid : null,
      'perangkat' => hS($in['perangkat'] ?? '', 160),
      'user_agent' => hS($_SERVER['HTTP_USER_AGENT'] ?? '', 255),
      'wajah' => in_array($in['wajah'] ?? '', ['0', '1'], true) ? (int) $in['wajah'] : null,
   ];
}
function teksJarak(int $m): string
{
   return $m >= 1000 ? number_format($m / 1000, 1, ',', '.') . ' km' : $m . ' m';
}
/** bukti absen (tanpa path foto) untuk beberapa id absensi: [id_absensi][tipe] */
function buktiDaftar(mysqli $db, array $ids): array
{
   $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
   if (!$ids) return [];
   $h = [];
   foreach (hrdQ($db, "SELECT id, id_absensi, tipe, foto IS NOT NULL AS ada_foto, wajah, lat, lng, akurasi, jarak, dalam_area, perangkat, ip, created_at
      FROM hrd_absensi_bukti WHERE id_absensi IN (" . implode(',', $ids) . ")") as $b) $h[(int) $b['id_absensi']][$b['tipe']] = $b;
   return $h;
}

// ---------- helper input ----------
function hS($v, int $maks = 255): ?string
{
   $v = trim((string) ($v ?? ''));
   return $v === '' ? null : mb_substr($v, 0, $maks);
}
function hTgl($v): ?string
{
   $v = trim((string) ($v ?? ''));
   if ($v === '') return null;
   $d = DateTime::createFromFormat('!Y-m-d', $v);
   return $d && $d->format('Y-m-d') === $v ? $v : null;
}
function hBulan($v): string
{
   $v = (string) ($v ?? '');
   return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v) ? $v : date('Y-m');
}
function hAngka($v): int
{
   return (int) preg_replace('/[^0-9-]/', '', (string) ($v ?? '0'));
}
function pegawaiFaskes(mysqli $db, int $idc, $id): array
{
   $p = hrdSatu($db, "SELECT * FROM hrd_pegawai WHERE id = ? AND id_customer = ?", 'ii', [(int) $id, $idc]);
   if (!$p) hGagal('Pegawai tidak ditemukan di faskes ini.', 404);
   return $p;
}
function pegawaiSaya(mysqli $db, int $idc, int $idUser): ?array
{
   return $idUser > 0 ? hrdSatu($db, "SELECT * FROM hrd_pegawai WHERE id_customer = ? AND id_user = ? AND aktif = 1 LIMIT 1", 'ii', [$idc, $idUser]) : null;
}
const KOREKSI_HARI = 31;   // koreksi absensi & lembur paling lama diajukan sekian hari ke belakang
const LEMBUR_MAKS = 720;   // menit per pengajuan
/** role yang tidak ditautkan otomatis: akun kiosk anjungan dan admin pusat bukan pegawai klinik */
const HRD_TAUT_LEWATI = ['console', 'administrator'];
const HRD_JABATAN_ROLE = ['dokter' => 'Dokter', 'perawat' => 'Perawat', 'bidan' => 'Bidan', 'receptionis' => 'Resepsionis', 'kasir' => 'Kasir',
   'apoteker' => 'Apoteker', 'analislab' => 'Analis Lab', 'hrd' => 'HRD', 'admin' => 'Admin', 'superadmin' => 'Admin'];
/**
 * Tautkan akun ke data pegawai saat pertama membuka absensi dari aplikasi mobile.
 * - Akun yang pernah punya data pegawai (termasuk yang dinonaktifkan HRD) tidak dibuatkan lagi.
 * - Bila ada tepat satu pegawai aktif tanpa akun dengan nama sama di faskes ini, pegawai itu yang ditautkan.
 * - Selain itu dibuat pegawai baru (nama akun, jabatan dari role, kuota cuti dari setting HRD); HRD bisa melengkapi datanya.
 */
function pegawaiTautOtomatis(mysqli $db, int $idc, int $idUser, string $role, string $nama, string $oleh): ?array
{
   $nama = trim($nama);
   if ($idUser <= 0 || $nama === '' || in_array($role, HRD_TAUT_LEWATI, true)) return null;
   if (hrdSatu($db, "SELECT id FROM hrd_pegawai WHERE id_customer = ? AND id_user = ? LIMIT 1", 'ii', [$idc, $idUser])) return null;
   $sama = hrdQ($db, "SELECT id FROM hrd_pegawai WHERE id_customer = ? AND id_user IS NULL AND aktif = 1 AND LOWER(TRIM(nama)) = LOWER(?) LIMIT 2", 'is', [$idc, $nama]);
   if (count($sama) === 1) {
      hrdX($db, "UPDATE hrd_pegawai SET id_user = ?, updated_at = NOW() WHERE id = ? AND id_user IS NULL", 'ii', [$idUser, (int) $sama[0]['id']]);
      hLog($db, 'pegawai_tautan', ['tipe' => 'pegawai', 'id' => (int) $sama[0]['id'], 'label' => $nama], 'Akun ditautkan otomatis ke data pegawai dengan nama sama (aplikasi mobile)', $idc);
   } else {
      $jabatan = HRD_JABATAN_ROLE[$role] ?? ucfirst($role);
      $kuota = hrdSetting($db, $idc)['kuota_cuti'];
      $id = hrdX($db, "INSERT INTO hrd_pegawai (id_customer, id_user, nama, jabatan, kuota_cuti, tgl_masuk, created_by) VALUES (?, ?, ?, ?, ?, CURDATE(), ?)",
         'iissis', [$idc, $idUser, mb_substr($nama, 0, 120), $jabatan, $kuota, 'Otomatis (aplikasi mobile) · ' . $oleh]);
      if ($id <= 0) return null;
      hLog($db, 'pegawai_tambah', ['tipe' => 'pegawai', 'id' => $id, 'label' => $nama], 'Data pegawai dibuat otomatis saat absensi pertama dari aplikasi mobile (jabatan ' . $jabatan . ')', $idc);
   }
   return pegawaiSaya($db, $idc, $idUser);
}
function shiftHari(mysqli $db, int $idPegawai, string $tanggal): ?array
{
   return hrdSatu($db, "SELECT s.* FROM hrd_jadwal j JOIN hrd_shift s ON s.id = j.id_shift WHERE j.id_pegawai = ? AND j.tanggal = ?", 'is', [$idPegawai, $tanggal]);
}
/** menit terlambat dari jam masuk shift + toleransi */
function hitungTelat(?array $shift, string $tanggal, string $jamMasuk): int
{
   if (!$shift) return 0;
   $batas = strtotime($tanggal . ' ' . $shift['jam_masuk']) + 60 * (int) $shift['toleransi'];
   $t = strtotime($jamMasuk);
   return $t > $batas ? (int) floor(($t - strtotime($tanggal . ' ' . $shift['jam_masuk'])) / 60) : 0;
}
function cutiBentrok(mysqli $db, int $idPegawai, string $mulai, string $selesai, int $kecuali = 0): bool
{
   return (bool) hrdSatu($db, "SELECT 1 FROM hrd_cuti WHERE id_pegawai = ? AND status IN ('diajukan','disetujui') AND tgl_mulai <= ? AND tgl_selesai >= ? AND id <> ? LIMIT 1", 'issi', [$idPegawai, $selesai, $mulai, $kecuali]);
}
function riwayatBulan(mysqli $db, int $idPegawai, string $bulan): array
{
   return hrdQ($db, "SELECT a.tanggal, a.status, a.jam_masuk, a.jam_pulang, a.telat_menit, a.keterangan, s.nama AS shift
      FROM hrd_absensi a LEFT JOIN hrd_shift s ON s.id = a.id_shift WHERE a.id_pegawai = ? AND a.tanggal LIKE ? ORDER BY a.tanggal DESC", 'is', [$idPegawai, $bulan . '%']);
}
/** Isi/ubah absensi satu hari oleh HRD (koreksi manual atau pengajuan koreksi yang disetujui). Tercatat di log aktivitas. */
function simpanAbsensi(mysqli $db, int $idc, array $p, string $t, string $status, ?string $masuk, ?string $pulang, ?string $ket, string $oleh): bool
{
   $shift = shiftHari($db, (int) $p['id'], $t);
   $telat = $masuk ? hitungTelat($shift, $t, $masuk) : 0;
   $lama = hrdSatu($db, "SELECT * FROM hrd_absensi WHERE id_pegawai = ? AND tanggal = ?", 'is', [(int) $p['id'], $t]);
   if ($lama) {
      $n = hrdX($db, "UPDATE hrd_absensi SET status=?, jam_masuk=?, jam_pulang=?, telat_menit=?, id_shift=?, keterangan=?, diubah_oleh=?, updated_at=NOW() WHERE id=?",
         'sssiissi', [$status, $masuk, $pulang, $telat, $shift['id'] ?? null, $ket, $oleh, (int) $lama['id']]);
   } else {
      $n = hrdX($db, "INSERT INTO hrd_absensi (id_customer, id_pegawai, tanggal, id_shift, status, jam_masuk, jam_pulang, telat_menit, sumber, keterangan, diubah_oleh)
         VALUES (?,?,?,?,?,?,?,?,'manual',?,?)", 'iisisssiss', [$idc, (int) $p['id'], $t, $shift['id'] ?? null, $status, $masuk, $pulang, $telat, $ket, $oleh]);
   }
   if ($n < 0) return false;
   logAktivitas($db, 'hrd', 'absensi_ubah', ['pegawai' => $p['nama'], 'tanggal' => $t], 'Absensi diisi/diubah HRD', $lama, ['status' => $status, 'jam_masuk' => $masuk, 'jam_pulang' => $pulang, 'keterangan' => $ket], $idc);
   return true;
}
/** absensi yang sudah lewat batas buka tapi belum ada jam pulang */
const SQL_LUPA_PULANG = "a.status = 'hadir' AND a.jam_masuk IS NOT NULL AND a.jam_pulang IS NULL AND a.jam_masuk < ?";
function hLog($db, string $aksi, array $ref, string $ket, ?int $idc): void
{
   logAktivitas($db, 'hrd', $aksi, $ref, $ket, null, null, $idc);
}

switch ($aksi) {

   // =====================================================================
   // PEGAWAI SENDIRI
   // =====================================================================
   case 'saya': {
      $p = pegawaiSaya($koneksi, $idc, $idUser);
      $baruTaut = false;
      if (!$p && $dariMobile) { $p = pegawaiTautOtomatis($koneksi, $idc, $idUser, $role, $namaUser, $namaUser); $baruTaut = (bool) $p; }
      if (!$p) hBalas(['terdaftar' => false, 'kelola' => $kelola]);
      $hariIni = date('Y-m-d');
      $buka = hrdSatu($koneksi, "SELECT * FROM hrd_absensi WHERE id_pegawai = ? AND jam_masuk IS NOT NULL AND jam_pulang IS NULL AND jam_masuk >= ? ORDER BY jam_masuk DESC LIMIT 1", 'is', [(int) $p['id'], date('Y-m-d H:i:s', time() - HRD_JAM_BUKA_MAKS * 3600)]);
      $bulanIni = date('Y-m');
      $riwayat = riwayatBulan($koneksi, (int) $p['id'], $bulanIni);
      $jadwal = hrdQ($koneksi, "SELECT j.tanggal, s.nama, s.kode, s.jam_masuk, s.jam_pulang, s.warna FROM hrd_jadwal j LEFT JOIN hrd_shift s ON s.id = j.id_shift
         WHERE j.id_pegawai = ? AND j.tanggal BETWEEN ? AND ? ORDER BY j.tanggal", 'iss', [(int) $p['id'], $hariIni, date('Y-m-d', strtotime('+6 day'))]);
      $cuti = hrdQ($koneksi, "SELECT id, jenis, tgl_mulai, tgl_selesai, hari, alasan, status, catatan, diputuskan_oleh FROM hrd_cuti WHERE id_pegawai = ? ORDER BY tgl_mulai DESC LIMIT 30", 'i', [(int) $p['id']]);
      $slip = hrdQ($koneksi, "SELECT d.id, g.periode, d.gaji_bersih FROM hrd_gaji_detail d JOIN hrd_gaji g ON g.id = d.id_gaji
         WHERE d.id_pegawai = ? AND g.status = 'final' ORDER BY g.periode DESC LIMIT 12", 'i', [(int) $p['id']]);
      $terpakai = hrdCutiTerpakai($koneksi, (int) $p['id'], (int) date('Y'));
      $set = hrdSetting($koneksi, $idc);
      $ip = hrdIpKlien();
      $klinik = hrdLokasiKlinik($koneksi, $idc);
      unset($klinik['satusehat']);
      $hi = hrdSatu($koneksi, "SELECT a.*, s.nama AS shift FROM hrd_absensi a LEFT JOIN hrd_shift s ON s.id = a.id_shift WHERE a.id_pegawai = ? AND a.tanggal = ?", 'is', [(int) $p['id'], $hariIni]);
      $utama = $buka ?: $hi;
      hBalas([
         'terdaftar' => true,
         'tertaut_otomatis' => $baruTaut,
         'kelola' => $kelola,
         'pegawai' => ['nama' => $p['nama'], 'nip' => $p['nip'], 'jabatan' => $p['jabatan'], 'unit' => $p['unit']],
         'hari_ini' => $hi,
         'klinik' => $klinik,
         'bukti' => $utama ? (buktiDaftar($koneksi, [(int) $utama['id']])[(int) $utama['id']] ?? (object) []) : (object) [],
         'shift_hari_ini' => shiftHari($koneksi, (int) $p['id'], $hariIni),
         'absen_terbuka' => $buka,
         'riwayat' => $riwayat,
         'rekap' => hrdRekap($koneksi, $idc, $bulanIni, (int) $p['id'])[0] ?? null,
         'jadwal' => $jadwal,
         'cuti' => $cuti,
         'pengajuan' => hrdQ($koneksi, "SELECT id, jenis, tanggal, jam_mulai, jam_selesai, menit, alasan, status, catatan, diputuskan_oleh FROM hrd_pengajuan WHERE id_pegawai = ? ORDER BY id DESC LIMIT 30", 'i', [(int) $p['id']]),
         'lupa_pulang' => hrdQ($koneksi, "SELECT a.tanggal, a.jam_masuk FROM hrd_absensi a WHERE a.id_pegawai = ? AND " . SQL_LUPA_PULANG . " AND a.tanggal >= ?
            AND NOT EXISTS (SELECT 1 FROM hrd_pengajuan g WHERE g.id_pegawai = a.id_pegawai AND g.jenis = 'koreksi' AND g.tanggal = a.tanggal AND g.status = 'diajukan') ORDER BY a.tanggal DESC",
            'iss', [(int) $p['id'], date('Y-m-d H:i:s', time() - HRD_JAM_BUKA_MAKS * 3600), date('Y-m-d', strtotime('-' . KOREKSI_HARI . ' day'))]),
         'saldo_cuti' => ['kuota' => (int) $p['kuota_cuti'], 'pakai' => $terpakai['pakai'], 'tunggu' => $terpakai['tunggu']],
         'slip' => $slip,
         'ip' => $ip,
         'ip_boleh' => hrdIpDiizinkan($set['ip_absen'], $ip),
         'server_waktu' => date('Y-m-d H:i:s'),
      ]);
   }

   case 'absen': {
      $p = pegawaiSaya($koneksi, $idc, $idUser);
      if (!$p && $dariMobile) $p = pegawaiTautOtomatis($koneksi, $idc, $idUser, $role, $namaUser, $namaUser);
      if (!$p) hGagal('Akun Anda belum ditautkan ke data pegawai. Hubungi HRD.', 403);
      $set = hrdSetting($koneksi, $idc);
      $ip = hrdIpKlien();
      if (!hrdIpDiizinkan($set['ip_absen'], $ip)) hGagal("Absen hanya bisa dari jaringan klinik (IP Anda: $ip).", 403);
      $klinik = hrdLokasiKlinik($koneksi, $idc);
      $bukti = buktiAbsen($in, $klinik);
      if ($klinik['tolak_luar'] && $klinik['lat'] !== null) {
         if ($bukti['jarak'] === null) hGagal($dariMobile ? 'Lokasi belum terbaca. Aktifkan GPS dan izin lokasi, lalu coba lagi.' : 'Klinik ini mewajibkan lokasi. Silakan absen lewat aplikasi mobile Medisafe.', 403);
         if (!$bukti['dalam_area']) hGagal('Anda berada ' . teksJarak($bukti['jarak']) . ' dari klinik. Absen hanya bisa dalam radius ' . teksJarak($klinik['radius']) . '.', 403);
      }
      $berkas = $_FILES['foto'] ?? null;
      $adaFoto = $berkas && ($berkas['error'] ?? 1) === UPLOAD_ERR_OK && is_uploaded_file($berkas['tmp_name']) && $berkas['size'] <= 5 * 1024 * 1024;
      if ($dariMobile && $klinik['wajib_foto'] && !$adaFoto) hGagal('Foto wajah wajib diambil saat absen.');
      // dipanggil setelah semua pemeriksaan lolos, sebelum absensi dicatat
      $simpanFoto = function (string $tipe) use ($adaFoto, $berkas, $idc, $p, $dariMobile, $klinik): ?string {
         $foto = $adaFoto ? hrdSimpanFoto($berkas['tmp_name'], $idc, (int) $p['id'], $tipe) : null;
         if (!$foto && $dariMobile && $klinik['wajib_foto']) hGagal('Foto tidak bisa disimpan. Ambil ulang foto lalu coba lagi.', 500);
         return $foto;
      };
      $simpanBukti = function (int $idAbsensi, string $tipe, ?string $foto) use ($koneksi, $idc, $p, $bukti, $ip): void {
         $n = hrdX($koneksi, "INSERT INTO hrd_absensi_bukti (id_absensi, id_customer, id_pegawai, tipe, foto, wajah, lat, lng, akurasi, jarak, dalam_area, perangkat_id, perangkat, user_agent, ip)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)", 'iiissiddiiissss', [$idAbsensi, $idc, (int) $p['id'], $tipe, $foto, $foto ? $bukti['wajah'] : null, $bukti['lat'], $bukti['lng'],
            $bukti['akurasi'], $bukti['jarak'], $bukti['dalam_area'], $bukti['perangkat_id'], $bukti['perangkat'], $bukti['user_agent'], $ip]);
         if ($n <= 0 && ($f = hrdPathFoto($foto))) @unlink($f);
      };
      $tipe = (string) ($in['tipe'] ?? '');
      $sekarang = date('Y-m-d H:i:s');
      $buka = hrdSatu($koneksi, "SELECT * FROM hrd_absensi WHERE id_pegawai = ? AND jam_masuk IS NOT NULL AND jam_pulang IS NULL AND jam_masuk >= ? ORDER BY jam_masuk DESC LIMIT 1", 'is', [(int) $p['id'], date('Y-m-d H:i:s', time() - HRD_JAM_BUKA_MAKS * 3600)]);
      if ($tipe === 'masuk') {
         if ($buka) hGagal('Anda sudah absen masuk pukul ' . substr($buka['jam_masuk'], 11, 5) . ' dan belum absen pulang.');
         $tanggal = date('Y-m-d');
         $ada = hrdSatu($koneksi, "SELECT status, jam_masuk FROM hrd_absensi WHERE id_pegawai = ? AND tanggal = ?", 'is', [(int) $p['id'], $tanggal]);
         if ($ada) hGagal($ada['jam_masuk'] ? 'Absensi hari ini sudah tercatat.' : 'Hari ini sudah dicatat HRD sebagai ' . (HRD_STATUS_ABSEN[$ada['status']] ?? $ada['status']) . '.');
         $shift = shiftHari($koneksi, (int) $p['id'], $tanggal);
         $telat = hitungTelat($shift, $tanggal, $sekarang);
         $foto = $simpanFoto('masuk');
         $id = hrdX($koneksi, "INSERT INTO hrd_absensi (id_customer, id_pegawai, tanggal, id_shift, status, jam_masuk, telat_menit, ip_masuk, sumber)
            VALUES (?, ?, ?, ?, 'hadir', ?, ?, ?, ?)", 'iisisiss', [$idc, (int) $p['id'], $tanggal, $shift['id'] ?? null, $sekarang, $telat, $ip, $dariMobile ? 'mobile' : 'mandiri']);
         if ($id <= 0) {
            if ($f = hrdPathFoto($foto)) @unlink($f);
            hGagal('Gagal menyimpan absensi, coba lagi.', 500);
         }
         $simpanBukti($id, 'masuk', $foto);
         hBalas(['message' => 'Absen masuk tercatat pukul ' . date('H:i') . ($telat > 0 ? " (terlambat $telat menit)" : ''), 'telat' => $telat]);
      }
      if ($tipe === 'pulang') {
         if (!$buka) hGagal('Belum ada absen masuk yang bisa ditutup.');
         $foto = $simpanFoto('pulang');
         // "jam_pulang IS NULL": ketukan ganda tidak menimpa jam pulang yang sudah tercatat
         if (hrdX($koneksi, "UPDATE hrd_absensi SET jam_pulang = ?, ip_pulang = ?, updated_at = NOW() WHERE id = ? AND jam_pulang IS NULL", 'ssi', [$sekarang, $ip, (int) $buka['id']]) <= 0) {
            if ($f = hrdPathFoto($foto)) @unlink($f);
            hGagal('Absen pulang gagal disimpan atau sudah tercatat. Muat ulang lalu periksa kembali.', 500);
         }
         $simpanBukti((int) $buka['id'], 'pulang', $foto);
         $durasi = (int) ((strtotime($sekarang) - strtotime($buka['jam_masuk'])) / 60);
         hBalas(['message' => 'Absen pulang tercatat pukul ' . date('H:i') . sprintf(' (kerja %d jam %d menit)', intdiv($durasi, 60), $durasi % 60)]);
      }
      hGagal('Tipe absen tidak valid.');
   }

   case 'absensi_foto': {
      $b = hrdSatu($koneksi, "SELECT id_pegawai, foto FROM hrd_absensi_bukti WHERE id = ? AND id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      $boleh = $b && ($kelola || (int) (pegawaiSaya($koneksi, $idc, $idUser)['id'] ?? 0) === (int) $b['id_pegawai']);
      $f = $boleh ? hrdPathFoto($b['foto']) : null;
      if (!$f) hGagal('Foto tidak ditemukan.', 404);
      header('Content-Type: image/jpeg');
      header('Content-Length: ' . filesize($f));
      header('X-Content-Type-Options: nosniff');
      readfile($f);
      exit;
   }

   case 'cuti_ajukan': {
      if ($kelola && !empty($in['id_pegawai'])) {
         $p = pegawaiFaskes($koneksi, $idc, $in['id_pegawai']);
      } else {
         $p = pegawaiSaya($koneksi, $idc, $idUser);
         if (!$p) hGagal('Akun Anda belum ditautkan ke data pegawai. Hubungi HRD.', 403);
      }
      $jenis = (string) ($in['jenis'] ?? '');
      if (!isset(HRD_JENIS_CUTI[$jenis])) hGagal('Jenis cuti tidak valid.');
      $mulai = hTgl($in['tgl_mulai'] ?? '');
      $selesai = hTgl($in['tgl_selesai'] ?? '');
      if (!$mulai || !$selesai || $selesai < $mulai) hGagal('Tanggal mulai/selesai tidak valid.');
      $hari = hrdHari($mulai, $selesai);
      if ($hari > 90) hGagal('Maksimal 90 hari per pengajuan.');
      $alasan = hS($in['alasan'] ?? '', 500);
      if (!$alasan) hGagal('Alasan wajib diisi.');
      if (cutiBentrok($koneksi, (int) $p['id'], $mulai, $selesai)) hGagal('Sudah ada pengajuan cuti/izin pada tanggal tersebut.');
      if ($jenis === 'cuti_tahunan') {
         $t = hrdCutiTerpakai($koneksi, (int) $p['id'], (int) substr($mulai, 0, 4));
         $sisa = (int) $p['kuota_cuti'] - $t['pakai'] - $t['tunggu'];
         if ($hari > $sisa) hGagal("Sisa cuti tahunan tidak cukup (sisa $sisa hari, termasuk yang masih menunggu persetujuan).");
      }
      $id = hrdX($koneksi, "INSERT INTO hrd_cuti (id_customer, id_pegawai, jenis, tgl_mulai, tgl_selesai, hari, alasan, diajukan_oleh) VALUES (?,?,?,?,?,?,?,?)",
         'iisssiss', [$idc, (int) $p['id'], $jenis, $mulai, $selesai, $hari, $alasan, $namaUser]);
      if ($id <= 0) hGagal('Gagal menyimpan pengajuan.', 500);
      hLog($koneksi, 'cuti_ajukan', ['id' => $id, 'pegawai' => $p['nama']], HRD_JENIS_CUTI[$jenis] . " $mulai s/d $selesai", $idc);
      hBalas(['message' => 'Pengajuan terkirim, menunggu persetujuan HRD.', 'id' => $id]);
   }

   case 'cuti_batal': {
      $c = hrdSatu($koneksi, "SELECT c.*, p.id_user FROM hrd_cuti c JOIN hrd_pegawai p ON p.id = c.id_pegawai WHERE c.id = ? AND c.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$c) hGagal('Pengajuan tidak ditemukan.', 404);
      if ((int) $c['id_user'] !== $idUser && !$kelola) hGagal('Akses ditolak', 403);
      if ($c['status'] !== 'diajukan') hGagal('Hanya pengajuan yang belum diputuskan yang bisa dibatalkan.');
      hrdX($koneksi, "UPDATE hrd_cuti SET status = 'dibatalkan' WHERE id = ?", 'i', [(int) $c['id']]);
      hBalas(['message' => 'Pengajuan dibatalkan.']);
   }

   case 'riwayat': {
      $p = pegawaiSaya($koneksi, $idc, $idUser);
      if (!$p) hGagal('Akun Anda belum ditautkan ke data pegawai. Hubungi HRD.', 403);
      $b = hBulan($in['bulan'] ?? '');
      hBalas(['bulan' => $b, 'riwayat' => riwayatBulan($koneksi, (int) $p['id'], $b), 'rekap' => hrdRekap($koneksi, $idc, $b, (int) $p['id'])[0] ?? null]);
   }

   case 'pengajuan_ajukan': {
      if ($kelola && !empty($in['id_pegawai'])) {
         $p = pegawaiFaskes($koneksi, $idc, $in['id_pegawai']);
      } else {
         $p = pegawaiSaya($koneksi, $idc, $idUser);
         if (!$p) hGagal('Akun Anda belum ditautkan ke data pegawai. Hubungi HRD.', 403);
      }
      $jenis = (string) ($in['jenis'] ?? '');
      if (!isset(HRD_JENIS_PENGAJUAN[$jenis])) hGagal('Jenis pengajuan tidak valid.');
      $t = hTgl($in['tanggal'] ?? '');
      if (!$t) hGagal('Tanggal tidak valid.');
      $hariIni = date('Y-m-d');
      if ($t < date('Y-m-d', strtotime('-' . KOREKSI_HARI . ' day'))) hGagal('Pengajuan paling lama ' . KOREKSI_HARI . ' hari ke belakang.');
      if ($t > ($jenis === 'koreksi' ? $hariIni : date('Y-m-d', strtotime('+31 day')))) hGagal($jenis === 'koreksi' ? 'Koreksi hanya untuk hari ini atau hari yang sudah lewat.' : 'Lembur paling jauh 31 hari ke depan.');
      $jam = function ($v) use ($t): ?string {
         $v = trim((string) ($v ?? ''));
         if ($v === '') return null;
         if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) hGagal('Format jam tidak valid (JJ:MM).');
         return "$t $v:00";
      };
      $mulai = $jam($in['jam_mulai'] ?? '');
      $selesai = $jam($in['jam_selesai'] ?? '');
      $alasan = hS($in['alasan'] ?? '', 500);
      if (!$alasan) hGagal('Alasan wajib diisi.');
      $menit = 0;
      if ($jenis === 'koreksi') {
         if (!$mulai && !$selesai) hGagal('Isi jam masuk atau jam pulang yang benar.');
         $a = hrdSatu($koneksi, "SELECT jam_masuk FROM hrd_absensi WHERE id_pegawai = ? AND tanggal = ?", 'is', [(int) $p['id'], $t]);
         $dasar = $mulai ?: ($a['jam_masuk'] ?? null);
         if (!$dasar) hGagal('Belum ada absen masuk pada tanggal itu. Isi juga jam masuknya.');
         if ($selesai && $selesai <= $dasar) $selesai = date('Y-m-d H:i:s', strtotime($selesai . ' +1 day')); // shift malam
         if (max($dasar, (string) $selesai) > date('Y-m-d H:i:s')) hGagal('Jam yang diajukan belum terjadi.');
         if (hrdSatu($koneksi, "SELECT 1 FROM hrd_pengajuan WHERE id_pegawai = ? AND jenis = 'koreksi' AND tanggal = ? AND status = 'diajukan'", 'is', [(int) $p['id'], $t])) hGagal('Koreksi untuk tanggal itu sudah diajukan dan masih menunggu.');
      } else {
         if (!$mulai || !$selesai) hGagal('Jam mulai dan jam selesai lembur wajib diisi.');
         if ($selesai <= $mulai) $selesai = date('Y-m-d H:i:s', strtotime($selesai . ' +1 day'));
         $menit = (int) ((strtotime($selesai) - strtotime($mulai)) / 60);
         if ($menit > LEMBUR_MAKS) hGagal('Lembur maksimal ' . intdiv(LEMBUR_MAKS, 60) . ' jam per pengajuan. Periksa jam mulai dan selesainya.');
         if (hrdSatu($koneksi, "SELECT 1 FROM hrd_pengajuan WHERE id_pegawai = ? AND jenis = 'lembur' AND status IN ('diajukan','disetujui') AND jam_mulai < ? AND jam_selesai > ? LIMIT 1", 'iss', [(int) $p['id'], $selesai, $mulai])) hGagal('Sudah ada pengajuan lembur pada jam tersebut.');
      }
      $id = hrdX($koneksi, "INSERT INTO hrd_pengajuan (id_customer, id_pegawai, jenis, tanggal, jam_mulai, jam_selesai, menit, alasan, diajukan_oleh) VALUES (?,?,?,?,?,?,?,?,?)",
         'iissssiss', [$idc, (int) $p['id'], $jenis, $t, $mulai, $selesai, $menit, $alasan, $namaUser]);
      if ($id <= 0) hGagal('Gagal menyimpan pengajuan.', 500);
      hLog($koneksi, $jenis . '_ajukan', ['id' => $id, 'pegawai' => $p['nama']], HRD_JENIS_PENGAJUAN[$jenis] . " $t", $idc);
      hBalas(['message' => 'Pengajuan terkirim, menunggu persetujuan HRD.', 'id' => $id]);
   }

   case 'pengajuan_batal': {
      $c = hrdSatu($koneksi, "SELECT g.*, p.id_user FROM hrd_pengajuan g JOIN hrd_pegawai p ON p.id = g.id_pegawai WHERE g.id = ? AND g.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$c) hGagal('Pengajuan tidak ditemukan.', 404);
      if ((int) $c['id_user'] !== $idUser && !$kelola) hGagal('Akses ditolak', 403);
      if (hrdX($koneksi, "UPDATE hrd_pengajuan SET status = 'dibatalkan' WHERE id = ? AND status = 'diajukan'", 'i', [(int) $c['id']]) <= 0) hGagal('Hanya pengajuan yang belum diputuskan yang bisa dibatalkan.');
      hBalas(['message' => 'Pengajuan dibatalkan.']);
   }

   // =====================================================================
   // KELOLA: PEGAWAI
   // =====================================================================
   case 'ringkasan': {
      $hariIni = date('Y-m-d');
      $batas = date('Y-m-d', strtotime('+60 day'));
      hBalas([
         'pegawai_aktif' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1", 'i', [$idc])['n'] ?? 0),
         'hadir_hari_ini' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_absensi WHERE id_customer = ? AND tanggal = ? AND status = 'hadir'", 'is', [$idc, $hariIni])['n'] ?? 0),
         'jadwal_hari_ini' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_jadwal j JOIN hrd_pegawai p ON p.id = j.id_pegawai AND p.aktif = 1 WHERE j.id_customer = ? AND j.tanggal = ? AND j.id_shift IS NOT NULL", 'is', [$idc, $hariIni])['n'] ?? 0),
         'cuti_menunggu' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_cuti WHERE id_customer = ? AND status = 'diajukan'", 'i', [$idc])['n'] ?? 0),
         'pengajuan_menunggu' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_pengajuan WHERE id_customer = ? AND status = 'diajukan'", 'i', [$idc])['n'] ?? 0),
         'telat_hari_ini' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_absensi WHERE id_customer = ? AND tanggal = ? AND status = 'hadir' AND telat_menit > 0", 'is', [$idc, $hariIni])['n'] ?? 0),
         'belum_absen' => (int) (hrdSatu($koneksi, "SELECT COUNT(*) n FROM hrd_jadwal j JOIN hrd_pegawai p ON p.id = j.id_pegawai AND p.aktif = 1 WHERE j.id_customer = ? AND j.tanggal = ? AND j.id_shift IS NOT NULL
            AND NOT EXISTS (SELECT 1 FROM hrd_absensi a WHERE a.id_pegawai = j.id_pegawai AND a.tanggal = j.tanggal)
            AND NOT EXISTS (SELECT 1 FROM hrd_cuti c WHERE c.id_pegawai = j.id_pegawai AND c.status = 'disetujui' AND j.tanggal BETWEEN c.tgl_mulai AND c.tgl_selesai)", 'is', [$idc, $hariIni])['n'] ?? 0),
         'lupa_pulang' => hrdQ($koneksi, "SELECT a.tanggal, a.jam_masuk, p.nama FROM hrd_absensi a JOIN hrd_pegawai p ON p.id = a.id_pegawai
            WHERE a.id_customer = ? AND " . SQL_LUPA_PULANG . " AND a.tanggal >= ? ORDER BY a.tanggal DESC, p.nama LIMIT 50", 'iss', [$idc, date('Y-m-d H:i:s', time() - HRD_JAM_BUKA_MAKS * 3600), date('Y-m-d', strtotime('-7 day'))]),
         'dokumen_habis' => hrdQ($koneksi, "SELECT id, nama, no_str, str_berlaku, no_sip, sip_berlaku FROM hrd_pegawai
            WHERE id_customer = ? AND aktif = 1 AND ((str_berlaku IS NOT NULL AND str_berlaku <= ?) OR (sip_berlaku IS NOT NULL AND sip_berlaku <= ?))
            ORDER BY LEAST(COALESCE(str_berlaku,'9999-12-31'), COALESCE(sip_berlaku,'9999-12-31'))", 'iss', [$idc, $batas, $batas]),
      ]);
   }

   case 'pegawai_list': {
      $rows = hrdQ($koneksi, "SELECT p.id, p.nip, p.nama, p.jabatan, p.unit, p.status_kerja, p.tgl_masuk, p.telp, p.aktif, p.str_berlaku, p.sip_berlaku,
            p.gaji_pokok, p.id_user, u.username, u.roles
         FROM hrd_pegawai p LEFT JOIN ms_users u ON u.id_user = p.id_user AND u.id_customer = p.id_customer
         WHERE p.id_customer = ? ORDER BY p.aktif DESC, p.nama", 'i', [$idc]);
      hBalas(['data' => $rows]);
   }

   case 'pegawai_get': {
      $p = pegawaiFaskes($koneksi, $idc, $in['id'] ?? 0);
      $p['komponen'] = hrdQ($koneksi, "SELECT jenis, nama, nominal FROM hrd_komponen WHERE id_pegawai = ? ORDER BY jenis DESC, id", 'i', [(int) $p['id']]);
      hBalas(['data' => $p]);
   }

   case 'akun_list': {
      // akun login faskes untuk ditautkan (yang belum dipakai pegawai lain)
      $kecuali = (int) ($in['id_pegawai'] ?? 0);
      $rows = hrdQ($koneksi, "SELECT u.id_user, u.fullname, u.username, u.roles FROM ms_users u
         WHERE u.id_customer = ? AND u.roles <> 'console'
           AND NOT EXISTS (SELECT 1 FROM hrd_pegawai p WHERE p.id_user = u.id_user AND p.id_customer = u.id_customer AND p.id <> ?)
         ORDER BY u.fullname", 'ii', [$idc, $kecuali]);
      hBalas(['data' => $rows]);
   }

   case 'pegawai_simpan': {
      $id = (int) ($in['id'] ?? 0);
      if ($id) pegawaiFaskes($koneksi, $idc, $id);
      $nama = hS($in['nama'] ?? '', 120);
      if (!$nama) hGagal('Nama pegawai wajib diisi.');
      $status = (string) ($in['status_kerja'] ?? 'tetap');
      if (!isset(HRD_STATUS_KERJA[$status])) $status = 'tetap';
      $jk = in_array($in['jk'] ?? '', ['L', 'P'], true) ? $in['jk'] : null;
      $idU = (int) ($in['id_user'] ?? 0) ?: null;
      if ($idU) {
         if (!hrdSatu($koneksi, "SELECT 1 FROM ms_users WHERE id_user = ? AND id_customer = ?", 'ii', [$idU, $idc])) hGagal('Akun login tidak ditemukan di faskes ini.');
         if (hrdSatu($koneksi, "SELECT 1 FROM hrd_pegawai WHERE id_user = ? AND id_customer = ? AND id <> ?", 'iii', [$idU, $idc, $id])) hGagal('Akun login itu sudah ditautkan ke pegawai lain.');
      }
      $email = hS($in['email'] ?? '', 120);
      if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) hGagal('Format email tidak valid.');
      $nik = hS($in['nik'] ?? '', 20);
      if ($nik && !preg_match('/^\d{16}$/', $nik)) hGagal('NIK harus 16 digit angka.');
      $kuota = max(0, min(60, (int) ($in['kuota_cuti'] ?? 12)));
      $gaji = max(0, hAngka($in['gaji_pokok'] ?? 0));
      $v = [
         $idU, hS($in['nip'] ?? '', 40), $nama, $nik, $jk, hS($in['tempat_lahir'] ?? '', 80), hTgl($in['tgl_lahir'] ?? ''), hS($in['alamat'] ?? ''),
         hS($in['telp'] ?? '', 30), $email, hS($in['jabatan'] ?? '', 80), hS($in['unit'] ?? '', 80), $status, hTgl($in['tgl_masuk'] ?? ''),
         hTgl($in['tgl_keluar'] ?? ''), hS($in['no_str'] ?? '', 60), hTgl($in['str_berlaku'] ?? ''), hS($in['no_sip'] ?? '', 60),
         hTgl($in['sip_berlaku'] ?? ''), hS($in['bank'] ?? '', 60), hS($in['no_rekening'] ?? '', 40), $gaji, $kuota,
         ($in['aktif'] ?? '1') === '0' ? 0 : 1,
      ];
      $kolom = 'id_user=?, nip=?, nama=?, nik=?, jk=?, tempat_lahir=?, tgl_lahir=?, alamat=?, telp=?, email=?, jabatan=?, unit=?, status_kerja=?, tgl_masuk=?,
         tgl_keluar=?, no_str=?, str_berlaku=?, no_sip=?, sip_berlaku=?, bank=?, no_rekening=?, gaji_pokok=?, kuota_cuti=?, aktif=?';
      $tipe = 'issssssssssssssssssssiii';
      $koneksi->begin_transaction();
      if ($id) {
         $ok = hrdX($koneksi, "UPDATE hrd_pegawai SET $kolom, updated_at = NOW() WHERE id = ? AND id_customer = ?", $tipe . 'ii', array_merge($v, [$id, $idc])) >= 0;
      } else {
         $id = hrdX($koneksi, "INSERT INTO hrd_pegawai SET $kolom, id_customer = ?, created_by = ?", $tipe . 'is', array_merge($v, [$idc, $namaUser]));
         $ok = $id > 0;
      }
      if (!$ok) { $koneksi->rollback(); hGagal('Gagal menyimpan data pegawai.', 500); }
      // komponen gaji tetap (tunjangan/potongan bulanan)
      $komp = json_decode((string) ($in['komponen'] ?? '[]'), true);
      hrdX($koneksi, "DELETE FROM hrd_komponen WHERE id_pegawai = ? AND id_customer = ?", 'ii', [$id, $idc]);
      foreach (is_array($komp) ? array_slice($komp, 0, 30) : [] as $k) {
         $jenisK = ($k['jenis'] ?? '') === 'potongan' ? 'potongan' : 'tunjangan';
         $namaK = hS($k['nama'] ?? '', 80);
         $nom = max(0, hAngka($k['nominal'] ?? 0));
         if (!$namaK) continue;
         hrdX($koneksi, "INSERT INTO hrd_komponen (id_customer, id_pegawai, jenis, nama, nominal) VALUES (?,?,?,?,?)", 'iissi', [$idc, $id, $jenisK, $namaK, $nom]);
      }
      $koneksi->commit();
      hLog($koneksi, empty($in['id']) ? 'pegawai_tambah' : 'pegawai_ubah', ['id' => $id], $nama, $idc);
      hBalas(['message' => 'Data pegawai tersimpan.', 'id' => $id]);
   }

   case 'pegawai_hapus': {
      $p = pegawaiFaskes($koneksi, $idc, $in['id'] ?? 0);
      $riwayat = hrdSatu($koneksi, "SELECT (SELECT COUNT(*) FROM hrd_absensi WHERE id_pegawai = ?) + (SELECT COUNT(*) FROM hrd_gaji_detail WHERE id_pegawai = ?) + (SELECT COUNT(*) FROM hrd_cuti WHERE id_pegawai = ?) + (SELECT COUNT(*) FROM hrd_pengajuan WHERE id_pegawai = ?) n", 'iiii', array_fill(0, 4, (int) $p['id']));
      if ((int) ($riwayat['n'] ?? 0) > 0) hGagal('Pegawai sudah punya riwayat absensi/cuti/gaji. Nonaktifkan saja (ubah status menjadi nonaktif).');
      foreach (['hrd_komponen', 'hrd_jadwal'] as $t) hrdX($koneksi, "DELETE FROM $t WHERE id_pegawai = ? AND id_customer = ?", 'ii', [(int) $p['id'], $idc]);
      hrdX($koneksi, "DELETE FROM hrd_pegawai WHERE id = ? AND id_customer = ?", 'ii', [(int) $p['id'], $idc]);
      hLog($koneksi, 'pegawai_hapus', ['id' => (int) $p['id']], $p['nama'], $idc);
      hBalas(['message' => 'Pegawai dihapus.']);
   }

   // =====================================================================
   // KELOLA: SHIFT & JADWAL
   // =====================================================================
   case 'shift_list':
      hBalas(['data' => hrdQ($koneksi, "SELECT * FROM hrd_shift WHERE id_customer = ? ORDER BY aktif DESC, jam_masuk", 'i', [$idc])]);

   case 'shift_simpan': {
      $id = (int) ($in['id'] ?? 0);
      $nama = hS($in['nama'] ?? '', 40);
      $kode = mb_strtoupper((string) hS($in['kode'] ?? '', 5));
      $masuk = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($in['jam_masuk'] ?? '')) ? $in['jam_masuk'] : null;
      $pulang = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($in['jam_pulang'] ?? '')) ? $in['jam_pulang'] : null;
      if (!$nama || !$kode || !$masuk || !$pulang) hGagal('Nama, kode, jam masuk dan jam pulang wajib diisi.');
      $tol = max(0, min(240, (int) ($in['toleransi'] ?? 0)));
      $warna = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($in['warna'] ?? '')) ? $in['warna'] : '#5d87ff';
      $aktif = ($in['aktif'] ?? '1') === '0' ? 0 : 1;
      if ($id) {
         if (!hrdSatu($koneksi, "SELECT 1 FROM hrd_shift WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc])) hGagal('Shift tidak ditemukan.', 404);
         hrdX($koneksi, "UPDATE hrd_shift SET nama=?, kode=?, jam_masuk=?, jam_pulang=?, toleransi=?, warna=?, aktif=? WHERE id=? AND id_customer=?", 'ssssisiii', [$nama, $kode, $masuk, $pulang, $tol, $warna, $aktif, $id, $idc]);
      } else {
         $id = hrdX($koneksi, "INSERT INTO hrd_shift (id_customer, nama, kode, jam_masuk, jam_pulang, toleransi, warna, aktif) VALUES (?,?,?,?,?,?,?,?)", 'issssisi', [$idc, $nama, $kode, $masuk, $pulang, $tol, $warna, $aktif]);
      }
      hBalas(['message' => 'Shift tersimpan.', 'id' => $id]);
   }

   case 'shift_hapus': {
      $id = (int) ($in['id'] ?? 0);
      if (!hrdSatu($koneksi, "SELECT 1 FROM hrd_shift WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc])) hGagal('Shift tidak ditemukan.', 404);
      if (hrdSatu($koneksi, "SELECT 1 FROM hrd_jadwal WHERE id_shift = ? LIMIT 1", 'i', [$id]) || hrdSatu($koneksi, "SELECT 1 FROM hrd_absensi WHERE id_shift = ? LIMIT 1", 'i', [$id])) {
         hGagal('Shift sudah dipakai di jadwal/absensi. Nonaktifkan saja.');
      }
      hrdX($koneksi, "DELETE FROM hrd_shift WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
      hBalas(['message' => 'Shift dihapus.']);
   }

   case 'jadwal_get': {
      $b = hBulan($in['bulan'] ?? '');
      hBalas([
         'bulan' => $b,
         'pegawai' => hrdQ($koneksi, "SELECT id, nama, jabatan, unit FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1 ORDER BY unit, nama", 'i', [$idc]),
         'shift' => hrdQ($koneksi, "SELECT id, nama, kode, jam_masuk, jam_pulang, warna, aktif FROM hrd_shift WHERE id_customer = ? ORDER BY jam_masuk", 'i', [$idc]),
         'jadwal' => hrdQ($koneksi, "SELECT id_pegawai, tanggal, id_shift FROM hrd_jadwal WHERE id_customer = ? AND tanggal LIKE ?", 'is', [$idc, $b . '%']),
         'cuti' => hrdQ($koneksi, "SELECT id_pegawai, jenis, tgl_mulai, tgl_selesai FROM hrd_cuti WHERE id_customer = ? AND status = 'disetujui' AND tgl_mulai <= ? AND tgl_selesai >= ?", 'iss', [$idc, date('Y-m-t', strtotime($b . '-01')), $b . '-01']),
      ]);
   }

   case 'jadwal_simpan':
   case 'jadwal_massal': {
      // jadwal_simpan: satu sel; jadwal_massal: beberapa pegawai x rentang tanggal x hari tertentu
      $shiftValid = [];
      foreach (hrdQ($koneksi, "SELECT id FROM hrd_shift WHERE id_customer = ?", 'i', [$idc]) as $r) $shiftValid[(int) $r['id']] = true;
      $isi = (string) ($in['id_shift'] ?? '');   // '' = kosongkan, 'L' = libur, angka = shift
      if ($isi !== '' && $isi !== 'L' && empty($shiftValid[(int) $isi])) hGagal('Shift tidak valid.');
      if ($aksi === 'jadwal_simpan') {
         $pegawai = [(int) ($in['id_pegawai'] ?? 0)];
         $t = hTgl($in['tanggal'] ?? '');
         if (!$t) hGagal('Tanggal tidak valid.');
         $tanggal = [$t];
      } else {
         $pegawai = array_map('intval', (array) json_decode((string) ($in['pegawai'] ?? '[]'), true));
         $mulai = hTgl($in['tgl_mulai'] ?? '');
         $selesai = hTgl($in['tgl_selesai'] ?? '');
         if (!$pegawai || !$mulai || !$selesai || $selesai < $mulai || hrdHari($mulai, $selesai) > 62) hGagal('Pilih pegawai dan rentang tanggal (maks. 62 hari).');
         $hariDipilih = array_map('intval', (array) json_decode((string) ($in['hari'] ?? '[0,1,2,3,4,5,6]'), true));
         $tanggal = [];
         for ($t = $mulai; $t <= $selesai; $t = date('Y-m-d', strtotime($t . ' +1 day'))) {
            if (in_array((int) date('w', strtotime($t)), $hariDipilih, true)) $tanggal[] = $t;
         }
      }
      $sah = [];
      foreach (hrdQ($koneksi, "SELECT id FROM hrd_pegawai WHERE id_customer = ?", 'i', [$idc]) as $r) $sah[(int) $r['id']] = true;
      $n = 0;
      foreach ($pegawai as $idp) {
         if (empty($sah[$idp])) continue;
         foreach ($tanggal as $t) {
            if ($isi === '') {
               hrdX($koneksi, "DELETE FROM hrd_jadwal WHERE id_pegawai = ? AND tanggal = ? AND id_customer = ?", 'isi', [$idp, $t, $idc]);
            } else {
               $sh = $isi === 'L' ? null : (int) $isi;
               hrdX($koneksi, "INSERT INTO hrd_jadwal (id_customer, id_pegawai, tanggal, id_shift) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE id_shift = VALUES(id_shift)", 'iisi', [$idc, $idp, $t, $sh]);
            }
            $n++;
         }
      }
      hBalas(['message' => "$n jadwal diperbarui.", 'jumlah' => $n]);
   }

   // =====================================================================
   // KELOLA: ABSENSI
   // =====================================================================
   case 'absensi_harian': {
      $t = hTgl($in['tanggal'] ?? '') ?: date('Y-m-d');
      $rows = hrdQ($koneksi, "SELECT p.id AS id_pegawai, p.nama, p.jabatan, p.unit,
            s.nama AS shift, s.jam_masuk AS shift_masuk, s.jam_pulang AS shift_pulang, j.id IS NOT NULL AND j.id_shift IS NULL AS libur,
            a.id, a.status, a.jam_masuk, a.jam_pulang, a.telat_menit, a.sumber, a.keterangan, a.ip_masuk, a.diubah_oleh,
            (SELECT c.jenis FROM hrd_cuti c WHERE c.id_pegawai = p.id AND c.status = 'disetujui' AND ? BETWEEN c.tgl_mulai AND c.tgl_selesai LIMIT 1) AS cuti
         FROM hrd_pegawai p
         LEFT JOIN hrd_jadwal j ON j.id_pegawai = p.id AND j.tanggal = ?
         LEFT JOIN hrd_shift s ON s.id = j.id_shift
         LEFT JOIN hrd_absensi a ON a.id_pegawai = p.id AND a.tanggal = ?
         WHERE p.id_customer = ? AND (p.aktif = 1 OR a.id IS NOT NULL)
         ORDER BY p.unit, p.nama", 'sssi', [$t, $t, $t, $idc]);
      // bukti absen + tanda yang perlu dicek HRD: perangkat baru, atau satu HP dipakai beberapa pegawai pada hari yang sama
      $bukti = [];
      foreach (hrdQ($koneksi, "SELECT b.id, b.id_absensi, b.tipe, b.foto IS NOT NULL AS ada_foto, b.wajah, b.lat, b.lng, b.akurasi, b.jarak, b.dalam_area, b.perangkat, b.ip,
            (b.perangkat_id IS NOT NULL AND EXISTS (SELECT 1 FROM hrd_absensi_bukti x WHERE x.id_pegawai = b.id_pegawai AND x.id < b.id AND x.perangkat_id IS NOT NULL)
               AND NOT EXISTS (SELECT 1 FROM hrd_absensi_bukti x WHERE x.id_pegawai = b.id_pegawai AND x.id < b.id AND x.perangkat_id = b.perangkat_id)) AS perangkat_baru,
            (SELECT GROUP_CONCAT(DISTINCT p2.nama SEPARATOR ', ') FROM hrd_absensi_bukti x JOIN hrd_absensi a2 ON a2.id = x.id_absensi JOIN hrd_pegawai p2 ON p2.id = x.id_pegawai
               WHERE x.id_customer = b.id_customer AND x.perangkat_id = b.perangkat_id AND x.id_pegawai <> b.id_pegawai AND a2.tanggal = a.tanggal) AS perangkat_bersama
         FROM hrd_absensi_bukti b JOIN hrd_absensi a ON a.id = b.id_absensi WHERE a.id_customer = ? AND a.tanggal = ?", 'is', [$idc, $t]) as $b) $bukti[(int) $b['id_absensi']][$b['tipe']] = $b;
      foreach ($rows as &$r) $r['bukti'] = $bukti[(int) $r['id']] ?? null;
      unset($r);
      hBalas(['tanggal' => $t, 'data' => $rows]);
   }

   case 'absensi_simpan': {
      $p = pegawaiFaskes($koneksi, $idc, $in['id_pegawai'] ?? 0);
      $t = hTgl($in['tanggal'] ?? '');
      if (!$t) hGagal('Tanggal tidak valid.');
      $status = (string) ($in['status'] ?? 'hadir');
      if (!isset(HRD_STATUS_ABSEN[$status])) hGagal('Status tidak valid.');
      $jam = function ($v, string $tanggalDasar) {
         $v = trim((string) ($v ?? ''));
         if ($v === '') return null;
         if (preg_match('/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}$/', $v)) return str_replace('T', ' ', $v) . ':00';
         if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) return $tanggalDasar . ' ' . $v . ':00';
         hGagal('Format jam tidak valid (JJ:MM).');
      };
      $masuk = $status === 'hadir' ? $jam($in['jam_masuk'] ?? '', $t) : null;
      $pulang = $status === 'hadir' ? $jam($in['jam_pulang'] ?? '', $t) : null;
      if ($status === 'hadir' && !$masuk) hGagal('Jam masuk wajib diisi untuk status hadir.');
      if ($masuk && $pulang && $pulang <= $masuk) $pulang = date('Y-m-d H:i:s', strtotime($pulang . ' +1 day')); // shift malam
      if (!simpanAbsensi($koneksi, $idc, $p, $t, $status, $masuk, $pulang, hS($in['keterangan'] ?? ''), $namaUser)) hGagal('Absensi gagal disimpan.', 500);
      hBalas(['message' => 'Absensi tersimpan.']);
   }

   case 'absensi_hapus': {
      $a = hrdSatu($koneksi, "SELECT a.*, p.nama FROM hrd_absensi a JOIN hrd_pegawai p ON p.id = a.id_pegawai WHERE a.id = ? AND a.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$a) hGagal('Absensi tidak ditemukan.', 404);
      foreach (hrdQ($koneksi, "SELECT foto FROM hrd_absensi_bukti WHERE id_absensi = ?", 'i', [(int) $a['id']]) as $b) if ($f = hrdPathFoto($b['foto'])) @unlink($f);
      hrdX($koneksi, "DELETE FROM hrd_absensi_bukti WHERE id_absensi = ?", 'i', [(int) $a['id']]);
      hrdX($koneksi, "DELETE FROM hrd_absensi WHERE id = ?", 'i', [(int) $a['id']]);
      logAktivitas($koneksi, 'hrd', 'absensi_hapus', ['pegawai' => $a['nama'], 'tanggal' => $a['tanggal']], 'Absensi dihapus HRD', $a, null, $idc);
      hBalas(['message' => 'Absensi dihapus.']);
   }

   case 'rekap':
      hBalas(['bulan' => hBulan($in['bulan'] ?? ''), 'data' => hrdRekap($koneksi, $idc, hBulan($in['bulan'] ?? ''))]);

   case 'setting_get':
      hBalas(['data' => hrdSetting($koneksi, $idc), 'gaji' => hrdSettingGaji($koneksi, $idc), 'lokasi' => hrdLokasiKlinik($koneksi, $idc), 'ip_anda' => hrdIpKlien()]);

   case 'setting_simpan': {
      $ip = trim(mb_substr((string) ($in['ip_absen'] ?? ''), 0, 1000));
      foreach (array_filter(array_map('trim', preg_split('/[\s,;]+/', $ip) ?: [])) as $pola) {
         if (!filter_var(rtrim($pola, '*'), FILTER_VALIDATE_IP) && !preg_match('/^[0-9a-fA-F:.]+\*$/', $pola)) hGagal("Format IP tidak valid: $pola");
      }
      $kuota = max(0, min(60, (int) ($in['kuota_cuti'] ?? 12)));
      if (isset($in['radius'])) {
         $lat = trim((string) ($in['lat'] ?? ''));
         $lng = trim((string) ($in['lng'] ?? ''));
         $titik = hrdKoordinat($lat, $lng);
         if (($lat !== '' || $lng !== '') && !$titik) hGagal('Koordinat klinik tidak valid. Contoh: 3.5935168 dan 98.5753784.');
         $radius = (int) $in['radius'];
         if ($radius < 20 || $radius > 5000) hGagal('Radius harus antara 20 dan 5000 meter.');
         $tolak = (int) !empty($in['tolak_luar']);
         if ($tolak && !$titik && !hrdLokasiKlinik($koneksi, $idc)['satusehat']) hGagal('Isi koordinat klinik dulu sebelum menolak absen dari luar area.');
         $foto = (int) !empty($in['wajib_foto']);
         $lama = hrdSatu($koneksi, "SELECT * FROM hrd_setting_lokasi WHERE id_customer = ?", 'i', [$idc]);
         if (hrdX($koneksi, "INSERT INTO hrd_setting_lokasi (id_customer, lat, lng, radius, wajib_foto, tolak_luar, updated_at) VALUES (?,?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE lat = VALUES(lat), lng = VALUES(lng), radius = VALUES(radius), wajib_foto = VALUES(wajib_foto), tolak_luar = VALUES(tolak_luar), updated_at = NOW()",
            'iddiii', [$idc, $titik['lat'] ?? null, $titik['lng'] ?? null, $radius, $foto, $tolak]) < 0) hGagal('Pengaturan lokasi gagal disimpan.', 500);
         logAktivitas($koneksi, 'hrd', 'lokasi_absen', ['tipe' => 'setting', 'id' => $idc], 'Pengaturan lokasi absen diubah', $lama, ['lat' => $titik['lat'] ?? null, 'lng' => $titik['lng'] ?? null, 'radius' => $radius, 'wajib_foto' => $foto, 'tolak_luar' => $tolak], $idc);
      }
      hrdX($koneksi, "INSERT INTO hrd_setting (id_customer, ip_absen, kuota_cuti, updated_at) VALUES (?,?,?,NOW())
         ON DUPLICATE KEY UPDATE ip_absen = VALUES(ip_absen), kuota_cuti = VALUES(kuota_cuti), updated_at = NOW()", 'isi', [$idc, $ip, $kuota]);
      if (isset($in['upah_lembur_jam'])) {
         $lama = hrdSettingGaji($koneksi, $idc);
         $baru = [];
         foreach ($lama as $k => $_) $baru[$k] = min(100000000, max(0, hAngka($in[$k] ?? 0)));
         if ($baru !== $lama) {
            if (hrdX($koneksi, "INSERT INTO hrd_setting_gaji (id_customer, upah_lembur_jam, potongan_alpa_hari, potongan_telat_menit, updated_at) VALUES (?,?,?,?,NOW())
               ON DUPLICATE KEY UPDATE upah_lembur_jam = VALUES(upah_lembur_jam), potongan_alpa_hari = VALUES(potongan_alpa_hari), potongan_telat_menit = VALUES(potongan_telat_menit), updated_at = NOW()",
               'iiii', [$idc, $baru['upah_lembur_jam'], $baru['potongan_alpa_hari'], $baru['potongan_telat_menit']]) < 0) hGagal('Tarif lembur dan potongan gagal disimpan.', 500);
            logAktivitas($koneksi, 'hrd', 'tarif_gaji', ['tipe' => 'setting', 'id' => $idc], 'Tarif lembur dan potongan kehadiran diubah', $lama, $baru, $idc);
         }
      }
      hBalas(['message' => 'Pengaturan tersimpan.']);
   }

   // =====================================================================
   // KELOLA: CUTI
   // =====================================================================
   case 'cuti_list': {
      $status = (string) ($in['status'] ?? '');
      $w = $status !== '' ? ' AND c.status = ?' : '';
      $tipe = 'i' . ($status !== '' ? 's' : '');
      $v = $status !== '' ? [$idc, $status] : [$idc];
      $rows = hrdQ($koneksi, "SELECT c.*, p.nama, p.jabatan, p.unit, p.kuota_cuti FROM hrd_cuti c JOIN hrd_pegawai p ON p.id = c.id_pegawai
         WHERE c.id_customer = ?$w ORDER BY c.status = 'diajukan' DESC, c.tgl_mulai DESC LIMIT 300", $tipe, $v);
      foreach ($rows as &$r) {
         if ($r['jenis'] === 'cuti_tahunan') {
            $t = hrdCutiTerpakai($koneksi, (int) $r['id_pegawai'], (int) substr($r['tgl_mulai'], 0, 4)); // termasuk baris ini bila sudah disetujui
            $r['sisa_cuti'] = (int) $r['kuota_cuti'] - $t['pakai'];
         }
      }
      unset($r);
      hBalas(['data' => $rows, 'pegawai' => hrdQ($koneksi, "SELECT id, nama FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1 ORDER BY nama", 'i', [$idc])]);
   }

   case 'cuti_putus': {
      $c = hrdSatu($koneksi, "SELECT c.*, p.nama, p.kuota_cuti FROM hrd_cuti c JOIN hrd_pegawai p ON p.id = c.id_pegawai WHERE c.id = ? AND c.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$c) hGagal('Pengajuan tidak ditemukan.', 404);
      if ($c['status'] !== 'diajukan') hGagal('Pengajuan ini sudah diputuskan.');
      $kep = (string) ($in['keputusan'] ?? '');
      if (!in_array($kep, ['disetujui', 'ditolak'], true)) hGagal('Keputusan tidak valid.');
      $catatan = hS($in['catatan'] ?? '');
      if ($kep === 'ditolak' && !$catatan) hGagal('Isi alasan penolakan.');
      if ($kep === 'disetujui' && $c['jenis'] === 'cuti_tahunan') {
         $t = hrdCutiTerpakai($koneksi, (int) $c['id_pegawai'], (int) substr($c['tgl_mulai'], 0, 4), (int) $c['id']);
         if ((int) $c['hari'] > (int) $c['kuota_cuti'] - $t['pakai']) hGagal('Sisa cuti tahunan pegawai tidak cukup.');
      }
      hrdX($koneksi, "UPDATE hrd_cuti SET status = ?, catatan = ?, diputuskan_oleh = ?, diputuskan_at = NOW() WHERE id = ?", 'sssi', [$kep, $catatan, $namaUser, (int) $c['id']]);
      hLog($koneksi, 'cuti_' . $kep, ['id' => (int) $c['id'], 'pegawai' => $c['nama']], HRD_JENIS_CUTI[$c['jenis']] . " {$c['tgl_mulai']} s/d {$c['tgl_selesai']}", $idc);
      hBalas(['message' => $kep === 'disetujui' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.']);
   }

   case 'cuti_cabut': {
      // membatalkan cuti yang sudah disetujui: kuota kembali dan tanggalnya dihitung sebagai hari kerja lagi
      $c = hrdSatu($koneksi, "SELECT c.*, p.nama FROM hrd_cuti c JOIN hrd_pegawai p ON p.id = c.id_pegawai WHERE c.id = ? AND c.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$c) hGagal('Pengajuan tidak ditemukan.', 404);
      $catatan = hS($in['catatan'] ?? '');
      if (!$catatan) hGagal('Isi alasan pembatalan.');
      if (hrdX($koneksi, "UPDATE hrd_cuti SET status = 'dibatalkan', catatan = ?, diputuskan_oleh = ?, diputuskan_at = NOW() WHERE id = ? AND status = 'disetujui'", 'ssi', [$catatan, $namaUser, (int) $c['id']]) <= 0) hGagal('Hanya cuti yang sudah disetujui yang bisa dibatalkan.');
      hLog($koneksi, 'cuti_dibatalkan', ['id' => (int) $c['id'], 'pegawai' => $c['nama']], HRD_JENIS_CUTI[$c['jenis']] . " {$c['tgl_mulai']} s/d {$c['tgl_selesai']}: $catatan", $idc);
      hBalas(['message' => 'Cuti dibatalkan. Kuotanya dikembalikan.']);
   }

   // =====================================================================
   // KELOLA: KOREKSI ABSENSI & LEMBUR
   // =====================================================================
   case 'pengajuan_list': {
      $w = '';
      $v = [$idc];
      foreach (['jenis', 'status'] as $k) if (($x = (string) ($in[$k] ?? '')) !== '') { $w .= " AND g.$k = ?"; $v[] = $x; }
      hBalas([
         'data' => hrdQ($koneksi, "SELECT g.*, p.nama, p.jabatan, p.unit, a.status AS absen_status, a.jam_masuk AS absen_masuk, a.jam_pulang AS absen_pulang
            FROM hrd_pengajuan g JOIN hrd_pegawai p ON p.id = g.id_pegawai LEFT JOIN hrd_absensi a ON a.id_pegawai = g.id_pegawai AND a.tanggal = g.tanggal
            WHERE g.id_customer = ?$w ORDER BY g.status = 'diajukan' DESC, g.tanggal DESC, g.id DESC LIMIT 300", 'i' . str_repeat('s', count($v) - 1), $v),
         'pegawai' => hrdQ($koneksi, "SELECT id, nama FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1 ORDER BY nama", 'i', [$idc]),
      ]);
   }

   case 'pengajuan_putus': {
      $c = hrdSatu($koneksi, "SELECT g.*, p.nama FROM hrd_pengajuan g JOIN hrd_pegawai p ON p.id = g.id_pegawai WHERE g.id = ? AND g.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$c) hGagal('Pengajuan tidak ditemukan.', 404);
      $kep = (string) ($in['keputusan'] ?? '');
      if (!in_array($kep, ['disetujui', 'ditolak'], true)) hGagal('Keputusan tidak valid.');
      $catatan = hS($in['catatan'] ?? '');
      if ($kep === 'ditolak' && !$catatan) hGagal('Isi alasan penolakan.');
      $koneksi->begin_transaction();
      // status diubah lebih dulu dengan syarat "diajukan": dua HRD yang menekan bersamaan tidak memproses dua kali
      if (hrdX($koneksi, "UPDATE hrd_pengajuan SET status = ?, catatan = ?, diputuskan_oleh = ?, diputuskan_at = NOW() WHERE id = ? AND status = 'diajukan'", 'sssi', [$kep, $catatan, $namaUser, (int) $c['id']]) <= 0) {
         $koneksi->rollback();
         hGagal('Pengajuan ini sudah diputuskan.');
      }
      if ($kep === 'disetujui' && $c['jenis'] === 'koreksi') {
         $a = hrdSatu($koneksi, "SELECT * FROM hrd_absensi WHERE id_pegawai = ? AND tanggal = ?", 'is', [(int) $c['id_pegawai'], $c['tanggal']]);
         $masuk = $c['jam_mulai'] ?: ($a['jam_masuk'] ?? null);
         $pulang = $c['jam_selesai'] ?: ($a['jam_pulang'] ?? null);
         if (!$masuk || ($pulang && $pulang <= $masuk)) { $koneksi->rollback(); hGagal('Absensi tanggal itu sudah berubah sehingga jamnya tidak cocok lagi. Tolak pengajuan ini, lalu koreksi lewat menu Absensi.'); }
         $ket = mb_substr('Koreksi: ' . $c['alasan'], 0, 255);
         if (!simpanAbsensi($koneksi, $idc, ['id' => (int) $c['id_pegawai'], 'nama' => $c['nama']], $c['tanggal'], 'hadir', $masuk, $pulang, $ket, $namaUser)) { $koneksi->rollback(); hGagal('Absensi gagal diperbarui.', 500); }
      }
      $koneksi->commit();
      hLog($koneksi, $c['jenis'] . '_' . $kep, ['id' => (int) $c['id'], 'pegawai' => $c['nama']], HRD_JENIS_PENGAJUAN[$c['jenis']] . " {$c['tanggal']}", $idc);
      hBalas(['message' => $kep === 'ditolak' ? 'Pengajuan ditolak.' : ($c['jenis'] === 'koreksi' ? 'Koreksi disetujui, absensi sudah diperbarui.' : 'Lembur disetujui.')]);
   }

   case 'pengajuan_cabut': {
      $c = hrdSatu($koneksi, "SELECT g.*, p.nama FROM hrd_pengajuan g JOIN hrd_pegawai p ON p.id = g.id_pegawai WHERE g.id = ? AND g.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$c) hGagal('Pengajuan tidak ditemukan.', 404);
      if ($c['jenis'] !== 'lembur') hGagal('Koreksi yang sudah disetujui diubah lewat menu Absensi.');
      $catatan = hS($in['catatan'] ?? '');
      if (!$catatan) hGagal('Isi alasan pembatalan.');
      if (hrdX($koneksi, "UPDATE hrd_pengajuan SET status = 'dibatalkan', catatan = ?, diputuskan_oleh = ?, diputuskan_at = NOW() WHERE id = ? AND status = 'disetujui'", 'ssi', [$catatan, $namaUser, (int) $c['id']]) <= 0) hGagal('Hanya lembur yang sudah disetujui yang bisa dibatalkan.');
      hLog($koneksi, 'lembur_dibatalkan', ['id' => (int) $c['id'], 'pegawai' => $c['nama']], "Lembur {$c['tanggal']}: $catatan", $idc);
      hBalas(['message' => 'Lembur dibatalkan.']);
   }

   // =====================================================================
   // KELOLA: PENGGAJIAN
   // =====================================================================
   case 'gaji_list':
      hBalas(['data' => hrdQ($koneksi, "SELECT g.*, COUNT(d.id) AS jumlah, COALESCE(SUM(d.gaji_bersih),0) AS total FROM hrd_gaji g
         LEFT JOIN hrd_gaji_detail d ON d.id_gaji = g.id WHERE g.id_customer = ? GROUP BY g.id ORDER BY g.periode DESC", 'i', [$idc])]);

   case 'gaji_buat': {
      $periode = hBulan($in['periode'] ?? '');
      if (hrdSatu($koneksi, "SELECT 1 FROM hrd_gaji WHERE id_customer = ? AND periode = ?", 'is', [$idc, $periode])) hGagal("Penggajian periode $periode sudah ada.");
      $peg = hrdQ($koneksi, "SELECT * FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1 ORDER BY nama", 'i', [$idc]);
      if (!$peg) hGagal('Belum ada pegawai aktif.');
      $rekap = [];
      foreach (hrdRekap($koneksi, $idc, $periode) as $r) $rekap[$r['id']] = $r;
      $tarif = hrdSettingGaji($koneksi, $idc);
      $koneksi->begin_transaction();
      $idG = hrdX($koneksi, "INSERT INTO hrd_gaji (id_customer, periode, dibuat_oleh) VALUES (?,?,?)", 'iss', [$idc, $periode, $namaUser]);
      if ($idG <= 0) { $koneksi->rollback(); hGagal('Gagal membuat penggajian.', 500); }
      foreach ($peg as $p) {
         $rinci = hrdQ($koneksi, "SELECT jenis, nama, nominal FROM hrd_komponen WHERE id_pegawai = ? ORDER BY jenis DESC, id", 'i', [(int) $p['id']]);
         $r = $rekap[$p['id']] ?? [];
         // baris otomatis dari kehadiran, hanya bila tarifnya diisi di pengaturan; tetap bisa diubah selama draft
         $tambah = [
            ['tunjangan', 'Lembur ' . hrdDurasi((int) ($r['lembur_menit'] ?? 0)), ($r['lembur_menit'] ?? 0) / 60 * $tarif['upah_lembur_jam']],
            ['potongan', 'Alpa ' . ($r['alpa'] ?? 0) . ' hari', ($r['alpa'] ?? 0) * $tarif['potongan_alpa_hari']],
            ['potongan', 'Terlambat ' . ($r['telat_menit'] ?? 0) . ' menit', ($r['telat_menit'] ?? 0) * $tarif['potongan_telat_menit']],
         ];
         foreach ($tambah as [$jenisK, $namaK, $nom]) if ($nom > 0) $rinci[] = ['jenis' => $jenisK, 'nama' => $namaK, 'nominal' => (int) round($nom)];
         $tun = $pot = 0;
         foreach ($rinci as &$k) { $k['nominal'] = (int) $k['nominal']; if ($k['jenis'] === 'potongan') $pot += $k['nominal']; else $tun += $k['nominal']; }
         unset($k);
         $hadir = ['jadwal' => $r['jadwal'] ?? 0, 'hadir' => $r['hadir'] ?? 0, 'telat_kali' => $r['telat_kali'] ?? 0, 'telat_menit' => $r['telat_menit'] ?? 0,
            'izin' => $r['izin'] ?? 0, 'sakit' => $r['sakit'] ?? 0, 'cuti' => $r['cuti'] ?? 0, 'alpa' => $r['alpa'] ?? 0, 'lembur_menit' => $r['lembur_menit'] ?? 0];
         $gp = (int) $p['gaji_pokok'];
         hrdX($koneksi, "INSERT INTO hrd_gaji_detail (id_gaji, id_customer, id_pegawai, nama, nip, jabatan, gaji_pokok, rincian, total_tunjangan, total_potongan, gaji_bersih, kehadiran, bank, no_rekening)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)", 'iiisssisiiisss', [$idG, $idc, (int) $p['id'], $p['nama'], $p['nip'], $p['jabatan'], $gp,
            json_encode($rinci, JSON_UNESCAPED_UNICODE), $tun, $pot, $gp + $tun - $pot, json_encode($hadir), $p['bank'], $p['no_rekening']]);
      }
      $koneksi->commit();
      hLog($koneksi, 'gaji_buat', ['id' => $idG], "Periode $periode", $idc);
      hBalas(['message' => "Draft penggajian $periode dibuat untuk " . count($peg) . ' pegawai.', 'id' => $idG]);
   }

   case 'gaji_get': {
      $g = hrdSatu($koneksi, "SELECT * FROM hrd_gaji WHERE id = ? AND id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$g) hGagal('Penggajian tidak ditemukan.', 404);
      $d = hrdQ($koneksi, "SELECT * FROM hrd_gaji_detail WHERE id_gaji = ? ORDER BY nama", 'i', [(int) $g['id']]);
      foreach ($d as &$x) { $x['rincian'] = json_decode((string) $x['rincian'], true) ?: []; $x['kehadiran'] = json_decode((string) $x['kehadiran'], true) ?: []; }
      unset($x);
      hBalas(['gaji' => $g, 'detail' => $d]);
   }

   case 'gaji_detail_simpan': {
      $d = hrdSatu($koneksi, "SELECT d.*, g.status FROM hrd_gaji_detail d JOIN hrd_gaji g ON g.id = d.id_gaji WHERE d.id = ? AND d.id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$d) hGagal('Data gaji tidak ditemukan.', 404);
      if ($d['status'] !== 'draft') hGagal('Penggajian sudah final, tidak bisa diubah.');
      $gp = max(0, hAngka($in['gaji_pokok'] ?? 0));
      $rinci = [];
      $tun = $pot = 0;
      foreach (array_slice((array) json_decode((string) ($in['rincian'] ?? '[]'), true), 0, 40) as $k) {
         $nama = hS($k['nama'] ?? '', 80);
         if (!$nama) continue;
         $jenis = ($k['jenis'] ?? '') === 'potongan' ? 'potongan' : 'tunjangan';
         $nom = max(0, hAngka($k['nominal'] ?? 0));
         $rinci[] = ['jenis' => $jenis, 'nama' => $nama, 'nominal' => $nom];
         if ($jenis === 'potongan') $pot += $nom; else $tun += $nom;
      }
      hrdX($koneksi, "UPDATE hrd_gaji_detail SET gaji_pokok = ?, rincian = ?, total_tunjangan = ?, total_potongan = ?, gaji_bersih = ? WHERE id = ?",
         'isiiii', [$gp, json_encode($rinci, JSON_UNESCAPED_UNICODE), $tun, $pot, $gp + $tun - $pot, (int) $d['id']]);
      hBalas(['message' => 'Tersimpan.', 'gaji_bersih' => $gp + $tun - $pot]);
   }

   case 'gaji_final': {
      $g = hrdSatu($koneksi, "SELECT * FROM hrd_gaji WHERE id = ? AND id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$g) hGagal('Penggajian tidak ditemukan.', 404);
      if ($g['status'] !== 'draft') hGagal('Sudah final.');
      hrdX($koneksi, "UPDATE hrd_gaji SET status = 'final', final_oleh = ?, final_at = NOW() WHERE id = ?", 'si', [$namaUser, (int) $g['id']]);
      hLog($koneksi, 'gaji_final', ['id' => (int) $g['id']], "Periode {$g['periode']}", $idc);
      hBalas(['message' => 'Penggajian difinalkan. Slip gaji kini bisa dilihat pegawai.']);
   }

   case 'gaji_hapus': {
      $g = hrdSatu($koneksi, "SELECT * FROM hrd_gaji WHERE id = ? AND id_customer = ?", 'ii', [(int) ($in['id'] ?? 0), $idc]);
      if (!$g) hGagal('Penggajian tidak ditemukan.', 404);
      if ($g['status'] !== 'draft') hGagal('Penggajian final tidak bisa dihapus.');
      hrdX($koneksi, "DELETE FROM hrd_gaji_detail WHERE id_gaji = ?", 'i', [(int) $g['id']]);
      hrdX($koneksi, "DELETE FROM hrd_gaji WHERE id = ?", 'i', [(int) $g['id']]);
      hLog($koneksi, 'gaji_hapus', ['id' => (int) $g['id']], "Draft periode {$g['periode']}", $idc);
      hBalas(['message' => 'Draft dihapus.']);
   }

   default:
      hGagal('Aksi tidak dikenal.', 400);
}
