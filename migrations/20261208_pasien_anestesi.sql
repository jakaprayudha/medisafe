-- Rekam Anestesi & Sedasi (module/admin/anestesi, controller/visit/anestesiController.php, cetak print/formulir_anestesi.php).
-- 1 baris = 1 tindakan anestesi dalam satu kunjungan (mis. SC, laparotomi). Tahap: pra, izin, induksi, intra, pasca.
-- Kolom ringkas untuk daftar/bundle; isian lengkap di `data` (JSON), status & revisi per tahap di `tahap` (JSON).
-- Tabel juga dibuat otomatis oleh controller bila belum ada.
CREATE TABLE IF NOT EXISTS `pasien_anestesi` (
  `id_anestesi` INT NOT NULL AUTO_INCREMENT,
  `id_customer` INT NOT NULL,
  `visit_ID` VARCHAR(40) NOT NULL,
  `id_patient` INT DEFAULT NULL,
  `tanggal_tindakan` DATE NOT NULL,
  `kategori` VARCHAR(60) DEFAULT NULL,
  `tindakan` VARCHAR(255) DEFAULT NULL,
  `dokter_anestesi` VARCHAR(150) DEFAULT NULL,
  `teknik` VARCHAR(60) DEFAULT NULL,
  `asa` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('Draft','Selesai','Ditunda') NOT NULL DEFAULT 'Draft',
  `tahap` JSON NOT NULL,
  `data` JSON NOT NULL,
  `created_by` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` VARCHAR(150) DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_anestesi`),
  KEY `idx_anestesi_visit` (`visit_ID`, `id_customer`),
  KEY `idx_anestesi_patient` (`id_patient`, `id_customer`),
  KEY `idx_anestesi_tanggal` (`id_customer`, `tanggal_tindakan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
