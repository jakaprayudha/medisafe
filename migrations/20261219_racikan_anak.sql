-- Racikan anak: isian dosis per kgBB/umur (JSON) di tiket racikan dan template racikan. NULL = racikan biasa.
-- Kolom juga ditambahkan otomatis oleh utility/racikanAnak.php -> raSiapkan() saat Racikan Anak pertama kali disimpan.
ALTER TABLE permintaan_pharmacy ADD COLUMN rck_anak TEXT NULL;
ALTER TABLE ms_racikan_template ADD COLUMN rck_anak TEXT NULL;
