-- Monitoring kesehatan klien + pengingat kontrak (utility/kesehatanKlien.php membuat tabel ini otomatis bila belum ada)
CREATE TABLE IF NOT EXISTS kk_setting (
   kunci VARCHAR(40) NOT NULL PRIMARY KEY,
   nilai TEXT NULL,
   updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kk_pengingat_log (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   contract_end DATE NOT NULL,
   tahap VARCHAR(10) NOT NULL,
   kanal VARCHAR(10) NOT NULL,
   tujuan VARCHAR(150) NOT NULL DEFAULT '',
   status VARCHAR(10) NOT NULL,
   pesan VARCHAR(500) NULL,
   oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_kk_log_klinik (id_customer, contract_end, tahap, kanal),
   KEY idx_kk_log_waktu (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
