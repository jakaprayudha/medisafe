-- Target indikator kepatuhan per faskes (mis. pemanfaatan antrean Mobile JKN, target BPJS minimal 30%).
-- Tabel juga dibuat otomatis saat target pertama kali disimpan (controller/kepatuhan/kepatuhanController.php).
CREATE TABLE IF NOT EXISTS kepatuhan_target (
   id_customer INT NOT NULL,
   kode VARCHAR(30) NOT NULL,
   target DECIMAL(5,2) NOT NULL,
   pembagi VARCHAR(10) NOT NULL DEFAULT 'semua',
   diubah_oleh VARCHAR(100) NULL,
   diubah_at DATETIME NULL,
   PRIMARY KEY (id_customer, kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
