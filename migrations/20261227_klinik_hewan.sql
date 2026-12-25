-- Klinik Hewan (lini_produk = hewan): pemilik, data hewan, RME Hewan, vaksin, kandang, penitipan.
-- Tabel juga dibuat otomatis oleh hwSiapkan() (utility/hewan.php). Idempoten.

CREATE TABLE IF NOT EXISTS hw_pemilik (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   nama VARCHAR(100) NOT NULL,
   telepon VARCHAR(20) NOT NULL,
   alamat VARCHAR(255) NULL,
   nik VARCHAR(16) NULL,
   email VARCHAR(100) NULL,
   catatan VARCHAR(255) NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_hp_cust (id_customer, nama),
   KEY idx_hp_telp (id_customer, telepon)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hw_hewan (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   id_pemilik INT NOT NULL,
   spesies VARCHAR(30) NOT NULL,
   ras VARCHAR(100) NULL,
   warna VARCHAR(50) NULL,
   steril TINYINT(1) NULL,
   microchip VARCHAR(30) NULL,
   tanda_khusus VARCHAR(255) NULL,
   alergi VARCHAR(255) NULL,
   status VARCHAR(10) NOT NULL DEFAULT 'hidup',
   tgl_meninggal DATE NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uq_hh_pasien (id_customer, id_patient),
   KEY idx_hh_pemilik (id_customer, id_pemilik)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hw_periksa (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   visit_ID VARCHAR(40) NOT NULL,
   data TEXT NOT NULL,
   berat DECIMAL(8,2) NULL,
   dokter VARCHAR(100) NULL,
   diubah_oleh VARCHAR(100) NULL,
   updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
   UNIQUE KEY uq_hpr_visit (id_customer, visit_ID),
   KEY idx_hpr_pasien (id_customer, id_patient)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hw_vaksin (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   visit_ID VARCHAR(40) NOT NULL,
   vaksin VARCHAR(100) NOT NULL,
   batch VARCHAR(50) NULL,
   tanggal DATE NOT NULL,
   berikutnya DATE NULL,
   dokter VARCHAR(100) NULL,
   catatan VARCHAR(255) NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_hv_pasien (id_customer, id_patient),
   KEY idx_hv_jadwal (id_customer, berikutnya)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hw_kandang (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   nama VARCHAR(50) NOT NULL,
   ukuran VARCHAR(10) NOT NULL DEFAULT 'Sedang',
   tarif_malam INT NOT NULL DEFAULT 0,
   keterangan VARCHAR(255) NULL,
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_hk_cust (id_customer, aktif)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hw_inap (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_patient VARCHAR(30) NOT NULL,
   id_kandang INT NOT NULL,
   visit_ID VARCHAR(40) NOT NULL,
   jenis VARCHAR(12) NOT NULL DEFAULT 'penitipan',
   masuk DATETIME NOT NULL,
   rencana_keluar DATE NULL,
   keluar DATETIME NULL,
   tarif_malam INT NOT NULL DEFAULT 0,
   malam INT NULL,
   id_billing INT NULL,
   catatan VARCHAR(500) NULL,
   status VARCHAR(10) NOT NULL DEFAULT 'inap',
   dibuat_oleh VARCHAR(100) NULL,
   keluar_oleh VARCHAR(100) NULL,
   KEY idx_hi_status (id_customer, status),
   KEY idx_hi_pasien (id_customer, id_patient),
   KEY idx_hi_kandang (id_customer, id_kandang, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

