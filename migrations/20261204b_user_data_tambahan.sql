-- Data tambahan user (semua opsional) untuk halaman module/admin/user.
-- Kolom juga ditambahkan otomatis oleh controller/master/userController.php -> userSiapkanKolom().
ALTER TABLE ms_users
   ADD COLUMN no_hp VARCHAR(20) NULL,
   ADD COLUMN email VARCHAR(100) NULL,
   ADD COLUMN nik VARCHAR(16) NULL,
   ADD COLUMN nip VARCHAR(30) NULL,
   ADD COLUMN jenis_kelamin CHAR(1) NULL,
   ADD COLUMN tgl_lahir DATE NULL,
   ADD COLUMN alamat VARCHAR(255) NULL,
   ADD COLUMN jabatan VARCHAR(100) NULL,
   ADD COLUMN no_str VARCHAR(50) NULL,
   ADD COLUMN no_sip VARCHAR(50) NULL;
