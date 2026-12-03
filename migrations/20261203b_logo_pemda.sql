-- Logo Pemda di kop formulir cetak kini per faskes (dulu logo Deli Serdang ditulis mati di module/admin/print/kopsurat.php).
-- Faskes yang sudah ada diisi logo Deli Serdang bawaan agar cetakan tidak berubah; admin klinik bisa mengganti / menyembunyikan.
-- Kolom juga ditambahkan otomatis oleh utility/logoPemda.php -> logoPemdaSiapkan().
ALTER TABLE setting_clinic
  ADD COLUMN logo_pemda VARCHAR(255) NULL,
  ADD COLUMN tampil_logo_pemda TINYINT(1) NOT NULL DEFAULT 1;
UPDATE setting_clinic SET logo_pemda = 'assets/images/logos/logodeliserdang.png' WHERE logo_pemda IS NULL;
