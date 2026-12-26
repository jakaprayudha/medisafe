-- Faskes demo per produk untuk tombol "Buka aplikasi" di Produk & Harga (utility/produkDemo.php). Tabel juga dibuat otomatis oleh phSiapkan(). Idempoten.
-- Isinya diisi aplikasi saat superadmin pertama kali membuka faskes demo sebuah produk; migrasi ini tidak membuat faskes.

CREATE TABLE IF NOT EXISTS produk_demo (
   lini VARCHAR(20) NOT NULL PRIMARY KEY,
   id_customer INT NOT NULL,
   uid_user VARCHAR(64) NOT NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_pd_idc (id_customer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
