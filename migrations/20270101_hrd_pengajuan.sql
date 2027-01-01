-- Pengajuan koreksi absensi & lembur, dan tarif lembur/potongan kehadiran untuk draft gaji.
-- Tabel juga dibuat otomatis oleh utility/hrd.php (hrdSiapTabel) saat modul HRD/absensi pertama dibuka.

CREATE TABLE IF NOT EXISTS hrd_pengajuan (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   jenis VARCHAR(10) NOT NULL,
   tanggal DATE NOT NULL,
   jam_mulai DATETIME NULL,
   jam_selesai DATETIME NULL,
   menit INT NOT NULL DEFAULT 0,
   alasan VARCHAR(500) NULL,
   status VARCHAR(12) NOT NULL DEFAULT 'diajukan',
   diajukan_oleh VARCHAR(100) NULL,
   diputuskan_oleh VARCHAR(100) NULL,
   diputuskan_at DATETIME NULL,
   catatan VARCHAR(255) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_customer_status (id_customer, status),
   KEY idx_pegawai (id_pegawai, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_setting_gaji (
   id_customer INT PRIMARY KEY,
   upah_lembur_jam BIGINT NOT NULL DEFAULT 0,
   potongan_alpa_hari BIGINT NOT NULL DEFAULT 0,
   potongan_telat_menit BIGINT NOT NULL DEFAULT 0,
   updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
