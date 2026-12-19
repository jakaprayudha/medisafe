-- Fitur Racikan Anak per faskes: 0 = nonaktif (bawaan), 1 = diaktifkan admin klinik.
-- Kolom juga ditambahkan otomatis oleh utility/racikanAnak.php -> raSiapkanSetting() saat Pengaturan > Faskes dibuka.
ALTER TABLE setting_clinic ADD COLUMN racikan_anak TINYINT(1) NOT NULL DEFAULT 0;
