<?php
/**
 * Jadwal praktik dokter klinik umum / non-BPJS (module/admin/jadwal_dokter).
 *   GET                          -> {dokter: [...], jadwal: [...]}
 *   POST aksi=simpan             -> tambah (hari[] boleh lebih dari satu) / ubah (id + satu hari)
 *   POST aksi=status id, status  -> aktif (1) / nonaktif (0)
 *   POST aksi=hapus id
 *   POST aksi=hapus_baris ids[]  -> hapus semua jadwal di satu baris tabel; semua atau tidak sama sekali
 *
 * Format baris sama dengan jadwal BPJS (controller/master/bpjsSetting.php) karena dibaca pendaftaran & kiosk lewat
 * controller/admisi/services/getDokterlocal.php: id_doctor = ms_doctor.doctor_code, id_poli = kode poli (master_poli.kdPoli / ms_poli.poli_code), id_customer terisi.
 * Klinik rekanan BPJS mengatur jadwal di Integrasi BPJS, jadi di sini ditolak.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/layananBpjs.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const JD_HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

function jdJawab(array $d, int $code = 200): void
{
   http_response_code($code);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

function jdGagal(string $pesan, int $code = 422): void
{
   jdJawab(['success' => false, 'message' => $pesan], $code);
}

function jdSemua(mysqli $k, string $sql, string $t, array $p): array
{
   $st = $k->prepare($sql);
   $st->bind_param($t, ...$p);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

function jdJalankan(mysqli $k, string $sql, string $t, array $p): void
{
   $st = $k->prepare($sql);
   $st->bind_param($t, ...$p);
   $st->execute();
   $st->close();
}

function jdLog(mysqli $k, int $id, ?array $lama, string $ket, ?string $aksi = null): void
{
   $r = logAmbilBaris($k, 'ms_doctor_schedule', 'id_schedule', $id) ?? $lama ?? [];
   $label = 'Jadwal ' . ($r['id_doctor'] ?? '') . ' · ' . ($r['day_of_week'] ?? '') . ' ' . substr((string) ($r['start_time'] ?? ''), 0, 5) . '-' . substr((string) ($r['end_time'] ?? ''), 0, 5);
   logBaris($k, 'master', 'ms_doctor_schedule', 'id_schedule', $id, $lama, ['tipe' => 'jadwal_dokter', 'label' => $label], $ket, $aksi);
}

/**
 * Kode dokter lokal (U001, U002, ...) untuk dokter lama yang belum punya kode; aturannya sama dengan dokterController.php.
 * Jadwal praktik, antrean, dan kunjungan mengacu ke ms_doctor.doctor_code, jadi setiap dokter wajib punya kode.
 * Dokter yang sama di poli lain memakai kode yang sama.
 */
function dokterKodeLokal(mysqli $db, int $idc, string $nama): string
{
   $st = $db->prepare("SELECT doctor_code FROM ms_doctor WHERE id_customer = ? AND LOWER(TRIM(doctor_name)) = LOWER(TRIM(?)) AND doctor_code <> '' LIMIT 1");
   $st->bind_param('is', $idc, $nama);
   $st->execute();
   $lain = $st->get_result()->fetch_row();
   $st->close();
   if ($lain) return (string) $lain[0];

   $st = $db->prepare("SELECT doctor_code FROM ms_doctor WHERE id_customer = ? AND doctor_code REGEXP '^U[0-9]+$'");
   $st->bind_param('i', $idc);
   $st->execute();
   $n = 0;
   foreach ($st->get_result()->fetch_all(MYSQLI_NUM) as $r) $n = max($n, (int) substr($r[0], 1));
   $st->close();
   return 'U' . str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT);
}

requireRole(['admin', 'superadmin', 'administrator']);
$idc = (int) ($_SESSION['id_customer'] ?? 0);
if ($idc <= 0) jdGagal('Session tidak valid / expired', 401);
if (bpjsAktif($koneksi, $idc)) jdGagal('Klinik ini rekanan BPJS: atur jadwal dokter di menu Integrasi BPJS.', 409);

/** Jadwal milik faskes session; berhenti dengan 404 bila bukan. */
function jdMilik(mysqli $k, int $idc, int $id): array
{
   $r = jdSemua($k, "SELECT * FROM ms_doctor_schedule WHERE id_schedule = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc]);
   if (!$r) jdGagal('Jadwal tidak ditemukan.', 404);
   return $r[0];
}

try {
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      $dokter = jdSemua($koneksi, "SELECT d.id_doctor, d.doctor_number, d.doctor_code AS kode, d.doctor_name AS nama, d.id_poli AS poli, d.doctor_status AS status,
            d.doctor_antrean AS antrean, COALESCE((SELECT mp.poli_name FROM ms_poli mp WHERE mp.id_customer = d.id_customer AND mp.poli_code = d.id_poli LIMIT 1),
               (SELECT p.nmPoli FROM master_poli p WHERE p.kdPoli = d.id_poli LIMIT 1)) AS nmPoli
         FROM ms_doctor d WHERE d.id_customer = ? ORDER BY d.doctor_name, nmPoli", 'i', [$idc]);
      $jadwal = jdSemua($koneksi, "SELECT s.id_schedule AS id, s.id_doctor AS kode, s.id_poli AS poli, s.day_of_week AS hari, s.start_time AS mulai, s.end_time AS selesai,
            s.sch_status AS status, COALESCE((SELECT mp.poli_name FROM ms_poli mp WHERE mp.id_customer = s.id_customer AND mp.poli_code = s.id_poli LIMIT 1),
               (SELECT p.nmPoli FROM master_poli p WHERE p.kdPoli = s.id_poli LIMIT 1)) AS nmPoli
         FROM ms_doctor_schedule s WHERE s.id_customer = ? ORDER BY s.start_time", 'i', [$idc]);
      foreach ($jadwal as &$j) {
         $j['hari'] = ucfirst(strtolower((string) $j['hari'])); // sinkron BPJS menyimpan huruf kecil
         $j['mulai'] = substr((string) $j['mulai'], 0, 5);
         $j['selesai'] = substr((string) $j['selesai'], 0, 5);
         $j['aktif'] = (string) ($j['status'] ?? '1') !== '0';
         unset($j['status']);
      }
      unset($j);
      jdJawab(['success' => true, 'dokter' => $dokter, 'jadwal' => $jadwal]);
   }
   if ($_SERVER['REQUEST_METHOD'] !== 'POST') jdGagal('Metode tidak didukung.', 405);

   $id = (int) ($_POST['id'] ?? 0);
   switch ((string) ($_POST['aksi'] ?? '')) {
      case 'simpan':
         $dok = jdSemua($koneksi, "SELECT id_doctor, doctor_code, doctor_name, id_poli FROM ms_doctor WHERE id_doctor = ? AND id_customer = ? LIMIT 1", 'ii', [(int) ($_POST['id_doctor'] ?? 0), $idc])[0] ?? null;
         if (!$dok) jdGagal('Pilih dokter.', 404);
         $poli = trim((string) $dok['id_poli']);
         if ($poli === '') jdGagal('Dokter ini belum punya poliklinik. Lengkapi dulu di Master Data > Dokter.');

         $hari = array_values(array_unique(array_map('strval', (array) ($_POST['hari'] ?? []))));
         if (!$hari || array_diff($hari, JD_HARI)) jdGagal('Pilih hari praktik.');
         if ($id > 0 && count($hari) !== 1) jdGagal('Pilih satu hari untuk jadwal yang diubah.');

         $mulai = trim((string) ($_POST['mulai'] ?? ''));
         $selesai = trim((string) ($_POST['selesai'] ?? ''));
         $jam = '/^([01]\d|2[0-3]):[0-5]\d$/';
         if (!preg_match($jam, $mulai) || !preg_match($jam, $selesai)) jdGagal('Isi jam mulai dan jam selesai (format 24 jam, HH:MM).');
         if (strcmp($mulai, $selesai) >= 0) jdGagal('Jam selesai harus lebih besar dari jam mulai. Untuk praktik lewat tengah malam, buat dua jadwal: sampai 23:59 dan mulai 00:00 di hari berikutnya.');

         $lama = $id > 0 ? jdMilik($koneksi, $idc, $id) : null;

         $koneksi->begin_transaction();
         // kunci dokter faskes: dua simpan bersamaan tidak bisa menghasilkan jam bentrok / kode kembar
         jdSemua($koneksi, "SELECT id_doctor FROM ms_doctor WHERE id_customer = ? FOR UPDATE", 'i', [$idc]);
         $kode = trim((string) $dok['doctor_code']);
         if ($kode === '') {
            $kode = dokterKodeLokal($koneksi, $idc, (string) $dok['doctor_name']);
            jdJalankan($koneksi, "UPDATE ms_doctor SET doctor_code = ? WHERE id_doctor = ? AND id_customer = ?", 'sii', [$kode, $dok['id_doctor'], $idc]);
         }
         foreach ($hari as $h) {
            $b = jdSemua($koneksi, "SELECT s.start_time, s.end_time, COALESCE((SELECT mp.poli_name FROM ms_poli mp WHERE mp.id_customer = s.id_customer AND mp.poli_code = s.id_poli LIMIT 1),
               (SELECT p.nmPoli FROM master_poli p WHERE p.kdPoli = s.id_poli LIMIT 1)) AS nmPoli
               FROM ms_doctor_schedule s WHERE s.id_customer = ? AND s.id_doctor = ? AND s.day_of_week = ? AND s.id_schedule <> ? AND s.start_time < ? AND s.end_time > ? LIMIT 1",
               'ississ', [$idc, $kode, $h, $id, $selesai, $mulai])[0] ?? null;
            if ($b) {
               $koneksi->rollback();
               jdGagal("Jam bentrok dengan jadwal $h " . substr($b['start_time'], 0, 5) . '–' . substr($b['end_time'], 0, 5) . ($b['nmPoli'] ? " di poli {$b['nmPoli']}" : '') . '. Belum ada yang disimpan.', 409);
            }
         }
         $baru = [];
         if ($id > 0) {
            jdJalankan($koneksi, "UPDATE ms_doctor_schedule SET id_doctor = ?, id_poli = ?, day_of_week = ?, start_time = ?, end_time = ?, updated_at = NOW() WHERE id_schedule = ? AND id_customer = ?",
               'sssssii', [$kode, $poli, $hari[0], $mulai, $selesai, $id, $idc]);
         } else {
            foreach ($hari as $h) {
               jdJalankan($koneksi, "INSERT INTO ms_doctor_schedule (id_doctor, id_poli, id_customer, day_of_week, start_time, end_time, sch_status, kuota) VALUES (?, ?, ?, ?, ?, ?, '1', 0)",
                  'ssisss', [$kode, $poli, $idc, $h, $mulai, $selesai]);
               $baru[] = (int) $koneksi->insert_id;
            }
         }
         $koneksi->commit();
         if ($id > 0) jdLog($koneksi, $id, $lama, 'Jadwal dokter diubah');
         foreach ($baru as $b) jdLog($koneksi, $b, null, 'Jadwal dokter ditambahkan');
         jdJawab(['success' => true, 'message' => $id > 0 ? 'Jadwal diperbarui.' : count($baru) . ' jadwal ditambahkan.']);

      case 'status':
         $s = (string) ($_POST['status'] ?? '');
         if ($s !== '0' && $s !== '1') jdGagal('Status tidak valid.');
         $lama = jdMilik($koneksi, $idc, $id);
         jdJalankan($koneksi, "UPDATE ms_doctor_schedule SET sch_status = ?, updated_at = NOW() WHERE id_schedule = ? AND id_customer = ?", 'sii', [$s, $id, $idc]);
         jdLog($koneksi, $id, $lama, $s === '1' ? 'Jadwal dokter diaktifkan' : 'Jadwal dokter dinonaktifkan', $s === '1' ? 'aktifkan' : 'nonaktifkan');
         jdJawab(['success' => true, 'message' => $s === '1' ? 'Jadwal diaktifkan.' : 'Jadwal dinonaktifkan.']);

      case 'hapus':
         $lama = jdMilik($koneksi, $idc, $id);
         jdJalankan($koneksi, "DELETE FROM ms_doctor_schedule WHERE id_schedule = ? AND id_customer = ?", 'ii', [$id, $idc]);
         jdLog($koneksi, $id, $lama, 'Jadwal dokter dihapus');
         jdJawab(['success' => true, 'message' => 'Jadwal dihapus.']);

      case 'hapus_baris':
         $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn($x) => $x > 0)));
         if (!$ids || count($ids) > 200) jdGagal('Tidak ada jadwal yang dipilih.');
         $koneksi->begin_transaction();
         $tanya = implode(',', array_fill(0, count($ids), '?'));
         $lama = jdSemua($koneksi, "SELECT * FROM ms_doctor_schedule WHERE id_customer = ? AND id_schedule IN ($tanya) FOR UPDATE", str_repeat('i', count($ids) + 1), [$idc, ...$ids]);
         // satu baris tabel = satu dokter di satu poli
         $baris = array_unique(array_map(fn($r) => $r['id_doctor'] . '|' . $r['id_poli'], $lama));
         if (count($lama) !== count($ids) || count($baris) !== 1) {
            $koneksi->rollback();
            jdGagal('Jadwal sudah berubah. Muat ulang halaman lalu coba lagi. Belum ada yang dihapus.', 409);
         }
         jdJalankan($koneksi, "DELETE FROM ms_doctor_schedule WHERE id_customer = ? AND id_schedule IN ($tanya)", str_repeat('i', count($ids) + 1), [$idc, ...$ids]);
         $koneksi->commit();
         foreach ($lama as $r) jdLog($koneksi, (int) $r['id_schedule'], $r, 'Jadwal dokter dihapus (semua jadwal satu baris)');
         jdJawab(['success' => true, 'message' => count($lama) . ' jadwal dihapus.']);

      default:
         jdGagal('Aksi tidak dikenal.', 400);
   }
} catch (mysqli_sql_exception $e) {
   error_log('[dokterJadwal] ' . $e->getMessage());
   try {
      $koneksi->rollback();
   } catch (Throwable $x) {
   }
   jdGagal('Gagal memproses jadwal. Coba lagi.', 500);
}
