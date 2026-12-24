-- Lini produk per faskes: 'klinik' (default, menu admin lengkap) atau 'praktik' (praktik mandiri dokter, menu ringkas).
-- Faskes praktik mandiri baru langsung disiapkan Poli Umum, dokter, jadwal & akun login saat didaftarkan superadmin.
-- Kolom juga ditambahkan otomatis oleh utility/liniProduk.php -> lpSiapkanKolom().
ALTER TABLE setting_clinic ADD COLUMN lini_produk VARCHAR(20) NOT NULL DEFAULT 'klinik';
