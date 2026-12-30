-- Samakan collation tabel produk (Klinik Hewan, Kecantikan, RME Gigi, Puskesmas) dengan tabel aplikasi (utf8mb4_general_ci).
-- Tabel ini dibuat tanpa COLLATE sehingga di MySQL 8/9 produksi menjadi utf8mb4_0900_ai_ci; JOIN ke pasien_visit.visit_ID
-- gagal "Illegal mix of collations" (1267): riwayat & pengingat vaksin hewan, rencana gigi, riwayat estetika.
-- Juga dijalankan otomatis oleh kolasiSamakan() (utility/kolasi.php) saat modul dibuka. Idempoten, tabel kecil.

ALTER TABLE hw_pemilik CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE hw_hewan CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE hw_periksa CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE hw_vaksin CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE hw_kandang CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE hw_inap CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE est_paket CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE est_paket_pasien CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE est_sesi CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE est_treatment CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE est_foto CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE gigi_status CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE gigi_pemeriksaan CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE gigi_rencana CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
ALTER TABLE pkm_jejaring CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
