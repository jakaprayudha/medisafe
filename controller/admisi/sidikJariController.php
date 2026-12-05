<?php
/**
 * Sidik jari pasien (scanner Fingerspot + FlexCode SDK) — dipakai halaman admisi (assets/js/sidikJari.js)
 * dan halaman Pengaturan > Sidik Jari (module/admin/setting_sidik_jari). Lihat utility/sidikJari.php.
 *
 *   GET  aksi=status&id_patient=        -> {terdaftar, jari, tanggal, oleh, verifikasi_terakhir}
 *   POST aksi=mulai  id_patient, jenis=daftar|verifikasi, [jari] -> {token, href}
 *   GET  aksi=cek&t=token               -> {status: menunggu|berhasil|gagal|kedaluwarsa, pesan}
 *   POST aksi=tautkan t, visit_ID       -> catat kunjungan yang diverifikasi sidik jari
 *   POST aksi=hapus  id_patient          (admin)
 *   GET  aksi=alat                       (admin)  daftar alat
 *   POST aksi=alat_simpan  [id], nama, sn, vc, ac, vkey, aktif  (admin)
 *   POST aksi=alat_hapus   id            (admin)
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/sidikJari.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function sjBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}
function sjGagal(string $pesan, int $c = 422): void
{
   sjBalas(['success' => false, 'message' => $pesan], $c);
}

const SJ_ROLE_ADMISI = ['admin', 'superadmin', 'administrator', 'receptionis', 'perawat', 'bidan', 'dokter'];
const SJ_ROLE_ADMIN = ['admin', 'superadmin', 'administrator'];
requireRole(SJ_ROLE_ADMISI);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$uid = (string) ($_SESSION['uid_user'] ?? '');
$namaUser = (string) (($_SESSION['fullname'] ?? '') ?: ($_SESSION['username'] ?? ''));
$role = (string) ($_SESSION['roles'] ?? '');
session_write_close();
if ($idc <= 0) sjGagal('Session tidak valid / expired', 401);
fpSiapkan($koneksi);

$metode = $_SERVER['REQUEST_METHOD'];
$in = $metode === 'POST' ? $_POST : $_GET;
$aksi = (string) ($in['aksi'] ?? '');

function sjPasien(mysqli $db, int $idc, $id): array
{
   $id = (int) $id;
   $p = $id > 0 ? fpSatu($db, "SELECT id_patient, patient_name, nomor_rm FROM ms_patient WHERE id_patient = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc]) : null;
   if (!$p) sjGagal('Pasien tidak ditemukan di faskes ini.', 404);
   return $p;
}

function sjAdaAlat(mysqli $db, int $idc): bool
{
   return (bool) fpSatu($db, "SELECT 1 FROM fp_device WHERE id_customer = ? AND aktif = 1 LIMIT 1", 'i', [$idc]);
}

switch ($aksi) {
   case 'status': {
      $p = sjPasien($koneksi, $idc, $in['id_patient'] ?? 0);
      $t = fpTemplatePasien($koneksi, $idc, (int) $p['id_patient']);
      $v = fpSatu($koneksi, "SELECT status, selesai_at FROM fp_sesi WHERE id_customer = ? AND id_patient = ? AND jenis = 'verifikasi' AND status = 'berhasil'
         ORDER BY selesai_at DESC LIMIT 1", 'ii', [$idc, (int) $p['id_patient']]);
      sjBalas([
         'success' => true,
         'alat' => sjAdaAlat($koneksi, $idc),
         'terdaftar' => (bool) $t,
         'jari' => $t ? (FP_JARI[$t['jari']] ?? $t['jari']) : null,
         'tanggal' => $t['created_at'] ?? null,
         'oleh' => $t['created_by'] ?? null,
         'verifikasi_terakhir' => $v['selesai_at'] ?? null,
         'bisa_hapus' => in_array($role, SJ_ROLE_ADMIN, true),
      ]);
   }

   case 'mulai': {
      if ($metode !== 'POST') sjGagal('Metode tidak diizinkan', 405);
      $p = sjPasien($koneksi, $idc, $in['id_patient'] ?? 0);
      $jenis = (string) ($in['jenis'] ?? '');
      if (!in_array($jenis, ['daftar', 'verifikasi'], true)) sjGagal('Jenis tidak valid');
      if (!sjAdaAlat($koneksi, $idc)) sjGagal('Belum ada alat sidik jari terdaftar. Admin perlu mengisi lisensi alat di Pengaturan > Sidik Jari.');
      $jari = (string) ($in['jari'] ?? '');
      if ($jenis === 'daftar' && !isset(FP_JARI[$jari])) sjGagal('Pilih jari yang direkam');
      if ($jenis === 'verifikasi' && !fpTemplatePasien($koneksi, $idc, (int) $p['id_patient'])) sjGagal('Sidik jari pasien belum direkam.');
      $token = bin2hex(random_bytes(16));
      $ok = fpJalankan($koneksi, "INSERT INTO fp_sesi (token, id_customer, id_patient, jenis, jari, uid_user, nama_user) VALUES (?, ?, ?, ?, ?, ?, ?)",
         'siissss', [$token, $idc, (int) $p['id_patient'], $jenis, $jari ?: null, $uid, mb_substr($namaUser, 0, 100)]);
      if ($ok < 1) sjGagal('Gagal membuat sesi sidik jari', 500);
      $url = fpUrlSdk($jenis, $token);
      sjBalas([
         'success' => true,
         'token' => $token,
         'href' => 'finspot:' . ($jenis === 'daftar' ? 'FingerspotReg' : 'FingerspotVer') . ';' . base64_encode($url),
         'batas' => $jenis === 'daftar' ? FP_BATAS_DAFTAR : FP_BATAS_VERIFIKASI,
      ]);
   }

   case 'cek': {
      $t = strtolower((string) ($in['t'] ?? ''));
      if (!preg_match('/^[a-f0-9]{32}$/', $t)) sjGagal('Token tidak valid');
      $s = fpSatu($koneksi, "SELECT jenis, status, pesan, id_patient, created_at FROM fp_sesi WHERE token = ? AND id_customer = ? LIMIT 1", 'si', [$t, $idc]);
      if (!$s) sjGagal('Sesi tidak ditemukan', 404);
      $status = $s['status'];
      if ($status === 'menunggu' && strtotime($s['created_at']) < time() - FP_UMUR_TOKEN) {
         fpSelesaiSesi($koneksi, $t, 'kedaluwarsa', 'Waktu habis.');
         $status = 'kedaluwarsa';
      }
      sjBalas(['success' => true, 'jenis' => $s['jenis'], 'status' => $status, 'pesan' => $s['pesan']]);
   }

   case 'tautkan': {
      if ($metode !== 'POST') sjGagal('Metode tidak diizinkan', 405);
      $t = strtolower((string) ($in['t'] ?? ''));
      $visit = mb_substr(trim((string) ($in['visit_ID'] ?? '')), 0, 64);
      if (!preg_match('/^[a-f0-9]{32}$/', $t) || $visit === '') sjGagal('Data tidak lengkap');
      $n = fpJalankan($koneksi, "UPDATE fp_sesi SET visit_ID = ? WHERE token = ? AND id_customer = ? AND jenis = 'verifikasi' AND status = 'berhasil'",
         'ssi', [$visit, $t, $idc]);
      sjBalas(['success' => $n > 0]);
   }

   case 'hapus': {
      if ($metode !== 'POST') sjGagal('Metode tidak diizinkan', 405);
      if (!in_array($role, SJ_ROLE_ADMIN, true)) sjGagal('Hanya admin yang dapat menghapus sidik jari pasien.', 403);
      $p = sjPasien($koneksi, $idc, $in['id_patient'] ?? 0);
      $n = fpJalankan($koneksi, "DELETE FROM fp_pasien WHERE id_customer = ? AND id_patient = ?", 'ii', [$idc, (int) $p['id_patient']]);
      if ($n > 0) logAktivitas($koneksi, 'pasien', 'hapus', ['tipe' => 'sidik_jari', 'id' => (int) $p['id_patient'], 'label' => 'Sidik jari · ' . $p['patient_name']],
         'Sidik jari pasien dihapus');
      sjBalas(['success' => true]);
   }

   case 'alat': {
      if (!in_array($role, SJ_ROLE_ADMIN, true)) sjGagal('Akses ditolak', 403);
      $rows = fpSemua($koneksi, "SELECT d.id, d.nama, d.sn, d.vc, d.ac, d.vkey, d.aktif, d.created_at FROM fp_device d WHERE d.id_customer = ? ORDER BY d.id", 'i', [$idc]);
      $jml = fpSatu($koneksi, "SELECT COUNT(*) n FROM fp_pasien WHERE id_customer = ?", 'i', [$idc]);
      sjBalas(['success' => true, 'data' => $rows, 'jumlah_pasien' => (int) ($jml['n'] ?? 0), 'url_sdk' => fpUrlSdk('ac')]);
   }

   case 'alat_simpan': {
      if ($metode !== 'POST') sjGagal('Metode tidak diizinkan', 405);
      if (!in_array($role, SJ_ROLE_ADMIN, true)) sjGagal('Akses ditolak', 403);
      $id = (int) ($in['id'] ?? 0);
      $f = [];
      foreach (['nama' => 100, 'sn' => 64, 'vc' => 64, 'ac' => 128, 'vkey' => 128] as $k => $max) {
         $f[$k] = trim((string) ($in[$k] ?? ''));
         if ($f[$k] === '') sjGagal('Kolom ' . strtoupper($k === 'nama' ? 'nama alat' : $k) . ' wajib diisi');
         if (mb_strlen($f[$k]) > $max) sjGagal('Kolom ' . strtoupper($k) . ' terlalu panjang');
      }
      $aktif = ($in['aktif'] ?? '1') === '0' ? 0 : 1;
      $lain = fpSatu($koneksi, "SELECT id, id_customer FROM fp_device WHERE sn = ? LIMIT 1", 's', [$f['sn']]);
      if ($lain && (int) $lain['id'] !== $id) sjGagal((int) $lain['id_customer'] === $idc ? 'SN alat sudah terdaftar.' : 'SN alat sudah dipakai faskes lain.');
      if ($id > 0) {
         $n = fpJalankan($koneksi, "UPDATE fp_device SET nama=?, sn=?, vc=?, ac=?, vkey=?, aktif=? WHERE id=? AND id_customer=?", 'sssssiii',
            [$f['nama'], $f['sn'], $f['vc'], $f['ac'], $f['vkey'], $aktif, $id, $idc]);
         if ($n < 0) sjGagal('Gagal menyimpan alat', 500);
      } else {
         $n = fpJalankan($koneksi, "INSERT INTO fp_device (id_customer, nama, sn, vc, ac, vkey, aktif) VALUES (?,?,?,?,?,?,?)", 'isssssi',
            [$idc, $f['nama'], $f['sn'], $f['vc'], $f['ac'], $f['vkey'], $aktif]);
         if ($n < 1) sjGagal('Gagal menyimpan alat', 500);
      }
      logAktivitas($koneksi, 'pengaturan', $id > 0 ? 'ubah' : 'tambah', ['tipe' => 'fp_device', 'id' => $id ?: $koneksi->insert_id, 'label' => 'Alat sidik jari · ' . $f['nama']],
         ($id > 0 ? 'Alat sidik jari diubah' : 'Alat sidik jari ditambahkan') . ' (SN ' . $f['sn'] . ')');
      sjBalas(['success' => true]);
   }

   case 'alat_hapus': {
      if ($metode !== 'POST') sjGagal('Metode tidak diizinkan', 405);
      if (!in_array($role, SJ_ROLE_ADMIN, true)) sjGagal('Akses ditolak', 403);
      $id = (int) ($in['id'] ?? 0);
      $d = fpSatu($koneksi, "SELECT nama, sn FROM fp_device WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
      if (!$d) sjGagal('Alat tidak ditemukan', 404);
      fpJalankan($koneksi, "DELETE FROM fp_device WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
      logAktivitas($koneksi, 'pengaturan', 'hapus', ['tipe' => 'fp_device', 'id' => $id, 'label' => 'Alat sidik jari · ' . $d['nama']], 'Alat sidik jari dihapus (SN ' . $d['sn'] . ')');
      sjBalas(['success' => true]);
   }

   default:
      sjGagal('Aksi tidak dikenal', 400);
}
