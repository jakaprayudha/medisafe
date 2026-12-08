# Medisafe

Sistem informasi klinik (FKTP / klinik pratama & utama) berbasis web: pendaftaran, antrean, rekam medis elektronik (RME) poli dan rawat inap, farmasi, laboratorium, kasir/tagihan, laporan, serta integrasi BPJS dan SATUSEHAT. Satu instalasi melayani banyak faskes (multi-tenant).

## Teknologi

- PHP ≥ 8.2 (native, tanpa framework), mysqli prepared statement
- MySQL / MariaDB
- Composer: dompdf (cetak PDF), FPDF/FPDI, endroid/qr-code, PhpSpreadsheet (ekspor Excel), lcobucci/jwt, fuzzywuzzy
- Frontend: Bootstrap, jQuery, DataTables, Tabler Icons
- face-api.js (model di `models/`) untuk foto/pengenalan wajah pasien

## Struktur folder

| Folder | Isi |
|---|---|
| `module/` | Halaman (view) per area: `admin` (RME, rawat inap, cetak), `admisi`, `doctor`, `nurse`, `pharmacy`, `lab`, `report`, `dashboard`, `display`, `administrator`, dll. |
| `module/admin/print/`, `module/cetak2/` | Formulir cetak dan Bundle Klaim |
| `controller/` | Endpoint/proses per area. Integrasi: `wsbpjs`, `wsfktp` (antrean online), `sep`, `satusehat`, `dinkes` |
| `utility/` | Helper bersama: log aktivitas & kunjungan, guard akses, TTE, jenis klinik, layanan BPJS, helper RME bertahap (`rmeTahap.php`) |
| `assets/` | CSS, JS, gambar, template |
| `migrations/` | Skrip SQL berurutan menurut tanggal (`YYYYMMDD[x]_nama.sql`) |
| `database/` | Konfigurasi koneksi (tidak di-commit, kecuali `connect.example.php`) |
| `tests/` | Uji CLI |
| `docs/` | Dokumen produk ([PRD](docs/PRD.md)) |

## Menjalankan lokal

1. `composer install`
2. Salin `database/connect.example.php` menjadi `database/connect.php`, isi koneksi database. **Jangan** arahkan ke database produksi saat pengembangan.
3. Buat database, lalu jalankan skrip di `migrations/` berurutan.
4. Jalankan dengan Apache (aturan URL tanpa ekstensi ada di `.htaccess`) atau Laravel Herd (lihat [HERD.md](HERD.md); `LocalValetDriver.php` menggantikan `.htaccess`).

Halaman yang bisa dibuka tanpa login diatur oleh `$public_pages` di `database/connect.php`. Pastikan berisi `'verifikasi-tte.php'` dan `'fingerspot-sdk.php'`.

## Konvensi

- **Multi-tenant:** setiap query data klinik wajib memfilter `id_customer` dari `$_SESSION['id_customer']`.
- **Query:** gunakan prepared statement.
- **Log:** perubahan data klinis dicatat lewat `utility/activityLog.php` / `utility/visitLog.php`.
- **Migrasi:** tambah file baru di `migrations/`, jangan ubah file lama. Controller baru boleh membuat tabelnya sendiri (`CREATE TABLE IF NOT EXISTS`) sebagai pengaman.
- **Line ending:** banyak file PHP memakai CRLF. Pertahankan line ending file yang diedit agar diff tidak berubah satu file penuh.
- **Formulir cetak di Bundle Klaim** (`formulir_*.php`): baris pertama `require_once` `cetakModel2.php`; tanpa `exit` dan tanpa deklarasi fungsi (file di-include berulang); kop pakai `include 'kopsurat.php'`; dompdf hanya punya font inti, jadi hindari simbol seperti ≥ ≤ ☐ →.
- **Cetakan hanya data yang diisi:** formulir tanpa data tidak ikut bundle; butir kosong tidak dicetak.

## Engine catatan RME

Formulir RME berbasis skema (asesmen keperawatan, edukasi, rekonsiliasi obat, perencanaan pulang, serah terima) memakai satu engine:

| Bagian | File |
|---|---|
| Skema & validasi | `controller/visit/catatanSchema.php` |
| API (GET/POST/DELETE `?jenis=&no=`) | `controller/visit/catatanController.php` |
| Halaman bersama | `module/admin/catatan_view.php` + pembungkus per jenis (mis. `asesmen_keperawatan.php`) |
| JS | `assets/js/rmeCatatan.js` |
| Cetak | `module/admin/print/inc_catatan_cetak.php` + `formulir_<halaman>.php` |
| Tabel | `rme_catatan` (`migrations/20261209_rme_catatan.sql`) |

Menambah formulir sejenis:
1. Tambah jenis di `RC_JENIS` dan skemanya di `rcSkema()`.
2. Buat halaman pembungkus `module/admin/<halaman>.php` dan cetak `module/admin/print/formulir_<halaman>.php`.
3. Tambah link di menu RME dan pemetaan di kedua `bundle_klaim.php`.

## Uji

```bash
php tests/rmeCycleTest.php
php tests/operationMarkerHistoryTest.php
php tests/dinkesMapperTest.php
```

Uji hanya bisa dijalankan dari CLI dan tidak memakai data pasien nyata atau request ke BPJS.

## Branch

- `main`: rilis
- `bpjs_pcare`: pengembangan aktif
