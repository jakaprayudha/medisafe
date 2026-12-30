-- Bukti absensi (foto wajah, lokasi, perangkat) dan pengaturan lokasi absen per faskes.
-- Tabel juga dibuat otomatis oleh utility/hrd.php (hrdSiapTabel) saat modul HRD/absensi pertama dibuka.

CREATE TABLE IF NOT EXISTS hrd_absensi_bukti (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_absensi INT NOT NULL,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   tipe VARCHAR(6) NOT NULL,
   foto VARCHAR(120) NULL,
   wajah TINYINT(1) NULL,
   lat DECIMAL(10,7) NULL,
   lng DECIMAL(10,7) NULL,
   akurasi INT NULL,
   jarak INT NULL,
   dalam_area TINYINT(1) NULL,
   perangkat_id VARCHAR(64) NULL,
   perangkat VARCHAR(160) NULL,
   user_agent VARCHAR(255) NULL,
   ip VARCHAR(45) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uk_absensi_tipe (id_absensi, tipe),
   KEY idx_pegawai (id_pegawai, id),
   KEY idx_perangkat (id_customer, perangkat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_setting_lokasi (
   id_customer INT PRIMARY KEY,
   lat DECIMAL(10,7) NULL,
   lng DECIMAL(10,7) NULL,
   radius INT NOT NULL DEFAULT 100,
   wajib_foto TINYINT(1) NOT NULL DEFAULT 1,
   tolak_luar TINYINT(1) NOT NULL DEFAULT 0,
   updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
