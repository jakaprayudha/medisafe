-- Kode verifikasi QR surat (acak, tidak bisa ditebak). Tabel surat lama tidak diubah.
-- Juga dibuat otomatis oleh utility/verifikasiSurat.php saat surat pertama kali dicetak.
CREATE TABLE IF NOT EXISTS surat_verifikasi (
   id INT AUTO_INCREMENT PRIMARY KEY,
   jenis VARCHAR(20) NOT NULL,
   id_surat INT NOT NULL,
   kode CHAR(32) NOT NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   UNIQUE KEY uk_kode (kode),
   UNIQUE KEY uk_surat (jenis, id_surat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
