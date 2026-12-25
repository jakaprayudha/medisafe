-- WA Blast superadmin (module/administrator/wa-blast). Tabel juga dibuat otomatis oleh utility/waBlast.php -> wbSiapkan().
-- Gateway WhatsApp memakai kk_setting bersama (wa_provider: fonnte | watzap | wablas | webhook; wa_number_key untuk Watzap).
CREATE TABLE IF NOT EXISTS wa_blast (
   id INT AUTO_INCREMENT PRIMARY KEY,
   judul VARCHAR(150) NOT NULL,
   pesan TEXT NOT NULL,
   gateway VARCHAR(20) NOT NULL DEFAULT '',
   jeda_detik INT NOT NULL DEFAULT 10,
   total INT NOT NULL DEFAULT 0,
   terkirim INT NOT NULL DEFAULT 0,
   gagal INT NOT NULL DEFAULT 0,
   status VARCHAR(10) NOT NULL DEFAULT 'berjalan',
   terakhir_kirim DATETIME(3) NULL,
   dibuat_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   selesai_at DATETIME NULL,
   KEY idx_wb_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wa_blast_target (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_blast INT NOT NULL,
   id_customer INT NULL,
   nama VARCHAR(150) NOT NULL DEFAULT '',
   klinik VARCHAR(150) NOT NULL DEFAULT '',
   nomor VARCHAR(20) NOT NULL,
   status VARCHAR(10) NOT NULL DEFAULT 'antri',
   keterangan VARCHAR(300) NULL,
   kunci VARCHAR(32) NULL,
   diproses_at DATETIME NULL,
   dikirim_at DATETIME NULL,
   KEY idx_wbt_antri (id_blast, status, id),
   UNIQUE KEY uq_wbt_nomor (id_blast, nomor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
