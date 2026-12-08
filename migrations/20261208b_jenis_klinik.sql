-- Jenis klinik per faskes: 'pratama' (default, pelayanan medik dasar) atau 'utama' (spesialistik).
-- Klinik Utama menampilkan RME Anestesi & RME Operasi. Diatur superadmin di Data Faskes (kolom Jenis Klinik).
-- Kolom juga ditambahkan otomatis oleh utility/jenisKlinik.php -> jkSiapkanKolom().
ALTER TABLE setting_clinic ADD COLUMN jenis_klinik VARCHAR(10) NOT NULL DEFAULT 'pratama';
