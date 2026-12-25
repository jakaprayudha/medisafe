-- Produk Puskesmas (setting_clinic.lini_produk = 'puskesmas'). Unit jejaring (Pustu, Posyandu, ...) untuk module/admin/pkm_jejaring
-- dan filter Laporan LB1. Tabel juga dibuat otomatis oleh utility/puskesmas.php -> pjSiapkan().
CREATE TABLE IF NOT EXISTS pkm_jejaring (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   jenis VARCHAR(20) NOT NULL,
   nama VARCHAR(100) NOT NULL,
   desa VARCHAR(100) NULL,
   alamat VARCHAR(255) NULL,
   penanggung_jawab VARCHAR(100) NULL,
   telepon VARCHAR(20) NULL,
   poli VARCHAR(100) NULL,
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
   KEY idx_pj_cust (id_customer, aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
