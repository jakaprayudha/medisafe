-- Lebar kertas cetakan thermal per faskes (mm): 75 atau 80. Default 80 = sama dengan sebelumnya.
-- Kolom juga ditambahkan otomatis oleh utility/cetakThermal.php -> thermalSiapkan() saat setting dibuka.
ALTER TABLE setting_clinic ADD COLUMN lebar_struk TINYINT UNSIGNED NOT NULL DEFAULT 80;
