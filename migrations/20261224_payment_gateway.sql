-- Pembayaran online tagihan langganan (utility/paymentGateway.php).
-- Tabel juga dibuat otomatis oleh pgSiapkan() saat halaman Payment Gateway / Tagihan Langganan pertama dibuka.
-- Pengaturan gateway (pg_aktif, pg_mode, kunci API) disimpan di tabel kk_setting yang sudah ada.
CREATE TABLE IF NOT EXISTS pg_transaksi (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_tagihan INT NOT NULL,
   id_customer INT NOT NULL,
   gateway VARCHAR(10) NOT NULL,
   mode VARCHAR(10) NOT NULL,
   order_id VARCHAR(50) NOT NULL,
   ref_id VARCHAR(80) NULL,
   url VARCHAR(500) NULL,
   jumlah BIGINT NOT NULL,
   status VARCHAR(12) NOT NULL DEFAULT 'pending',
   metode VARCHAR(80) NULL,
   kedaluwarsa_at DATETIME NULL,
   dibayar_at DATETIME NULL,
   catatan VARCHAR(255) NULL,
   payload TEXT NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
   UNIQUE KEY uq_pg_order (order_id),
   KEY idx_pg_tagihan (id_tagihan, status),
   KEY idx_pg_klinik (id_customer, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
