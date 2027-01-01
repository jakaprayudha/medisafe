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
| `mobile/` | Aplikasi mobile (PWA) untuk semua peran, lihat [Aplikasi mobile](#aplikasi-mobile-pwa-mobile) |
| `controller/` | Endpoint/proses per area. Integrasi: `wsbpjs`, `wsfktp` (antrean online), `sep`, `satusehat`, `dinkes` |
| `utility/` | Helper bersama: log aktivitas & kunjungan, guard akses, TTE, jenis klinik, layanan BPJS, helper RME bertahap (`rmeTahap.php`), HRD (`hrd.php`), status koneksi BPJS (`bpjsStatus.php`), batas tanda vital (`vitalSign.php`), daftar poli (`poliKlinik.php`), lebar struk thermal (`cetakThermal.php`), hitungan racikan anak (`racikanAnak.php`), hak akses menu (`aksesMenu.php`) |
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

Halaman yang bisa dibuka tanpa login diatur oleh `$public_pages` di `database/connect.php`. Pastikan berisi `'verifikasi-tte.php'` dan `'fingerspot-sdk.php'`. Pencocokan memakai nama file saja (tanpa folder), jadi file baru yang bernama sama dengan isi daftar ini ikut terbuka tanpa login.

## Konvensi

- **Multi-tenant:** setiap query data klinik wajib memfilter `id_customer` dari `$_SESSION['id_customer']`.
- **Query:** gunakan prepared statement.
- **Log:** perubahan data klinis dicatat lewat `utility/activityLog.php` / `utility/visitLog.php`.
- **Migrasi:** tambah file baru di `migrations/`, jangan ubah file lama. Controller baru boleh membuat tabelnya sendiri (`CREATE TABLE IF NOT EXISTS`) sebagai pengaman.
- **Collation tabel baru:** produksi MySQL 9; tabel aplikasi lama (`pasien_visit`, `ms_patient`, `setting_clinic`, …) `utf8mb4_general_ci`, sedangkan `CREATE TABLE` tanpa `COLLATE` jadi `utf8mb4_0900_ai_ci` dan JOIN kolom VARCHAR antar keduanya gagal (error 1267). Tulis `DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci` pada tabel baru, atau panggil `kolasiSamakan($koneksi, [tabel...])` dari `utility/kolasi.php` setelah `CREATE TABLE` (membaca collation `pasien_visit.visit_ID`, mengonversi tabel yang berbeda, cache per request; jangan dipanggil di dalam transaksi). Sudah dipakai `hwSiapkan`, `ksSiapkan`, `rgSiapkan`, `pjSiapkan`; migrasi `20261231_kolasi_produk.sql` (sudah dijalankan di produksi) mengonversi 15 tabel `hw_*`, `est_*`, `gigi_*`, `pkm_jejaring`. Sekitar 32 tabel lama lain di produksi masih `0900_ai_ci`; samakan bila akan di-JOIN ke tabel aplikasi.
- **Line ending:** banyak file PHP memakai CRLF. Pertahankan line ending file yang diedit agar diff tidak berubah satu file penuh.
- **Formulir cetak di Bundle Klaim** (`formulir_*.php`): baris pertama `require_once` `cetakModel2.php`; tanpa `exit` dan tanpa deklarasi fungsi (file di-include berulang); kop pakai `include 'kopsurat.php'`; dompdf hanya punya font inti, jadi hindari simbol seperti ≥ ≤ ☐ →.
- **Query cetakan dengan JOIN**: jangan mengandalkan `SELECT *` untuk kolom yang namanya ada di beberapa tabel; tabel yang di-join belakangan menimpa yang sebelumnya (termasuk dengan NULL). Beri alias, seperti di `module/cetak2/formulir_resume_v2.php`: `pasien_visit.diagnosa AS diagnosa_masuk` (`resume_medis.diagnosa` berisi ringkasan diagnosa utama + sekunder) dan `ms_patient.nomor_rm AS nomor_rm_pasien` (`pasien_triase` juga punya `nomor_rm`).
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

## Kiosk antrean & role console

Halaman `module/admisi/counter-ticket` adalah anjungan mandiri pasien (ambil antrean, pendaftaran mandiri, check-in Mobile JKN). Bisa dibuka dari menu "Ambil Antrean" (role admin dan pendaftaran) atau oleh akun khusus role `console`.

| Bagian | File |
|---|---|
| Halaman kiosk | `module/admisi/counter-ticket.php` |
| Login 30 hari (token) | `utility/kioskSesi.php`, tabel `kiosk_token` (`migrations/20261210_kiosk_token.sql`) |
| Panduan suara | `assets/js/kioskSuara.js` |
| Pengalihan role console | `controller/view.php`, `module/admin/sidebar.php` |
| Tiket antrean (cetak 58 mm) | `module/print/e-ticket-admisi.php`; dipakai kiosk dan aksi "Cetak antrean" di Registrasi Poliklinik (`module/admin/registrasi.php`, iframe tersembunyi `#rgPrintFrame`) |

Alur role `console`:
1. Admin membuat user role **Console Antrean** di Master User (hanya username & password; nama otomatis "Console Antrean").
2. Login akun console (`controller/auth.php`) menerbitkan token acak 30 hari: cookie HttpOnly `medisafe_kiosk`, di database hanya hash-nya.
3. Membuka kiosk tanpa sesi (`kioskArahkan()`) diarahkan ke `index?kiosk=1`; token dicek ke database (user aktif, role console, belum kedaluwarsa), sesi dibuat ulang, lalu kembali ke kiosk. Gagal → halaman login.
4. Masa berlaku tetap 30 hari sejak login. Token dicabut (`kioskCabut()`) saat password diganti, akun dinonaktifkan, atau dihapus.
5. Akun console yang membuka halaman lain dialihkan kembali ke kiosk. Pembatasan ini di level halaman; endpoint API tidak membatasi role, jadi perangkat kiosk tetap perlu dikunci (mode kiosk browser).

Panduan suara memakai Web Speech API (`id-ID`) dan hanya mendengarkan event klik dan perubahan tampilan, tanpa mengubah alur halaman. Suara baru berbunyi setelah sentuhan pertama (aturan browser). Status nyala/mati disimpan di `localStorage` (`kioskSuara`).

## Surat & verifikasi QR

Form surat (`module/letter/form-*.php`) memakai kerangka bersama `_kerangka_atas.php`, `_kerangka_bawah.php`, dan `assets/js/surat-form.js`. Cetak ada di `module/letter/print/`, verifikasi publik di `module/letter/verifikasi-*.php`.

**Kode QR** (`utility/verifikasiSurat.php`):
- `vsUrl()` membuat link verifikasi berisi kode acak 32 karakter per surat, disimpan di tabel `surat_verifikasi` (`migrations/20261210b_surat_verifikasi.sql`). Tabel surat lama tidak diubah; cetak ulang memakai kode yang sama.
- `vsCari()` menerjemahkan `?id=` di halaman verifikasi menjadi id surat. Link lama `md5(id)` tetap dikenali (surat yang sudah tercetak), tetapi ditandai *legacy* sehingga data klinis disembunyikan.
- Halaman verifikasi selalu menyamarkan identitas pasien (`vsSamarNama()`, `vsSamarNomor()`); tempat/tanggal lahir dan alamat tidak ditampilkan.

**Aturan halaman cetak** (`module/letter/print/surat-*.php`, berlaku untuk keenam surat):
- Query selalu dibatasi `pv.id_customer` faskes yang login; surat faskes lain ditolak.
- Semua isian dicetak lewat `$e()` (`htmlspecialchars` + `ENT_QUOTES`); teks panjang memakai `nl2br($e(...))`.
- Nama pasien: `patient_name_pcare`, bila kosong `ms_patient.patient_name`. Jenis kelamin L/P ditulis Laki-laki/Perempuan, tanggal memakai `tanggalIndonesia()`.
- Join `ms_doctor` wajib menyertakan `dc.id_customer = pv.id_customer` (nama dokter bisa sama di faskes lain). Nama di tanda tangan harus dokter pemilik SIP yang dicetak.
- Kota di tanda tangan dari `faskes_city`; bila kosong hanya tanggal, tanpa kota bawaan.

**Hak akses Surat Sakit:**
- Admin dan pendaftaran: buat, ubah, cetak, hapus (menu Surat).
- Dokter, perawat, bidan: buat dan ubah lewat menu Surat Sakit. Tombol Cetak dan Hapus disembunyikan (`SF_SETTING.cetak/hapus`), dan ditolak di server (`suratSakitController.php` DELETE, halaman cetak).

**Diagnosa di dokumen rawat inap** (kolom `pasien_visit`):

| Kolom | Isi | Dipakai di |
|---|---|---|
| `diagnosa` | Diagnosa masuk (kode ICD-10) | Surat Perintah Rawat Inap (`module/admin/print/formulir_pengantar_ranap.php`), "Diagnosa masuk" di resume |
| `diagnosa_utama` | Diagnosa utama, diisi saat resume medis disimpan | Resume, sampul Bundle Klaim, Surat Keterangan Rawat Inap |
| `kdDiag1` / `nmDiag1` | Diagnosa kiriman PCare | Hanya cadangan di kedua surat rawat inap; bisa berbeda dari `diagnosa` |

Surat Keterangan Rawat Inap dan halaman verifikasi QR-nya wajib memakai `vsDiagnosaRanap()` (`utility/verifikasiSurat.php`) agar selalu sama. Urutannya: `diagnosa_utama`, `diagnosa`, `kdDiag1`, lalu diagnosa yang tersimpan di surat.

## Cetakan struk thermal

Lebar kertas struk per faskes: 75 atau 80 mm (`setting_clinic.lebar_struk`, bawaan 80).

| Bagian | File |
|---|---|
| Helper | `utility/cetakThermal.php` (`thermalLebar()` membaca, `thermalSiapkan()` membuat kolom), `migrations/20261216_lebar_struk.sql` |
| API | `controller/master/cetakThermalController.php`: `GET` → `{lebar}`, `POST lebar=75\|80` (admin, superadmin, administrator) |
| Setting | `module/admin/setting_faskes`, kartu Kertas Struk Thermal |
| Cetakan | `module/print/struk_billing`, `module/print/struk_obat` |

- `struk_billing?format=`: `a4` (bawaan) atau `struk`. Nilai lama `75mm` / `80mm` dianggap `struk`; lebarnya selalu dari setting, bukan dari URL.
- Struk baru: pakai `thermalLebar($koneksi, $idc)`, lalu CSS cetak `width: <lebar>mm; max-width: 100%` agar isi tidak terpotong bila area cetak printer lebih sempit.
- `@page { size: 80mm auto }` diabaikan Chrome, jadi ukuran kertas tetap ditentukan driver printer / dialog cetak.
- Tiket antrean (`e-ticket-admisi`) tetap 58 mm dan tidak memakai setting ini.

## Dokter, poli & jadwal praktik

Alurnya berbeda menurut `bpjsAktif($koneksi, $idc)` (`utility/layananBpjs.php`): rekanan BPJS memakai data PCare/Antrean, klinik umum mengelola sendiri.

| Bagian | File |
|---|---|
| Jadwal klinik umum | `module/admin/jadwal_dokter`, `controller/master/dokterJadwalController.php` (menolak rekanan BPJS) |
| Jadwal rekanan BPJS | `module/admin/setting_bpjs`, `controller/command/bpjs/update-jadwal-dokter.php` (melewati klinik umum agar jadwal manual tidak terhapus) |
| Daftar poli | `utility/poliKlinik.php`: `poliDaftar($koneksi, $idc)` |
| Dokter di pendaftaran | `controller/admisi/services/getDokterlocal.php` (hanya jadwal aktif) |
| Data & hapus dokter | `controller/master/dokterController.php`, `controller/master/dokterDetailsController.php` |

- `ms_doctor_schedule.id_doctor` berisi **`ms_doctor.doctor_code`**, bukan `ms_doctor.id_doctor`; `id_poli` berisi kode poli. Keduanya dan `id_customer` wajib terisi agar dokter muncul di pendaftaran.
- Jadwal tidak ikut pindah saat poli dokter diganti di master: baris lama tampil merah di `jadwal_dokter` dan tidak terbaca pendaftaran. Hapus sekaligus lewat `aksi=hapus_baris` (`ids[]`), yang hanya menerima jadwal satu dokter di satu poli milik faskes session; bila ada yang tidak cocok, tidak ada yang dihapus.
- `pasien_visit.id_doctor` dan `id_poli` menyimpan **nama**; kode dokter ada di `code_doctor`.
- Dua master poli: `master_poli` (global, kode PCare) dan `ms_poli` (milik klinik). Pakai `poliDaftar()`, jangan query langsung: rekanan BPJS hanya mendapat `master_poli`, klinik umum mendapat gabungan keduanya.
- ID Satu Sehat dokter ada di `ms_doctor.idsh`, diisi oleh `controller/master/settingSatusehatController.php` dan `controller/command/fill-id-dokter-satusehat.php`. Jangan menerima nilainya dari form, dan kosongkan bila `doctor_nik` berubah. `doctor_his` adalah isian manual lama yang tidak dipakai lagi.

## Racikan Anak

Racikan untuk pasien di bawah 18 tahun dari umur dan berat badan, di `module/admin/permintaan_farmasi`. Nonaktif sampai admin klinik mengaktifkannya di Pengaturan > Faskes.

| Bagian | File |
|---|---|
| Hitungan & validasi | `utility/racikanAnak.php`: `raHitung()`, `raPasien()`, `raAktif()` |
| Form (modal) | `module/admin/racikan_anak.php` |
| Pratinjau & simpan | `controller/farmasi/racikan.php` (`hitung=1` untuk pratinjau) |
| Setting per klinik | `controller/master/racikanAnakController.php`, kolom `setting_clinic.racikan_anak` (bawaan 0) |
| Migrasi | `20261219_racikan_anak.sql`, `20261219b_racikan_anak_setting.sql` |

- Rumus hanya ada di server. Jangan membuat hitungan kedua di JS, dan jangan memakai jumlah obat kiriman browser.
- 1 bungkus = 1 kali minum; jumlah bungkus = kali per hari × lama hari.
- Isian dosis disimpan sebagai JSON di `rck_anak` (`permintaan_pharmacy` dan `ms_racikan_template`); template tidak menyimpan umur dan berat badan.
- `raSiapkan()` menjalankan `ALTER`, jadi jangan dipanggil di dalam transaksi.

## Stok farmasi per obat

Halaman `module/admin/pharmacy_stock?no=ID` (endpoint `controller/pharmacy/pharmacyStockController.php`), angka dari `farmasiStokReport()` yang sama dengan Laporan Farmasi.

- Master obat klinik = obat milik klinik (`ms_pharmacy.id_customer`) + master bawaan (`id_customer = 0`) yang belum diganti/dihapus klinik itu (`ms_pharmacy_parrent`).
- Master bawaan tidak pernah diubah langsung. Saat stok dasar (`action=stock_awal`) atau penerimaan (`action=penerimaan`) disimpan pada master bawaan, `obatSalinFaskes()` (`controller/master/pharmacyAkses.php`) menyalinnya jadi obat klinik dalam satu transaksi dan mencatat `ms_pharmacy_parrent` status `UPDATE` (master disembunyikan untuk klinik itu saja). Respon membawa `new_id`; halaman pindah ke stok salinan. Halaman Detail obat (`pharmacyDetailsController.php`) memakai fungsi yang sama.
- `action=detail` mengembalikan `master_bawaan` (badge "Master bawaan" + info) dan `bisa_ubah` (true untuk obat klinik dan master bawaan yang tampil). Obat milik klinik lain → 404.
- Riwayat resep yang memakai id master bawaan tidak ikut pindah ke salinan; stok dasar salinan diisi dari stok opname.

## Rujukan & dokumen pasien

Aturan "kunjungan ini rujukan" hanya ada di `utility/rujukanPasien.php` (`rjSyarat()`, `rjJenisKode()`, `RJ_JENIS`). Tab Rujukan dan Laporan Rujukan sama-sama memakainya; bila aturan berubah, ubah di sana saja.

| Bagian | File |
|---|---|
| Tab Dokumen: surat, TTE & berkas unggahan per kunjungan | `controller/master/dokumenTerbitPasien.php` (`GET ?pt=` → `surat`, `tte`, `unggah`), `module/admin/patient_details.php` |
| Tab Rujukan | `controller/master/rujukanPasien.php` (`GET ?pt=`), badge dari `rjJumlah()` |
| Laporan Rujukan | `module/admin/rpt_rujukan.php`, `controller/report/rujukanService.php`, `rujukanController.php`, `module/report/export_rujukan.php` |

- Rujukan: `pasien_visit.kondisi_keluar` / `visit_out` berisi `4`, `6`, `A`, atau `Rujuk`, atau `cara_keluar` diawali `Dirujuk`; `visit_status = 99` (batal) dikecualikan.
- Detail tujuan diambil dari `pcare_kunjungan` lewat `pasien_visit.noKunjung` = `noKunjungan` (ber-index). Tanpa `noKunjung`, kolom tujuan kosong.
- Laporan mengikuti pola laporan lain: `rjrParams()` (maks. 366 hari, `InvalidArgumentException` → 422), `rjrRows()`, `rjrRingkasan()`. Pembagi rasio (`rjrKunjungan()`) memakai filter dokter/poli yang sama, tetapi tidak filter jenis.
- Surat tanpa tabel bernomor ditambahkan ke `surat`: SPP (`controller/doctor/cetakan-spp.php`) dan Surat Rujukan (`cetakan-rujukan.php`, `kdStatusPulang` 4/6) bila `pcare_kunjungan` ada; Surat Pernyataan Peserta bila `pasien_visit.signature_path` terisi; Persetujuan Opname bila `signature_opname` terisi. Kunjungan batal dilewati. Tautan cetaknya diberikan ke semua peran; tautan enam surat bernomor tetap disembunyikan untuk dokter, perawat, dan bidan karena halaman `module/letter/print/*` menolak peran itu.
- Berkas unggahan dibaca dari `pasien_visit` (`file_spp`, `file_fkpp`, `file_informed`, cadangan `sep_file`/`fkpp_file`), `pasien_dokumen_klaim_lainnya`, `pasien_dokumen`, dan `buku_kia`. Jenis KTP/KK/BPJS ditebak dari judul (`dtKategori()`). `dtPath()` hanya menerima path di bawah `uploads/`.
- Tab Dokumen melewati tabel surat yang belum ada (error 1146), jadi aman di klinik yang belum pernah membuat surat tertentu.

## Produk & harga

Superadmin/administrator melihat semua lini produk dan mengatur paket harga per produk. Harga menjadi pilihan cepat di form Tagihan Langganan; nilai kontrak per faskes tetap di Data Faskes (`ms_faskes.contract_amount`).

| Bagian | File |
|---|---|
| Daftar produk, harga, perhitungan | `utility/produkHarga.php` (`PH_PRODUK`, `PH_PERIODE`, `PH_RS`, `phProduk()`, `phHargaSemua()`, `phHargaSimpan()`, `phHargaHapus()`, `phJumlahPeriode()`) |
| Endpoint | `controller/master/produkController.php` (`requireRole` superadmin, administrator). GET `aksi=daftar`; POST `aksi=simpan` (id, lini, nama_paket, periode, harga, keterangan, aktif, urutan) dan `aksi=hapus` |
| Halaman | `module/administrator/produk.php` (menu admin master **Produk & Harga**, `module/admin/menu/menu-administrator.php`) |
| Form tagihan | `controller/master/tagihanController.php?aksi=klinik` mengembalikan `lini`/`produk` per klinik dan `harga` (paket aktif per lini); `module/administrator/tagihan.php` menampilkan tombol "Pakai harga" |
| Buka aplikasi per produk | `utility/produkDemo.php` (`pdSiapkan()`, `pdBuat()`, `pdKunjunganHariIni()`), `utility/sesiSwitch.php` (`suPelaku()`, `suPasang()`, `suMasuk()`, dipakai juga `controller/session/switchUser.php`). Endpoint `produkController`: GET `aksi=faskes&lini=`; POST `aksi=demo` (lini) dan `aksi=masuk` (lini, uid_user), hanya superadmin yang tidak sedang switch |
| Migrasi | `20261228_produk_harga.sql` (`produk_harga`), `20261229_produk_demo.sql` (`produk_demo`); keduanya sudah dijalankan di produksi dan juga dibuat otomatis oleh `phSiapkan()` |

Aturan data:
- `produk_harga` dan `produk_demo` harus ber-collation sama dengan `ms_users` (produksi: `utf8mb4_general_ci`); `phSamakanKolasi()` menyamakannya otomatis karena JOIN `produk_demo.uid_user = ms_users.uid_user` gagal (1267) bila berbeda. Error endpoint produk dikirim sebagai JSON HTTP 200 `status: error` karena server produksi mengganti isi respons 500 dengan halaman HTML.
- `PH_PRODUK` berisi lini dari `LP_DAFTAR` (klinik, praktik, gigi, puskesmas, kecantikan, hewan) ditambah `rumah_sakit` berstatus pengembangan (rumah sakit memakai produk terpisah, tidak dibangun di codebase ini); harga boleh diisi untuk semua, termasuk rumah sakit.
- Jumlah faskes per produk: `COUNT(DISTINCT id_customer)` dari `setting_clinic` (baris ganda per id dihitung sekali), status 99 tidak dihitung, aktif = status 1. Nilai `lini_produk` yang tidak dikenal dihitung sebagai klinik (`lpNormal()`).
- `produk_harga`: periode `bulan` | `tahun` | `sekali`; harga angka bulat 0–9.999.999.999 (titik hanya diterima sebagai pemisah ribuan, mis. `5.000.000`); kombinasi lini + nama paket + periode unik; produk paket tidak bisa dipindah. Hapus paket tidak mengubah tagihan yang sudah dibuat. Perubahan dicatat `logAktivitas` modul `pengaturan`, tipe `produk_harga`.
- Jumlah tagihan dari paket (`phJumlahPeriode()` dan JS di `tagihan.php`): bulan → harga × bulan periode; tahun → harga × bulan / 12 (dibulatkan); sekali → harga. Bulan periode dihitung seperti `tgBulanKontrak()` (sisa ≥ 15 hari dibulatkan ke atas, 1–60 bulan). Uraian terisi "Langganan MediSafe {produk} – Paket {nama}" bila masih kosong.

Buka aplikasi (tombol di tiap kartu produk, kecuali Rumah Sakit):
- **Faskes demo**: satu per lini, dicatat di `produk_demo` (lini → id_customer, uid_user admin). Dibuat saat pertama dibuka (di bawah `GET_LOCK`): `setting_clinic` "DEMO MediSafe – {produk}" dengan `layanan_bpjs` 0 dan tanpa `ms_faskes` (tanpa kontrak), poli dari `lpSiapkan*` (klinik: Poli Umum), dokter + jadwal 7 hari 00:00–23:59, akun admin `demo.{lini}.{idc}` dengan password acak yang tidak disimpan (praktik: `lpSiapkanPraktik()`, akun dokter = admin). Setiap dibuka, `pdKunjunganHariIni()` memastikan ada pasien contoh (Klinik Hewan: pemilik + kucing lewat `utility/hewan.php`) dan kunjungan hari ini di tiap poli demo (Puskesmas: Poli Umum + Poli Gigi), lengkap dengan `antrian_poli`. Setelah masuk, superadmin diarahkan ke `module/doctor/pemeriksaan`.
- Bila faskes demo dihapus (status 99) atau akun adminnya hilang, klik berikutnya membuat faskes demo baru.
- Faskes demo tidak dihitung di jumlah faskes produk, tidak muncul di pilihan klinik Tagihan Langganan (`tagihanController?aksi=klinik`), dan tidak muncul di daftar faskes nyata pada modal. Faskes demo tetap terlihat di Data Faskes.
- **Faskes nyata**: daftar faskes ber-lini sama (lini tidak dikenal dihitung klinik) beserta user aktif non-superadmin/administrator; `aksi=masuk` memeriksa ulang lini faskes user dan status faskes.
- Keduanya memakai `suMasuk()`: akun asal di `$_SESSION['switch_dari']`, `logAktivitas` auth/switch_user dan `auditCatat` masuk_sebagai ("Buka aplikasi {produk}"). Kembali lewat tombol di navbar (`switchUser` aksi=kembali). Administrator bisa melihat halaman produk, tetapi tidak bisa membuka aplikasi (sama dengan aturan masuk sebagai).

## Pembayaran online tagihan langganan

Admin klinik membayar `tagihan_langganan` berstatus terbit lewat Xendit (Invoice API) atau Midtrans (Snap, redirect), sesuai pilihan superadmin.

| Bagian | File |
|---|---|
| Logika gateway, transaksi, pelunasan | `utility/paymentGateway.php` (`pgBayar()`, `pgStatusGateway()`, `pgSelesaikan()`) |
| Pengaturan superadmin | `module/administrator/payment-gateway.php`, `controller/master/paymentGatewayController.php` |
| Halaman admin klinik | `module/admin/tagihan_langganan.php`, `controller/master/tagihanKlinikController.php` |
| Webhook | `controller/command/webhook-xendit.php`, `controller/command/webhook-midtrans.php` |
| Invoice untuk admin klinik | `module/administrator/tagihan-cetak.php` (admin: hanya invoice kliniknya, bukan draft) |
| Migrasi | `20261224_payment_gateway.sql` (`pg_transaksi`) |

- Pengaturan di `kk_setting` dengan kunci `pg_*` (`pg_aktif`, `pg_mode`, `pg_kedaluwarsa_jam`, `pg_xendit_secret`, `pg_xendit_token`, `pg_midtrans_server`). Baca/tulis lewat `pgSetting()`/`pgSimpan()`, bukan `kkSimpan()` (yang hanya menerima kunci pengingat). Kunci rahasia keluar ke browser hanya lewat `pgSettingAman()`.
- Webhook ada di `controller/command/` karena folder itu tidak memeriksa sesi (lihat `database/connect.php`). Keaslian: header `X-CALLBACK-TOKEN` (Xendit) atau `signature_key` SHA512 (Midtrans); setelah itu status selalu ditanyakan ulang ke API.
- Satu percobaan bayar = satu baris `pg_transaksi` dengan `order_id` `MS-<id tagihan>-<waktu>-<acak>`. Pelunasan dikunci dengan `UPDATE ... WHERE status = 'pending'`, lalu `tgLunas()`; bila `tgLunas()` gagal teknis, transaksi dikembalikan ke pending supaya webhook berikutnya mencoba lagi.
- Di server produksi, isi balasan 403/404 diganti halaman error HTML; kode status tetap, jadi gateway membaca penolakan dengan benar.
- Uji lokal: arahkan URL `api.xendit.co` / `*.midtrans.com` di salinan uji ke server tiruan; jangan pakai kunci production saat uji.

## Praktik mandiri dokter

Lini produk per faskes di `setting_clinic.lini_produk`: `klinik` (bawaan, menu admin lengkap), `praktik` (menu ringkas untuk dokter yang praktik sendiri), `gigi` (lihat [Klinik Gigi & RME Gigi](#klinik-gigi--rme-gigi)), `puskesmas` (lihat [Puskesmas](#puskesmas-lb1--unit-jejaring)), `kecantikan` (lihat [Klinik Kecantikan](#klinik-kecantikan-rme-estetika--paket-treatment)), atau `hewan` (lihat [Klinik Hewan](#klinik-hewan-rme-hewan-vaksin--penitipan)).

| Bagian | File |
|---|---|
| Konstanta, baca lini, penyiapan praktik | `utility/liniProduk.php` (`lpBaca()`, `praktikMandiri()`, `lpPeriksaPraktik()`, `lpSiapkanPraktik()`) |
| Pendaftaran faskes | `controller/master/faskesController.php` → `createData()` (POST `lini_produk`, `nama_dokter`, `hp_dokter`, `jam_mulai`, `jam_selesai`, `username`, `password`) |
| Ganti lini produk | `controller/master/liniProdukController.php` (GET daftar, POST `id_customer` + `lini`), kolom Produk di `module/administrator/master-faskes.php` |
| Menu | `module/admin/menu/menu-praktik.php`, dipilih di `module/admin/sidebar.php` untuk peran admin |
| Migrasi | `20261224b_lini_produk.sql` (kolom juga dibuat otomatis oleh `lpSiapkanKolom()`) |

- `createData()` menyimpan `setting_clinic` dan memanggil `lpSiapkanPraktik()` dalam satu transaksi: `ms_poli` (001 POLI UMUM, antrean A), `ms_doctor` (kode U001), 7 baris `ms_doctor_schedule` (`sch_status` 1, kuota 0), dan `ms_users` peran `admin` dengan `kdDokter` U001. Pendaftaran pasien mengambil dokter dari jadwal (`controller/admisi/services/getDokterlocal.php`), jadi tanpa jadwal dokter tidak tampil.
- `id_customer` baru = `GREATEST(COUNT(*), MAX(CAST(id_customer AS UNSIGNED))) + 1`. Kolomnya VARCHAR; tanpa CAST, `MAX()` membandingkan teks ('9' > '39').
- `lpSiapkanPraktik()` menolak bila `ms_users`, `ms_poli`, atau `ms_doctor` sudah punya baris dengan `id_customer` itu.
- Peran admin sudah boleh membuka pemeriksaan dokter (`module/doctor/pemeriksaan.php`, `$PM_ADMIN`), jadi akun praktik tidak butuh peran baru.

## Klinik Gigi & RME Gigi

Faskes dengan `setting_clinic.lini_produk = 'gigi'` memakai menu RME versi gigi. Puskesmas juga boleh memakai RME Gigi (`rmeGigiAktif()` = gigi atau puskesmas) untuk poli giginya. Klinik lain tidak berubah.

| Bagian | File |
|---|---|
| Lini, gerbang, penyiapan | `utility/liniProduk.php` (`LP_GIGI`, `klinikGigi()`, `rmeGigiAktif()`, `lpWajibGigiJson()` → 403 `BUKAN_KLINIK_GIGI`, `lpSiapkanGigi()`) |
| Logika RME Gigi | `utility/rmeGigi.php` (`RG_KODE`, `RG_PERMUKAAN`, `RG_PERIKSA*`, `rgStatusTerkini()`, `rgDmf()`, `rgSimpanGigi()`, `rgSimpanPeriksa()`, `rgRencanaTambah()`, `rgRencanaSelesai()`) |
| Endpoint | `controller/visit/rmeGigiController.php` (peran dokter, perawat, bidan, admin) |
| Halaman | `module/admin/rme_gigi.php?no=&rm=&rme=` |
| Cetak | `module/admin/print/formulir_rme_gigi.php?no=` |
| Menu RME | `module/admin/menu_rme.php`, `menu_rmeb.php`: `$mtKelompok` diganti bila `klinikGigi()` |
| Migrasi | `20261225b_rme_gigi.sql` (`gigi_status`, `gigi_pemeriksaan`, `gigi_rencana`; juga dibuat otomatis oleh `rgSiapkan()`) |

Endpoint (`no` = `visit_ID`, selalu difilter `id_customer` sesi):
- `GET aksi=data`: status gigi terkini, isian kunjungan ini, pemeriksaan, DMF, rencana, tarif, daftar kode.
- `POST aksi=simpan_gigi no_gigi isi` (JSON `[{permukaan, kode, catatan}]`; `[]` = hapus isian gigi itu di kunjungan ini).
- `POST aksi=simpan_periksa`, `rencana_tambah`, `rencana_selesai` (`tagih=1|0`), `rencana_batal`, `rencana_hapus`.

Aturan data:
- `gigi_status` menyimpan isian per kunjungan. Kondisi terkini satu gigi = semua baris dari kunjungan **terakhir** yang mengisi gigi itu, jadi odontogram kumulatif lintas kunjungan. Cetak kunjungan lama memotong sampai isian kunjungan itu (atau tanggal kunjungannya bila kunjungan itu tidak mengisi odontogram).
- Nomor gigi FDI: tetap 11–48, susu 51–85. Kode jenis `gigi` (mis. `mis`, `rrx`, `rct`, mahkota) tidak boleh berpermukaan; `sou` tidak boleh digabung kode lain; maksimal 12 kondisi per gigi.
- DMF-T (gigi tetap): D = `car`/`rrx`, M = `mis`, F = tambalan/mahkota (`RG_KODE_TAMBAL`). def-t (gigi susu): d = `car`, e = `rrx`, f = tambalan. Snapshot disimpan di `gigi_pemeriksaan` saat pemeriksaan disimpan.
- `rgRencanaSelesai(tagih)` menambah `pasien_billing` (kategori Tindakan, nomor `BIL-` acak, catatan "Dari rencana perawatan gigi") dan mengubah rencana jadi `selesai` dalam satu transaksi, dicatat `logTagihan()`. Ditolak bila kunjungan lunas (`status_bayar=1`) atau batal.
- Hapus rencana hanya untuk rencana yang dibuat di kunjungan ini dan belum selesai; rencana lama dibatalkan. Kunjungan batal (`visit_status=99`) hanya bisa dilihat.
- Pemetaan posisi gambar → huruf permukaan: kuadran kanan pasien tampil di kiri gambar, mesial menghadap garis tengah, bukal di sisi luar (atas untuk rahang atas).
- `createData()` faskes dengan `lini_produk=gigi` memanggil `lpSiapkanGigi()` dalam transaksi yang sama: `ms_poli` 002 POLI GIGI, antrean G. Ditolak bila nomor faskes itu sudah punya poli.

## Puskesmas (LB1 & unit jejaring)

Faskes dengan `setting_clinic.lini_produk = 'puskesmas'` memakai menu admin lengkap ditambah grup **Puskesmas** di sidebar (`module/admin/menu/menu-admin.php`, hanya bila `puskesmas()`).

| Bagian | File |
|---|---|
| Lini, gerbang, penyiapan | `utility/liniProduk.php` (`LP_PUSKESMAS`, `puskesmas()`, `lpWajibPuskesmasJson()` → 403 `BUKAN_PUSKESMAS`, `LP_POLI_PUSKESMAS`, `lpSiapkanPuskesmas()`) |
| Logika LB1 & jejaring | `utility/puskesmas.php` (`PJ_JENIS`, `pjDaftar()`, `pjSimpan()`, `pjHapus()`, `LB1_UMUR`, `lb1Umur()`, `lb1Kode()`, `lb1Laporan()`) |
| Endpoint LB1 | `controller/report/lb1Controller.php` (GET `format=json\|excel\|print`, `bulan=YYYY-MM`, `unit=''\|induk\|<id>`, `jenis=semua\|utama`, `kelompok=kode\|kategori`; admin saja) |
| Endpoint jejaring | `controller/master/jejaringController.php` (GET daftar + poli; POST `aksi=simpan\|hapus`; admin saja) |
| Halaman | `module/admin/rpt_lb1.php`, `module/admin/pkm_jejaring.php` |
| Menu RME | `menu_rme.php` / `menu_rmeb.php`: bila `puskesmas()`, odontogram lama diganti `rme_gigi`; menu lain tetap |
| Migrasi | `20261225c_puskesmas.sql` (`pkm_jejaring`; juga dibuat otomatis oleh `pjSiapkan()`) |

LB1:
- Sumber: `pasien_visit.diagnosa` (utama) dan `diagnosa_sekunder` (teks dipisah koma) bila `jenis=semua`; kunjungan `visit_status=99` tidak dihitung. Kode divalidasi pola ICD-10 dan dinormalkan huruf besar.
- Kasus baru/lama dihitung dari riwayat (tidak ada field di form): kunjungan dibaca urut dari 1 Januari tahun laporan sampai akhir bulan; kasus **baru** bila pasien belum pernah punya kategori ICD 3 karakter yang sama pada tahun itu. Status ditentukan sekali per kategori per kunjungan (J06.0 dan J06.9 di kunjungan yang sama sama-sama baru). Riwayat dihitung lintas unit, filter unit hanya membatasi kunjungan bulan laporan.
- Golongan umur dari `ms_patient.patient_datebirth` terhadap tanggal kunjungan: 0–7 hr, 8–28 hr, 1–11 bl, 1–4, 5–9, 10–14, 15–19, 20–44, 45–54, 55–59, 60–69, ≥70 th. Kolom umur hanya untuk kasus baru dengan jenis kelamin dan tanggal lahir diketahui; sisanya tetap masuk jumlah (`X`, `umur_x`) dan dilaporkan di ringkasan `tanpa_umur` / `tanpa_jk`.
- Nama penyakit dari `icd_10` lewat `dgNama()` (`controller/report/topDiagnosisService.php`). Excel memakai `XlsxRingan` (header satu baris "umur L/P").

Unit jejaring:
- `pkm_jejaring.poli` berisi nama poli (`ms_poli.poli_name`, karena `pasien_visit.id_poli` menyimpan nama poli). Poli harus aktif milik faskes itu dan hanya boleh dipakai satu unit. Filter `unit=induk` mengecualikan semua poli milik unit; `unit=<id>` hanya poli unit itu (ditolak bila unit belum punya poli).
- Hapus unit tidak menghapus kunjungan. Simpan/ubah/hapus dicatat `logAktivitas` modul `master`.
- `createData()` faskes dengan `lini_produk=puskesmas` memanggil `lpSiapkanPuskesmas()` dalam transaksi yang sama: POLI UMUM 001 (A), POLI GIGI 002 (G), POLI KIA 003 (K). Ditolak bila nomor faskes sudah punya poli. Ganti produk lewat kolom Produk tidak membuat poli.

## Klinik Kecantikan (RME Estetika & paket treatment)

Faskes dengan `setting_clinic.lini_produk = 'kecantikan'` memakai menu admin lengkap ditambah grup **Klinik Kecantikan** di sidebar (`module/admin/menu/menu-admin.php`, hanya bila `klinikKecantikan()`). Menu RME (`menu_rme.php` / `menu_rmeb.php`) diganti kelompok Estetika (RME Estetika, Pemeriksaan Medis, Riwayat, View RME), Obat, Penunjang, Tindakan (billing, plus anestesi/operasi bila klinik utama), dan Tindak Lanjut (edukasi, rawat inap); odontogram, ANC, dan imunisasi disembunyikan.

| Bagian | File |
|---|---|
| Lini, gerbang, penyiapan | `utility/liniProduk.php` (`LP_KECANTIKAN`, `klinikKecantikan()`, `lpWajibKecantikanJson()` → 403 `BUKAN_KLINIK_KECANTIKAN`, `LP_POLI_KECANTIKAN`, `lpSiapkanKecantikan()`) |
| Logika | `utility/kecantikan.php` (`KS_FITZPATRICK`, `KS_TIPE_KULIT`, `KS_KELUHAN`, `KS_AREA`, `KS_TEKS`, `KS_FOTO_*`, `ksPaketSimpan()`, `ksJualPaket()`, `ksBatalPaket()`, `ksPakaiSesi()`, `ksBatalSesi()`, `ksStatusPaket()`, `ksSimpanTreatment()`, `ksFotoUnggah()`, `ksFotoKirim()`, `ksRekapTerapis()`, `ksPaketSemua()`) |
| Endpoint RME | `controller/visit/rmeEstetikaController.php` (peran dokter, perawat, bidan, admin). GET `aksi=data&no=` (treatment, riwayat, paket pasien, paket dijual, foto, daftar terapis, opsi) dan `aksi=foto&no=&id=` (stream gambar). POST `aksi=simpan_treatment\|jual_paket\|batal_paket\|pakai_sesi\|batal_sesi\|unggah_foto\|hapus_foto` |
| Endpoint master & laporan | `controller/master/estPaketController.php` (admin saja). GET `aksi=paket`, `aksi=pasien&cari=&status=`, `aksi=terapis&bulan=YYYY-MM`; POST `aksi=simpan\|hapus` |
| Halaman | `module/admin/rme_estetika.php?no=&rm=&rme=`, `module/admin/est_paket.php`, `module/admin/est_paket_pasien.php` |
| Cetak | `module/admin/print/formulir_rme_estetika.php?no=` |
| Foto | `uploads/estetika/` (gitignored kecuali `.gitkeep`), nama acak `est_<32hex>.<ext>` |
| Migrasi | `20261226_klinik_kecantikan.sql` (`est_paket`, `est_paket_pasien`, `est_sesi`, `est_treatment`, `est_foto`; juga dibuat otomatis oleh `ksSiapkan()`) |

Aturan data:
- `est_treatment` satu baris per kunjungan (`UNIQUE id_customer, visit_ID`), isi form di kolom JSON `data`. Keluhan dan area hanya boleh nilai dari daftar `KS_KELUHAN` / `KS_AREA`; teks dibatasi panjangnya (`KS_TEKS`).
- `est_paket_pasien` menyalin nama, jumlah sesi, dan harga dari master saat dijual, jadi mengubah master tidak mengubah paket yang sudah terjual. `kadaluarsa` = tanggal kunjungan pembelian + `masa_hari` (0 = tanpa batas). Status tampil dihitung `ksStatusPaket()`: batal, habis (`sisa_sesi=0`), kadaluarsa (dibanding tanggal kunjungan pemakaian), atau aktif.
- Jual paket berharga > 0 menambah baris `pasien_billing` "Paket X (N sesi)" kategori `Lainnya` di kunjungan itu (dicatat `logTagihan`); ditolak bila kunjungan sudah lunas. Batal penjualan hanya bila belum ada sesi terpakai dan tagihan kunjungan pembelian belum lunas; baris tagihannya ikut dihapus.
- Pakai sesi: `sisa_sesi = sisa_sesi - 1 WHERE sisa_sesi > 0` (atomik), satu paket sekali per kunjungan (`UNIQUE id_paket_pasien, visit_ID`). Batal sesi hanya untuk sesi yang dicatat di kunjungan yang sedang dibuka.
- Foto dicek dengan finfo + `getimagesize` (JPG/PNG/WEBP, maks 10 MB) dan hanya dikirim lewat controller bila foto milik pasien kunjungan itu di faskes yang sama (lain pasien 404, lain faskes 403). Hapus foto hanya dari kunjungan tempat foto diunggah.
- Rekap terapis per bulan: jumlah sesi paket, nilai sesi (harga paket ÷ jumlah sesi), dan jumlah catatan treatment per nama terapis; kunjungan batal tidak dihitung.
- Kunjungan batal (`visit_status=99`) hanya bisa dilihat. Semua perubahan dicatat `logAktivitas` modul `klinis` (RME) atau `master` (paket).
- `createData()` faskes dengan `lini_produk=kecantikan` memanggil `lpSiapkanKecantikan()` dalam transaksi yang sama: `ms_poli` EST POLI ESTETIKA, antrean E. Ditolak bila nomor faskes sudah punya poli.

## Klinik Hewan (RME Hewan, vaksin & penitipan)

Faskes dengan `setting_clinic.lini_produk = 'hewan'` memakai menu admin lengkap ditambah grup **Klinik Hewan** di sidebar (`module/admin/menu/menu-admin.php`, hanya bila `klinikHewan()`). Menu RME (`menu_rme.php` / `menu_rmeb.php`) diganti kelompok Veteriner (RME Hewan, Riwayat), Obat, Penunjang, Tindakan (billing, plus anestesi/operasi bila klinik utama), dan Tindak Lanjut (edukasi); menu manusia (kebidanan, anak, gigi, rawat inap) disembunyikan.

| Bagian | File |
|---|---|
| Lini, gerbang, penyiapan | `utility/liniProduk.php` (`LP_HEWAN`, `klinikHewan()`, `lpWajibHewanJson()` → 403 `BUKAN_KLINIK_HEWAN`, `LP_POLI_HEWAN`, `lpSiapkanHewan()`) |
| Logika | `utility/hewan.php` (`HW_SPESIES`, `HW_NORMAL`, `HW_VAKSIN`, `HW_ANGKA`, `HW_TEKS`, `hwPemilikSimpan()`, `hwHewanSimpan()`, `hwDaftar()`, `hwSimpanPeriksa()`, `hwVaksinTambah()`, `hwPengingatVaksin()`, `hwKandangSimpan()`, `hwCheckIn()`, `hwCheckOut()`, `hwBatalInap()`, `hwInapRiwayat()`) |
| Endpoint pemilik & vaksin | `controller/master/hwPasienController.php` (peran admin, receptionis, dokter, perawat, bidan). GET `aksi=daftar&cari=`, `aksi=vaksin&hari=0..90`; POST `aksi=simpan_pemilik\|hapus_pemilik\|simpan_hewan\|hapus_hewan` |
| Endpoint RME | `controller/visit/rmeHewanController.php` (peran dokter, perawat, bidan, admin). GET `aksi=data&no=`; POST `aksi=simpan_periksa\|tambah_vaksin\|hapus_vaksin\|checkin\|checkout\|batal_inap` |
| Endpoint penitipan | `controller/master/hwPenitipanController.php` (peran admin, dokter, perawat, bidan, receptionis, kasir; kandang hanya admin). GET `aksi=papan`, `aksi=riwayat&bulan=YYYY-MM`; POST `aksi=simpan_kandang\|hapus_kandang\|checkout\|batal` |
| Pencarian pasien | `hwCariPasien()` di `utility/hewan.php` (nama hewan, RM, nama/telepon pemilik, microchip; kolom `keterangan` "spesies · ras · pemilik"). Dipakai `controller/admisi/patientSearchController.php` (modal `module/admin/registrasi.php`) dan `controller/admisi/services/pendaftaranPasien.php` `aksi=cari` |
| Pendaftaran pasien baru | `module/admisi/pendaftaran.php` (+ `controller/admisi/pendaftaran.js`): tombol **Hewan baru** / `?hewan_baru=1` membuka `#hbModal` (pemilik terdaftar lewat `hwPasienController aksi=daftar`, atau pemilik baru) → `simpan_pemilik` (id pemilik disimpan agar ulang simpan tidak membuat pemilik dobel) → `simpan_hewan` → `window.PD_PILIH(id_patient)`. `pendaftaranPasien.php aksi=detail` menambah `hewan`, `pemilik`, `telepon_pemilik`, `ket`, `alergi`, `umur_teks` (`hwKeterangan()`), `aksi=bpjs` ditolak. Dropdown Daftar di `registrasi.php` diganti "Hewan terdaftar" / "Hewan baru" |
| Kartu pasien RME | `module/admin/card-pasien.php` (kartu bersama ±40 halaman RME): bila `klinikHewan()` (`$pcHewan`, `window.PC_HEWAN`), kolom No BPJS/NIK/PRB/Prolanis diganti Pemilik (`#pc_hw_pemilik`), Spesies (`#pc_hw_spesies`), Alergi (`#pc_hw_alergi`), Microchip · Steril (`#pc_hw_chip`), badge alergi/meninggal/tanda khusus di `#pc_hw_tanda`, label Jenis kelamin (Jantan/Betina) dan Dokter hewan, logo BPJS/Satu Sehat disembunyikan. Data dari `controller/master/getPatientCard.php` → `data.hewan` = `hwKartu()`; untuk hewan `patient_nik`, `patient_bpjs`, `idsh`, `Sprolanis`, `SPRB` dikosongkan |
| Pemeriksaan = RME Hewan | Satu form pemeriksaan. `module/admin/kunjungan.php` dan `pemeriksaan_b.php` (dibuka daftar pasien dokter/perawat/admin sesuai `rme_type`) langsung redirect ke `rme_hewan?no=&rm=&rme=a\|b` bila `klinikHewan()`. `hwSimpanPeriksa()` memanggil `hwSalinKeKunjungan()`: berat → `berat_badan`, suhu, nadi, napas → `respirasi`, anamnesis → `anamnesa`, pemeriksaan → `pemeriksaan_fisik`, diagnosis → `diagnosa`, tindakan + "Terapi: …" → `tindakan`, saran → `edukasi` (`COALESCE(?, kolom)`: nilai kosong tidak menimpa data pendaftaran). GET `aksi=data` mengembalikan `awal` (`hwAwalPendaftaran()`: vital & keluhan pendaftaran) bila kunjungan belum punya `hw_periksa`; form memakai `D.periksa \|\| D.awal` |
| Penjaga pasien manusia | Klinik Hewan tidak bisa membuat pasien manusia: `patientContrroller.php` POST → 422, `addDataPatient.php`, `visitController.php` `pasien_baru=1` (tanpa identitas) ditolak dengan `LP_PESAN_HEWAN_PASIEN`; `module/admisi/registrasi-new.php` (juga lewat `module/admin/patient.php`) dialihkan ke `module/admin/hw_pasien` |
| Halaman | `module/admin/rme_hewan.php?no=&rm=&rme=`, `hw_pasien.php`, `hw_vaksin.php`, `hw_penitipan.php` |
| Cetak | `module/admin/print/formulir_rme_hewan.php?no=` |
| Migrasi | `20261227_klinik_hewan.sql` (`hw_pemilik`, `hw_hewan`, `hw_periksa`, `hw_vaksin`, `hw_kandang`, `hw_inap`; juga dibuat otomatis oleh `hwSiapkan()`) |

Aturan data:
- Setiap hewan = satu baris `ms_patient` (nama hewan, `patient_gender` Laki-laki = jantan / Perempuan = betina, `patient_datebirth`, nomor RM berikutnya dari `setting_clinic.nomor_rm_end` dalam transaksi, `patient_phone`/`patient_address` disalin dari pemilik). `patient_nik` dan `patient_bpjs` selalu kosong, sehingga hewan tidak pernah dikirim ke Satu Sehat (butuh `idsh` dari NIK) atau BPJS. Data khusus di `hw_hewan` (`UNIQUE id_customer, id_patient`).
- Ubah telepon/alamat pemilik ikut memperbarui `ms_patient` semua hewannya. Tanggal lahir boleh dari perkiraan umur (tahun + bulan). Microchip unik per faskes.
- Hapus hewan hanya bila belum punya kunjungan (baris `ms_patient` ikut dihapus); hapus pemilik hanya bila tidak punya hewan.
- `hw_periksa` satu baris per kunjungan (`UNIQUE id_customer, visit_ID`), isi form di kolom JSON `data`, berat juga di kolom `berat` untuk tren. Angka divalidasi rentang `HW_ANGKA`; mukosa, hidrasi, prognosis dari daftar tetap.
- `hw_vaksin`: tanggal = tanggal kunjungan, jadwal berikutnya harus setelahnya dan paling lama 3 tahun; satu nama vaksin sekali per kunjungan; hapus hanya dari kunjungan tempat dicatat. Pengingat = vaksin terakhir per hewan + nama vaksin yang jadwalnya dari 60 hari lalu s/d N hari ke depan; hewan meninggal dan kunjungan batal tidak ikut.
- `hw_inap`: check-in ditolak bila kunjungan lunas/batal, kandang nonaktif/terisi (dikunci `FOR UPDATE`), atau hewan masih inap. Tarif per malam disalin saat check-in. Check-out: malam = selisih tanggal kalender (minimal 1); `tagih=1` menambah satu baris `pasien_billing` kategori `Lainnya` (harga = tarif, qty = malam) di kunjungan check-in, ditolak bila kunjungan itu sudah lunas; `tagih=0` selesai tanpa tagihan. Batal check-in tanpa tagihan.
- Kunjungan batal (`visit_status=99`) hanya bisa dilihat. Perubahan dicatat `logAktivitas` modul `pasien` (pemilik/hewan), `klinis` (RME, inap), atau `master` (kandang); tagihan juga lewat `logTagihan`.
- `createData()` faskes dengan `lini_produk=hewan` memanggil `lpSiapkanHewan()` dalam transaksi yang sama: `ms_poli` VET POLI HEWAN, antrean H. Ditolak bila nomor faskes sudah punya poli.
- `bpjsAktif()` (`utility/layananBpjs.php`) selalu `false` untuk Klinik Hewan, apa pun nilai `setting_clinic.layanan_bpjs`, sehingga pendaftaran, poli, dan dokter memakai jalur klinik umum (penjamin umum, tanpa PCare/Antrean).
- Tanda vital di pendaftaran hewan: tanpa tinggi badan, BMI, dan lingkar perut; rentang berat 0,01–1500 kg, nadi s/d 600, napas s/d 200 (di `pendaftaran.js` dan `prosesPendaftaranTunggal.php`). `#pdVitalBox` diberi `data-vs-off` agar batas manusia `vitalSign.js` tidak berlaku. Berat disimpan desimal ke `pasien_visit.berat_badan` (sebelumnya dibulatkan `(int)`, juga untuk klinik lain).

## WA Blast & gateway WhatsApp

Superadmin mengirim satu pesan ke banyak nomor lewat gateway WhatsApp bersama.

| Bagian | File |
|---|---|
| Pengirim WhatsApp (semua gateway) | `utility/kesehatanKlien.php` → `kkKirimWa()`; pengaturan `kk_setting`: `wa_provider` (`fonnte`/`watzap`/`wablas`/`webhook`), `wa_url`, `wa_token`, `wa_number_key` |
| Logika blast | `utility/waBlast.php` (`wbDaftarFaskes()`, `wbBuat()`, `wbKirimBerikut()`, `wbIzinKirim()`, `wbUbahStatus()`, `wbUlangGagal()`) |
| Endpoint | `controller/master/waBlastController.php` (superadmin/administrator) |
| Halaman | `module/administrator/wa-blast.php` |
| Migrasi | `20261225_wa_blast.sql` (`wa_blast`, `wa_blast_target`; juga dibuat otomatis oleh `wbSiapkan()`) |

- Fonnte: `POST https://api.fonnte.com/send` (form, header `Authorization: <token>`), berhasil bila `status` true.
- Watzap: `POST https://api.watzap.id/v1/send_message` (JSON `api_key`, `number_key`, `phone_no`, `message`). HTTP selalu 200; berhasil hanya bila `status` bernilai `"200"`. Kode gagal antara lain 1002 (API Key salah), 1003 (Number Key / paket), 1005 (nomor terputus).
- Pengiriman digerakkan browser: halaman memanggil `aksi=kirim` berulang. `wbIzinKirim()` memakai `UPDATE ... WHERE terakhir_kirim <= NOW(3) - jeda` sehingga permintaan bersamaan hanya satu yang lolos; target diklaim dengan `UPDATE ... SET status='proses', kunci=? ... LIMIT 1`.
- Target yang tertinggal di `proses` lebih dari 2 menit diubah jadi `gagal` dengan keterangan "Status tidak pasti" dan tidak ikut `wbUlangGagal()`.
- Nomor PIC diambil dari `ms_faskes.pic_phone` di server (bukan dari browser) dan dinormalisasi ke `62…` dengan `kkNomorWa()`. `id_customer` ganda di `setting_clinic` memakai baris dengan `id` terkecil.
- Uji lokal: arahkan URL Fonnte/Watzap di salinan uji ke server tiruan; jangan pakai token asli saat uji.

## Menu & tab

### Menu per lini produk

Sidebar setiap peran menyembunyikan menu di luar cakupan produk faskes (`setting_clinic.lini_produk`).

| Bagian | File |
|---|---|
| Peta cakupan | `utility/liniProduk.php`: `LP_MENU_TANPA` (lini → kunci fitur yang disembunyikan), `lpMenu($kunci)` (true = tampil; tanpa faskes atau lini tidak terbaca = tampil, di-cache per request) |
| Menu peran | `module/admin/menu/menu-admin.php`, `menu-admisi.php`, `menu-dokter.php`, `menu-perawat.php`: item dibungkus `<?php if (lpMenu('…')): ?>` |
| Menu khusus lini untuk peran non-admin | `module/admin/menu/menu-lini.php` (disisipkan di menu admisi, dokter, perawat, kasir, akses). Saat ini Klinik Hewan: Pemilik & Hewan dan Pengingat Vaksin (receptionis, dokter, perawat, bidan), Kandang & Penitipan (ditambah kasir) |
| BPJS | `module/admin/sidebar.php`: `$layananBpjs = false` bila `lpMenu('bpjs')` false, jadi semua menu BPJS lama ikut tersembunyi |
| Menu pilihan per user | `utility/aksesMenu.php`: `AM_LINI` (halaman katalog → kunci); `amKatalog()` tidak menawarkan halaman di luar cakupan, sehingga form user dan `menu-akses.php` ikut tersaring |

Kunci: `ranap`, `ugd`, `lab`, `bpjs`, `pcare`, `satusehat` (termasuk IDSH), `dinkes`, `rujukan`, `icd`, `surat_medis`, `pasien_umum`.

| Lini | Disembunyikan |
|---|---|
| klinik, puskesmas | – |
| praktik | ranap, ugd (admin praktik tetap memakai `menu-praktik.php`) |
| gigi | ranap, ugd, lab |
| kecantikan | ranap, ugd, lab, bpjs, pcare, rujukan |
| hewan | ranap, ugd, bpjs, pcare, satusehat, dinkes, rujukan, icd, surat_medis, pasien_umum |

- Menu baru yang hanya relevan untuk sebagian produk: bungkus dengan `lpMenu()` memakai kunci yang ada (atau tambah kunci baru di `LP_MENU_TANPA`), lalu bila halamannya ada di `AM_KATALOG` tambahkan juga ke `AM_LINI`.
- Hanya merapikan menu: halaman tetap bisa dibuka lewat URL dan hak akses tetap dijaga controller (`requireRole`, `lpWajib*Json`).
- Item menu yang masih berupa komentar HTML (UGD dan layanan PCare di `menu-admisi.php`) tidak dibungkus.

### Hak akses menu per user

`ms_users.akses_menu`: `NULL` = menu bawaan peran (`module/admin/menu/menu-*.php`), selain itu JSON daftar halaman yang dipilih admin, mis. `["nurse/pemeriksaan","admin/kasir"]`.

| Bagian | File |
|---|---|
| Katalog, bawaan peran, penjaga halaman | `utility/aksesMenu.php` (`AM_KATALOG`, `amBawaan()`, `amJagaHalaman()`) |
| Sidebar user yang menunya dipilih | `module/admin/menu/menu-akses.php`, dipanggil `module/admin/sidebar.php` |
| Penjaga URL | `controller/view.php`, sebelum ada output |
| Form & simpan | `module/admin/user.php`, `controller/master/userController.php` (`?menu=1` = katalog per peran) |
| Migrasi | `20261219c_akses_menu_user.sql` |

- Menu baru untuk peran non-admin: tambahkan di `menu/menu-*.php` **dan** `AM_KATALOG`. Bila termasuk bawaan peran, cocokkan juga `amBawaan()`. Bila hanya untuk sebagian produk, tambahkan juga ke `AM_LINI`.
- Katalog disaring cakupan produk (`AM_LINI` + `lpMenu()`, lihat [Menu per lini produk](#menu-per-lini-produk)); pilihan lama di luar cakupan tidak tampil di sidebar.
- Jangan memasukkan halaman yang endpoint-nya dikunci `requireRole()` khusus admin; menunya akan tampil tetapi datanya ditolak.
- Penjaga ini hanya untuk halaman menu yang memakai `controller/view.php`. Ini bukan pengganti `requireRole()`: API dan halaman turunan tidak ikut dibatasi.

### Tab

- Menu atas RME (poli, poli B, rawat inap, persalinan) memakai `module/admin/menu_rme_tab.php`. Menu baru cukup ditambahkan di `$mtKelompok` pada `menu_rme*.php` / `menu_persalinan.php`.
- Tab satu baris di halaman lain: sertakan `module/admin/gaya_tab.php` dan pakai kelas `mt-tabs`.

## Aplikasi mobile (PWA `/mobile`)

Aplikasi untuk HP yang bisa dipasang dari browser (manifest + service worker) atau lewat [aplikasi Android](#aplikasi-android-apk--aab). Semua menu dibuka di dalam aplikasi, tidak ada tautan ke halaman web. Data dan aturan bisnis tetap dari `controller/` yang dipakai web; `mobile/` hanya berisi tampilan dan endpoint baca pelengkap.

### Bagian utama

| Bagian | File |
|---|---|
| Login, sesi, ganti password, menu & hak akses | `mobile/auth.php`: `mbMenu()` (2 menu bawah per peran), `mbPintas()` (4 pintasan Beranda), `mbKelola()` (halaman yang boleh dibuka), `mbLaporan()` (laporan yang boleh dibuka) |
| Aturan login bersama web & mobile | `utility/authMasuk.php`: `authMasuk()` (password), `authMulaiSesi()` (isi sesi setelah identitas terverifikasi) |
| Login biometrik | `utility/biometrik.php`, `mobile/assets/biometrik.js`, lihat [Login biometrik](#login-biometrik) |
| Kepala halaman | `mobile/_kepala.php` (`<base>` ke folder `/mobile/`, versi aset `$v`) |
| Endpoint data (hanya baca) | `ringkasan.php` (Beranda), `daftar.php` (Antrean), `rekam.php` (rekam medis), `kunjungan_data.php`, `antrean_data.php`, `jadwal_data.php`, `farmasi_data.php`, `harga_data.php`; helper `_data.php` (`rkMulai`, `rkQ`, `rkSatu`, `rkJawab`) |
| Status galat untuk mobile | `utility/jawabMobile.php` |
| Service worker & manifest | `mobile/sw.js`, `mobile/manifest.json` |

JS bersama di `mobile/assets/`:

| File | Isi |
|---|---|
| `mobile.js` (`MS`) | Permintaan data (`MS.minta`), toast, konfirmasi, menu bawah |
| `lembar.js` (`ML`) | Lembar bawah, isian formulir, simpan/bagikan file, pratinjau cetak, perpindahan tampilan |
| `angka.js` (`MD`) | Format angka & tanggal, periode, panel, grafik (Chart.js) |
| `kerangka.js` (`MK`) | Kerangka halaman satu tampilan: judul, permintaan data, kartu pasien |
| `adaptor.js` | Mengganti select2, SweetAlert, modal, dan flatpickr dengan komponen mobile di form pemeriksaan; logikanya tetap `controller/doctor/kunjunganrj.js` |
| `biometrik.js` (`MS.bio`) | Aktifkan dan masuk dengan biometrik |
| `ikon.js` | Ikon |

### Halaman

| Halaman | Isi | Sumber data / padanan web |
|---|---|---|
| `index`, `reset` | Login, lupa password (hanya mencatat permintaan; admin klinik yang mereset) | `auth.php` |
| `home`, `akun` | Beranda per peran; profil, izin perangkat, ganti password, login biometrik | `ringkasan.php`, `auth.php` |
| `absensi`, `saya` | Absen dengan bukti; jadwal shift, cuti, slip gaji sendiri | `controller/hrd/hrdController.php` |
| `antrean` | Daftar kerja hari ini sesuai peran | `daftar.php` |
| `periksa`, `rekam-medis`, `form-periksa`, `form-periksa-b`, `rme` | Antrean periksa, rekam medis, form RME tipe 1 & 2, fitur RME lain | `rekam.php`, `controller/visit/*` |
| `pendaftaran`, `kunjungan` | Daftar ke poli; kelola kunjungan | `module/admisi/pendaftaran`, `module/admin/registrasi` |
| `tiket`, `panggil` | Nomor antrean loket & check-in Mobile JKN; panggil antrean loket | `module/admisi/counter-ticket`, `counter-call` |
| `pasien`, `jadwal`, `lab` | Data pasien; jadwal dokter (hanya lihat); permintaan & hasil lab | `controller/master/patient*`, `jadwal_data.php`, `controller/lab/*` |
| `kasir`, `harga` | Tagihan & pembayaran; cek tarif dan harga obat (tanpa data pasien) | `controller/visit/kasir*`, `bayar`; `harga_data.php` |
| `resep`, `obat` | Permintaan resep; stok, penerimaan, dan data obat | `module/pharmacy/permintaan-resep`, `module/admin/pharmacy*` |
| `dashboard`, `laporan`, `hrd`, `user` | Dashboard, 12 laporan, HRD, akun user | Controller yang sama dengan halaman web |
| `faskes`, `monitoring` | Akun pusat: faskes & akun adminnya; monitoring antrean online | `controller/master/faskesController.php`, `controller/dashboard/antreanMonitoringController.php` |

`rme.php` memuat halaman fitur RME web (resep, lab, tindakan, vaksin, dst.) dalam bingkai, tanpa sidebar dan diberi gaya mobile oleh `rme-skin.js` + `rme-skin.css`. Susunan menunya dibaca dari `menu_rme.php` / `menu_rmeb.php`, jadi menu RME baru di web otomatis muncul di aplikasi.

### Aturan pengembangan

- **Status galat.** Server produksi mengganti isi respons 4xx/5xx dengan halaman HTML sehingga pesan JSON hilang. Endpoint khusus mobile selalu menjawab 200 dengan `ok`, `pesan`, dan `kode`. Controller web yang juga dipanggil aplikasi cukup menambahkan `require_once utility/jawabMobile.php` setelah `connect.php`: untuk header `X-Requested-With: medisafe-mobile`, status ≥ 400 dikirim sebagai 200 + header `X-Kode`. Respons untuk web tidak berubah.
- **Nama file.** `antrean.php` dan `auth.php` ada di `$public_pages` produksi. Jangan pakai nama itu untuk endpoint data; gunakan `*_data.php`.
- **Hak akses.** `mbKelola()` dan `mbLaporan()` mengikuti menu bawaan peran, `akses_menu` per user, dan lini produk, tetapi hanya mengatur tampilan. Endpoint tetap wajib memeriksa peran dan `id_customer` sendiri.
- **Service worker.** Setiap perubahan tampilan mobile: naikkan `VERSI` dan `?v=` di `sw.js` serta `$v` di `_kepala.php` (saat ini v16), dan tambahkan halaman/aset baru ke `KERANGKA`. Cloudflare menyimpan `sw.js` sampai 4 jam (`max-age=14400`), jadi versi barunya bisa terlambat terbaca; halaman tetap langsung baru karena diambil dari jaringan dan asetnya memakai `?v=`. Endpoint `.php` tidak pernah di-cache; halaman disimpan tanpa parameter URL agar nomor RM tidak tertinggal di HP.
- **Tautan** menu harus relatif terhadap `/mobile/`, tidak ke `../module/`.
- **Kamera, lokasi, dan service worker** hanya berjalan di HTTPS (atau `localhost`).

### Login biometrik

Sidik jari, wajah, atau PIN HP lewat WebAuthn, tanpa library tambahan. Pencocokan dilakukan HP; server hanya menyimpan kunci publik per perangkat di `auth_biometrik` (`migrations/20261231b_login_biometrik.sql`, juga dibuat otomatis oleh `bmSiapTabel()`).

| Aksi `POST mobile/auth.php` | Isi |
|---|---|
| `bio_siap` | `password`: verifikasi password, kirim tantangan untuk mengaktifkan |
| `bio_daftar` | `id`, `client`, `auth`, `kunci`, `perangkat`: simpan kunci publik |
| `bio_opsi` | Tantangan login (tanpa sesi) |
| `bio_masuk` | `id`, `client`, `auth`, `ttd`: verifikasi tanda tangan, lalu `authMulaiSesi()` |
| `bio_perangkat`, `bio_hapus` | Daftar dan cabut perangkat akun sendiri |

- Tantangan disimpan di sesi, sekali pakai, berlaku 5 menit. Server memeriksa jenis, asal, domain, verifikasi pemilik HP, tanda tangan (ES256 atau RS256), dan hitungan pemakaian.
- `sidik_password` mengikat kunci ke password saat ini. Password yang diganti lewat jalur mana pun membuat semua kunci lama tidak berlaku (`kode` 410, aplikasi menghapus ingatannya di HP). Hal yang sama terjadi bila hash password di-upgrade.
- Mengaktifkan wajib memasukkan password. Ditolak untuk role `console` dan sesi switch user; maksimal 5 perangkat per akun (`BM_MAKS`).
- Akun nonaktif dan akun yang sedang terkunci tetap ditolak. Jalur baru yang menonaktifkan atau menghapus user sebaiknya memanggil `bmCabut()`, di samping `kioskCabut()`.
- Admin mencabut lewat `mobile/user` (`PUT userController.php?cabut_biometrik=1`).
- Kunci terikat ke domain: pindah dari `app.medisafe.id` berarti semua user mengaktifkan ulang.
- Aktivasi, pencabutan, dan login tercatat di log aktivitas.
- Uji lokal: buka lewat `http://localhost` (bukan `127.0.0.1`), dengan virtual authenticator di Chrome DevTools > WebAuthn.

### Aplikasi Android (APK & AAB)

Proyeknya di folder terpisah `medisafe-android`, di luar repo ini supaya kunci tanda tangan tidak ikut ke server web. Belum punya repo git. Cara build, kunci, dan syarat Play Store ada di README folder itu.

- Trusted Web Activity: menampilkan `https://app.medisafe.id/mobile/` di Chrome layar penuh, jadi rilis mobile langsung ikut tampil. Build ulang hanya bila ikon, nama, izin Android, alamat, atau target API berubah.
- Package `id.medisafe.app`, versi 1.0.0, target API 36.
- Verifikasi domain: `.well-known/assetlinks.json` berisi sidik jari kunci penanda tangan. Setelah AAB pertama diunggah, tambahkan juga SHA-256 **App signing key** dari Play Console.
- **Belum lolos verifikasi:** server mengirim berkas itu sebagai `text/plain`, sedangkan Google mewajibkan `application/json`. Selama itu bilah alamat browser terlihat di aplikasi. Folder `.well-known` tampaknya dilayani langsung oleh nginx sehingga `.well-known/.htaccess` diabaikan; perlu aturan di konfigurasi server:

```nginx
location = /.well-known/assetlinks.json {
    root /FOLDER/APLIKASI/MEDISAFE;
    types { }
    default_type application/json;
}
```

Cek hasilnya: `https://digitalassetlinks.googleapis.com/v1/statements:list?source.web.site=https://app.medisafe.id&relation=delegate_permission/common.handle_all_urls` harus menampilkan `id.medisafe.app` tanpa `errorCode`.

Halaman login web (`index.php`) punya kartu **Mobile Apps Medisafe**: di komputer menampilkan kode QR (`assets/images/qr-mobile.svg`, berisi alamat produksi) dan cara pasang, di HP langsung membuka `/mobile`.

### Absensi dengan bukti

- Foto wajah, lokasi, dan perangkat disimpan di `hrd_absensi_bukti`; pengaturan per faskes di `hrd_setting_lokasi` (`migrations/20261231_absensi_bukti.sql`, juga dibuat otomatis oleh `hrdSiapTabel()`).
- Titik klinik: pengaturan HRD; bila kosong, koordinat di `setting_satusehat`. Radius bawaan 100 m (20–5000 m). Jarak dihitung server, dengan toleransi akurasi GPS paling banyak 50 m (`HRD_AKURASI_MAKS`).
- Bawaan: foto wajib, absen dari luar area tetap diterima tetapi ditandai. `tolak_luar` membuat absen dari luar area ditolak, termasuk dari web.
- face-api.js hanya mendeteksi ada tidaknya wajah, **bukan** mencocokkan identitas. Bila wajah tidak terdeteksi, foto tetap bisa dikirim dan ditandai untuk HRD.
- Foto dikecilkan (maks. 480 px, metadata dibuang) ke `uploads/absensi/<id_customer>/<YYYY-MM>/` dengan nama acak dan ditampilkan lewat `aksi=absensi_foto`. Folder harus bisa ditulis web server. Repo belum punya aturan yang menutup akses URL langsung ke folder ini.
- Akun tanpa data pegawai ditautkan otomatis saat pertama membuka absensi dari aplikasi: ke satu pegawai aktif tanpa akun yang namanya sama, atau dibuatkan data baru. Role `console` dan `administrator` dilewati.

## HRD

Modul kepegawaian: data pegawai, jadwal shift, absensi mandiri, koreksi absensi, lembur, cuti/izin, penggajian sederhana, dan laporan PDF/Excel.

| Bagian | File |
|---|---|
| Tabel, helper, rekap kehadiran | `utility/hrd.php` (`hrdSiapTabel`, `hrdRekap`, `hrdIpDiizinkan`), `migrations/20261211_hrd.sql`, `20270101_hrd_pengajuan.sql` |
| API (semua aksi, JSON) | `controller/hrd/hrdController.php` |
| Laporan PDF/Excel | `controller/hrd/laporan.php` (`jenis=rekap\|rincian\|cuti\|lembur\|jadwal\|pegawai\|gaji`, `format=pdf\|xlsx`), isi laporan di `utility/hrdLaporan.php`. Dipakai web dan mobile |
| Halaman kelola | `module/admin/hrd_dashboard`, `hrd_pegawai`, `hrd_jadwal`, `hrd_absensi`, `hrd_cuti`, `hrd_pengajuan`, `hrd_laporan`, `hrd_gaji`, `hrd_slip` (kerangka `_hrd_atas.php` / `_hrd_bawah.php`, JS `assets/js/hrd.js`) |
| Halaman pegawai | `module/admin/hrd_saya` (link "Absensi & Cuti Saya" di menu profil `navbar.php`) |
| Versi mobile | `mobile/hrd` (kelola), `mobile/absensi` dan `mobile/saya` (pegawai), lihat [Aplikasi mobile](#aplikasi-mobile-pwa-mobile) |
| Menu & role | `menu/menu-hrd.php` (role `hrd`), grup HRD di `menu/menu-admin.php`, `sidebar.php`, role di `userController.php` / `user.php` |

Hak akses:
- **Kelola** (`HRD_ROLE_KELOLA`): admin, hrd, superadmin, administrator. Halaman kelola mengalihkan role lain ke dashboard; API menolak dengan 403.
- **Pegawai sendiri**: semua role. Akun harus ditautkan ke data pegawai (`hrd_pegawai.id_user`; dari aplikasi mobile ditautkan otomatis); sesi hanya menyimpan `uid_user`, jadi `id_user` dicari dari `ms_users`.
- Role `hrd` yang membuka `module/admin/` dialihkan ke Dashboard HRD.

Aturan perhitungan:
- **Telat**: jam masuk melewati jam masuk shift + toleransi; menit dihitung dari jam masuk shift. Tanpa jadwal shift, tidak dihitung.
- **Absen pulang** menutup absen masuk terbuka maksimal 20 jam ke belakang (`HRD_JAM_BUKA_MAKS`), sehingga shift malam tercatat di tanggal masuk.
- **Alpa**: hari berjadwal (sampai kemarin) tanpa absensi dan tanpa cuti/izin disetujui.
- **Cuti tahunan**: kuota per pegawai per tahun kalender; pengajuan ditolak bila melebihi sisa (termasuk yang masih menunggu).
- **Koreksi absensi**: diajukan pegawai untuk paling lama 31 hari ke belakang (`KOREKSI_HARI`); absensi baru berubah setelah disetujui.
- **Lembur**: maksimal 12 jam per pengajuan, boleh lewat tengah malam; hanya yang disetujui masuk rekap dan draft gaji.
- **Pembatalan cuti** yang sudah disetujui mengembalikan kuota; tanggalnya kembali dihitung sebagai hari kerja.
- **Rekap** memuat pegawai nonaktif yang punya absensi di bulan itu.
- **Batas laporan**: rentang tanggal 92 hari; PDF 700 baris (`HL_PDF_MAKS`), selebihnya pakai Excel. Pegawai non-pengelola hanya bisa mengunduh rincian miliknya (`saya=1`).
- **Batas IP**: daftar IP/pola `x.x.x.*` di `hrd_setting`. `X-Forwarded-For` hanya dipercaya bila koneksi datang dari alamat privat/lokal (proxy internal), agar tidak bisa dipalsukan.
- **Penggajian**: draft menyalin gaji pokok, komponen tetap, dan rekap kehadiran (snapshot). Bila tarif di `hrd_setting_gaji` diisi (bawaan 0), draft baru juga mendapat baris Lembur, Alpa, dan Terlambat. Setelah final tidak bisa diubah/dihapus; slip pegawai hanya yang final.

## Indikator Mobile JKN

Persentase kunjungan yang antreannya diambil lewat Mobile JKN terhadap target BPJS (bawaan 30%).

| Bagian | File |
|---|---|
| API (JSON) | `controller/kepatuhan/kepatuhanController.php` |
| Halaman | `module/admin/kepatuhan_mjkn` (menu di `menu/menu-admin.php`, dalam blok `$layananBpjs`) |
| Tabel target | `migrations/20261215_kepatuhan_target.sql` (`kepatuhan_target`, PK `id_customer` + `kode`, kode `mjkn`) |

Aksi API (role admin, superadmin, administrator; superadmin boleh `id_customer`):
- `GET ?aksi=data&bulan=YYYY-MM[&pembagi=semua|bpjs]`: ringkasan (`mjkn`, `total`, `persen`, `tercapai`, `kurang`), `harian`, `poli`, `tren` 12 bulan, dan target.
- `POST aksi=target, target (1–100), pembagi`: simpan target; tabel dibuat otomatis bila belum ada. Membaca data tidak pernah membuat tabel (tanpa tabel = target bawaan).
- `GET ?aksi=faskes`: daftar faskes untuk superadmin.

Aturan hitung:
- Pembilang: `pasien_visit.created_user = 'MobileJKN'` (diisi `controller/wsfktp/service/antrean.php` saat antrean diambil dari Mobile JKN).
- Hanya kunjungan selesai yang dihitung, di pembilang dan pembagi: `visit_status IN (3, 4)` (sama dengan `kunjunganSelesai()` di `utility/visitGuard.php`). Booking Mobile JKN belum check-in (status 10), pasien belum selesai dilayani, dan batal (99) tidak dihitung; sebelum 30 Desember 2026 semua kunjungan non-batal ikut dihitung sehingga angka per tanggal berbeda dengan dashboard BPJS.
- Pembagi: kunjungan selesai faskes pada periode, `source_hub <> 'Rawat Inap'`. Mode `bpjs`: hanya `id_provider = 1` atau `created_user` MobileJKN / JKNOnsite / JKNSehat (kunjungan Mobile JKN tidak menyimpan `id_provider`).
- `kurang` = ceil(target × total / 100) − mjkn: tambahan kunjungan Mobile JKN dari total yang sama agar target tercapai.
- `tercapai` = persen ≥ target.

## Validasi tanda vital

Batas wajar tanda vital dikunci di browser dan di server.

| Bagian | File |
|---|---|
| Batas & cek server | `utility/vitalSign.php` (`VS_BATAS`, `vsCek`, `vsCekSatu`, `vsPisahTd`) |
| Validasi browser | `assets/js/vitalSign.js`, dimuat global dari `module/admin/library.php` |
| Endpoint yang menolak | `controller/visit/assesmen.php` (RME rawat jalan/inap/persalinan, pemeriksaan A), `savePemeriksaan.php` (pemeriksaan B), `saveScreening.php` (vital sign registrasi), `controller/ranap/saveTriase.php` |

Cara kerja `vitalSign.js`:
- Kolom dikenali dari `id`/`name` (tanpa beda huruf besar, `_`, `-`): `suhu`, `nadi`, `respirasi`/`rr`, `saturasi`/`spo2`/`saturasiOksigen`, `sistole`/`sistolik`/`tekananDarahSistole`, `diastole`/`diastolik`/`tekananDarahDiastole`, `tinggi`/`tinggiBadan`/`tinggi_badan`, `berat`/`beratBadan`/`berat_badan`, `lingkarPerut`/`lingkar_perut`, dan kolom teks gabungan `tekanan_darah` ("120/80"). Form baru otomatis ikut bila memakai nama ini.
- `change`: tandai `is-invalid` + pesan `.vs-pesan` + toast SweetAlert. Saat fokus, atribut `min`/`max` input disamakan dengan batas.
- Klik tombol (capture phase, sebelum handler jQuery): tombol submit form yang berisi kolom vital, atau tombol bertuliskan/ber-id simpan/save/kirim/submit (lingkup `.modal`, `.tab-pane`, `.card`, `.offcanvas`). Bila ada nilai salah, klik dibatalkan (`stopImmediatePropagation`). Event `submit` juga dicegat.
- Keterangan "di luar normal dewasa" hanya informasi; dilewati bila halaman punya penanda normal sendiri (`[data-min][data-max]` pada pembungkus, seperti triase).
- Kecualikan kolom/area/tombol dengan `data-vs-off`, atau tombol dengan `data-vs-lewati`. API: `window.vitalSign.cek(el)`, `.bolehSimpan(lingkup, form)`.

Angka batas ada di dua tempat (`VS_BATAS` di PHP dan `BATAS` di JS); ubah keduanya bersamaan. Pendaftaran Klinik Hewan memakai rentang hewan sendiri (`data-vs-off` di `#pdVitalBox`, lihat [Klinik Hewan](#klinik-hewan-rme-hewan-vaksin--penitipan)).

## Status koneksi BPJS

Indikator di navbar dan halaman cek untuk mengetahui apakah PCare / Antrean BPJS sedang normal, lambat, atau gangguan.

| Bagian | File |
|---|---|
| Pengecekan, cache, riwayat | `utility/bpjsStatus.php` (`bsStatus`, `bsCekPcare`, `bsCekAntrol`, `bsPanggil`), `migrations/20261214_bpjs_status.sql` |
| API (JSON) | `controller/master/bpjsStatusController.php` |
| Halaman status | `module/admin/bpjs_status` (menu Pengaturan di `menu/menu-admin.php`, sidebar `menu/menu-admisi.php`) |
| Indikator navbar | `module/admin/navbar.php` (`#bpjsNavItem`, `window.bpjsStatusNavbar`) |

Aksi API:
- `GET ?aksi=status`: status terakhir; dicek ulang ke BPJS bila hasil tersimpan lebih tua dari 5 menit (`BS_CACHE_DETIK`).
- `POST ?aksi=cek`: paksa cek ulang, tapi hanya bila pengecekan terakhir ≥ 30 detik lalu (`diperiksa_ulang` menunjukkan apakah benar dicek).
- `GET ?aksi=riwayat`: 100 pengecekan terakhir + ringkasan 24 jam.

Cara kerja:
- Endpoint uji: PCare `dokter/0/1`, Antrean `ref/poli/tanggal/{hari ini}`, memakai kredensial `setting_pcare` / `setting_antrol` faskes yang login. Kredensial tidak pernah dikirim ke browser.
- Satu faskes dicek oleh satu request saja (`GET_LOCK`), hasil di `bpjs_status`, riwayat di `bpjs_status_log` (dibersihkan setelah 30 hari).
- Klasifikasi: sukses = PCare kode 200/201, Antrean kode 200, atau pesan "data tidak ada". Lambat = sukses > 5000 ms. Gangguan = curl timeout/DNS/koneksi, HTTP 5xx, atau kode lain (pesan diberi petunjuk bila terkait autentikasi/timestamp).
- Timeout per layanan 12 detik (`BS_TIMEOUT`); saat BPJS mati total, satu pengecekan bisa memakan ±24 detik. Sesi dilepas (`session_write_close`) sebelum cek agar halaman lain tidak ikut tertahan.
- Navbar menyimpan hasil di `sessionStorage` 60 detik dan memanggil ulang tiap 5 menit. Disembunyikan bila `bpjsAktif()` false atau kredensial belum lengkap.
- Akses: semua role yang login.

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
- `pkfi_deli_serdang`: yang berjalan di server. Push ke `bpjs_pcare` otomatis di-merge ke sini oleh GitHub Actions, lalu server menarik versi terbaru sendiri. Versi yang sedang live bisa dicek di `/deployed-version.txt`.
