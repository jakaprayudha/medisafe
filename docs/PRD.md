# PRD — Pengembangan RME Medisafe

Dokumen ini mencatat fitur RME yang sudah selesai dan yang direncanakan berikutnya.
Perbarui setiap kali fitur dikerjakan, selesai, atau prioritasnya berubah.

Terakhir diperbarui: 8 Desember 2026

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

## Catatan rilis

- Migrasi dijalankan berurutan dari folder `migrations/`.
- Server: `$public_pages` di `database/connect.php` harus berisi `'verifikasi-tte.php'` dan `'fingerspot-sdk.php'`.
