-- Cadangan Gabung RM ganda (controller/admin/gabungRmeProses.php). Satu baris = satu penggabungan: data lengkap pasien
-- yang dihapus + daftar kunjungan yang dipindah (kolom data, JSON). Dulu cadangan wajib ditulis ke logs/merge_rme/ yang
-- tidak bisa dibuat PHP di server, sehingga semua penggabungan gagal. Tabel juga dibuat otomatis oleh gSiapkanCadangan().
CREATE TABLE IF NOT EXISTS merge_rme_backup (
   id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
   id_customer INT NOT NULL,
   id_patient_utama INT NOT NULL,
   nomor_rm_utama VARCHAR(50) NULL,
   nomor_rm_digabung VARCHAR(255) NULL,
   data LONGTEXT NOT NULL,
   oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL,
   PRIMARY KEY (id),
   KEY idx_customer (id_customer, created_at),
   KEY idx_utama (id_patient_utama)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
