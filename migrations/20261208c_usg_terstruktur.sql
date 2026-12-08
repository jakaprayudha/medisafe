-- RME USG terstruktur (poli & rawat inap): jenis pemeriksaan, isian terstruktur (JSON), saran, dan foto ke-4..6.
-- Rekam lama tetap terbaca (jenis NULL = obstetri; usia_kandungan & interpretasi tetap dipakai).
-- Kolom juga ditambahkan otomatis oleh controller/ranap/usgController.php -> usSiapDb().
-- Jalankan sekali; abaikan error 1060 (Duplicate column) bila kolom sudah ada.
ALTER TABLE usg_results ADD COLUMN jenis VARCHAR(20) DEFAULT NULL;
ALTER TABLE usg_results ADD COLUMN data JSON DEFAULT NULL;
ALTER TABLE usg_results ADD COLUMN saran TEXT;
ALTER TABLE usg_results ADD COLUMN usg4 VARCHAR(255) DEFAULT NULL;
ALTER TABLE usg_results ADD COLUMN usg5 VARCHAR(255) DEFAULT NULL;
ALTER TABLE usg_results ADD COLUMN usg6 VARCHAR(255) DEFAULT NULL;
