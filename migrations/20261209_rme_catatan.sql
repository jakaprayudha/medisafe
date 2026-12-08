-- Catatan RME per kunjungan: asesmen keperawatan (risiko jatuh, nyeri, Braden, MST), edukasi terintegrasi,
-- rekonsiliasi obat, perencanaan pulang, serah terima / transfer (SBAR). Isian lengkap di kolom data (JSON);
-- skema di controller/visit/catatanSchema.php. Tabel juga dibuat otomatis oleh controller/visit/catatanController.php.
CREATE TABLE IF NOT EXISTS `rme_catatan` (
   `id_catatan` INT NOT NULL AUTO_INCREMENT,
   `id_customer` INT NOT NULL,
   `visit_ID` VARCHAR(40) NOT NULL,
   `id_patient` INT DEFAULT NULL,
   `jenis` VARCHAR(30) NOT NULL,
   `waktu` DATETIME NOT NULL,
   `petugas` VARCHAR(150) DEFAULT NULL,
   `ringkasan` VARCHAR(255) DEFAULT NULL,
   `data` JSON NOT NULL,
   `created_by` VARCHAR(150) DEFAULT NULL,
   `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
   `updated_by` VARCHAR(150) DEFAULT NULL,
   `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
   PRIMARY KEY (`id_catatan`),
   KEY `idx_catatan_visit` (`visit_ID`, `id_customer`, `jenis`),
   KEY `idx_catatan_patient` (`id_patient`, `id_customer`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
