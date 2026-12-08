<?php
/**
 * RME USG per kunjungan (module/admin/form_usg, cetak print/formulir_usg). Tabel usg_results, foto di uploads/usg/.
 * Satu baris = satu pemeriksaan: jenis (obstetri / ginekologi / abdomen / lainnya), isian terstruktur (kolom data, JSON),
 * kesimpulan (kolom interpretasi), saran, dan maksimal 6 foto (usg1..usg6, opsional). Definisi field: controller/visit/usgSchema.php.
 *   GET    ?no=<visit_ID>                -> { status, data:[...], kunjungan:{batal, tanggal, dokter, hari_ini, jk}, saran:{dokter} }
 *   POST   ?no=..  multipart              -> tambah / ubah (id_usg diisi)
 *          isian (JSON field usgSchema), file usg1..usg6, hapus_usg1..6=1
 *   DELETE ?no=..&id=<id_usg>            -> hapus pemeriksaan + foto
 * Rekam lama (sebelum RME terstruktur, jenis NULL) tetap tampil sebagai USG obstetri dengan usia kandungan teks bebas.
 * Kolom baru (jenis, data, saran, usg4..6) ditambahkan otomatis — migrations/20261208c_usg_terstruktur.sql.
 */
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/visitGuard.php';
require_once __DIR__ . '/../../utility/rmeTahap.php';
require_once __DIR__ . '/../visit/usgSchema.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const USG_DIR = 'uploads/usg/';
const USG_MAKS = 5 * 1024 * 1024;

function usBalas(int $kode, array $isi): void
{
   http_response_code($kode);
   echo json_encode($isi, JSON_UNESCAPED_UNICODE);
   exit;
}

$kunj = visitGuard($koneksi, 'visit_ID', (string) ($_GET['no'] ?? ''));
$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
$no = (string) $kunj['visit_ID'];
$root = dirname(__DIR__, 2) . '/';

try {
   usSiapDb($koneksi);
   switch ($_SERVER['REQUEST_METHOD']) {
      case 'GET':
         usList($no, (int) $kunj['id_visit'], $idc);
         break;
      case 'POST':
         usSimpan($no, $kunj, $root);
         break;
      case 'DELETE':
         usHapus((int) ($_GET['id'] ?? 0), $no, $root);
         break;
      default:
         usBalas(405, ['status' => 'error', 'message' => 'Method tidak diizinkan.']);
   }
} catch (Throwable $e) {
   error_log('[ranap/usgController] ' . $e->getMessage() . ' @' . $e->getLine());
   usBalas(500, ['status' => 'error', 'message' => 'Terjadi kesalahan pada server.']);
}

/** Tabel & kolom RME USG terstruktur (instalasi lama hanya punya usg1..3 tanpa jenis/data/saran). */
function usSiapDb(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS `usg_results` (
      `id_usg` INT NOT NULL AUTO_INCREMENT,
      `visit_ID` VARCHAR(40) NOT NULL,
      `nomor_rm` VARCHAR(50) DEFAULT NULL,
      `usia_kandungan` VARCHAR(50) DEFAULT NULL,
      `tanggal_pemeriksaan` DATE DEFAULT NULL,
      `usg1` VARCHAR(255) DEFAULT NULL,
      `usg2` VARCHAR(255) DEFAULT NULL,
      `usg3` VARCHAR(255) DEFAULT NULL,
      `dokter` VARCHAR(100) DEFAULT NULL,
      `interpretasi` TEXT,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id_usg`),
      KEY `idx_usg_visit` (`visit_ID`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
   $ada = [];
   $r = $db->query("SHOW COLUMNS FROM usg_results");
   while ($r && ($c = $r->fetch_row())) $ada[$c[0]] = true;
   $tambah = [
      'jenis' => "VARCHAR(20) DEFAULT NULL", 'data' => "JSON DEFAULT NULL", 'saran' => "TEXT",
      'usg4' => "VARCHAR(255) DEFAULT NULL", 'usg5' => "VARCHAR(255) DEFAULT NULL", 'usg6' => "VARCHAR(255) DEFAULT NULL",
   ];
   foreach ($tambah as $k => $def) {
      if (isset($ada[$k])) continue;
      try {
         $db->query("ALTER TABLE usg_results ADD COLUMN `$k` $def");
      } catch (Throwable $e) {
         if ((int) $e->getCode() !== 1060) throw $e;   // sudah ditambahkan request lain
      }
   }
}

function usCari(int $id, string $no, bool $kunci = false): ?array
{
   global $koneksi;
   $st = $koneksi->prepare("SELECT id_usg, " . implode(', ', USG_SLOT) . " FROM usg_results WHERE id_usg = ? AND visit_ID = ? LIMIT 1" . ($kunci ? ' FOR UPDATE' : ''));
   $st->bind_param('is', $id, $no);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

function usList(string $no, int $idVisit, int $idc): void
{
   global $koneksi;
   $st = $koneksi->prepare("SELECT id_usg, tanggal_pemeriksaan, usia_kandungan, " . implode(', ', USG_SLOT) . ", dokter, interpretasi, jenis, data, saran, created_at
      FROM usg_results WHERE visit_ID = ? ORDER BY tanggal_pemeriksaan DESC, id_usg DESC");
   $st->bind_param('s', $no);
   $st->execute();
   $data = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   foreach ($data as &$r) {
      $r['data'] = (object) (json_decode((string) $r['data'], true) ?: []);   // selalu objek JSON
      $r['jenis'] = isset(USG_JENIS[$r['jenis'] ?? '']) ? $r['jenis'] : 'obstetri';   // rekam lama
   }
   unset($r);
   $st = $koneksi->prepare("SELECT v.visit_status, v.visit_date, v.id_doctor, p.patient_gender FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.id_visit = ? LIMIT 1");
   $st->bind_param('i', $idVisit);
   $st->execute();
   $v = $st->get_result()->fetch_assoc() ?: [];
   $st->close();
   usBalas(200, ['status' => 'success', 'data' => $data, 'kunjungan' => [
      'batal' => (int) ($v['visit_status'] ?? 0) === 99,
      'tanggal' => substr((string) ($v['visit_date'] ?? ''), 0, 10),
      'dokter' => (string) ($v['id_doctor'] ?? ''),   // kolom id_doctor berisi nama dokter
      'hari_ini' => date('Y-m-d'),
      'jk' => (string) ($v['patient_gender'] ?? ''),
   ], 'saran' => ['dokter' => rtSaranNama($koneksi, $idc)]]);
}

/** Validasi & simpan sementara 1 foto; kembalikan nama file baru. */
function usFoto(array $f, string $slot, string $root): string
{
   $tolak = fn($p) => usBalas(422, ['status' => 'error', 'message' => $p, 'field' => $slot]);
   if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) $tolak('Foto ' . strtoupper($slot) . ' gagal diunggah, coba lagi.');
   if ($f['size'] > USG_MAKS) $tolak('Ukuran foto ' . strtoupper($slot) . ' maksimal 5 MB.');
   $info = @getimagesize($f['tmp_name']);
   $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
   if (!$info || !$ext) $tolak('Foto ' . strtoupper($slot) . ' harus berupa gambar JPG / PNG / WEBP.');
   $dir = $root . USG_DIR;
   if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) usBalas(500, ['status' => 'error', 'message' => 'Folder foto USG tidak tersedia.']);
   $nama = 'USG_' . bin2hex(random_bytes(8)) . '.' . $ext;
   if (!move_uploaded_file($f['tmp_name'], $dir . $nama)) usBalas(500, ['status' => 'error', 'message' => 'Gagal menyimpan foto.']);
   return $nama;
}

function usHapusFile(string $root, ?string $path): void
{
   $path = (string) $path;
   if (strpos($path, USG_DIR) !== 0) return;
   $f = $root . USG_DIR . basename($path);
   if (is_file($f)) @unlink($f);
}

/** Validasi isian terstruktur -> [data bersih (hanya bagian sesuai jenis) + hitungan, kode jenis]. */
function usIsian(array $in, array $kunj): array
{
   global $koneksi;
   $d = rtIsi(usgField(), $in);
   $tg = DateTime::createFromFormat('!Y-m-d', $d['tanggal_pemeriksaan']);
   if (!$tg) rtTolak('Tanggal pemeriksaan wajib diisi.', 'tanggal_pemeriksaan');
   if ($d['tanggal_pemeriksaan'] > date('Y-m-d')) rtTolak('Tanggal pemeriksaan tidak boleh di masa depan.', 'tanggal_pemeriksaan');
   $jenis = usgKodeJenis($d['jenis']);
   if ($jenis === '') rtTolak('Pilih jenis USG.', 'jenis');
   if ($d['dokter'] === '') rtTolak('Dokter pemeriksa wajib diisi.', 'dokter');
   if ($d['kesimpulan'] === '') rtTolak('Kesimpulan wajib diisi.', 'kesimpulan');

   // buang isian bagian jenis lain (mis. jenis diganti dari obstetri ke abdomen)
   foreach (usgSkema() as [, $j, $fields]) {
      if ($j !== null && $j !== $jenis) foreach ($fields as $k => $def) unset($d[$k]);
   }
   if ($jenis === 'obstetri' || $jenis === 'ginekologi') {
      $st = $koneksi->prepare("SELECT p.patient_gender FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.id_visit = ? LIMIT 1");
      $idv = (int) $kunj['id_visit'];
      $st->bind_param('i', $idv);
      $st->execute();
      $jk = (string) ($st->get_result()->fetch_row()[0] ?? '');
      $st->close();
      if (preg_match('/^l/i', $jk)) rtTolak('USG ' . strtolower(USG_JENIS[$jenis]) . ' tidak sesuai untuk pasien laki-laki.', 'jenis');
   }
   if ($jenis === 'obstetri') {
      if (($d['hpht'] ?? '') !== '' && $d['hpht'] > $d['tanggal_pemeriksaan']) rtTolak('HPHT tidak boleh setelah tanggal pemeriksaan.', 'hpht');
      $d = usgHitung($d);
      if (usgUsiaKandungan($d) === '') rtTolak('Isi HPHT, CRL / biometri janin, atau usia kehamilan manual.', 'hpht');
   } else {
      $d = usgHitung($d);
      foreach (['uk_hpht', 'hpl_hpht', 'uk_usg', 'efw', 'hpl_usg', 'afi', 'ketuban'] as $k) unset($d[$k]);
   }
   if ($jenis === 'lainnya') {
      if ($d['regio'] === '') rtTolak('Isi regio / organ yang diperiksa.', 'regio');
      if ($d['temuan'] === '') rtTolak('Isi temuan pemeriksaan.', 'temuan');
   }
   if ($jenis !== 'ginekologi') unset($d['uterus_vol']);
   if ($jenis !== 'abdomen') unset($d['prostat_vol']);
   return [$d, $jenis];
}

function usSimpan(string $no, array $kunj, string $root): void
{
   global $koneksi;
   $id = (int) ($_POST['id_usg'] ?? 0);
   if (!$id && (int) $kunj['visit_status'] === 99) usBalas(409, ['status' => 'error', 'message' => 'Kunjungan sudah dibatalkan.']);
   if ($id && !usCari($id, $no)) usBalas(404, ['status' => 'error', 'message' => 'Data USG tidak ditemukan.']);
   $in = json_decode((string) ($_POST['isian'] ?? ''), true);
   if (!is_array($in)) usBalas(400, ['status' => 'error', 'message' => 'Data tidak valid.']);
   [$d, $jenis] = usIsian($in, $kunj);
   $usia = mb_substr($jenis === 'obstetri' ? usgUsiaKandungan($d) : '', 0, 50);
   $kesimpulan = $d['kesimpulan'];
   $saran = $d['saran'];
   $json = json_encode(array_diff_key($d, array_flip(['tanggal_pemeriksaan', 'jenis', 'dokter', 'kesimpulan', 'saran'])), JSON_UNESCAPED_UNICODE);

   $ada = array_filter(USG_SLOT, fn($s) => isset($_FILES[$s]) && ($_FILES[$s]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
   $hapus = array_filter(USG_SLOT, fn($s) => !empty($_POST['hapus_' . $s]));

   $baru = [];
   try {
      foreach ($ada as $s) $baru[$s] = USG_DIR . usFoto($_FILES[$s], $s, $root);
      $st = $koneksi->prepare("SELECT p.nomor_rm FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient WHERE v.id_visit = ? LIMIT 1");
      $idv = (int) $kunj['id_visit'];
      $st->bind_param('i', $idv);
      $st->execute();
      $rm = mb_substr((string) ($st->get_result()->fetch_row()[0] ?? ''), 0, 50);
      $st->close();

      $dibuang = [];
      $koneksi->begin_transaction();
      try {
         $lama = $id ? usCari($id, $no, true) : array_fill_keys(USG_SLOT, null);
         if (!$lama) throw new DomainException('hilang');
         $foto = [];
         foreach (USG_SLOT as $s) {
            $foto[$s] = $baru[$s] ?? (in_array($s, $hapus, true) ? null : ($lama[$s] ?: null));
            if ($lama[$s] && $foto[$s] !== $lama[$s]) $dibuang[] = $lama[$s];
         }
         // foto dirapatkan ke depan; usg1 '' bila tanpa foto (kolom lama bisa NOT NULL)
         $f = array_pad(array_values(array_filter($foto)), 6, null);
         $f[0] ??= '';
         $__lg = $id ? logAmbilBaris($koneksi, 'usg_results', 'id_usg', $id) : null; // log: kondisi sebelum diubah
         if ($id) {
            $st = $koneksi->prepare("UPDATE usg_results SET tanggal_pemeriksaan = ?, usia_kandungan = ?, dokter = ?, interpretasi = ?, jenis = ?, data = ?, saran = ?,
               usg1 = ?, usg2 = ?, usg3 = ?, usg4 = ?, usg5 = ?, usg6 = ? WHERE id_usg = ? AND visit_ID = ?");
            $nilai = [$d['tanggal_pemeriksaan'], $usia, $d['dokter'], $kesimpulan, $jenis, $json, $saran, ...$f, $id, $no];
            $st->bind_param('sssssssssssssis', ...$nilai);
         } else {
            $st = $koneksi->prepare("INSERT INTO usg_results (visit_ID, nomor_rm, usia_kandungan, tanggal_pemeriksaan, dokter, interpretasi, jenis, data, saran, usg1, usg2, usg3, usg4, usg5, usg6)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $nilai = [$no, $rm, $usia, $d['tanggal_pemeriksaan'], $d['dokter'], $kesimpulan, $jenis, $json, $saran, ...$f];
            $st->bind_param('sssssssssssssss', ...$nilai);
         }
         $st->execute();
         if (!$id) $id = $st->insert_id;
         $st->close();
         $koneksi->commit();
      } catch (Throwable $e) {
         $koneksi->rollback();
         throw $e;
      }
   } catch (Throwable $e) {
      foreach ($baru as $p) usHapusFile($root, $p);   // jangan tinggalkan file yatim
      if ($e instanceof DomainException) usBalas(404, ['status' => 'error', 'message' => 'Data USG tidak ditemukan.']);
      throw $e;
   }
   foreach ($dibuang as $p) usHapusFile($root, $p);
   logBaris($koneksi, 'klinis', 'usg_results', 'id_usg', $id, $__lg, ['label' => 'USG ' . USG_JENIS[$jenis], 'visit_ID' => $no], 'USG');
   usBalas(200, ['status' => 'success', 'message' => 'Pemeriksaan USG tersimpan.', 'id' => $id]);
}

function usHapus(int $id, string $no, string $root): void
{
   global $koneksi;
   $r = $id ? usCari($id, $no) : null;
   if (!$r) usBalas(404, ['status' => 'error', 'message' => 'Data tidak ditemukan atau sudah terhapus.']);
   $__lg = logAmbilBaris($koneksi, 'usg_results', 'id_usg', $id); // log: kondisi sebelum dihapus
   $st = $koneksi->prepare("DELETE FROM usg_results WHERE id_usg = ? AND visit_ID = ?");
   $st->bind_param('is', $id, $no);
   $st->execute();
   $st->close();
   foreach (USG_SLOT as $s) usHapusFile($root, $r[$s]);
   logBaris($koneksi, 'klinis', 'usg_results', 'id_usg', $id, $__lg, ['label' => 'USG', 'visit_ID' => $no], 'USG');
   usBalas(200, ['status' => 'success', 'message' => 'Pemeriksaan USG dihapus.']);
}
