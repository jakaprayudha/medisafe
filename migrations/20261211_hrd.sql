-- Modul HRD (web): pegawai, komponen gaji, shift, jadwal, absensi, cuti, penggajian, pengaturan.
-- Tabel juga dibuat otomatis oleh utility/hrd.php (hrdSiapTabel) saat modul pertama dibuka.

CREATE TABLE IF NOT EXISTS hrd_pegawai (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_user INT NULL,
   nip VARCHAR(40) NULL,
   nama VARCHAR(120) NOT NULL,
   nik VARCHAR(20) NULL,
   jk CHAR(1) NULL,
   tempat_lahir VARCHAR(80) NULL,
   tgl_lahir DATE NULL,
   alamat VARCHAR(255) NULL,
   telp VARCHAR(30) NULL,
   email VARCHAR(120) NULL,
   jabatan VARCHAR(80) NULL,
   unit VARCHAR(80) NULL,
   status_kerja VARCHAR(20) NOT NULL DEFAULT 'tetap',
   tgl_masuk DATE NULL,
   tgl_keluar DATE NULL,
   no_str VARCHAR(60) NULL,
   str_berlaku DATE NULL,
   no_sip VARCHAR(60) NULL,
   sip_berlaku DATE NULL,
   bank VARCHAR(60) NULL,
   no_rekening VARCHAR(40) NULL,
   gaji_pokok BIGINT NOT NULL DEFAULT 0,
   kuota_cuti INT NOT NULL DEFAULT 12,
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   created_by VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   updated_at DATETIME NULL,
   KEY idx_customer (id_customer, aktif),
   KEY idx_user (id_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_komponen (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   jenis VARCHAR(10) NOT NULL,
   nama VARCHAR(80) NOT NULL,
   nominal BIGINT NOT NULL DEFAULT 0,
   KEY idx_pegawai (id_pegawai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_shift (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   nama VARCHAR(40) NOT NULL,
   kode VARCHAR(5) NOT NULL,
   jam_masuk TIME NOT NULL,
   jam_pulang TIME NOT NULL,
   toleransi INT NOT NULL DEFAULT 0,
   warna VARCHAR(7) NOT NULL DEFAULT '#5d87ff',
   aktif TINYINT(1) NOT NULL DEFAULT 1,
   KEY idx_customer (id_customer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_jadwal (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   tanggal DATE NOT NULL,
   id_shift INT NULL,
   UNIQUE KEY uk_pegawai_tanggal (id_pegawai, tanggal),
   KEY idx_customer_tanggal (id_customer, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_absensi (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   tanggal DATE NOT NULL,
   id_shift INT NULL,
   status VARCHAR(10) NOT NULL DEFAULT 'hadir',
   jam_masuk DATETIME NULL,
   jam_pulang DATETIME NULL,
   telat_menit INT NOT NULL DEFAULT 0,
   ip_masuk VARCHAR(45) NULL,
   ip_pulang VARCHAR(45) NULL,
   sumber VARCHAR(10) NOT NULL DEFAULT 'mandiri',
   keterangan VARCHAR(255) NULL,
   diubah_oleh VARCHAR(100) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   updated_at DATETIME NULL,
   UNIQUE KEY uk_pegawai_tanggal (id_pegawai, tanggal),
   KEY idx_customer_tanggal (id_customer, tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_cuti (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   jenis VARCHAR(20) NOT NULL,
   tgl_mulai DATE NOT NULL,
   tgl_selesai DATE NOT NULL,
   hari INT NOT NULL,
   alasan VARCHAR(500) NULL,
   status VARCHAR(12) NOT NULL DEFAULT 'diajukan',
   diajukan_oleh VARCHAR(100) NULL,
   diputuskan_oleh VARCHAR(100) NULL,
   diputuskan_at DATETIME NULL,
   catatan VARCHAR(255) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   KEY idx_customer_status (id_customer, status),
   KEY idx_pegawai (id_pegawai, tgl_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_gaji (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_customer INT NOT NULL,
   periode CHAR(7) NOT NULL,
   status VARCHAR(6) NOT NULL DEFAULT 'draft',
   dibuat_oleh VARCHAR(100) NULL,
   dibuat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   final_oleh VARCHAR(100) NULL,
   final_at DATETIME NULL,
   UNIQUE KEY uk_customer_periode (id_customer, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_gaji_detail (
   id INT AUTO_INCREMENT PRIMARY KEY,
   id_gaji INT NOT NULL,
   id_customer INT NOT NULL,
   id_pegawai INT NOT NULL,
   nama VARCHAR(120) NOT NULL,
   nip VARCHAR(40) NULL,
   jabatan VARCHAR(80) NULL,
   gaji_pokok BIGINT NOT NULL DEFAULT 0,
   rincian TEXT NULL,
   total_tunjangan BIGINT NOT NULL DEFAULT 0,
   total_potongan BIGINT NOT NULL DEFAULT 0,
   gaji_bersih BIGINT NOT NULL DEFAULT 0,
   kehadiran TEXT NULL,
   bank VARCHAR(60) NULL,
   no_rekening VARCHAR(40) NULL,
   UNIQUE KEY uk_gaji_pegawai (id_gaji, id_pegawai),
   KEY idx_pegawai (id_pegawai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hrd_setting (
   id_customer INT PRIMARY KEY,
   ip_absen TEXT NULL,
   kuota_cuti INT NOT NULL DEFAULT 12,
   updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
