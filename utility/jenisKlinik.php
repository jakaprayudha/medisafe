<?php
/**
 * Jenis klinik per faskes (setting_clinic.jenis_klinik).
 *   'pratama' = Klinik Pratama (default): pelayanan medik dasar — menu RME Anestesi & RME Operasi disembunyikan.
 *   'utama'   = Klinik Utama: pelayanan medik spesialistik — menu RME Anestesi & RME Operasi tampil.
 *
 * Hanya diatur superadmin (module/administrator/master-faskes) lewat controller/master/jenisKlinikController.php.
 * Kolom dibuat otomatis (migrations/20261208b_jenis_klinik.sql).
 * Rekam anestesi/operasi yang sudah ada tidak dihapus bila klinik dikembalikan ke pratama: tetap ikut cetak & Bundle Klaim.
 */

const JK_PRATAMA = 'pratama';
const JK_UTAMA = 'utama';
const JK_PESAN_PRATAMA = 'RME Anestesi & Operasi hanya tersedia untuk Klinik Utama. Hubungi admin MediSafe untuk mengubah jenis klinik.';

function jkSiapkanKolom(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'jenis_klinik'");
      if ($r && $r->num_rows === 0) {
         $db->query("ALTER TABLE setting_clinic ADD COLUMN jenis_klinik VARCHAR(10) NOT NULL DEFAULT 'pratama'");
      }
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[jenisKlinik] ' . $e->getMessage());
   }
}

/** Baca jenis klinik langsung dari database. null bila profil faskes belum ada. */
function jkBaca(mysqli $db, int $idc): ?string
{
   try {
      $st = $db->prepare("SELECT jenis_klinik FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if (!$st) return null;
      $st->bind_param('i', $idc);
      $st->execute();
      $row = $st->get_result()->fetch_assoc();
      $st->close();
      if (!$row) return null;
      return ($row['jenis_klinik'] ?? '') === JK_UTAMA ? JK_UTAMA : JK_PRATAMA;
   } catch (Throwable $e) {
      return null;   // kolom belum dibuat
   }
}

/**
 * Apakah faskes Klinik Utama (RME Anestesi & Operasi aktif)? false bila kolom/profil belum ada (default pratama).
 * Tanpa argumen memakai $koneksi global dan id_customer dari session. Hasil di-cache per request.
 */
function klinikUtama(?mysqli $db = null, ?int $idc = null): bool
{
   static $cache = [];
   $db ??= $GLOBALS['koneksi'] ?? null;
   $idc ??= (int) ($_SESSION['id_customer'] ?? 0);
   if (!$db instanceof mysqli || $idc <= 0) return false;
   return $cache[$idc] ??= jkBaca($db, $idc) === JK_UTAMA;
}

/** Hentikan endpoint JSON RME Anestesi/Operasi bila faskes bukan Klinik Utama. */
function jkWajibUtamaJson(mysqli $db, int $idc): void
{
   if (klinikUtama($db, $idc)) return;
   if (!headers_sent()) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
   }
   echo json_encode(['status' => 'error', 'code' => 'BUKAN_KLINIK_UTAMA', 'message' => JK_PESAN_PRATAMA, 'field' => null], JSON_UNESCAPED_UNICODE);
   exit;
}
