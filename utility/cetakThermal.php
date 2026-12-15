<?php
/**
 * Lebar kertas cetakan thermal (struk) per faskes: 75 atau 80 mm. Diatur di Setting > Faskes (admin klinik).
 * Dipakai module/print/struk_billing dan module/print/struk_obat. Tiket antrean (e-ticket-admisi) tetap 58mm.
 * Kolom setting_clinic.lebar_struk (migrations/20261216_lebar_struk.sql).
 */

const THERMAL_LEBAR = [75, 80];
const THERMAL_BAWAAN = 80;

function thermalSiapkan(mysqli $db): void
{
   try {
      $r = $db->query("SHOW COLUMNS FROM setting_clinic LIKE 'lebar_struk'");
      if ($r && $r->num_rows === 0) $db->query("ALTER TABLE setting_clinic ADD COLUMN lebar_struk TINYINT UNSIGNED NOT NULL DEFAULT 80");
   } catch (Throwable $e) {
      if ((int) $e->getCode() !== 1060) error_log('[cetakThermal] ' . $e->getMessage());
   }
}

/** Lebar struk faskes dalam mm; 80 bila kolom belum ada / belum diatur. Tidak pernah mengubah tabel. */
function thermalLebar(mysqli $db, int $idc): int
{
   if ($idc <= 0) return THERMAL_BAWAAN;
   try {
      $st = $db->prepare("SELECT lebar_struk FROM setting_clinic WHERE id_customer = ? LIMIT 1");
      if (!$st) return THERMAL_BAWAAN;
      $st->bind_param('i', $idc);
      $st->execute();
      $mm = (int) ($st->get_result()->fetch_assoc()['lebar_struk'] ?? THERMAL_BAWAAN);
      $st->close();
      return in_array($mm, THERMAL_LEBAR, true) ? $mm : THERMAL_BAWAAN;
   } catch (Throwable $e) {
      return THERMAL_BAWAAN; // kolom belum ada
   }
}
