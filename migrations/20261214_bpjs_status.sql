-- Status koneksi BPJS (PCare & Antrean Online) untuk indikator navbar dan halaman module/admin/bpjs_status.
-- Tabel juga dibuat otomatis oleh utility/bpjsStatus.php (bsSiapTabel).

CREATE TABLE IF NOT EXISTS bpjs_status (
   id_customer INT NOT NULL,
   layanan VARCHAR(10) NOT NULL,
   status VARCHAR(12) NOT NULL,
   kode VARCHAR(10) NULL,
   pesan VARCHAR(500) NULL,
   ms INT NULL,
   dicek_at DATETIME NOT NULL,
   PRIMARY KEY (id_customer, layanan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bpjs_status_log (
   id BIGINT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   layanan VARCHAR(10) NOT NULL,
   status VARCHAR(12) NOT NULL,
   kode VARCHAR(10) NULL,
   pesan VARCHAR(500) NULL,
   ms INT NULL,
   oleh VARCHAR(100) NULL,
   dicek_at DATETIME NOT NULL,
   KEY idx_customer_waktu (id_customer, dicek_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
