# PRD — Pengembangan Medisafe (RME, Antrean, Surat, HRD, BPJS & Aplikasi Mobile)

Dokumen ini mencatat fitur RME, antrean/kiosk, surat, HRD, dan aplikasi mobile yang sudah selesai dan yang direncanakan berikutnya.
Perbarui setiap kali fitur dikerjakan, selesai, atau prioritasnya berubah.

Terakhir diperbarui: 31 Desember 2026

## Prinsip

- **Tidak mengubah flow yang ada.** Fitur baru masuk sebagai halaman, menu, dan tabel tambahan; form dan tabel lama tidak diubah strukturnya.
- **Cetakan dan Bundle Klaim hanya berisi data yang diisi.** Formulir yang tidak diisi tidak ikut bundle; butir dan bagian kosong tidak dicetak. Formulir kosong untuk diisi manual hanya lewat tombol "Formulir kosong".
- **Per faskes.** Semua data difilter dengan `id_customer` dari session.
- **Tercatat.** Simpan, ubah, dan hapus masuk ke log klinis.

## Sudah selesai

| Fitur | Tempat | Catatan |
|---|---|---|
| Gizi (asesmen & asuhan) | Poli, Rawat Inap | `pasien_gizi` |
| RME Anestesi & Operasi bertahap | Poli, Rawat Inap | Hanya untuk Klinik Utama (setting jenis klinik) |
| USG terstruktur | Poli, Rawat Inap | Ikut Bundle Klaim |
| Asesmen Keperawatan | Rawat Inap | Morse / Humpty Dumpty, nyeri, Braden, MST; badge risiko di kartu pasien |
| Edukasi Pasien & Keluarga | Rawat Inap, Poli | Tanda tangan pemberi & penerima |
| Rekonsiliasi Obat | Rawat Inap | Masuk, pindah ruang, pulang |
| Perencanaan Pulang | Rawat Inap | Bagian kesiapan pulang hanya untuk tahap "Hari pulang" |
| Serah Terima (SBAR) | Rawat Inap | Prefill tanda vital, alergi, risiko jatuh, nyeri |

Lima formulir terakhir memakai engine catatan generik (tabel `rme_catatan`). Lihat [README](../README.md#engine-catatan-rme).

### Antrean & kiosk

| Fitur | Tempat | Catatan |
|---|---|---|
| Menu "Ambil Antrean" di role admin | Sidebar admin | Membuka `module/admisi/counter-ticket` di tab baru, sama seperti menu pendaftaran |
| Role **Console Antrean** | Master User | Cukup username & password; login langsung ke kiosk; halaman lain dialihkan kembali ke kiosk |
| Login kiosk 30 hari | Perangkat kiosk | Tetap login walau browser ditutup / PC dimatikan; token dicabut bila password diganti, akun dinonaktifkan, atau dihapus |
| Panduan suara kiosk | Kiosk | Tombol, huruf keyboard, judul langkah, pesan, dan nomor antrean dibacakan (bahasa Indonesia); bunyi klik; tombol Suara Aktif/Mati |
| Cetak ulang tiket antrean | Registrasi Poliklinik > menu Aksi | Mencetak tiket 58 mm yang sama dengan kiosk (nomor antrean, nama, poli, dokter); nonaktif bila kunjungan belum punya nomor; tidak tampil untuk kunjungan batal. Tanggal/jam di tiket = waktu cetak |

Lihat [README](../README.md#kiosk-antrean--role-console).

### Surat

| Fitur | Tempat | Catatan |
|---|---|---|
| QR verifikasi tidak bisa ditebak | Enam jenis surat | Kode acak per surat (tabel `surat_verifikasi`), menggantikan `md5(id)`. QR lama tetap valid, tapi data klinis disembunyikan |
| Data pasien disamarkan di halaman verifikasi | Halaman verifikasi publik | Nama dan NIK sebagian; tempat/tanggal lahir dan alamat disembunyikan |
| Perbaikan cetakan surat | Cetak keenam surat | Nama pasien fallback ke master pasien, isian di-escape, tanggal lahir terformat, tanpa kota bawaan "Deli Serdang", SIP dari dokter di faskes yang sama |
| Surat Sakit dibuat dokter & perawat | Menu dokter, perawat/bidan | Bisa membuat dan mengubah surat; cetak dan hapus tetap oleh admin (ditolak juga di server) |
| Nama di tanda tangan sesuai SIP | Cetak surat kematian & rawat inap | Nama dokter di tanda tangan diambil dari dokter pemilik SIP; tanggal masuk/keluar rawat inap terformat |

Lihat [README](../README.md#surat--verifikasi-qr).

### Cetakan struk thermal

| Fitur | Tempat | Catatan |
|---|---|---|
| Lebar kertas struk | Admin: Pengaturan > Faskes > Kertas Struk Thermal | 75 atau 80 mm per faskes, bawaan 80 mm. Tersimpan otomatis saat dipilih; perubahan tercatat di log aktivitas |
| Struk pembayaran & struk obat | Kasir, Farmasi | Lebar isi mengikuti setting, termasuk link lama dengan `format=80mm`. Invoice A4 tidak berubah |

Batasan: setting mengatur lebar isi struk; ukuran kertas di driver printer / dialog cetak tetap dipilih sesuai kertasnya. Tiket antrean tetap 58 mm. Lihat [README](../README.md#cetakan-struk-thermal).

### Dokter, poli & jadwal praktik

| Fitur | Tempat | Catatan |
|---|---|---|
| Jadwal praktik klinik umum | Master Data > Jadwal Dokter | Hanya untuk faskes non-rekanan BPJS: tambah (bisa beberapa hari sekaligus), ubah, aktif/nonaktif, hapus. Jam yang bentrok untuk dokter yang sama ditolak. Dokter berjadwal tampil di registrasi poliklinik. Rekanan BPJS tetap memakai jadwal dari Integrasi BPJS |
| Hapus semua jadwal satu baris | Master Data > Jadwal Dokter | Tombol "Hapus semua" di bawah nama dokter menghapus seluruh jadwal dokter itu di poli tersebut, termasuk yang nonaktif, setelah konfirmasi. Berlaku juga untuk baris merah (dokter pindah poli atau sudah tidak ada di master). Jadwal di poli lain dan data dokter tidak ikut terhapus |
| Jadwal nonaktif | Registrasi poliklinik | Jadwal yang dinonaktifkan tidak lagi tampil (semua faskes) |
| Poli milik klinik | Master Data > Poliklinik | Di faskes non-rekanan BPJS, poli yang ditambah sendiri (mis. Poli Anak) bisa dipilih di data dokter dan registrasi. Daftar poli rekanan BPJS tidak berubah |
| Hapus dokter | Master Data > Dokter | Hanya bila belum pernah melayani pasien, termasuk kunjungan batal dan dokter yang namanya pernah diubah; selain itu nonaktifkan. Di klinik umum, jadwalnya ikut terhapus |
| Satu Sehat ID dokter | Master Data > Dokter > Detail > Profil | Hanya baca dan tidak wajib; menampilkan ID hasil layanan Satu Sehat. Bila Nomor KTP diganti, ID dikosongkan dan perlu diambil ulang di Integrasi Satu Sehat |

Lihat [README](../README.md#dokter-poli--jadwal-praktik).

### Farmasi & rujukan

| Fitur | Tempat | Catatan |
|---|---|---|
| Penanda pasien rawat inap | Farmasi > Permintaan Resep | Baris ungu dan badge "Rawat Inap" di tab Permintaan dan Selesai, dengan keterangan warna dan jumlah sesuai filter |
| Sub spesialis otomatis | Form rujukan PCare (rawat jalan) | Setelah spesialis dipilih, sub spesialis dengan nama yang sama (atau satu-satunya pilihan) terisi otomatis. Dokter tetap bisa mengubahnya; rujukan yang sudah tersimpan tidak ditimpa |
| Racikan Anak | RME > Permintaan Farmasi | Untuk pasien di bawah 18 tahun dengan tanggal lahir terisi. Dokter mengisi berat badan, berapa kali minum per hari, lama pemberian, dan dosis tiap obat; sistem menghitung jumlah bungkus, mg per bungkus, dan jumlah obat yang diambil. Bisa disimpan sebagai template (tanpa umur dan berat badan) |
| Aktif/nonaktif Racikan Anak | Pengaturan > Faskes | Per klinik, **bawaan nonaktif**. Selama nonaktif, klinik memakai Form Racikan biasa |
| Stok obat master bawaan | Farmasi > Master Obat > Stok | Obat dari master bawaan sekarang bisa diisi stok dasar dan penerimaannya. Saat disimpan, obat otomatis disalin menjadi obat milik klinik (master bawaan disembunyikan untuk klinik itu saja, klinik lain tidak terpengaruh), lalu halaman pindah ke salinannya. Sebelumnya tombol simpan terkunci ("Master bersama, hanya lihat") |

Cara hitung dosis racikan anak: mg/kgBB/kali, mg/kgBB/hari, dosis dewasa disesuaikan umur (Fried, Young, Dilling), dosis dewasa disesuaikan berat badan (Clark), atau dosis tetap. Sistem tidak menyarankan dosis obat; dosis selalu diisi dokter. Peringatan muncul bila berat badan jauh dari perkiraan umur atau berbeda dengan vital sign, dan bila dosis melewati batas maksimal yang diisi. Racikan yang jumlah obatnya terlalu kecil untuk dibulatkan dengan aman ditolak.

Lihat [README](../README.md#racikan-anak).

### Detail pasien & laporan rujukan

| Fitur | Tempat | Catatan |
|---|---|---|
| Surat yang pernah diterbitkan | Detail pasien > tab Dokumen | Surat sakit, sehat, berobat, rawat inap, pemeriksaan mata, dan kematian milik pasien, dengan tanggal dan dokter. Tombol cetak hanya untuk peran selain dokter, perawat, dan bidan |
| Berkas unggahan per kunjungan | Detail pasien > tab Dokumen | Semua file yang diunggah di kunjungan pasien (SEP, FKPP, Informed Consent, dokumen klaim lainnya, foto perawatan, Buku KIA) dengan path file dan tombol buka. KTP, KK, dan Kartu BPJS dikenali dari judul dokumen; bila data pasien belum punya filenya, kartunya menampilkan "Ada di kunjungan" beserta path file |
| Surat per kunjungan & ringkasan berkas | Detail pasien > tab Dokumen | Daftar surat juga memuat Surat Pernyataan Pelayanan di FKTP (SPP) dan Surat Rujukan dari data PCare, Surat Pernyataan Peserta dan Surat Persetujuan Opname yang sudah ditandatangani, dengan tombol saring dan cetak. Tombol cetak jenis ini tersedia untuk semua peran. Ringkasan berkas: jumlah SEP, FKPP, Surat Pernyataan, Persetujuan Opname, Surat Sakit, dan surat lainnya; klik untuk melihat daftarnya |
| Dokumen ber-TTE | Detail pasien > tab Dokumen | Dokumen yang ditandatangani elektronik per kunjungan, dengan daftar penanda tangan, status eKYC, dan tautan verifikasi |
| Riwayat rujukan pasien | Detail pasien > tab Rujukan | Kunjungan yang berakhir dirujuk keluar: jenis rujukan, poli, dokter, diagnosis, faskes dan spesialis tujuan, rencana berkunjung, catatan. Badge di tab menunjukkan jumlahnya. Cetak surat rujukan tersedia bila kunjungan punya data PCare |
| Laporan Rujukan | Laporan > Rujukan | Rujukan keluar per tanggal kunjungan, maksimal 366 hari. Filter dokter, poli, dan jenis rujukan. Angka ringkas: jumlah rujukan, rasio rujukan, pasien dirujuk, dan rujukan dengan faskes tujuan tercatat. Grafik tren, jenis, faskes tujuan, spesialis, diagnosis, dokter, dan poli asal. Tabel data dan export Excel |

Kunjungan dihitung sebagai rujukan bila kondisi keluar atau status pulang berkode 4 (rujuk vertikal ke FKRTL), 6 (rujuk horizontal), A (atas permintaan sendiri), atau "Rujuk" dari RME, atau cara keluarnya "Dirujuk" (rawat inap). Kunjungan batal tidak dihitung. Tab Rujukan dan Laporan Rujukan memakai aturan yang sama.

Rasio rujukan = jumlah rujukan ÷ kunjungan yang tidak batal pada periode, dokter, dan poli yang sama. Faskes tujuan, spesialis, dan tanggal rencana hanya ada bila kunjungan tersambung ke data PCare; rujukan lain tampil sebagai "Tidak tercatat".

Lihat [README](../README.md#rujukan--dokumen-pasien).

### Produk & harga

| Fitur | Tempat | Catatan |
|---|---|---|
| Daftar produk | Superadmin > Produk & Harga | Kartu untuk tiap lini produk: Klinik, Praktik Mandiri Dokter, Klinik Gigi, Puskesmas, Klinik Kecantikan, Klinik Hewan, dan Rumah Sakit (dalam pengembangan). Tiap kartu berisi ringkasan fitur, kode produk, dan jumlah faskes pemakainya (total dan aktif) |
| Paket harga | Superadmin > Produk & Harga > + Paket | Beberapa paket per produk: nama paket, periode (per bulan, per tahun, atau sekali bayar untuk implementasi/pelatihan), harga, keterangan, aktif/nonaktif, urutan. Form menampilkan padanan harga bulanan ↔ tahunan. Bisa diubah dan dihapus |
| Buka aplikasi | Superadmin > Produk & Harga > tombol "Buka aplikasi {produk}" | Membuka tampilan produk itu untuk mengecek menu dan RME-nya. Pilihan: **Faskes demo** (dibuat otomatis saat pertama dibuka, berisi poli, dokter, jadwal, dan pasien contoh yang terdaftar hari ini, lalu langsung ke daftar Pemeriksaan sehingga RME Gigi / Estetika / Hewan / umum bisa dicoba), atau **masuk ke faskes nyata** pemakai produk itu sebagai salah satu user-nya. Rumah Sakit belum bisa dibuka |
| Pakai harga di tagihan | Superadmin > Tagihan Langganan > Buat tagihan | Setelah memilih klinik, tampil produk klinik itu dan tombol paket harganya. Klik paket: jumlah terisi sesuai lama periode tagihan (bulanan × jumlah bulan, tahunan × bulan/12, sekali bayar apa adanya) dan uraian terisi otomatis bila kosong. Jumlah tetap bisa diubah manual |

Aturan:
- Hanya superadmin dan administrator yang bisa membuka dan mengubah harga.
- Harga angka bulat; titik hanya dianggap pemisah ribuan. Satu produk tidak boleh punya dua paket dengan nama dan periode yang sama.
- Paket nonaktif tidak muncul di form tagihan. Mengubah atau menghapus harga tidak mengubah tagihan yang sudah dibuat. Semua perubahan tercatat di log.
- Buka aplikasi hanya untuk superadmin. Masuk tercatat di log dan Audit Akses atas nama superadmin; kembali lewat tombol "Kembali" di navbar.
- Faskes demo khusus uji coba: tidak ditagih, tidak dihitung sebagai pemakai produk, tidak terhubung BPJS / Satu Sehat, dan tidak bisa dipakai login biasa. Pasien contoh didaftarkan ulang setiap hari saat dibuka. Kalau faskes demo dihapus dari Data Faskes, klik berikutnya membuat yang baru.
- Nilai kontrak per faskes tetap diatur di Data Faskes dan tetap dipakai tagihan otomatis (perpanjangan kontrak dan menjelang akhir kontrak); harga produk hanya usulan di form tagihan manual.

Belum dikerjakan: harga per jenis klinik (pratama/utama) atau per jumlah user, diskon/promo per paket, dan pengisian nilai kontrak Data Faskes otomatis dari paket.

Lihat [README](../README.md#produk--harga).

### Pembayaran online tagihan langganan

| Fitur | Tempat | Catatan |
|---|---|---|
| Pilih payment gateway | Superadmin > Payment Gateway | Nonaktif, Xendit, atau Midtrans; mode Sandbox atau Production; batas waktu bayar (jam). Kunci API (Xendit: Secret Key + Webhook Verification Token; Midtrans: Server Key) tidak ditampilkan lagi setelah disimpan, hanya 4 karakter terakhir. Ada tombol uji kunci dan URL webhook untuk disalin ke dashboard gateway |
| Daftar transaksi online | Superadmin > Payment Gateway | Semua percobaan bayar dari semua klinik: tagihan, gateway, jumlah, status, metode, waktu bayar, dengan tombol cek ulang status |
| Tagihan langganan klinik | Admin klinik > Pengaturan > Tagihan Langganan | Invoice klinik sendiri (belum dibayar, lewat jatuh tempo, lunas, dibatalkan; draft tidak tampil) dan tombol buka invoice. Bila gateway aktif: tombol **Bayar online** ke halaman bayar gateway pilihan superadmin; bila nonaktif: rekening transfer |
| Lunas otomatis | — | Lewat webhook gateway atau saat admin klinik kembali dari halaman bayar / menekan "cek status". Pelunasan tercatat juga di tab Pembayaran Data Faskes, sama seperti tandai lunas manual |

Aturan:
- Hanya tagihan berstatus terbit dengan nominal minimal Rp10.000 yang bisa dibayar online.
- Tagihan ditandai lunas hanya setelah status dibaca ulang dari API gateway; isi notifikasi saja tidak cukup. Pembayaran yang nominalnya kurang tidak melunasi tagihan dan diberi catatan di daftar transaksi.
- Halaman bayar yang belum kedaluwarsa dipakai ulang bila admin menekan bayar lagi.
- Superadmin tetap bisa menandai lunas manual di Tagihan Langganan. Bila tagihan sudah lunas manual lalu dibayar online, uangnya tercatat di transaksi dengan catatan, tagihan tidak dilunasi dua kali.

Lihat [README](../README.md#pembayaran-online-tagihan-langganan).

### Praktik mandiri dokter

Lini produk kedua setelah Klinik, untuk dokter yang praktik sendiri. Satu kode program; yang membedakan hanya kolom `setting_clinic.lini_produk` (`klinik`, `praktik`, `gigi`, `puskesmas`, `kecantikan`, atau `hewan`).

| Fitur | Tempat | Catatan |
|---|---|---|
| Daftarkan praktik baru | Superadmin > Data Faskes > Tambah, pilih **Praktik Mandiri Dokter** | Isi nama praktik, nama dokter, no. HP (opsional), jam praktik (bawaan 08:00–21:00), username, dan password. Langsung dibuat: Poli Umum (kode 001), data dokter (kode U001), jadwal Senin–Minggu, dan akun login dokter (peran admin). Bila satu langkah gagal, semuanya dibatalkan |
| Menu ringkas | Sidebar akun admin praktik | Data Pasien, Pendaftaran, Pemeriksaan, Resep & Obat Keluar, Kasir, Surat, Master Data, Laporan, Pengaturan. Halaman menu lengkap tetap bisa dibuka lewat URL |
| Ganti lini produk | Superadmin > Data Faskes, kolom **Produk** | Klinik ↔ Praktik untuk faskes yang sudah ada. Hanya mengganti menu; tidak membuat atau menghapus data |

Aturan:
- Satu akun dokter memegang semua pekerjaan (daftar, periksa, resep, kasir). Asisten bisa ditambah lewat Master Data > User.
- Praktik yang rekanan BPJS tetap bisa langsung melayani pasien umum. Untuk pasien BPJS, dokter perlu dipetakan dulu ke dokter BPJS di Integrasi BPJS.
- Pendaftaran praktik dibatalkan bila nomor faskes baru ternyata sudah punya user, poli, atau dokter.

Lini produk berikutnya (rumah sakit) belum dikerjakan.

Lihat [README](../README.md#praktik-mandiri-dokter).

### Klinik Gigi & RME Gigi

Lini produk ketiga. Bila faskes diset **Klinik Gigi**, menu RME-nya otomatis berganti ke versi gigi.

| Fitur | Tempat | Catatan |
|---|---|---|
| Daftarkan / ganti ke Klinik Gigi | Superadmin > Data Faskes > Tambah (pilih **Klinik Gigi**) atau kolom **Produk** | Faskes baru langsung mendapat Poli Gigi (kode BPJS 002, antrean G). Dokter, jadwal, dan akun admin diisi seperti klinik biasa. Ganti produk hanya mengganti menu |
| Menu RME gigi | RME Poliklinik / Rawat Inap | Gigi (RME Gigi, Pemeriksaan, Riwayat, View RME), Obat, Penunjang, Tindakan (Billing; Anestesi & Operasi untuk Klinik Utama), Tindak Lanjut. Odontogram lama, USG, persalinan, imunisasi, vaksin, dan Dinkes balita disembunyikan |
| Odontogram | RME > Gigi > RME Gigi | Gigi tetap & susu (FDI). Klik gigi atau permukaannya (M/D/O/L/B), pilih dari 31 kode standar (karies, tambalan amalgam/komposit/GIC, sealant, inlay/onlay, PSA, non-vital, sisa akar, hilang, impaksi, mahkota, jembatan, implan, gigi tiruan, dll.) atau tombol cepat. Menampilkan kondisi terakhir tiap gigi dari semua kunjungan; titik biru = diisi pada kunjungan ini |
| Pemeriksaan intraoral | RME Gigi | Oklusi, torus palatinus & mandibularis, palatum, gingiva, OHI-S (debris, kalkulus), diastema, gigi anomali, jumlah foto/rontgen, catatan |
| DMF-T & def-t | RME Gigi | Dihitung otomatis dari odontogram |
| Rencana perawatan | RME Gigi | Per gigi (atau umum), permukaan, diagnosa ICD, tindakan dari tarif klinik. Saat selesai bisa langsung **masuk tagihan kunjungan** (tampil di menu Tindakan); bisa juga dibatalkan |
| Cetak | RME Gigi > Cetak | A4: kop klinik, identitas, odontogram sampai kunjungan itu, intraoral, DMF, rencana, tanda tangan dokter gigi |

Aturan:
- Hanya dokter, perawat, bidan, dan admin faskes Klinik Gigi atau Puskesmas yang bisa membuka dan mengisi RME Gigi.
- Tagihan dari rencana ditolak bila kunjungan sudah lunas; rencana tetap bisa ditandai selesai tanpa tagihan.
- Rencana dari kunjungan sebelumnya tidak bisa dihapus, hanya dibatalkan. Kunjungan yang dibatalkan hanya bisa dilihat.
- Semua simpan, ubah, dan hapus tercatat di log klinis.

Lihat [README](../README.md#klinik-gigi--rme-gigi).

### Puskesmas (LB1 & unit jejaring)

Lini produk keempat. Faskes yang diset **Puskesmas** tetap memakai menu klinik lengkap (termasuk KIA, imunisasi, KB, gizi, persalinan) ditambah grup menu **Puskesmas**.

| Fitur | Tempat | Catatan |
|---|---|---|
| Daftarkan / ganti ke Puskesmas | Superadmin > Data Faskes > Tambah (pilih **Puskesmas**) atau kolom **Produk** | Puskesmas baru langsung mendapat Poli Umum (001), Poli Gigi (002), dan Poli KIA (003). Poli lain (KB, imunisasi, lansia, MTBS) ditambah admin di Master Poli. Ganti produk hanya mengganti menu |
| Laporan LB1 | Puskesmas > Laporan LB1 | Data kesakitan bulanan format SP2TP: per kode ICD-10, kasus baru menurut 12 golongan umur (0–7 hari s/d ≥70 tahun) × L/P, ditambah jumlah kasus baru, kasus lama, dan total. Filter bulan, unit (semua / induk / per unit jejaring), diagnosis (utama + sekunder / utama saja), baris (per kode / per kategori 3 karakter). Unduh Excel dan cetak A4 landscape |
| Unit jejaring | Puskesmas > Unit Jejaring | Pustu, Posyandu, Polindes, Poskesdes, Pusling, Posbindu, dengan desa, alamat, penanggung jawab, telepon, status. Tiap unit dihubungkan ke satu poli pendaftaran; kunjungan ke poli itu dihitung sebagai kunjungan unit. Menampilkan jumlah kunjungan bulan ini |
| RME Gigi | RME Poliklinik > Pemeriksaan > RME Gigi | Untuk poli gigi puskesmas; menggantikan odontogram lama. Fitur sama dengan produk Klinik Gigi |

Aturan:
- Kasus baru = pertama kali pasien didiagnosis penyakit itu (kategori ICD 3 karakter, mis. J06) pada tahun berjalan; kunjungan berikutnya dengan penyakit yang sama pada tahun itu = kasus lama. Dihitung otomatis dari riwayat kunjungan, petugas tidak perlu memilih baru/lama.
- Kunjungan batal tidak dihitung. Pasien tanpa tanggal lahir atau jenis kelamin tetap masuk jumlah tetapi tidak masuk kolom umur / L/P; laporan menampilkan peringatan agar data pasien dilengkapi.
- Pendaftaran pasien tidak berubah: kunjungan Pustu/Posyandu cukup didaftarkan ke poli unitnya. Satu poli hanya untuk satu unit; menghapus unit tidak menghapus kunjungan.
- Laporan LB1 dan Unit Jejaring hanya untuk admin faskes Puskesmas.

Belum dikerjakan (tahap berikutnya): kegiatan Posyandu (penimbangan, SKDN), laporan SP2TP lain (LB2–LB4), retribusi sesuai Perda (sementara memakai master tarif), integrasi ASIK.

Lihat [README](../README.md#puskesmas-lb1--unit-jejaring).

### Klinik Kecantikan (RME Estetika & paket treatment)

Lini produk kelima. Faskes yang diset **Klinik Kecantikan** memakai menu klinik lengkap ditambah grup menu **Klinik Kecantikan**, dan menu RME-nya berganti ke versi estetika.

| Fitur | Tempat | Catatan |
|---|---|---|
| Daftarkan / ganti ke Klinik Kecantikan | Superadmin > Data Faskes > Tambah (pilih **Kecantikan**) atau kolom **Produk** | Faskes baru langsung mendapat Poli Estetika (antrean E). Ganti produk hanya mengganti menu |
| RME Estetika | RME Poliklinik > Estetika > RME Estetika | Tipe kulit Fitzpatrick (I–VI), tipe kulit, keluhan (jerawat, flek, melasma, kerutan, dll.) dan area (wajah, pipi, dahi, leher, dll.), tindakan, produk/dosis/nomor batch, reaksi/efek samping, saran perawatan di rumah, terapis/dokter, tanggal kontrol, catatan. Riwayat treatment kunjungan sebelumnya tampil di samping |
| Foto before–after | RME Estetika > Foto before-after | Unggah foto JPG/PNG/WEBP (maks 10 MB) berjenis before/after/progres per area. Galeri seluruh kunjungan pasien, filter area, dan bandingkan dua foto berdampingan |
| Paket treatment pasien | RME Estetika > Paket treatment pasien | Jual paket (otomatis masuk tagihan kunjungan), **Pakai 1 sesi** dengan nama terapis, riwayat sesi, batalkan sesi, batalkan penjualan. Status aktif / habis / kadaluarsa / batal |
| Master paket | Klinik Kecantikan > Paket Treatment | Nama, jumlah sesi (1–100), harga, masa berlaku (hari; 0 = tanpa batas), keterangan, aktif/nonaktif. Jumlah terjual per paket |
| Paket pasien & rekap terapis | Klinik Kecantikan > Paket Pasien & Terapis | Daftar sisa sesi semua pasien (cari, filter status). Rekap per bulan per terapis: sesi paket, nilai sesi, dan jumlah treatment, sebagai dasar hitung komisi |
| Cetak | RME Estetika > Cetak | A4: kop klinik, identitas, catatan treatment, foto kunjungan itu (ditambah foto before terakhir sebagai pembanding), paket aktif, tanda tangan |

Aturan:
- Hanya dokter, perawat, bidan, dan admin faskes Klinik Kecantikan yang bisa membuka dan mengisi RME Estetika. Master paket dan laporan hanya untuk admin.
- Paket tidak bisa dijual pada kunjungan yang sudah lunas. Penjualan hanya bisa dibatalkan bila belum ada sesi terpakai dan tagihannya belum dibayar; baris tagihan ikut terhapus.
- Satu paket hanya bisa dipakai satu sesi per kunjungan. Paket yang habis atau kadaluarsa tidak bisa dipakai. Pembatalan sesi hanya dari kunjungan tempat sesi itu dicatat.
- Mengubah harga atau jumlah sesi di master tidak mengubah paket yang sudah terjual. Paket yang pernah terjual tidak bisa dihapus, hanya dinonaktifkan.
- Foto pasien tidak bisa dibuka lewat link langsung; hanya pengguna faskes itu yang bisa melihatnya. Foto hanya bisa dihapus dari kunjungan tempat foto diunggah.
- Kunjungan yang dibatalkan hanya bisa dilihat. Semua simpan, ubah, dan hapus tercatat di log.

Belum dikerjakan (tahap berikutnya): consent tindakan estetika dengan tanda tangan, stok produk per batch yang terhubung ke pemakaian, komisi terapis otomatis (sementara dari rekap), membership/poin pelanggan, booking online, dan pengingat kontrol lewat WhatsApp.

Lihat [README](../README.md#klinik-kecantikan-rme-estetika--paket-treatment).

### Klinik Hewan (RME Hewan, vaksin & penitipan)

Lini produk keenam. Faskes yang diset **Klinik Hewan** memakai menu klinik lengkap ditambah grup menu **Klinik Hewan**, dan menu RME-nya berganti ke versi veteriner.

| Fitur | Tempat | Catatan |
|---|---|---|
| Daftarkan / ganti ke Klinik Hewan | Superadmin > Data Faskes > Tambah (pilih **Klinik Hewan**) atau kolom **Produk** | Faskes baru langsung mendapat Poli Hewan (antrean H). Ganti produk hanya mengganti menu; pasien lama tetap tercatat sebagai pasien manusia |
| Pemilik & hewan | Klinik Hewan > Pemilik & Hewan | Satu pemilik (nama, HP/WA, alamat, NIK & email opsional) punya banyak hewan. Data hewan: nama, spesies, ras, jantan/betina, steril, warna, tanggal lahir atau perkiraan umur, microchip, alergi, tanda khusus, status hidup/meninggal. Tiap hewan mendapat nomor RM sendiri. Cari nama/telepon pemilik, nama hewan, RM, atau microchip |
| Pendaftaran berobat | Admisi > Poliklinik (pendaftaran biasa) | Cari nama hewan, nama/telepon pemilik, RM, atau microchip; hasil pencarian menampilkan spesies, ras, umur, jantan/betina, dan nama pemilik. Kartu pasien menampilkan pemilik dan spesies (bukan NIK/BPJS); biaya selalu umum (ditanggung pemilik). Tanda vital: suhu, berat (0,01–1500 kg, desimal), tekanan darah, nadi, napas, SpO₂; tanpa tinggi badan, BMI, dan lingkar perut |
| Kartu pasien di RME | Semua halaman RME (RME Hewan memakai kartu sendiri; Riwayat, Permintaan Farmasi, Resep Luar, Laboratorium, Tindakan, Anestesi, Operasi, Edukasi) | Kartu di atas halaman menampilkan jenis kelamin (jantan/betina), tanggal lahir & umur, dokter hewan, pembayaran, pemilik & telepon, spesies · ras · warna, alergi, microchip & steril. Badge merah bila ada alergi, badge "Meninggal" bila hewan sudah mati. NIK, BPJS, PRB, Prolanis tidak ditampilkan |
| Hewan baru | Admisi > Poliklinik > tombol **Hewan baru** (juga muncul bila pencarian tidak menemukan hewan, dan di Registrasi > Daftar) | Satu form: pilih pemilik terdaftar atau isi pemilik baru (nama, HP/WA, alamat), lalu data hewan (nama, spesies, jantan/betina, tanggal lahir atau perkiraan umur, ras, warna, microchip, alergi). Setelah disimpan, hewan langsung terpilih untuk didaftarkan ke poli |
| RME Hewan | RME Poliklinik > Veteriner > RME Hewan | Kartu identitas hewan & pemilik dengan peringatan alergi. Berat, suhu, nadi, napas, CRT, BCS (1–9), mukosa, hidrasi (nilai di luar normal spesies diberi warna merah), anamnesis, pemeriksaan fisik, diagnosis & diagnosis banding, tindakan, terapi/resep, prognosis, saran untuk pemilik, kontrol. Riwayat pemeriksaan dan grafik tren berat. Satu-satunya form pemeriksaan Klinik Hewan: tombol periksa di daftar Poliklinik langsung membuka RME Hewan (menu "Pemeriksaan Umum" versi manusia tidak dipakai). Bila hewan belum diperiksa, berat, suhu, nadi, napas, dan keluhan terisi dari pendaftaran. Saat disimpan, ringkasannya (vital, anamnesis, pemeriksaan fisik, diagnosis, tindakan & terapi, saran) ikut masuk ke data kunjungan sehingga tampil di riwayat, resume, dan laporan; kolom yang dikosongkan tidak menghapus isian pendaftaran |
| Kalkulator dosis | RME Hewan > Kalkulator dosis | Berat × dosis (mg/kg) ÷ kekuatan sediaan (mg/ml atau mg/tablet) = volume / jumlah tablet; hasil bisa ditambahkan ke kolom terapi |
| Vaksinasi | RME Hewan > Vaksinasi | Nama vaksin (saran per spesies, mis. Tricat, Rabies, DHPPi), nomor batch, jadwal berikutnya (tombol cepat +3 minggu, +4 minggu, +1 tahun). Riwayat vaksin dengan status terjadwal / segera / terlambat |
| Pengingat vaksin | Klinik Hewan > Pengingat Vaksin | Daftar vaksin terlambat, hari ini, dan segera (s/d 7–60 hari ke depan) dengan nama & telepon pemilik. Tombol WhatsApp membuka WA di perangkat staf dengan pesan sudah terisi (tidak terkirim otomatis) |
| Kandang & penitipan | Klinik Hewan > Kandang & Penitipan; check-in di RME Hewan | Master kandang (nama, ukuran, tarif per malam). Papan kandang menampilkan hewan yang menempati, lama inap, dan perkiraan biaya berjalan. Check-in (penitipan atau rawat inap) dari RME Hewan; check-out menambahkan tarif × jumlah malam ke tagihan kunjungan, atau selesai tanpa tagihan. Riwayat per bulan dengan total malam dan nilai ditagih |
| Cetak | RME Hewan > Cetak | A4: kop klinik, identitas hewan & pemilik, alergi, pemeriksaan + nilai normal spesies, riwayat vaksinasi (sekaligus kartu vaksin), penitipan kunjungan itu, tanda tangan dokter hewan |

Aturan:
- Hewan tidak punya NIK atau nomor BPJS, jadi tidak pernah dikirim ke Satu Sehat atau BPJS.
- RME Hewan hanya untuk dokter, perawat, bidan, dan admin faskes Klinik Hewan. Data pemilik & hewan juga bisa dikelola resepsionis; penitipan juga bisa dibuka resepsionis dan kasir. Master kandang hanya admin.
- Hewan yang sudah pernah berkunjung tidak bisa dihapus, hanya diubah statusnya (mis. meninggal). Pemilik yang masih punya hewan tidak bisa dihapus.
- Check-in ditolak bila tagihan kunjungan sudah lunas (daftarkan kunjungan baru), kandang sedang terisi atau nonaktif, atau hewan masih inap. Jumlah malam dihitung dari tanggal masuk sampai tanggal keluar (minimal 1). Check-out ke kunjungan yang sudah lunas hanya bisa tanpa tagihan.
- Vaksin dan pemeriksaan pada kunjungan yang dibatalkan hanya bisa dilihat; vaksin hanya bisa dihapus dari kunjungan tempat dicatat. Semua perubahan tercatat di log.
- Menu sidebar Klinik Hewan hanya tampil untuk admin; peran lain membuka fitur lewat RME atau tautan langsung.
- Klinik Hewan tidak bisa membuat pasien manusia: "Pasien baru", "Tanpa identitas", dan form pasien lama diganti alur Hewan baru / Pemilik & Hewan.
- Layanan BPJS selalu mati untuk Klinik Hewan, meskipun saklar layanan BPJS di setting faskes masih aktif.

Belum dikerjakan (tahap berikutnya): grooming dengan booking slot, stok obat hewan & resep per kg yang terhubung ke farmasi, pengingat vaksin otomatis lewat gateway WhatsApp, laporan kunjungan per spesies.

Lihat [README](../README.md#klinik-hewan-rme-hewan-vaksin--penitipan).

### WA Blast & gateway WhatsApp

| Fitur | Tempat | Catatan |
|---|---|---|
| Gateway WhatsApp | Superadmin > WA Blast > Pengaturan Gateway (juga di Kesehatan Klien) | Fonnte (Token), **Watzap** (API Key + Number Key atau `ALL`), Wablas, atau Webhook. Dipakai bersama oleh WA Blast, pengingat kontrak, dan kirim tagihan. Token tidak ditampilkan lagi setelah disimpan. Ada tombol kirim tes |
| Kirim blast | Superadmin > WA Blast > Kirim Blast | Penerima: PIC faskes (filter semua, aktif, rekanan BPJS, klinik umum, praktik mandiri, klinik gigi, puskesmas, klinik kecantikan, klinik hewan, kontrak aktif, kontrak habis) dan/atau nomor manual (satu per baris, nama opsional). Pesan dengan variabel `{nama}` dan `{klinik}`, pratinjau, kirim uji, dan perkiraan waktu selesai |
| Riwayat & progres | Superadmin > WA Blast > Riwayat | Status per nomor (antri, terkirim, gagal + alasan), jeda, lanjutkan, batalkan, kirim ulang yang gagal |

Aturan:
- Pesan dikirim satu per satu dengan jeda (bawaan 10 detik, minimal 3 detik) yang dijaga di server, jadi beberapa tab terbuka tidak membuat pengiriman lebih cepat. Batas Watzap: 30 pesan per menit per nomor.
- Nomor yang sama hanya dikirimi sekali per blast. Faskes tanpa nomor PIC tidak bisa dipilih.
- Pengiriman hanya berjalan selama halaman WA Blast terbuka; menutup jendela progres menjeda blast.
- Nomor yang prosesnya terputus di tengah jalan ditandai "status tidak pasti" dan tidak ikut dikirim ulang, supaya penerima tidak menerima dua kali.
- Maksimal 2.000 nomor dan 4.000 karakter per blast.

Lihat [README](../README.md#wa-blast--gateway-whatsapp).

### Menu sesuai produk

Sidebar setiap peran (admin, pendaftaran, dokter, perawat/bidan, kasir, dan user yang menunya dipilih admin) hanya menampilkan menu yang masuk cakupan produk faskes.

| Produk | Menu yang tidak ditampilkan | Menu tambahan |
|---|---|---|
| Klinik, Puskesmas | – | Puskesmas: Laporan LB1, Unit Jejaring |
| Praktik Mandiri Dokter | Rawat inap, UGD | Menu ringkas praktik (admin) |
| Klinik Gigi | Rawat inap, UGD, Laboratorium | – |
| Klinik Kecantikan | Rawat inap, UGD, Laboratorium, BPJS / MobileJKN / antrean online, Laporan Rujukan | Paket Treatment, Paket Pasien & Terapis (admin) |
| Klinik Hewan | Rawat inap manusia, UGD, BPJS, Satu Sehat (integrasi, monitoring, IDSH), Monitoring Dinkes, Laporan Rujukan & ICD-10, Surat Sakit / Surat, Data Pasien manusia | Pemilik & Hewan, Pengingat Vaksin (admin, pendaftaran, dokter, perawat/bidan), Kandang & Penitipan (ditambah kasir) |

Aturan:
- Klinik Hewan tetap punya Laboratorium. Rawat inap hewan memakai Kandang & Penitipan.
- Klinik Kecantikan tidak menampilkan menu BPJS walaupun faskesnya rekanan BPJS, karena perawatan estetika tidak ditanggung BPJS.
- Di halaman User, admin hanya bisa memilih menu yang masuk cakupan produk.
- Hanya merapikan menu: halaman tetap bisa dibuka lewat alamat langsung, dan hak akses tetap diperiksa seperti biasa.
- Cara melihatnya: superadmin membuka faskes demo produk lewat Produk & Harga > Buka aplikasi.

Lihat [README](../README.md#menu-per-lini-produk).

### Hak akses menu per user

| Fitur | Tempat | Catatan |
|---|---|---|
| Pilih menu per user | Master Data > User > Hak Akses Menu | "Ikuti menu bawaan peran" (awal, semua user lama) atau "Pilih menu sendiri". Menu peran lain bisa diberikan, mis. perawat diberi Kasir |
| Sidebar sesuai pilihan | Semua halaman | Hanya Dashboard dan menu yang dicentang. Berlaku di halaman berikutnya yang dibuka, tanpa login ulang |
| Tolak buka lewat URL | Halaman menu | Menu yang tidak dicentang dialihkan ke beranda dengan pesan "Akses ditolak" |

Batasan:
- Tidak berlaku untuk akun admin (agar tidak terkunci) dan Console Antrean.
- Menu di luar cakupan produk faskes (lihat Menu sesuai produk) tidak ditawarkan.
- Menu khusus admin (User, Pengaturan, Log, Monitoring) tidak bisa diberikan ke peran lain. RME Dokter hanya untuk dokter; Surat Sakit untuk dokter, perawat, dan bidan; pengelolaan HRD untuk peran HRD. Menu BPJS hanya ditawarkan di faskes rekanan BPJS.
- Tetap bisa dibuka semua user: Status Koneksi BPJS dan Absensi & Cuti Saya (ada di navbar), serta halaman Display antrean.
- Halaman turunan (mis. detail pasien) dan API masih mengikuti peran, bukan pilihan menu ini.

Lihat [README](../README.md#hak-akses-menu-per-user).

### Tampilan tab

| Fitur | Tempat | Catatan |
|---|---|---|
| Menu RME berkelompok | RME Poliklinik, Rawat Inap, Persalinan | Dua baris: kelompok di atas (Pemeriksaan, Obat, Penunjang, Tindakan, dst.), isi kelompok di bawah. Tujuan tiap menu tidak berubah |
| Gaya tab seragam | Menu Farmasi, detail dokter, detail tenaga kesehatan, daftar pemeriksaan perawat (poli & rawat inap) | Satu baris, senada dengan menu RME |

### Aplikasi mobile

Tujuan: semua peran bisa menjalankan pekerjaan hariannya dari HP, tanpa membuka versi web. Alamatnya `app.medisafe.id/mobile`, bisa dipasang ke layar utama HP lewat kartu **Mobile Apps Medisafe** (kode QR dan cara pasang) di halaman login web. Akun, data, dan aturannya sama dengan web.

Menu bawah berisi Beranda, dua menu sesuai peran, Absensi di tengah, dan Akun.

| Peran | Menu utama | Pintasan lain di Beranda |
|---|---|---|
| Dokter, perawat, bidan | Periksa, Antrean | Pasien, Jadwal dokter |
| Pendaftaran | Daftar, Antrean | Kunjungan, Pasien, Jadwal dokter |
| Kasir | Kasir, Tagihan | Laporan kasir, Cek harga |
| Farmasi | Resep, Antrean | Stok obat, Obat kedaluwarsa |
| Analis lab | Lab, Antrean | Pasien, Jadwal dokter |
| HRD | HRD, Persetujuan (cuti, koreksi, lembur) | Pegawai, Absensi tim, Jadwal shift |
| Admin klinik | Dashboard, Laporan | HRD (praktik mandiri: Pasien), User |
| Console antrean | Tiket, Panggil | Daftar poli, Check-in Mobile JKN (klinik BPJS) |
| Superadmin (pusat) | Dashboard, Laporan | Monitoring antrean online, Faskes |
| Administrator (pusat) | Faskes, Laporan | Faskes baru, Profil |

| Fitur | Yang bisa dilakukan |
|---|---|
| Beranda | Ringkasan hari ini dan grafik 7/30 hari sesuai peran |
| Periksa | Antrean pasien, rekam medis, form pemeriksaan, fitur RME lain, dan riwayat iCare BPJS di dalam aplikasi |
| Pendaftaran & kunjungan | Cari pasien, cek kepesertaan BPJS, daftarkan ke poli dan dokter; check-in, tanda vital, ganti dokter, ubah waktu, batalkan, cetak tiket |
| Loket | Ambil nomor, check-in Mobile JKN, panggil dan selesaikan antrean |
| Pasien | Cari, riwayat, dokumen, rujukan, tambah/ubah data, rekam wajah |
| Kasir | Rincian tagihan (tindakan & obat) dan pembayaran; Cek harga menampilkan tarif tindakan dan harga obat tanpa data pasien |
| Farmasi | Proses resep, stok dan kartu stok, penerimaan, data obat |
| Lab | Daftar permintaan, isi hasil per parameter, cetak |
| Absensi | Masuk/pulang dengan foto wajah, jarak ke klinik, dan perangkat |
| Cuti & slip gaji | Jadwal 7 hari, ajukan/batalkan cuti, slip gaji milik sendiri |
| Admin | Dashboard, 12 laporan (Excel dan cetak), HRD lengkap, kelola user dan hak akses menu |
| Login biometrik | Masuk dengan sidik jari, wajah, atau PIN HP. Diaktifkan sendiri di menu Akun dengan memasukkan password sekali; perangkat aktif bisa dilihat dan dimatikan, maksimal 5 per akun. Admin bisa mencabutnya di menu User mobile |
| Akun | Profil, izin kamera/lokasi/notifikasi, ganti password. Lupa password tetap lewat admin klinik |

Keputusan produk:
- **Kasir tidak membuka rekam medis pasien.** Menu Pasien di kasir diganti Cek harga. Admin tetap bisa memberi akses lewat Hak Akses Menu.
- Menu mengikuti hak akses per user dan produk faskes; pintasan yang ditutup admin tidak ditampilkan.
- **Biometrik melengkapi password, tidak menggantikannya.** Data sidik jari dan wajah tetap di HP. Mengganti password mematikan login biometrik di semua HP; menonaktifkan akun juga mencabutnya. Akun Console Antrean tidak bisa memakainya.
- Data pasien tidak disimpan di HP, sehingga aplikasi perlu koneksi internet.

Batasan:
- Masih hanya di web: foto kunjungan, tanda tangan, unggah SEP/FKPP, dokumen obat, profil dan kontrak faskes, serta mengubah jadwal dokter.
- Fitur RME di luar form pemeriksaan (resep, lab, tindakan, dst.) memakai halaman web yang disesuaikan tampilannya untuk HP.
- Login biometrik jangan diaktifkan di HP bersama: siapa pun yang sidik jari, wajah, atau PIN-nya terdaftar di HP itu bisa masuk ke akun tersebut. Di iPhone, kuncinya bisa ikut tersinkron ke perangkat Apple lain dengan Apple ID yang sama.
- Foto absen hanya memastikan ada wajah, belum mencocokkan dengan wajah pegawai; HRD yang memeriksa.

Lihat [README](../README.md#aplikasi-mobile-pwa-mobile).

### HRD

Akses: role baru `hrd` (menu khusus HRD) dan role admin (grup menu **HRD**). Semua role bisa membuka **Absensi & Cuti Saya** dari menu profil bila akunnya ditautkan ke data pegawai. Semua fitur ini juga tersedia di [aplikasi mobile](#aplikasi-mobile); akun yang belum ditautkan akan ditautkan otomatis saat pertama membuka absensi di sana.

| Fitur | Tempat | Catatan |
|---|---|---|
| Dashboard HRD | HRD > Dashboard HRD | Pegawai aktif, hadir & terjadwal hari ini, cuti menunggu, STR/SIP habis dalam 60 hari |
| Data pegawai | HRD > Data Pegawai | Identitas, jabatan/unit, status kerja, tautan akun login, STR/SIP, gaji pokok, tunjangan/potongan tetap, kuota cuti. Pegawai berriwayat hanya bisa dinonaktifkan |
| Jadwal shift | HRD > Jadwal Shift | Master shift (termasuk shift malam lewat tengah malam, toleransi telat), grid bulanan klik-per-sel, isi massal per hari dalam rentang tanggal |
| Absensi mandiri | Absensi & Cuti Saya | Tombol masuk/pulang; opsional dibatasi IP jaringan klinik. Telat dihitung dari jam masuk shift + toleransi |
| Bukti absen mobile | Aplikasi mobile > Absensi; diperiksa di HRD > Absensi | Foto wajah, jarak ke klinik, dan perangkat. HRD melihat tanda untuk absen di luar area, wajah tidak terdeteksi, perangkat baru, dan satu HP dipakai beberapa pegawai. Titik klinik diambil dari pengaturan HRD atau koordinat Satu Sehat; radius bawaan 100 m. Absen dari luar area bawaannya tetap diterima, bisa diatur agar ditolak |
| Absensi (HRD) | HRD > Absensi | Daftar harian + koreksi manual (tercatat di log aktivitas), rekap bulanan (hadir, telat, izin, sakit, cuti, alpa, jam kerja, lembur) dengan unduhan PDF/Excel, pengaturan IP, kuota cuti bawaan, serta tarif lembur dan potongan |
| Koreksi absensi & lembur | HRD > Koreksi & Lembur, Absensi & Cuti Saya | Pegawai mengajukan jam yang lupa tercatat atau lembur; HRD menyetujui atau menolak. Koreksi yang disetujui mengubah absensi, lembur yang disetujui masuk rekap dan draft gaji |
| Laporan HRD | HRD > Laporan HRD | Tujuh laporan PDF (kop klinik) dan Excel: rekap absensi, rincian per tanggal, cuti, lembur, jadwal, daftar pegawai, penggajian. Pegawai bisa mengunduh rincian absensinya sendiri |
| Cuti & izin | HRD > Cuti & Izin, Absensi & Cuti Saya | Jenis: cuti tahunan, cuti khusus, izin, sakit. Persetujuan HRD; cek saldo cuti tahunan dan tanggal bentrok. Cuti yang sudah disetujui bisa dibatalkan HRD dengan alasan. Hari dihitung per hari kalender |
| Penggajian sederhana | HRD > Penggajian | Draft per bulan dari gaji pokok + komponen tetap + rekap kehadiran; ubah per pegawai; finalkan (terkunci); slip cetak, rekap PDF/Excel. Lembur, alpa, dan telat dihitung otomatis bila tarifnya diisi (bawaan tidak dihitung). Pegawai hanya melihat slip miliknya yang sudah final |

Lihat [README](../README.md#hrd).

### Indikator kepatuhan: antrean Mobile JKN

Indikator BPJS (dipantau di aplikasi Assist): persentase pasien yang mengambil antrean lewat aplikasi Mobile JKN dari total kunjungan. Target saat ini minimal 30%.

| Fitur | Tempat | Catatan |
|---|---|---|
| Indikator utama | Admin: Indikator Mobile JKN (di bawah Monitoring Antrean Online, hanya bila layanan BPJS aktif) | Persentase bulan terpilih, **merah** bila di bawah target, **hijau** bila tercapai. Bila belum tercapai: jumlah kunjungan Mobile JKN yang masih dibutuhkan |
| Rincian | Halaman yang sama | Antrean Mobile JKN, total kunjungan, daftar di loket, kunjungan peserta BPJS; tabel per hari dan per poli; tren 12 bulan (klik batang untuk membuka bulannya) |
| Atur target | Tombol Atur Target (admin, superadmin, administrator) | Target 1–100% per faskes, bawaan 30%. Pembagi: semua kunjungan rawat jalan (bawaan) atau hanya peserta BPJS. Perubahan tercatat di log aktivitas |

Aturan hitung: hanya kunjungan yang **sudah selesai dilayani** yang dihitung. Pembilang = kunjungan selesai dengan antrean dari Mobile JKN; pembagi = kunjungan rawat jalan selesai periode yang sama. Booking yang belum check-in, pasien yang belum selesai, kunjungan batal, dan rawat inap tidak dihitung. Sebelumnya semua pendaftaran non-batal ikut dihitung sehingga angka per tanggal berbeda dengan dashboard BPJS (contoh satu klinik 15 Desember: 58% di aplikasi lama, sekitar 66% bila hanya kunjungan selesai). Angka resmi tetap dari BPJS; halaman ini untuk pemantauan harian. Superadmin bisa memilih faskes.

### Validasi tanda vital

Tujuan: mencegah salah ketik tanda vital (mis. suhu 365, TD 1200/80, tinggi 1,6) masuk ke rekam medis dan klaim.

| Fitur | Tempat | Catatan |
|---|---|---|
| Batas wajar (kunci) | Semua form vital sign: registrasi poliklinik/UGD/ranap, pendaftaran & list kunjungan admisi, RME rawat jalan/inap/persalinan, pemeriksaan A/B, triase | Sistole 50–300 & diastole 20–200 mmHg (sistole > diastole), suhu 30–43 °C, nadi 20–250, respirasi 4–80 x/menit, SpO₂ 50–100 %, tinggi 30–250 cm, berat 0,5–350 kg, lingkar perut 20–250 cm |
| Alert per kolom | Saat kolom ditinggalkan | Kolom merah + pesan di bawahnya + notifikasi. Pesan menjelaskan kesalahan dan memberi saran: koma terlewat (365 → 36,5), meter → cm, gram → kg, TD terbalik, nilai 0 → kosongkan |
| Simpan ditahan | Tombol Simpan | Daftar semua kesalahan, kursor ke kolom pertama (pindah tab bila perlu). Server juga menolak nilai di luar batas |
| Keterangan tidak normal | Di bawah kolom | Nilai wajar tapi di luar normal dewasa (mis. demam, hipertensi): keterangan kuning, tetap boleh disimpan |

Catatan: kunjungan lama yang tersimpan dengan nilai tidak wajar (mis. SpO₂ 0) harus dikoreksi atau dikosongkan sebelum form disimpan ulang. Lihat [README](../README.md#validasi-tanda-vital).

### Status koneksi BPJS

Tujuan: petugas tahu lebih awal bila layanan BPJS (PCare / Antrean) sedang gangguan, sebelum transaksi pasien gagal.

| Fitur | Tempat | Catatan |
|---|---|---|
| Indikator di navbar | Semua halaman (navbar) | Label **BPJS**: hijau (normal), kuning (lambat), merah (gangguan). Klik untuk ke halaman status. Tersembunyi bila layanan BPJS dinonaktifkan (klinik umum) atau kredensial belum diisi |
| Halaman status | Admin: Pengaturan > Status Koneksi BPJS; Pendaftaran: menu sidebar | Kartu per layanan (status, waktu respons, kode, pesan, terakhir dicek), tombol **Cek Sekarang**, riwayat pengecekan + ringkasan 24 jam, tips penanganan. Refresh otomatis tiap 60 detik |
| Pengecekan | Server | PCare: referensi dokter. Antrean: referensi poli hari ini. Hasil disimpan per faskes dan dipakai ulang selama 5 menit, jadi banyak pengguna tidak menambah beban ke BPJS |
| Klasifikasi | Server | **Normal**: respons sukses (termasuk "data tidak ada"). **Lambat**: sukses tapi > 5 detik. **Gangguan**: timeout, DNS/koneksi gagal, HTTP 5xx, kredensial/signature ditolak (dengan petunjuk penyebab, mis. jam server tidak sinkron) |

Batasan: memantau ketersediaan layanan, bukan setiap transaksi. **Cek Sekarang** paling cepat sekali per 30 detik per faskes. Riwayat disimpan 30 hari.

Lihat [README](../README.md#status-koneksi-bpjs).

## Backlog

Urutan sesuai prioritas yang disarankan.

### P1 — Akreditasi & keselamatan pasien

#### 1. Persetujuan / Penolakan Tindakan Medis umum + General Consent
- **Masalah:** persetujuan tindakan baru ada untuk operasi/anestesi dan persetujuan rawat inap. Tindakan seperti jahit luka, pasang infus/kateter, injeksi berisiko, dan penolakan tindakan belum punya formulir.
- **Lingkup:** general consent saat registrasi/masuk; persetujuan dan penolakan tindakan (jenis tindakan, indikasi, risiko, alternatif, dokter yang menjelaskan, saksi); tanda tangan pasien/wali, dokter, saksi memakai TTE yang ada.
- **Pendekatan:** engine catatan (`rme_catatan`), jenis baru.
- **Selesai bila:** formulir bisa diisi dan dicetak, ikut Bundle Klaim bila diisi, penolakan tindakan tercetak terpisah.

#### 2. Observasi TTV + Early Warning Score (EWS) Rawat Inap
- **Masalah:** belum ada lembar observasi tanda vital berkala untuk perawat dan peringatan dini bila pasien memburuk.
- **Lingkup:** catat TTV per jam/shift (TD, nadi, napas, suhu, SpO₂, kesadaran, O₂ tambahan); skor EWS dihitung otomatis; peringatan bila skor tinggi; grafik tren; badge di kartu pasien.
- **Pendekatan:** engine catatan untuk input + skor; tampilan grafik tambahan.
- **Selesai bila:** skor sesuai tabel EWS, peringatan muncul, grafik tren tampil, lembar observasi tercetak.

#### 3. Cek kelengkapan RME sebelum pulang / klaim
- **Masalah:** klaim sering kembali karena dokumen belum lengkap.
- **Lingkup:** daftar dokumen wajib per jenis kunjungan (CPPT, resume, asesmen, consent, dll.) dengan status sudah/belum dan tautan ke halamannya; tampil di halaman pulang dan Bundle Klaim.
- **Selesai bila:** daftar akurat untuk poli dan rawat inap; tidak memblokir flow, hanya peringatan.

### P2 — Halaman yang sudah ada tapi menunya dinonaktifkan

#### 4. Intake–Output (balance cairan)
- File `module/admin/form_io_ranap.php` sudah ada; menunya dikomentari di `menu_rme_inap.php`.
- Cek dan perbaiki bila perlu, aktifkan menu, tambahkan ke Bundle Klaim bila diisi.

#### 5. Instruksi Dokter
- File `module/admin/instruksi.php` sudah ada; menunya dikomentari di `menu_rme_inap.php`.
- Cek dan perbaiki bila perlu, aktifkan menu.

### P3 — Tambahan

#### 6. Hasil Radiologi
- Belum ada halaman input hasil radiologi (rontgen dll.). Pola mengikuti USG terstruktur: permintaan, hasil/ekspertise, lampiran gambar, cetak, bundle.

#### 7. Peringatan alergi lintas modul
- Saat resep dibuat dan di farmasi, cocokkan obat dengan alergi pasien dan tampilkan peringatan.

#### 8. Monitoring transfusi darah & restrain
- Hanya bila klinik melakukan tindakan ini. Kandidat jenis baru di engine catatan.

### HRD — tahap berikutnya

#### 9. HRD versi mobile
- Selesai (31 Desember 2026), lihat [Aplikasi mobile](#aplikasi-mobile).
- Belum: pencocokan foto absen dengan wajah pegawai.

#### 10. Payroll lanjutan
- Potongan otomatis (alpa, telat), PPh 21, BPJS Kesehatan & Ketenagakerjaan, lembur dari jam kerja, ekspor transfer bank.

#### 11. Kunci halaman per role
- Sebagian selesai: user yang menunya dipilih admin tidak bisa membuka halaman menu lain lewat URL (lihat [Hak akses menu per user](#hak-akses-menu-per-user)).
- Belum: user dengan menu bawaan peran masih bisa membuka halaman `module/admin` mana pun lewat URL (pembatasan ada di sebagian API). Role `hrd` sebaiknya hanya bisa membuka halaman HRD.
- Belum: halaman turunan dan API mengikuti pilihan menu user.

### BPJS — tahap berikutnya

#### 12. Catat kegagalan transaksi nyata
- Selain pengecekan berkala, catat error dari transaksi PCare/Antrean yang sebenarnya (kunjungan, pendaftaran, task ID) ke riwayat status, agar gangguan pada endpoint tertentu ikut terlihat.

#### 13. Ambang & notifikasi
- Ambang "lambat" bisa diatur per layanan (saat ini 5 detik), dan notifikasi ke admin bila gangguan berlangsung lebih dari beberapa menit.

### Aplikasi mobile — tahap berikutnya

#### 14. Terbit di Play Store
- **Sudah:** APK dan AAB versi 1.0.0 (`id.medisafe.app`), ikon, gambar utama, dan 5 tangkapan layar. Aplikasi menampilkan `/mobile` yang sedang berjalan, jadi rilis mobile langsung ikut berubah tanpa unggah ulang.
- **Belum:**
  - Verifikasi domain lolos (perlu satu aturan di konfigurasi server). Sampai itu terpasang, bilah alamat browser terlihat di aplikasi.
  - Akun developer Google **organisasi** dengan nomor D-U-N-S, wajib untuk aplikasi medis.
  - Halaman kebijakan privasi publik, ditautkan di Play Store dan di dalam aplikasi.
  - Akun uji untuk reviewer Google di faskes demo, tanpa data pasien asli.
  - Formulir Health apps dan Data safety (data kesehatan, foto wajah, lokasi).
  - Sidik jari App signing key dari Play Console, ditambahkan setelah AAB pertama diunggah.
  - Cadangan kunci tanda tangan di tempat aman.
- **Selesai bila:** aplikasi bisa diunduh dari Play Store dan tampil layar penuh tanpa bilah alamat.

#### 15. Fitur yang masih hanya di web
- Foto kunjungan, tanda tangan, unggah SEP/FKPP, dokumen obat, serta profil dan kontrak faskes.

#### 16. Kunci akses di tingkat API
- Sebagian API kasir dan riwayat pasien hanya memeriksa login dan klinik, belum peran. Menu kasir sudah tidak menampilkan rekam medis, tetapi pembatasannya belum dijaga di API. Terkait butir 11.
- Tutup akses URL langsung ke folder foto absen (`uploads/absensi/`).

### Pengingat WhatsApp

#### 17. Pengingat WA otomatis
- **Lingkup:** vaksin hewan, kontrol hewan dan kecantikan, serta recall gigi, memakai gateway WhatsApp yang sudah ada dengan pilihan per klinik.
- **Status:** rancangan disepakati, belum dikerjakan. Butuh cron di server.

## Catatan rilis

- Login biometrik mobile (31 Desember 2026): sudah live. Migrasi `20261231b_login_biometrik.sql` (tabel `auth_biometrik`) sudah dijalankan di produksi.
  - Diuji secara lokal: percobaan masuk dengan data palsu (pemutaran ulang, kunci lain, situs lain) ditolak; aktivasi, login, pencabutan, dan ganti password berjalan di Chrome dengan sensor virtual. Login password web dan mobile tidak berubah.
  - Belum diuji: HP Android dan iPhone sungguhan, serta di dalam APK.
- Aplikasi Android 1.0.0 (31 Desember 2026): APK dan AAB sudah dibuat dan ditandatangani, belum terbit. Diuji di emulator sampai halaman login, dengan verifikasi domain dilewati; login, kamera, lokasi, dan notifikasi di dalam APK belum diuji. Berkas verifikasi domain sudah live, tetapi ditolak Google karena server mengirimnya dengan jenis yang salah (lihat butir 14).
- Kartu Mobile Apps Medisafe di halaman login web (31 Desember 2026): sudah live, tanpa migrasi. Kode QR sudah dicek mengarah ke alamat yang benar; pemasangan di HP sungguhan belum diuji.
- Aplikasi mobile (30–31 Desember 2026): sudah live untuk semua peran.
  - Migrasi `20261231_absensi_bukti.sql` (tabel `hrd_absensi_bukti`, `hrd_setting_lokasi`) **belum dijalankan** di produksi; tabel dibuat otomatis saat modul HRD atau absensi pertama dibuka. Pastikan folder `uploads/absensi/` di server bisa ditulis web server.
  - Diuji secara lokal di browser ukuran HP dengan akun tiap peran, database uji, dan BPJS tiruan. Setelah rilis, halaman produksi hanya dicek bisa dibuka, belum dengan login.
  - Belum diuji: HP sungguhan, printer thermal, suara panggilan, serta koneksi BPJS, PCare, dan Dinkes asli. Coba dulu di satu klinik.
  - Bila HP masih menampilkan versi lama, tutup aplikasi lalu buka lagi.
- Antrean loket per faskes (31 Desember 2026): daftar, panggil, dan selesai antrean loket kini hanya untuk faskes yang login. Sebelumnya antrean semua faskes tercampur, juga di versi web. Tanpa migrasi; diuji secara lokal.
- Kedip mata eKYC TTE lebih peka (30 Desember 2026): kedipan biasa kini cukup, tidak perlu memejam lama dan rapat. Sudah live, tanpa migrasi; belum ada hasil uji kamera di lapangan yang tercatat.
- Migrasi dijalankan berurutan dari folder `migrations/`. Status di produksi per 10 Desember 2026: semua migrasi sampai `20261210b_surat_verifikasi.sql` sudah dijalankan (termasuk `pasien_anestesi`, `pasien_operasi`, `rme_catatan`, `kiosk_token`, `surat_verifikasi`).
- Indikator Mobile JKN hanya kunjungan selesai (30 Desember 2026): pembilang dan pembagi kini hanya kunjungan yang selesai dilayani; sudah live, tanpa migrasi. Dilaporkan karena angka per tanggal berbeda dengan dashboard BPJS; data produksi dicek (hanya baca): booking belum check-in dan pendaftaran yang tidak diselesaikan ikut terhitung di rumus lama, selisih 1–20 poin per hari tergantung klinik. Diuji secara lokal. Rumus resmi BPJS belum dipastikan; perlu dicocokkan dengan angka dashboard BPJS satu faskes.
- Perbaikan collation tabel produk (30 Desember 2026): 15 tabel Klinik Hewan, Kecantikan, Gigi, dan unit jejaring Puskesmas memakai collation berbeda dengan tabel kunjungan sehingga gabungan data gagal (error 1267, dicek di produksi untuk vaksin hewan, rencana gigi, dan treatment estetika). Migrasi `20261231_kolasi_produk.sql` sudah dijalankan di produksi; aplikasi juga menyamakannya otomatis saat modul dibuka. Uji gabungan vaksin hewan–kunjungan di produksi berhasil setelah migrasi.
- Pemeriksaan Klinik Hewan digabung ke RME Hewan (29 Desember 2026): menu Pemeriksaan Umum dihapus untuk Klinik Hewan, halaman lama dialihkan ke RME Hewan, simpan RME Hewan mengisi data kunjungan, nilai awal dari pendaftaran; sudah live, tanpa migrasi. Diuji secara lokal (nilai awal, salin ke data kunjungan tanpa menimpa keluhan pendaftaran, redirect kedua tipe RME, menu, klinik umum tidak dialihkan, tampilan). Tampilan riwayat/resume/laporan dari data salinan belum dicek langsung.
- Kartu pasien hewan di RME (29 Desember 2026): kartu bersama semua halaman RME menampilkan identitas hewan & pemilik untuk Klinik Hewan; sudah live, tanpa migrasi. Diuji secara lokal (data kartu, Pemeriksaan Umum, Permintaan Farmasi, Resep Luar, Edukasi untuk hewan dan klinik umum, tampilan desktop & HP); halaman Riwayat, Laboratorium, Tindakan, Anestesi, Operasi memakai kartu yang sama tetapi belum dibuka di uji lokal.
- Pendaftaran pasien baru Klinik Hewan (29 Desember 2026): tombol Hewan baru, pencarian & kartu hewan, penjaga pasien manusia, BPJS selalu mati, tanda vital hewan; sudah live, tanpa migrasi. Diuji secara lokal (API, penjaga, halaman, klik modal di Chrome, daftar ke poli dengan berat 0,8 kg dan nadi 400, penolakan BPJS walau saklar aktif, klinik umum tidak berubah). Belum ada faskes Klinik Hewan nyata di produksi.
- Stok obat master bawaan (29 Desember 2026): stok dasar dan penerimaan pada obat master bawaan kini disalin otomatis jadi obat klinik; sudah live, tanpa migrasi. Dilaporkan dari klinik akun 036 (94 dari 255 obatnya master bawaan, tombol simpan stok awal terkunci); penyebab dicek langsung di produksi (hanya baca). Diuji secara lokal; belum dicoba simpan langsung di produksi.
- Produk & harga (26 Desember 2026): migrasi `20261228_produk_harga.sql` (tabel `produk_harga`) sudah dijalankan di produksi; belum ada paket harga, isi lewat Superadmin > Produk & Harga. Diuji secara lokal (akses, validasi harga, paket ganda, jumlah faskes per produk termasuk baris ganda dan faskes terhapus, data harga di form tagihan); tombol "Pakai harga" belum dicoba langsung di browser.
- Menu sesuai produk (26 Desember 2026): sidebar semua peran mengikuti cakupan produk faskes; sudah live, tanpa migrasi. Semua faskes produksi masih lini Klinik sehingga menunya tidak berubah. Diuji secara lokal dengan merender sidebar 6 produk × 5 peran dan satu user dengan menu pilihan; tampilan belum dicek langsung di browser.
- Perbaikan Buka faskes demo (26 Desember 2026): tombol sempat gagal di produksi ("Respon server tidak valid") karena collation tabel `produk_demo` berbeda dengan `ms_users`. Migrasi `20261230_produk_kolasi.sql` sudah dijalankan (kedua tabel kini `utf8mb4_general_ci`) dan aplikasi juga menyamakannya otomatis. Pesan error endpoint produk kini terbaca. Belum dicoba ulang langsung di produksi.
- Buka aplikasi per produk (26 Desember 2026): migrasi `20261229_produk_demo.sql` (tabel `produk_demo`) sudah dijalankan di produksi dan fitur sudah live. Belum ada faskes demo di produksi; faskes demo tiap produk baru dibuat saat superadmin pertama kali mengklik "Buka faskes demo". Diuji secara lokal untuk keenam produk: faskes demo terbentuk lengkap, pasien contoh muncul di Pemeriksaan, RME Hewan / Gigi / Estetika terbuka, penolakan akses (administrator, akun superadmin, user produk lain, user nonaktif, Rumah Sakit) dan tombol kembali berjalan. Modal dan tombolnya belum dicoba langsung di browser produksi.
- Klinik Hewan (26 Desember 2026): migrasi `20261227_klinik_hewan.sql` (tabel `hw_pemilik`, `hw_hewan`, `hw_periksa`, `hw_vaksin`, `hw_kandang`, `hw_inap`) sudah dijalankan di produksi. Belum ada faskes berproduk Klinik Hewan (39 faskes masih `klinik`); aktifkan lewat Data Faskes. Diuji secara lokal (validasi, nomor RM hewan, sinkron telepon pemilik, pencarian pendaftaran, pemeriksaan, vaksin & pengingat, check-in/check-out dengan tagihan, kandang terisi, kunjungan lunas/batal, hapus, cetak); skema `ms_patient` di uji lokal adalah tiruan, jadi pembuatan hewan baru perlu dicoba sekali di produksi. Belum diuji oleh klinik hewan sungguhan.
- Klinik Kecantikan (25 Desember 2026): migrasi `20261226_klinik_kecantikan.sql` (tabel `est_paket`, `est_paket_pasien`, `est_sesi`, `est_treatment`, `est_foto`) sudah dijalankan di produksi. Belum ada faskes berproduk Klinik Kecantikan (39 faskes masih `klinik`); aktifkan lewat Data Faskes. Pastikan folder `uploads/estetika/` di server bisa ditulis web server. Diuji secara lokal (validasi, jual/pakai/batal paket, kadaluarsa, habis, unggah dan akses foto lintas pasien/faskes, kunjungan batal, rekap terapis, cetak); belum diuji di HP dan oleh klinik kecantikan sungguhan.
- Puskesmas (25 Desember 2026): migrasi `20261225c_puskesmas.sql` (tabel `pkm_jejaring`) sudah dijalankan di produksi. Belum ada faskes berproduk Puskesmas (39 faskes masih `klinik`); aktifkan lewat Data Faskes. Faskes lama yang diganti ke Puskesmas tidak dibuatkan poli otomatis. LB1 diuji secara lokal dengan data buatan yang dihitung manual (neonatus, kasus lama dari awal tahun, kasus tahun lalu jadi baru, diagnosis sekunder, data pasien tidak lengkap, kunjungan batal, filter induk/Pustu); belum dicocokkan dengan LB1 manual puskesmas sungguhan.
- Klinik Gigi & RME Gigi (25 Desember 2026): migrasi `20261225b_rme_gigi.sql` (tabel `gigi_status`, `gigi_pemeriksaan`, `gigi_rencana`) sudah dijalankan di produksi. Belum ada faskes berproduk Klinik Gigi (39 faskes masih `klinik`); aktifkan lewat Data Faskes. Diuji secara lokal (validasi, odontogram dua kunjungan, DMF, rencana → tagihan, cetak, interaksi di browser headless); belum diuji di HP dan oleh dokter gigi di lapangan.
  - Celah lama yang ditemukan, belum diperbaiki: `module/admin/print/get_sp_gigi.php` menyisipkan parameter `no` dan `rm` langsung ke query SQL.
- WA Blast & Watzap (25 Desember 2026): migrasi `20261225_wa_blast.sql` (tabel `wa_blast`, `wa_blast_target`) sudah dijalankan di produksi. Gateway WhatsApp di produksi belum diisi (masih bawaan Fonnte tanpa token): isi di WA Blast > Pengaturan Gateway lalu kirim tes ke nomor sendiri. Watzap butuh paket Plus/Premium untuk REST API. Diuji secara lokal dengan server tiruan Fonnte dan Watzap; belum diuji ke API asli. Pastikan nomor PIC terisi di Data Faskes.
- Praktik mandiri dokter (24 Desember 2026): migrasi `20261224b_lini_produk.sql` (kolom `setting_clinic.lini_produk`) sudah dijalankan di produksi; 39 faskes lama terisi `klinik`, jadi menunya tidak berubah. Diuji secara lokal; belum diuji login lewat form dan alur pemeriksaan lengkap oleh akun praktik.
  - Nomor `id_customer` faskes baru kini dihitung dari angka terbesar + 1 (kolomnya VARCHAR, jadi dibandingkan sebagai angka). Cara lama (jumlah baris + 1) bisa memakai ulang nomor setelah faskes dihapus.
  - Ditemukan 3 nomor faskes ganda lama di `setting_clinic` (idc 34: id 24 & 54; idc 36: id 46 & 56; idc 38: id 53 & 58). Faskes dengan nomor sama berbagi data. Belum diperbaiki; perlu dicek mana yang asli.
- Deteksi kedip eKYC TTE (24 Desember 2026): tanpa migrasi. Kedip dinilai relatif terhadap mata terbuka orang itu sendiri, bukan ambang tetap, dan frame diambil lebih cepat selama langkah kedip. Diuji dengan nilai simulasi (kedip normal, mata sipit, berkacamata, tanpa kedip); belum diuji dengan kamera di lapangan.
- Surat yang sudah dibagikan tetap memakai QR lama (tampilan ringkas); QR baru berlaku setelah surat dicetak ulang.
- Perbaikan cetakan keenam surat (11 Desember 2026) tidak butuh migrasi; berlaku untuk surat lama saat dicetak ulang. Isi kota di halaman Setting Faskes (`module/admin/setting_faskes`) agar kota muncul di tanda tangan.
- Koreksi absensi, lembur, dan laporan HRD (1 Januari 2027): migrasi `20270101_hrd_pengajuan.sql` (tabel `hrd_pengajuan`, `hrd_setting_gaji`) sudah dijalankan di produksi; tabel juga dibuat otomatis saat modul HRD atau absensi pertama dibuka.
- HRD (11 Desember 2026): migrasi `20261211_hrd.sql` (9 tabel `hrd_*`) sudah dijalankan di produksi; tabel juga dibuat otomatis saat modul pertama dibuka. Mulai dengan membuat user role HRD, isi Data Pegawai + tautkan akun login, lalu buat master shift dan jadwal. Sebelum mengaktifkan batas IP absen, cek "IP Anda sekarang" di HRD > Absensi > Pengaturan dari jaringan klinik (di balik proxy publik IP yang terbaca bisa salah).
- Pembayaran online tagihan langganan (24 Desember 2026): migrasi `20261224_payment_gateway.sql` (tabel `pg_transaksi`) sudah dijalankan di produksi; pengaturan disimpan di `kk_setting`. Gateway masih nonaktif sampai superadmin memilihnya. Diuji secara lokal dengan server tiruan Xendit dan Midtrans; belum diuji ke API asli. Mulai dengan mode Sandbox, daftarkan URL webhook di dashboard gateway, coba satu pembayaran, baru pindah ke Production. Notification URL Midtrans berlaku untuk satu akun, jadi jangan dipakai bersama aplikasi lain.
- Tab Dokumen, tab Rujukan, dan Laporan Rujukan (24 Desember 2026): tanpa migrasi. Laporan Rujukan bisa dipilih di Hak Akses Menu. Semua diuji secara lokal dengan data contoh, belum dicocokkan dengan data nyata di produksi:
  - KTP, KK, dan Kartu BPJS yang diunggah per kunjungan hanya dikenali bila judulnya memuat kata seperti "KTP", "KK", "Kartu Keluarga", "BPJS", atau "KIS". Judul lain tetap tampil di daftar berkas sebagai "Lainnya".
  - Surat Pernyataan Peserta dan Persetujuan Opname hanya tampil bila tanda tangannya tersimpan di kunjungan. SPP dan Surat Rujukan hanya tampil bila kunjungan punya data PCare.
  - Belum dicek di produksi: tombol cetak SPP, Surat Rujukan, Surat Pernyataan Peserta, dan Persetujuan Opname.
- Hapus semua jadwal satu baris (21 Desember 2026): tanpa migrasi. Jadwal yang dihapus tidak bisa dikembalikan. Bila dokter pindah poli, hapus baris merah di poli lama lalu buat jadwal di poli baru; tanpa itu dokter tidak tampil di registrasi poliklinik.
- Hak akses menu per user (19 Desember 2026): migrasi `20261219c_akses_menu_user.sql` (kolom `ms_users.akses_menu`) sudah ada di produksi. Semua user lama tetap memakai menu bawaan peran. Diuji secara lokal: simpan, sidebar, dan penolakan URL. Belum diuji: transaksi lintas peran (mis. perawat memproses pembayaran); coba dulu dengan satu akun.
- Racikan Anak (19 Desember 2026): migrasi `20261219_racikan_anak.sql` (kolom `rck_anak`) dan `20261219b_racikan_anak_setting.sql` (`setting_clinic.racikan_anak`) sudah dijalankan di produksi; semua klinik nonaktif sampai admin mengaktifkannya. Sebelum dipakai ke pasien, hasil hitung sebaiknya dicocokkan dulu oleh dokter atau apoteker. Belum diuji: pengiriman ke PCare, dan membuka racikan anak lama saat fitur dinonaktifkan.
- Tampilan tab RME dan tab lain (19 Desember 2026): tanpa migrasi. Belum dicek di semua halaman dengan data pasien nyata.
- Jadwal dokter & poli klinik umum, aturan hapus dokter, penanda rawat inap di farmasi, sub spesialis otomatis, dan Satu Sehat ID dokter (17–19 Desember 2026), semuanya tanpa migrasi:
  - Klinik umum: isi poli dan data dokter dulu, baru buat jadwalnya. Dokter tanpa jadwal tidak tampil di registrasi poliklinik.
  - Satu Sehat ID yang dulu diketik manual tidak tampil lagi (datanya tidak dihapus); ambil ID lewat Integrasi Satu Sehat.
  - Diuji secara lokal dengan data contoh. Belum diuji: jadwal klinik umum di kiosk, sinkron jadwal BPJS, dan sub spesialis dengan data PCare asli.
- Lebar kertas struk thermal (15 Desember 2026): migrasi `20261216_lebar_struk.sql` (kolom `setting_clinic.lebar_struk`) sudah dijalankan di produksi; semua faskes terisi 80 mm sampai admin memilih 75 mm. Belum diuji di printer thermal asli.
- Diagnosa di surat rawat inap (15 Desember 2026), tanpa migrasi:
  - Surat Perintah Rawat Inap (juga di Bundle Klaim) memakai **diagnosa masuk** kunjungan. Sebelumnya mendahulukan diagnosa kiriman PCare, yang bisa berbeda.
  - Surat Keterangan Rawat Inap memakai **diagnosa utama** dari resume medis; bila belum ada, diagnosa masuk, lalu diagnosa PCare. Halaman verifikasi QR menampilkan diagnosa yang sama.
  - Cetakan ulang dan halaman QR mengikuti resume terbaru, jadi surat yang sudah dibagikan dengan diagnosa lama sebaiknya dicetak ulang. Daftar dan form surat masih menampilkan diagnosa yang tersimpan saat surat dibuat.
- Resume Medis v2 (15 Desember 2026): diagnosa masuk di cetakan kini diambil dari diagnosa kunjungan; sebelumnya tercetak sama dengan diagnosa utama setelah resume disimpan, dan kosong bila resume belum diisi. No. RM juga tidak lagi kosong untuk pasien tanpa data triase. Data tersimpan tidak berubah: resume lama cukup dicetak ulang. Tanpa migrasi.
- Indikator Mobile JKN (14 Desember 2026): migrasi `20261215_kepatuhan_target.sql` (tabel `kepatuhan_target`) sudah dijalankan di produksi. Target bawaan 30% berlaku sampai admin faskes mengubahnya.
- Bundle Klaim v2 (14 Desember 2026): tanggal keluar di sampul kini diambil dari resume medis (tanggal + jam pulang), sama dengan cetakan resume v2; bila resume belum diisi, memakai tanggal keluar kunjungan. Sebelumnya kosong bila status pulang ranap belum diproses. Tanpa migrasi.
- Validasi tanda vital (14 Desember 2026): tanpa migrasi. Batas suhu atas diseragamkan menjadi 43 °C (sebelumnya 45 °C di vital sign registrasi).
- Status koneksi BPJS (14 Desember 2026): migrasi `20261214_bpjs_status.sql` (tabel `bpjs_status`, `bpjs_status_log`) sudah dijalankan di produksi; tabel juga dibuat otomatis saat pertama dipakai. Indikator hanya muncul bila layanan BPJS aktif dan kredensial PCare/Antrean sudah diisi di Setting BPJS.
- Kiosk: login sekali dengan akun console di perangkat kiosk, lalu jadikan `/module/admisi/counter-ticket` halaman awal browser. Jangan pakai mode incognito / pembersih cookie. Untuk suara, pakai Chrome dan pastikan suara Bahasa Indonesia terpasang.
- Server: `$public_pages` di `database/connect.php` harus berisi `'verifikasi-tte.php'` dan `'fingerspot-sdk.php'`.
