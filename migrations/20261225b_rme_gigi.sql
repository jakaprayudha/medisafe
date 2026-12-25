-- RME Gigi (produk Klinik Gigi, module/admin/rme_gigi). Tabel juga dibuat otomatis oleh utility/rmeGigi.php -> rgSiapkan().
-- gigi_status: odontogram per kunjungan; gigi_pemeriksaan: intraoral + snapshot DMF-T; gigi_rencana: rencana perawatan per gigi.
CREATE TABLE IF NOT EXISTS gigi_status (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      id_patient VARCHAR(30) NOT NULL,
      visit_ID VARCHAR(40) NOT NULL,
      no_gigi TINYINT UNSIGNED NOT NULL,
      permukaan VARCHAR(1) NOT NULL DEFAULT '',
      kode VARCHAR(3) NOT NULL,
      catatan VARCHAR(255) NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_gs_pasien (id_customer, id_patient, no_gigi, id),
      KEY idx_gs_visit (id_customer, visit_ID)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gigi_pemeriksaan (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      id_patient VARCHAR(30) NOT NULL,
      visit_ID VARCHAR(40) NOT NULL,
      data TEXT NOT NULL,
      dmft_d TINYINT UNSIGNED NOT NULL DEFAULT 0,
      dmft_m TINYINT UNSIGNED NOT NULL DEFAULT 0,
      dmft_f TINYINT UNSIGNED NOT NULL DEFAULT 0,
      deft_d TINYINT UNSIGNED NOT NULL DEFAULT 0,
      deft_e TINYINT UNSIGNED NOT NULL DEFAULT 0,
      deft_f TINYINT UNSIGNED NOT NULL DEFAULT 0,
      diubah_oleh VARCHAR(100) NULL,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_gp_visit (id_customer, visit_ID),
      KEY idx_gp_pasien (id_customer, id_patient)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gigi_rencana (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      id_patient VARCHAR(30) NOT NULL,
      visit_dibuat VARCHAR(40) NOT NULL,
      no_gigi TINYINT UNSIGNED NOT NULL DEFAULT 0,
      permukaan VARCHAR(5) NOT NULL DEFAULT '',
      diagnosa VARCHAR(255) NOT NULL DEFAULT '',
      tindakan VARCHAR(255) NOT NULL,
      id_tarif INT NULL,
      harga INT NOT NULL DEFAULT 0,
      status VARCHAR(10) NOT NULL DEFAULT 'rencana',
      visit_selesai VARCHAR(40) NULL,
      selesai_at DATETIME NULL,
      id_billing INT NULL,
      catatan VARCHAR(500) NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_gr_pasien (id_customer, id_patient, status)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
