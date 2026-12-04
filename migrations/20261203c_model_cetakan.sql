-- Model cetakan per faskes: 1 = Standar (cetakan sekarang), 2 = Modern + TTE (module/cetak2/*).
-- Default 1 sehingga tidak ada perubahan sampai admin klinik memilih model 2.
-- Kolom juga ditambahkan otomatis oleh utility/modelCetakan.php -> cetakSiapkan().
ALTER TABLE setting_clinic ADD COLUMN model_cetakan TINYINT(1) NOT NULL DEFAULT 1;
