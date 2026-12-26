-- Samakan collation produk_harga & produk_demo dengan tabel aplikasi (utf8mb4_general_ci).
-- Tanpa ini JOIN produk_demo.uid_user = ms_users.uid_user gagal "Illegal mix of collations" (MySQL 8/9 default utf8mb4_0900_ai_ci),
-- sehingga tombol "Buka faskes demo" di Produk & Harga gagal. Juga dijalankan otomatis oleh phSamakanKolasi(). Idempoten.

ALTER TABLE produk_harga CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE produk_demo CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
