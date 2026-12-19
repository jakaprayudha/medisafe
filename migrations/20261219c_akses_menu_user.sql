-- Hak akses menu per user (module/admin/user): NULL = menu bawaan peran, selain itu JSON daftar halaman yang dipilih admin.
-- Kolom juga ditambahkan otomatis oleh controller/master/userController.php saat halaman Manajemen User dibuka.
ALTER TABLE ms_users ADD COLUMN akses_menu TEXT NULL;
