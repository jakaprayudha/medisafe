-- Sidik jari pasien (scanner USB Fingerspot + FlexCode SDK). Tabel juga dibuat otomatis oleh utility/sidikJari.php -> fpSiapkan().
-- Endpoint aplikasi FlexCodeSDK.exe: module/fingerspot/fingerspot-sdk.php (tambahkan 'fingerspot-sdk.php' ke $public_pages di database/connect.php).
CREATE TABLE IF NOT EXISTS fp_device (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   nama VARCHAR(100) NOT NULL,
   sn VARCHAR(64) NOT NULL,
   vc VARCHAR(64) NOT NULL,
   ac VARCHAR(128) NOT NULL,
   vkey VARCHAR(128) NOT NULL,
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uk_fp_device_sn (sn),
   KEY idx_fp_device_vc (vc),
   KEY idx_fp_device_idc (id_customer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fp_pasien (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient BIGINT NOT NULL,
   jari VARCHAR(30) NULL,
   finger_data MEDIUMTEXT NOT NULL,
   sn VARCHAR(64) NULL,
   created_by VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uk_fp_pasien (id_customer, id_patient)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fp_sesi (
   token CHAR(32) NOT NULL PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient BIGINT NOT NULL,
   jenis VARCHAR(12) NOT NULL,
   jari VARCHAR(30) NULL,
   uid_user VARCHAR(64) NULL,
   nama_user VARCHAR(100) NULL,
   status VARCHAR(12) NOT NULL DEFAULT 'menunggu',
   pesan VARCHAR(255) NULL,
   sn VARCHAR(64) NULL,
   visit_ID VARCHAR(64) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   selesai_at DATETIME NULL,
   KEY idx_fp_sesi_pasien (id_customer, id_patient, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
