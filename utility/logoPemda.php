<?php
/**
 * Logo Pemda (pemerintah daerah) di kop formulir cetak (module/admin/print/kopsurat.php).
 *
 * Dulu logo Kab. Deli Serdang ditulis mati di kop, jadi semua faskes mencetak logo yang sama dan tidak bisa
 * disembunyikan. Sekarang per faskes (setting_clinic):
 *   logo_pemda         VARCHAR  nama berkas di uploads/ (unggahan admin klinik) atau path aset bawaan "assets/..."
 *   tampil_logo_pemda  TINYINT  1 = tampil, 0 = disembunyikan admin klinik
 *
 * Kolom ditambahkan otomatis (migrations/20261203b_logo_pemda.sql). Saat kolom dibuat, semua faskes yang sudah ada
 * diisi logo Deli Serdang bawaan agar cetakan tidak tiba-tiba berubah.
 */

const LOGO_PEMDA_BAWAAN = 'assets/images/logos/logodeliserdang.png';

function logoPemdaSiapkan(mysqli $db): void
{
   static $sudah = false;
   if ($sudah) return;
   $sudah = true;
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'logo_pemda'");
      if ($r && $r->num_rows === 0) {
         $db->query("ALTER TABLE setting_clinic ADD COLUMN logo_pemda VARCHAR(255) NULL, ADD COLUMN tampil_logo_pemda TINYINT(1) NOT NULL DEFAULT 1");
         $db->query("UPDATE setting_clinic SET logo_pemda = '" . LOGO_PEMDA_BAWAAN . "' WHERE logo_pemda IS NULL");
      }
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[logoPemda] ' . $e->getMessage()); // 1060 = kolom sudah ada
   }
}

/**
 * src gambar logo Pemda untuk baris setting_clinic, atau null bila disembunyikan / belum diisi.
 * $akar = awalan relatif ke root aplikasi dari halaman pemanggil (mis. '../../../').
 */
function logoPemdaSrc(?array $klinik, string $akar = ''): ?string
{
   $klinik = $klinik ?? [];
   // kolom belum ada (migrasi belum jalan) -> perilaku lama
   if (!array_key_exists('logo_pemda', $klinik)) return $akar . LOGO_PEMDA_BAWAAN;
   if (isset($klinik['tampil_logo_pemda']) && (int) $klinik['tampil_logo_pemda'] === 0) return null;
   $f = trim((string) $klinik['logo_pemda']);
   if ($f === '' || str_contains($f, '..')) return null;
   if (str_starts_with($f, 'assets/')) return $akar . $f;
   return $akar . 'uploads/' . rawurlencode($f);
}
