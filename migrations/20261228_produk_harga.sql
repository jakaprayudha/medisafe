-- Produk & harga MediSafe (superadmin): paket harga per lini produk. Tabel juga dibuat otomatis oleh phSiapkan() (utility/produkHarga.php). Idempoten.

CREATE TABLE IF NOT EXISTS produk_harga (
   id INT AUTO_INCREMENT PRIMARY KEY,
   lini VARCHAR(20) NOT NULL,
   nama_paket VARCHAR(60) NOT NULL,
   periode VARCHAR(10) NOT NULL DEFAULT 'bulan',
   harga DECIMAL(15,2) NOT NULL DEFAULT 0,
   keterangan VARCHAR(255) NULL,
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   urutan INT NOT NULL DEFAULT 0,
   diubah_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
   KEY idx_ph_lini (lini, aktif, urutan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
