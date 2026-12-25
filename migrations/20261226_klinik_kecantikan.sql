-- Klinik Kecantikan (setting_clinic.lini_produk = 'kecantikan'): paket treatment, sesi, RME Estetika, foto before-after.
-- Tabel juga dibuat otomatis oleh utility/kecantikan.php -> ksSiapkan(). File foto di uploads/estetika/ (bukan bagian migrasi).
CREATE TABLE IF NOT EXISTS est_paket (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   nama VARCHAR(100) NOT NULL,
   jumlah_sesi INT NOT NULL,
   harga INT NOT NULL DEFAULT 0,
   masa_hari INT NOT NULL DEFAULT 0,
   keterangan VARCHAR(255) NULL,
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_ep_cust (id_customer, aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS est_paket_pasien (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   id_paket INT NOT NULL,
   nama VARCHAR(100) NOT NULL,
   jumlah_sesi INT NOT NULL,
   sisa_sesi INT NOT NULL,
   harga INT NOT NULL DEFAULT 0,
   visit_beli VARCHAR(40) NOT NULL,
   id_billing INT NULL,
   kadaluarsa DATE NULL,
   status VARCHAR(10) NOT NULL DEFAULT 'aktif',
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_epp_pasien (id_customer, id_patient, status),
   KEY idx_epp_visit (id_customer, visit_beli)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS est_sesi (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_paket_pasien INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   visit_ID VARCHAR(40) NOT NULL,
   terapis VARCHAR(100) NULL,
   catatan VARCHAR(255) NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uq_es_paket_visit (id_paket_pasien, visit_ID),
   KEY idx_es_cust (id_customer, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS est_treatment (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   visit_ID VARCHAR(40) NOT NULL,
   data TEXT NOT NULL,
   terapis VARCHAR(100) NULL,
   diubah_oleh VARCHAR(100) NULL,
   updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
   UNIQUE KEY uq_et_visit (id_customer, visit_ID),
   KEY idx_et_pasien (id_customer, id_patient)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS est_foto (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   visit_ID VARCHAR(40) NOT NULL,
   jenis VARCHAR(10) NOT NULL,
   area VARCHAR(50) NULL,
   file VARCHAR(100) NOT NULL,
   keterangan VARCHAR(255) NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_ef_pasien (id_customer, id_patient)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

