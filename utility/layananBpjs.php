<?php
/**
 * Saklar layanan BPJS per faskes (setting_clinic.layanan_bpjs).
 *   1 = klinik rekanan BPJS (default, perilaku lama: PCare, Antrean Online, i-Care, cek peserta)
 *   0 = klinik UMUM saja: semua panggilan ke BPJS dimatikan, dokter & diagnosa memakai master lokal,
 *       penjamin BPJS dan menu BPJS disembunyikan.
 *
 * Diatur oleh superadmin (module/administrator/master-faskes) dan admin klinik (module/admin/setting_faskes)
 * lewat controller/master/layananBpjsController.php. Kolom dibuat otomatis (migrations/20261205_layanan_bpjs.sql).
 */

const BPJS_PESAN_NONAKTIF = 'Layanan BPJS tidak aktif di klinik ini (klinik umum). Aktifkan di Setting Faskes bila klinik bekerja sama dengan BPJS.';

function bpjsSiapkanKolom(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'layanan_bpjs'");
      if ($r && $r->num_rows === 0) {
         $db->query("ALTER TABLE setting_clinic ADD COLUMN layanan_bpjs TINYINT(1) NOT NULL DEFAULT 1");
      }
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[layananBpjs] ' . $e->getMessage());
   }
}

/**
 * Apakah faskes melayani BPJS? true bila kolom belum ada / profil faskes belum dibuat (perilaku lama).
 * Tanpa argumen memakai $koneksi global dan id_customer dari session. Hasil di-cache per request.
 */
function bpjsAktif(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return true;
   if (array_key_exists($idc, $cache)) return $cache[$idc];
   $aktif = true;
   try {
      $st = $db->prepare("SELECT layanan_bpjs FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if ($st) {
         $st->bind_param('i', $idc);
         $st->execute();
         $row = $st->get_result()->fetch_assoc();
         $st->close();
         if ($row && $row['layanan_bpjs'] !== null) $aktif = (int) $row['layanan_bpjs'] === 1;
      }
   } catch (Throwable $e) {
      // kolom belum dibuat: anggap aktif
   }
   // Klinik Hewan tidak pernah melayani BPJS, apa pun nilai saklarnya
   if ($aktif) {
      require_once __DIR__ . '/liniProduk.php';
      if (klinikHewan($db, $idc)) $aktif = false;
   }
   return $cache[$idc] = $aktif;
}

/** Baca nilai saklar langsung dari database (tanpa cache). null bila profil faskes belum ada. */
function bpjsBacaSaklar(mysqli $db, int $idc): ?int
{
   try {
      $st = $db->prepare("SELECT layanan_bpjs FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if (!$st) return null;
      $st->bind_param('i', $idc);
      $st->execute();
      $row = $st->get_result()->fetch_assoc();
      $st->close();
      return $row ? (int) ($row['layanan_bpjs'] ?? 1) : null;
   } catch (Throwable $e) {
      return null;
   }
}

/** Respons JSON standar untuk endpoint khusus BPJS saat layanan BPJS nonaktif. */
function bpjsTolakJson(): void
{
   if (!headers_sent()) {
      http_response_code(409);
      header('Content-Type: application/json; charset=utf-8');
   }
   echo json_encode(['success' => false, 'status' => 'error', 'code' => 'BPJS_NONAKTIF', 'message' => BPJS_PESAN_NONAKTIF], JSON_UNESCAPED_UNICODE);
   exit;
}
