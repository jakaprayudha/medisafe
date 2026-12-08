-- Rekam Operasi (module/admin/operasi, controller/visit/operasiController.php, cetak print/formulir_operasi.php).
-- 1 baris = 1 tindakan operasi dalam satu kunjungan (mis. SC, appendektomi), opsional terhubung ke pasien_anestesi.
-- Tahap: pra, izin, persiapan, timeout, laporan, signout. Isian lengkap di `data` (JSON), status & revisi per tahap di `tahap` (JSON).
-- Tabel juga dibuat otomatis oleh controller bila belum ada.
CREATE TABLE IF NOT EXISTS `pasien_operasi` (
  `id_operasi` INT NOT NULL AUTO_INCREMENT,
  `id_customer` INT NOT NULL,
  `visit_ID` VARCHAR(40) NOT NULL,
  `id_patient` INT DEFAULT NULL,
  `id_anestesi` INT DEFAULT NULL,
  `tanggal_tindakan` DATE NOT NULL,
  `kategori` VARCHAR(60) DEFAULT NULL,
  `tindakan` VARCHAR(255) DEFAULT NULL,
  `dokter_operator` VARCHAR(150) DEFAULT NULL,
  `klasifikasi_luka` VARCHAR(40) DEFAULT NULL,
  `status` ENUM('Draft','Selesai','Batal') NOT NULL DEFAULT 'Draft',
  `tahap` JSON NOT NULL,
  `data` JSON NOT NULL,
  `created_by` VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` VARCHAR(150) DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_operasi`),
  KEY `idx_operasi_visit` (`visit_ID`, `id_customer`),
  KEY `idx_operasi_patient` (`id_patient`, `id_customer`),
  KEY `idx_operasi_tanggal` (`id_customer`, `tanggal_tindakan`),
  KEY `idx_operasi_anestesi` (`id_anestesi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
