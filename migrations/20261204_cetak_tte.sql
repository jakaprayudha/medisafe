-- TTE cetakan model 2 (QR verifikasi + eKYC). Tabel juga dibuat otomatis oleh utility/cetakTte.php -> tteSiapkan().
-- cetak_dokumen: satu baris per terbitan dokumen (kode acak 20 karakter + SHA-256 PDF akhir).
-- cetak_tte    : penandatangan per terbitan (kode QR sendiri + snapshot status eKYC saat terbit).
CREATE TABLE IF NOT EXISTS cetak_dokumen (
   id_dokumen BIGINT AUTO_INCREMENT PRIMARY KEY,
   kode CHAR(20) NOT NULL,
   id_customer INT NOT NULL,
   jenis VARCHAR(50) NOT NULL,
   judul VARCHAR(150) NOT NULL,
   visit_ID VARCHAR(64) NULL,
   nomor_rm VARCHAR(64) NULL,
   nama_pasien VARCHAR(150) NULL,
   jumlah_halaman INT NULL,
   sha256 CHAR(64) NULL,
   uid_user VARCHAR(64) NULL,
   dibuat_oleh VARCHAR(150) NULL,
   dibuat_pada DATETIME NOT NULL,
   selesai_pada DATETIME NULL,
   UNIQUE KEY uk_cetak_dokumen_kode (kode),
   KEY idx_cetak_dokumen_visit (id_customer, visit_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cetak_tte (
   id_tte BIGINT AUTO_INCREMENT PRIMARY KEY,
   kode CHAR(20) NOT NULL,
   id_dokumen BIGINT NOT NULL,
   id_customer INT NOT NULL,
   uid_user VARCHAR(64) NULL,
   nama VARCHAR(150) NOT NULL,
   peran VARCHAR(80) NULL,
   id_ekyc INT NULL,
   status_ekyc VARCHAR(20) NULL,
   ekyc_verified_at DATETIME NULL,
   dibuat_pada DATETIME NOT NULL,
   UNIQUE KEY uk_cetak_tte_kode (kode),
   UNIQUE KEY uk_cetak_tte_penanda (id_dokumen, nama),
   KEY idx_cetak_tte_dokumen (id_dokumen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
