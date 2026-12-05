-- Saklar layanan BPJS per faskes: 1 = rekanan BPJS (default), 0 = klinik umum saja (tanpa bridging BPJS).
-- Kolom juga ditambahkan otomatis oleh utility/layananBpjs.php -> bpjsSiapkanKolom().
ALTER TABLE setting_clinic ADD COLUMN layanan_bpjs TINYINT(1) NOT NULL DEFAULT 1;
