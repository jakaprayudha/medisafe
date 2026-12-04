<?php
/**
 * Model cetakan per faskes (Setting > Faskes, admin klinik):
 *   1 = Standar  -> berkas cetak yang ada sekarang (module/admin/print, module/letter/print, module/print)
 *   2 = Modern + TTE (QR verifikasi + eKYC) -> berkas di module/cetak2/<nama>.php
 *
 * Tombol cetak/review tidak menunjuk berkas langsung, tetapi ke pengarah module/cetak/buka?doc=<nama>&...
 * yang memilih berkas sesuai model faskes. Bila versi model 2 sebuah dokumen BELUM dibuat, otomatis memakai
 * model 1, jadi cetakan baru bisa ditambahkan satu per satu cukup dengan membuat module/cetak2/<nama>.php.
 *
 * Kolom setting_clinic.model_cetakan dibuat otomatis (migrations/20261203c_model_cetakan.sql).
 */

const CETAK_MODEL_STANDAR = 1;
const CETAK_MODEL_TTE = 2;
const CETAK_DIR_V1 = ['module/admin/print', 'module/letter/print', 'module/print'];
const CETAK_DIR_V2 = 'module/cetak2';
/** Dokumen model 2 yang berdiri sendiri (dibuka langsung, bukan lewat hook di berkas model 1). */
const CETAK_V2_LANGSUNG = ['bundle_klaim'];
/** Nama dokumen yang boleh dibuka lewat pengarah (bukan helper/kop/get*). */
const CETAK_POLA_DOC = '/^(bundle_klaim|formulir_[a-z0-9_]+|surat-[a-z0-9\-]+|struk[a-z0-9_\-]*|resep|print_all_resep|e-ticket-admisi|generalis_tubuh)$/';

function cetakAkar(): string
{
   return dirname(__DIR__);
}

function cetakSiapkan(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'model_cetakan'");
      if ($r && $r->num_rows === 0) {
         $db->query("ALTER TABLE setting_clinic ADD COLUMN model_cetakan TINYINT(1) NOT NULL DEFAULT 1");
      }
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[modelCetakan] ' . $e->getMessage());
   }
}

/** Model cetakan faskes (1 bila kolom belum ada / belum diatur). */
function cetakModel(mysqli $db, int $idc): int
{
   if ($idc <= 0) return CETAK_MODEL_STANDAR;
   try {
      $st = $db->prepare("SELECT model_cetakan FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if (!$st) return CETAK_MODEL_STANDAR;
      $st->bind_param('i', $idc);
      $st->execute();
      $m = (int) ($st->get_result()->fetch_assoc()['model_cetakan'] ?? 1);
      $st->close();
      return $m === CETAK_MODEL_TTE ? CETAK_MODEL_TTE : CETAK_MODEL_STANDAR;
   } catch (Throwable $e) {
      return CETAK_MODEL_STANDAR; // kolom belum ada
   }
}

/** Path (relatif root aplikasi, tanpa .php) berkas model 1 sebuah dokumen, atau null bila tidak dikenal. */
function cetakPathV1(string $doc): ?string
{
   if (!preg_match(CETAK_POLA_DOC, $doc)) return null;
   foreach (CETAK_DIR_V1 as $d) {
      if (is_file(cetakAkar() . "/$d/$doc.php")) return "$d/$doc";
   }
   return null;
}

function cetakAdaV2(string $doc): bool
{
   return (bool) preg_match(CETAK_POLA_DOC, $doc) && is_file(cetakAkar() . '/' . CETAK_DIR_V2 . "/$doc.php");
}

/**
 * Berkas yang dipakai untuk dokumen + model: ['path' => 'module/...', 'model' => 1|2] atau null bila dokumen tidak dikenal.
 * Model 2 jatuh ke model 1 bila versi barunya belum ada.
 */
function cetakTentukan(string $doc, int $model): ?array
{
   $v1 = cetakPathV1($doc);
   $v2 = cetakAdaV2($doc) ? CETAK_DIR_V2 . "/$doc" : null;
   // dokumen lain dibuka lewat berkas model 1: hook utility/cetakModel2.php yang menyiapkan TTE lalu menjalankan versi model 2
   if ($model === CETAK_MODEL_TTE && $v2 && (!$v1 || in_array($doc, CETAK_V2_LANGSUNG, true))) return ['path' => $v2, 'model' => CETAK_MODEL_TTE];
   if ($model === CETAK_MODEL_TTE && $v1) return ['path' => $v1, 'model' => CETAK_MODEL_TTE];
   if ($v1) return ['path' => $v1, 'model' => CETAK_MODEL_STANDAR];
   return $v2 ? ['path' => $v2, 'model' => CETAK_MODEL_TTE] : null;
}

/** Daftar dokumen yang sudah punya versi model 2. */
function cetakDaftarV2(): array
{
   $out = [];
   foreach (glob(cetakAkar() . '/' . CETAK_DIR_V2 . '/*.php') ?: [] as $f) {
      $n = basename($f, '.php');
      if (preg_match(CETAK_POLA_DOC, $n)) $out[] = $n;
   }
   sort($out);
   return $out;
}
