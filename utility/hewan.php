<?php
/**
 * Produk Klinik Hewan (setting_clinic.lini_produk = 'hewan') — lihat utility/liniProduk.php.
 *
 * Model data: setiap hewan adalah satu baris ms_patient (nama hewan, jenis kelamin Laki-laki = jantan / Perempuan = betina,
 * tanggal lahir, nomor RM, telepon & alamat disalin dari pemilik) supaya pendaftaran, antrean, kasir, farmasi, dan laporan
 * tetap jalan tanpa diubah. Data khusus hewan disimpan di tabel hw_*:
 *  - hw_pemilik  : pemilik hewan (satu pemilik banyak hewan). module/admin/hw_pasien.
 *  - hw_hewan    : signalement per id_patient (spesies, ras, warna, steril, microchip, alergi, status hidup/meninggal).
 *  - hw_periksa  : RME Hewan per kunjungan (berat, suhu, nadi, napas, CRT, mukosa, hidrasi, BCS, anamnesis, ..., prognosis).
 *  - hw_vaksin   : vaksinasi per kunjungan + jadwal berikutnya (pengingat vaksin, module/admin/hw_vaksin).
 *  - hw_kandang  : master kandang (tarif per malam).
 *  - hw_inap     : penitipan / rawat inap hewan. Check-in dari RME Hewan pada sebuah kunjungan, check-out menambah
 *                  1 baris tagihan (pasien_billing, kategori Lainnya) di kunjungan itu: tarif × jumlah malam.
 * NIK/BPJS hewan selalu kosong, jadi hewan tidak pernah dikirim ke Satu Sehat atau BPJS (keduanya butuh NIK / no. kartu).
 * Halaman: module/admin/rme_hewan.php (API controller/visit/rmeHewanController.php), hw_pasien.php, hw_vaksin.php
 * (API controller/master/hwPasienController.php), hw_penitipan.php (API controller/master/hwPenitipanController.php),
 * cetak module/admin/print/formulir_rme_hewan.php.
 */

const HW_SPESIES = ['Kucing', 'Anjing', 'Kelinci', 'Hamster', 'Marmut', 'Burung', 'Reptil', 'Ikan', 'Musang', 'Kambing', 'Domba', 'Sapi', 'Kuda', 'Lainnya'];
/** Nilai normal (dewasa) untuk petunjuk di form: [suhu min, suhu max, nadi min, nadi max, napas min, napas max]. */
const HW_NORMAL = [
   'Kucing' => [38.0, 39.2, 140, 220, 20, 30],
   'Anjing' => [37.5, 39.2, 60, 140, 10, 30],
   'Kelinci' => [38.5, 40.0, 130, 325, 30, 60],
   'Hamster' => [37.0, 38.0, 250, 500, 35, 135],
   'Marmut' => [37.2, 39.5, 230, 380, 42, 104],
   'Burung' => [40.0, 42.0, 150, 350, 15, 45],
   'Kambing' => [38.5, 39.7, 70, 90, 12, 20],
   'Domba' => [38.5, 39.9, 70, 80, 12, 20],
   'Sapi' => [38.0, 39.3, 40, 80, 10, 30],
   'Kuda' => [37.5, 38.5, 28, 44, 10, 24],
];
/** Saran nama vaksin per spesies (isian tetap bebas). */
const HW_VAKSIN = [
   'Kucing' => ['Tricat (F3)', 'Tetracat (F4)', 'Rabies', 'FeLV'],
   'Anjing' => ['Puppy DP', 'DHPPi', 'DHPPi + Lepto (DHPPiL)', 'Rabies', 'Kennel cough (Bordetella)'],
   'Kelinci' => ['RHD', 'Myxomatosis'],
   'Kambing' => ['Antraks', 'Septicemia Epizootica (SE)', 'Orf'],
   'Sapi' => ['Antraks', 'Septicemia Epizootica (SE)', 'PMK', 'Brucellosis', 'LSD'],
   'Domba' => ['Antraks', 'Septicemia Epizootica (SE)'],
   'Kuda' => ['Tetanus', 'Influenza kuda'],
];
const HW_MUKOSA = ['Pink normal', 'Pucat', 'Ikterik (kuning)', 'Sianosis (kebiruan)', 'Hiperemi (merah)'];
const HW_HIDRASI = ['Normal', 'Dehidrasi ringan (±5%)', 'Dehidrasi sedang (6–8%)', 'Dehidrasi berat (≥10%)'];
const HW_PROGNOSIS = ['Fausta', 'Dubius', 'Infausta'];
/** Batas angka pemeriksaan: [label, min, max]. */
const HW_ANGKA = ['berat' => ['Berat badan (kg)', 0.01, 2000], 'suhu' => ['Suhu (°C)', 30, 45], 'nadi' => ['Nadi (x/menit)', 10, 600],
   'napas' => ['Napas (x/menit)', 2, 250], 'crt' => ['CRT (detik)', 0, 10], 'bcs' => ['BCS (1–9)', 1, 9]];
const HW_TEKS = ['anamnesis' => ['Anamnesis', 2000], 'pemeriksaan' => ['Pemeriksaan fisik', 2000], 'diagnosis' => ['Diagnosis', 500],
   'diagnosis_banding' => ['Diagnosis banding', 500], 'tindakan' => ['Tindakan', 1000], 'terapi' => ['Terapi / resep', 1000], 'saran' => ['Saran untuk pemilik', 1000]];
const HW_INAP_JENIS = ['penitipan' => 'Penitipan', 'rawat_inap' => 'Rawat inap'];
const HW_UKURAN = ['Kecil', 'Sedang', 'Besar', 'Isolasi'];
const HW_KATEGORI_BILLING = 'Lainnya';   // kategori pasien_billing yang dikenal kasir (BL_KATEGORI)

function hwSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   foreach (hwDdl() as $sql) $k->query($sql);
   require_once __DIR__ . '/kolasi.php';
   kolasiSamakan($k, ['hw_pemilik', 'hw_hewan', 'hw_periksa', 'hw_vaksin', 'hw_kandang', 'hw_inap']);
   $siap = true;
}

/** DDL tabel (dipakai juga migrations/20261227_klinik_hewan.sql). */
function hwDdl(): array
{
   return [
      "CREATE TABLE IF NOT EXISTS hw_pemilik (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         nama VARCHAR(100) NOT NULL,
         telepon VARCHAR(20) NOT NULL,
         alamat VARCHAR(255) NULL,
         nik VARCHAR(16) NULL,
         email VARCHAR(100) NULL,
         catatan VARCHAR(255) NULL,
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_hp_cust (id_customer, nama),
         KEY idx_hp_telp (id_customer, telepon)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hw_hewan (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         id_pemilik INT NOT NULL,
         spesies VARCHAR(30) NOT NULL,
         ras VARCHAR(100) NULL,
         warna VARCHAR(50) NULL,
         steril TINYINT(1) NULL,
         microchip VARCHAR(30) NULL,
         tanda_khusus VARCHAR(255) NULL,
         alergi VARCHAR(255) NULL,
         status VARCHAR(10) NOT NULL DEFAULT 'hidup',
         tgl_meninggal DATE NULL,
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         UNIQUE KEY uq_hh_pasien (id_customer, id_patient),
         KEY idx_hh_pemilik (id_customer, id_pemilik)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hw_periksa (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         visit_ID VARCHAR(40) NOT NULL,
         data TEXT NOT NULL,
         berat DECIMAL(8,2) NULL,
         dokter VARCHAR(100) NULL,
         diubah_oleh VARCHAR(100) NULL,
         updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
         UNIQUE KEY uq_hpr_visit (id_customer, visit_ID),
         KEY idx_hpr_pasien (id_customer, id_patient)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hw_vaksin (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         visit_ID VARCHAR(40) NOT NULL,
         vaksin VARCHAR(100) NOT NULL,
         batch VARCHAR(50) NULL,
         tanggal DATE NOT NULL,
         berikutnya DATE NULL,
         dokter VARCHAR(100) NULL,
         catatan VARCHAR(255) NULL,
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_hv_pasien (id_customer, id_patient),
         KEY idx_hv_jadwal (id_customer, berikutnya)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hw_kandang (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         nama VARCHAR(50) NOT NULL,
         ukuran VARCHAR(10) NOT NULL DEFAULT 'Sedang',
         tarif_malam INT NOT NULL DEFAULT 0,
         keterangan VARCHAR(255) NULL,
         aktif TINYINT(1) NOT NULL DEFAULT 1,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_hk_cust (id_customer, aktif)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS hw_inap (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         id_kandang INT NOT NULL,
         visit_ID VARCHAR(40) NOT NULL,
         jenis VARCHAR(12) NOT NULL DEFAULT 'penitipan',
         masuk DATETIME NOT NULL,
         rencana_keluar DATE NULL,
         keluar DATETIME NULL,
         tarif_malam INT NOT NULL DEFAULT 0,
         malam INT NULL,
         id_billing INT NULL,
         catatan VARCHAR(500) NULL,
         status VARCHAR(10) NOT NULL DEFAULT 'inap',
         dibuat_oleh VARCHAR(100) NULL,
         keluar_oleh VARCHAR(100) NULL,
         KEY idx_hi_status (id_customer, status),
         KEY idx_hi_pasien (id_customer, id_patient),
         KEY idx_hi_kandang (id_customer, id_kandang, status)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
   ];
}

function hwQ(mysqli $k, string $sql, string $t = '', array $a = []): array
{
   $st = $k->prepare($sql);
   if ($t !== '') $st->bind_param($t, ...$a);
   $st->execute();
   $r = $st->get_result();
   $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $rows;
}

function hwExec(mysqli $k, string $sql, string $t, array $a): int
{
   $st = $k->prepare($sql);
   $st->bind_param($t, ...$a);
   $st->execute();
   $n = $st->affected_rows;
   $st->close();
   return $n;
}

function hwTeks($v, int $maks): string
{
   return mb_substr(trim(str_replace("\0", '', (string) ($v ?? ''))), 0, $maks);
}

function hwTanggal($v, string $label, bool $wajib = false): ?string
{
   $v = trim((string) ($v ?? ''));
   if ($v === '') {
      if ($wajib) throw new RuntimeException("$label wajib diisi.");
      return null;
   }
   $d = DateTime::createFromFormat('!Y-m-d', $v);
   if (!$d || $d->format('Y-m-d') !== $v) throw new RuntimeException("$label tidak valid.");
   return $v;
}

/** Nomor HP Indonesia -> 08xxxxxxxx (8–15 digit). '' bila kosong. */
function hwTelepon($v): string
{
   $d = preg_replace('/\D/', '', (string) ($v ?? ''));
   if ($d === '') return '';
   if (str_starts_with($d, '62')) $d = '0' . substr($d, 2);
   elseif (str_starts_with($d, '8')) $d = '0' . $d;
   if (strlen($d) < 8 || strlen($d) > 15) throw new RuntimeException('Nomor telepon pemilik tidak valid.');
   return $d;
}

/** Umur dari tanggal lahir per tanggal tertentu, mis. "2 th 3 bl" / "5 bl" / "12 hr". */
function hwUmur(?string $lahir, ?string $per = null): string
{
   if (!$lahir || !preg_match('/^\d{4}-\d{2}-\d{2}/', $lahir)) return '-';
   try {
      $a = new DateTime(substr($lahir, 0, 10));
      $b = new DateTime($per ? substr($per, 0, 10) : 'today');
   } catch (Throwable $e) {
      return '-';
   }
   if ($a > $b) return '-';
   $d = $a->diff($b);
   if ($d->y > 0) return $d->y . ' th' . ($d->m ? ' ' . $d->m . ' bl' : '');
   if ($d->m > 0) return $d->m . ' bl';
   return $d->d . ' hr';
}

/** Kunjungan milik faskes -> [id_patient, visit_date, status_bayar, visit_status] atau null. */
function hwKunjungan(mysqli $k, string $visit, int $idc): ?array
{
   $r = hwQ($k, "SELECT id_patient, visit_date, status_bayar, visit_status FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1", 'si', [$visit, $idc])[0] ?? null;
   return $r && (string) $r['id_patient'] !== '' ? $r : null;
}

/* ------------------------------------------------------------ pemilik & hewan ------------------------------------------------------------ */

function hwPemilikAmbil(mysqli $k, int $idc, int $id): ?array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT * FROM hw_pemilik WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
}

function hwPemilikSimpan(mysqli $k, int $idc, array $in, string $oleh): int
{
   hwSiapkan($k);
   $id = (int) ($in['id'] ?? 0);
   $nama = hwTeks($in['nama'] ?? '', 100);
   $telp = hwTelepon($in['telepon'] ?? '');
   $alamat = hwTeks($in['alamat'] ?? '', 255);
   $nik = preg_replace('/\D/', '', (string) ($in['nik'] ?? ''));
   $email = hwTeks($in['email'] ?? '', 100);
   $cat = hwTeks($in['catatan'] ?? '', 255);
   if ($nama === '') throw new RuntimeException('Nama pemilik wajib diisi.');
   if ($telp === '') throw new RuntimeException('Nomor telepon pemilik wajib diisi (untuk pengingat vaksin & kontrol).');
   if ($nik !== '' && strlen($nik) !== 16) throw new RuntimeException('NIK pemilik harus 16 digit (boleh dikosongkan).');
   if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Email pemilik tidak valid.');
   $nikDb = $nik !== '' ? $nik : null;
   $k->begin_transaction();
   try {
      if ($id > 0) {
         if (!hwPemilikAmbil($k, $idc, $id)) throw new RuntimeException('Pemilik tidak ditemukan.');
         hwExec($k, "UPDATE hw_pemilik SET nama = ?, telepon = ?, alamat = ?, nik = ?, email = ?, catatan = ? WHERE id = ? AND id_customer = ?",
            'ssssssii', [$nama, $telp, $alamat, $nikDb, $email, $cat, $id, $idc]);
         // telepon & alamat hewan (ms_patient) mengikuti pemilik — dipakai tampilan pasien & WhatsApp yang sudah ada
         hwExec($k, "UPDATE ms_patient p JOIN hw_hewan h ON h.id_patient = p.id_patient AND h.id_customer = ?
            SET p.patient_phone = ?, p.patient_address = ? WHERE h.id_pemilik = ? AND p.id_customer = ?", 'issii', [$idc, $telp, $alamat, $id, $idc]);
      } else {
         hwExec($k, "INSERT INTO hw_pemilik (id_customer, nama, telepon, alamat, nik, email, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            'isssssss', [$idc, $nama, $telp, $alamat, $nikDb, $email, $cat, $oleh]);
         $id = (int) $k->insert_id;
      }
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return $id;
}

/** Hapus pemilik hanya bila tidak punya hewan. */
function hwPemilikHapus(mysqli $k, int $idc, int $id): array
{
   $p = hwPemilikAmbil($k, $idc, $id);
   if (!$p) throw new RuntimeException('Pemilik tidak ditemukan.');
   $n = (int) (hwQ($k, "SELECT COUNT(*) n FROM hw_hewan WHERE id_pemilik = ? AND id_customer = ?", 'ii', [$id, $idc])[0]['n'] ?? 0);
   if ($n) throw new RuntimeException("Pemilik masih punya $n hewan. Pindahkan atau hapus hewannya dulu.");
   hwExec($k, "DELETE FROM hw_pemilik WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
   return $p;
}

/** Data hewan lengkap (ms_patient + hw_hewan + pemilik) atau null. */
function hwHewanAmbil(mysqli $k, int $idc, string $pasien): ?array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT h.*, p.patient_name AS nama, p.nomor_rm, p.patient_gender, p.patient_datebirth,
         o.nama AS pemilik, o.telepon AS pemilik_telepon, o.alamat AS pemilik_alamat
      FROM hw_hewan h JOIN ms_patient p ON p.id_patient = h.id_patient AND p.id_customer = h.id_customer
      JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE h.id_customer = ? AND h.id_patient = ? LIMIT 1", 'is', [$idc, $pasien])[0] ?? null;
}

function hwBersihkanHewan(mysqli $k, int $idc, array $in): array
{
   $d = [];
   $d['nama'] = hwTeks($in['nama'] ?? '', 100);
   if ($d['nama'] === '') throw new RuntimeException('Nama hewan wajib diisi.');
   $d['id_pemilik'] = (int) ($in['id_pemilik'] ?? 0);
   if (!hwPemilikAmbil($k, $idc, $d['id_pemilik'])) throw new RuntimeException('Pemilik tidak ditemukan.');
   $d['spesies'] = trim((string) ($in['spesies'] ?? ''));
   if (!in_array($d['spesies'], HW_SPESIES, true)) throw new RuntimeException('Spesies tidak valid.');
   $jk = strtoupper(substr(trim((string) ($in['jk'] ?? '')), 0, 1));
   if (!in_array($jk, ['J', 'B'], true)) throw new RuntimeException('Pilih jenis kelamin hewan (jantan / betina).');
   $d['gender'] = $jk === 'J' ? 'Laki-laki' : 'Perempuan';
   $lahir = hwTanggal($in['tgl_lahir'] ?? '', 'Tanggal lahir');
   if ($lahir === null) {
      // perkiraan umur (tahun + bulan) bila tanggal lahir tidak diketahui
      $th = filter_var(($in['umur_tahun'] ?? '') === '' ? 0 : $in['umur_tahun'], FILTER_VALIDATE_INT);
      $bl = filter_var(($in['umur_bulan'] ?? '') === '' ? 0 : $in['umur_bulan'], FILTER_VALIDATE_INT);
      if ($th === false || $bl === false || $th < 0 || $th > 60 || $bl < 0 || $bl > 11) throw new RuntimeException('Perkiraan umur tidak valid (tahun 0–60, bulan 0–11).');
      if ($th === 0 && $bl === 0) throw new RuntimeException('Isi tanggal lahir atau perkiraan umur hewan.');
      $lahir = date('Y-m-d', strtotime("-$th years -$bl months"));
   }
   if ($lahir > date('Y-m-d')) throw new RuntimeException('Tanggal lahir tidak boleh di masa depan.');
   if ($lahir < date('Y-m-d', strtotime('-60 years'))) throw new RuntimeException('Tanggal lahir terlalu lama.');
   $d['lahir'] = $lahir;
   $d['ras'] = hwTeks($in['ras'] ?? '', 100);
   $d['warna'] = hwTeks($in['warna'] ?? '', 50);
   $st = (string) ($in['steril'] ?? '');
   $d['steril'] = $st === '1' ? 1 : ($st === '0' ? 0 : null);
   $d['microchip'] = hwTeks($in['microchip'] ?? '', 30);
   if ($d['microchip'] !== '' && !preg_match('/^[A-Za-z0-9\-]+$/', $d['microchip'])) throw new RuntimeException('Nomor microchip hanya huruf, angka, dan tanda minus.');
   $d['tanda_khusus'] = hwTeks($in['tanda_khusus'] ?? '', 255);
   $d['alergi'] = hwTeks($in['alergi'] ?? '', 255);
   $d['status'] = ($in['status'] ?? 'hidup') === 'meninggal' ? 'meninggal' : 'hidup';
   $d['tgl_meninggal'] = $d['status'] === 'meninggal' ? (hwTanggal($in['tgl_meninggal'] ?? '', 'Tanggal meninggal') ?? date('Y-m-d')) : null;
   if ($d['tgl_meninggal'] !== null && ($d['tgl_meninggal'] > date('Y-m-d') || $d['tgl_meninggal'] < $lahir)) throw new RuntimeException('Tanggal meninggal tidak valid.');
   return $d;
}

/** Tambah / ubah hewan. Hewan baru = pasien baru (nomor RM berikutnya, sama dengan controller/master/patientContrroller.php). */
function hwHewanSimpan(mysqli $k, int $idc, array $in, string $oleh): array
{
   hwSiapkan($k);
   $pasien = trim((string) ($in['id_patient'] ?? ''));
   $d = hwBersihkanHewan($k, $idc, $in);
   $o = hwPemilikAmbil($k, $idc, $d['id_pemilik']);
   if ($d['microchip'] !== '' && hwQ($k, "SELECT 1 x FROM hw_hewan WHERE id_customer = ? AND microchip = ? AND id_patient <> ? LIMIT 1", 'iss', [$idc, $d['microchip'], $pasien])) {
      throw new RuntimeException('Nomor microchip sudah dipakai hewan lain.');
   }
   $lama = $pasien !== '' ? hwHewanAmbil($k, $idc, $pasien) : null;
   if ($pasien !== '' && !$lama) throw new RuntimeException('Hewan tidak ditemukan.');
   $k->begin_transaction();
   try {
      $nomorRM = $lama['nomor_rm'] ?? null;
      if (!$lama) {
         $row = hwQ($k, "SELECT nomor_rm_end FROM setting_clinic WHERE id_customer = ? LIMIT 1 FOR UPDATE", 's', [(string) $idc])[0] ?? null;
         if (!$row) throw new RuntimeException('Pengaturan klinik belum ada. Hubungi admin MediSafe.');
         $baru = (int) $row['nomor_rm_end'] + 1;
         $nomorRM = str_pad((string) $baru, 6, '0', STR_PAD_LEFT);
         do {
            $nomor = 'PCT-' . strtoupper(bin2hex(random_bytes(4)));
            $ada = (bool) hwQ($k, "SELECT 1 x FROM ms_patient WHERE patient_number = ? LIMIT 1", 's', [$nomor]);
         } while ($ada);
         hwExec($k, "UPDATE setting_clinic SET nomor_rm_end = ? WHERE id_customer = ?", 'is', [$baru, (string) $idc]);
         hwExec($k, "INSERT INTO ms_patient (patient_number, nomor_rm, id_customer, patient_name, patient_gender, patient_datebirth, patient_phone, patient_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)", 'ssisssss', [$nomor, $nomorRM, $idc, $d['nama'], $d['gender'], $d['lahir'], $o['telepon'], (string) $o['alamat']]);
         $pasien = (string) $k->insert_id;
         if ($pasien === '' || $pasien === '0') throw new RuntimeException('Gagal membuat nomor pasien.');
         hwExec($k, "INSERT INTO hw_hewan (id_customer, id_patient, id_pemilik, spesies, ras, warna, steril, microchip, tanda_khusus, alergi, status, tgl_meninggal, dibuat_oleh)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 'isisssissssss',
            [$idc, $pasien, $d['id_pemilik'], $d['spesies'], $d['ras'], $d['warna'], $d['steril'], $d['microchip'], $d['tanda_khusus'], $d['alergi'], $d['status'], $d['tgl_meninggal'], $oleh]);
      } else {
         hwExec($k, "UPDATE ms_patient SET patient_name = ?, patient_gender = ?, patient_datebirth = ?, patient_phone = ?, patient_address = ? WHERE id_patient = ? AND id_customer = ?",
            'ssssssi', [$d['nama'], $d['gender'], $d['lahir'], $o['telepon'], (string) $o['alamat'], $pasien, $idc]);
         hwExec($k, "UPDATE hw_hewan SET id_pemilik = ?, spesies = ?, ras = ?, warna = ?, steril = ?, microchip = ?, tanda_khusus = ?, alergi = ?, status = ?, tgl_meninggal = ?
            WHERE id_patient = ? AND id_customer = ?", 'isssissssssi',
            [$d['id_pemilik'], $d['spesies'], $d['ras'], $d['warna'], $d['steril'], $d['microchip'], $d['tanda_khusus'], $d['alergi'], $d['status'], $d['tgl_meninggal'], $pasien, $idc]);
      }
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return ['id_patient' => $pasien, 'nomor_rm' => $nomorRM, 'baru' => !$lama, 'lama' => $lama, 'data' => $d];
}

/** Hapus hewan hanya bila belum pernah berkunjung; selain itu ubah status (mis. meninggal). */
function hwHewanHapus(mysqli $k, int $idc, string $pasien): array
{
   $h = hwHewanAmbil($k, $idc, $pasien);
   if (!$h) throw new RuntimeException('Hewan tidak ditemukan.');
   $n = (int) (hwQ($k, "SELECT COUNT(*) n FROM pasien_visit WHERE id_patient = ? AND id_customer = ?", 'si', [$pasien, $idc])[0]['n'] ?? 0);
   if ($n) throw new RuntimeException("Hewan sudah punya $n kunjungan, tidak bisa dihapus. Ubah statusnya bila sudah meninggal.");
   $k->begin_transaction();
   try {
      hwExec($k, "DELETE FROM hw_hewan WHERE id_patient = ? AND id_customer = ?", 'si', [$pasien, $idc]);
      hwExec($k, "DELETE FROM ms_patient WHERE id_patient = ? AND id_customer = ?", 'si', [$pasien, $idc]);
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return $h;
}

/** Daftar pemilik + hewannya. Cari nama/telepon pemilik, nama hewan, nomor RM, atau microchip. Maks 100 pemilik. */
/**
 * Cari hewan (pasien) untuk pendaftaran: nama hewan, nomor RM, nama / telepon pemilik, microchip.
 * Dipakai controller/admisi/patientSearchController.php (modal registrasi) dan controller/admisi/services/pendaftaranPasien.php.
 * Setiap baris berisi kolom ms_patient + keterangan "Kucing · Persia · pemilik Budi".
 */
function hwCariPasien(mysqli $k, int $idc, string $q, int $batas = 20): array
{
   hwSiapkan($k);
   $q = trim($q);
   $like = '%' . addcslashes($q, '%_\\') . '%';
   $awal = addcslashes($q, '%_\\') . '%';
   $digit = preg_replace('/\D/', '', $q);
   $telp = strlen($digit) >= 4 ? '%' . (str_starts_with($digit, '62') ? substr($digit, 2) : ltrim($digit, '0')) . '%' : '-';
   $batas = max(1, min(50, $batas));
   return hwQ($k, "SELECT p.id_patient, p.patient_name, p.nomor_rm, p.patient_datebirth, p.patient_nik, p.patient_bpjs, p.patient_gender,
         CONCAT_WS(' · ', h.spesies, NULLIF(h.ras, ''), CONCAT('pemilik ', o.nama), IF(h.status = 'meninggal', 'meninggal', NULL)) AS keterangan
      FROM ms_patient p
      LEFT JOIN hw_hewan h ON h.id_patient = p.id_patient AND h.id_customer = p.id_customer
      LEFT JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE p.id_customer = ? AND (p.patient_name LIKE ? OR p.nomor_rm = ? OR o.nama LIKE ? OR o.telepon LIKE ? OR h.microchip = ?)
      ORDER BY (p.nomor_rm = ?) DESC, (p.patient_name LIKE ?) DESC, p.patient_name
      LIMIT $batas", 'isssssss', [$idc, $like, $q, $like, $telp, $q, $q, $awal]);
}

/** Keterangan hewan untuk satu pasien (spesies, ras, pemilik, telepon pemilik), atau null bila bukan hewan terdaftar. */
function hwKeterangan(mysqli $k, int $idc, string $pasien): ?array
{
   hwSiapkan($k);
   $r = hwQ($k, "SELECT h.spesies, h.ras, h.status, h.alergi, o.nama AS pemilik, o.telepon FROM hw_hewan h
      LEFT JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE h.id_customer = ? AND h.id_patient = ? LIMIT 1", 'is', [$idc, $pasien])[0] ?? null;
   return $r;
}

/** Data hewan untuk kartu pasien RME (module/admin/card-pasien.php lewat getPatientCard.php). null bila bukan hewan. */
function hwKartu(mysqli $k, int $idc, string $pasien): ?array
{
   hwSiapkan($k);
   $r = hwQ($k, "SELECT h.spesies, h.ras, h.warna, h.steril, h.microchip, h.tanda_khusus, h.alergi, h.status, h.tgl_meninggal,
         o.nama AS pemilik, o.telepon AS telepon_pemilik
      FROM hw_hewan h LEFT JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE h.id_customer = ? AND h.id_patient = ? LIMIT 1", 'is', [$idc, $pasien])[0] ?? null;
   if (!$r) return null;
   $r['steril'] = $r['steril'] === null ? null : (int) $r['steril'];
   return $r;
}

function hwDaftar(mysqli $k, int $idc, string $cari = ''): array
{
   hwSiapkan($k);
   $cari = trim($cari);
   $w = '';
   $t = 'i';
   $a = [$idc];
   if ($cari !== '') {
      $like = '%' . addcslashes($cari, '%_\\') . '%';
      $digit = preg_replace('/\D/', '', $cari);
      $w = " AND (o.nama LIKE ? OR o.id IN (SELECT h.id_pemilik FROM hw_hewan h JOIN ms_patient p ON p.id_patient = h.id_patient AND p.id_customer = h.id_customer
               WHERE h.id_customer = ? AND (p.patient_name LIKE ? OR p.nomor_rm = ? OR h.microchip = ?))"
         . ($digit !== '' && strlen($digit) >= 4 ? " OR o.telepon LIKE ?" : '') . ")";
      $t .= 'sisss';
      array_push($a, $like, $idc, $like, $cari, $cari);
      if ($digit !== '' && strlen($digit) >= 4) {
         $t .= 's';
         $a[] = '%' . (str_starts_with($digit, '62') ? substr($digit, 2) : ltrim($digit, '0')) . '%';
      }
   }
   $pemilik = hwQ($k, "SELECT o.* FROM hw_pemilik o WHERE o.id_customer = ?$w ORDER BY o.nama LIMIT 100", $t, $a);
   if (!$pemilik) return [];
   $ids = array_map(fn($o) => (int) $o['id'], $pemilik);
   $in = implode(',', $ids);   // int saja
   $hewan = hwQ($k, "SELECT h.id_patient, h.id_pemilik, h.spesies, h.ras, h.warna, h.steril, h.microchip, h.tanda_khusus, h.alergi, h.status, h.tgl_meninggal,
         p.patient_name AS nama, p.nomor_rm, p.patient_gender, p.patient_datebirth,
         (SELECT COUNT(*) FROM pasien_visit v WHERE v.id_patient = h.id_patient AND v.id_customer = h.id_customer AND COALESCE(v.visit_status, 1) <> 99) AS kunjungan,
         (SELECT MAX(v.visit_date) FROM pasien_visit v WHERE v.id_patient = h.id_patient AND v.id_customer = h.id_customer AND COALESCE(v.visit_status, 1) <> 99) AS terakhir
      FROM hw_hewan h JOIN ms_patient p ON p.id_patient = h.id_patient AND p.id_customer = h.id_customer
      WHERE h.id_customer = ? AND h.id_pemilik IN ($in) ORDER BY h.status, p.patient_name", 'i', [$idc]);
   $per = [];
   foreach ($hewan as $h) {
      $h['umur'] = hwUmur($h['patient_datebirth'], $h['tgl_meninggal']);
      $h['jk'] = $h['patient_gender'] === 'Laki-laki' ? 'J' : 'B';
      $per[(int) $h['id_pemilik']][] = $h;
   }
   foreach ($pemilik as &$o) $o['hewan'] = $per[(int) $o['id']] ?? [];
   unset($o);
   return $pemilik;
}

/* ------------------------------------------------------------ RME Hewan ------------------------------------------------------------ */

function hwBersihkanPeriksa(array $in): array
{
   $d = [];
   foreach (HW_ANGKA as $key => [$label, $min, $max]) {
      $v = trim(str_replace(',', '.', (string) ($in[$key] ?? '')));
      if ($v === '') { $d[$key] = null; continue; }
      if (!is_numeric($v) || (float) $v < $min || (float) $v > $max) throw new RuntimeException("$label harus {$min}–{$max}.");
      $d[$key] = $key === 'bcs' || $key === 'nadi' || $key === 'napas' ? (int) round((float) $v) : round((float) $v, 2);
   }
   $mk = trim((string) ($in['mukosa'] ?? ''));
   if ($mk !== '' && !in_array($mk, HW_MUKOSA, true)) throw new RuntimeException('Pilihan mukosa tidak valid.');
   $d['mukosa'] = $mk;
   $hd = trim((string) ($in['hidrasi'] ?? ''));
   if ($hd !== '' && !in_array($hd, HW_HIDRASI, true)) throw new RuntimeException('Pilihan hidrasi tidak valid.');
   $d['hidrasi'] = $hd;
   foreach (HW_TEKS as $key => [, $maks]) $d[$key] = hwTeks($in[$key] ?? '', $maks);
   $pg = trim((string) ($in['prognosis'] ?? ''));
   if ($pg !== '' && !in_array($pg, HW_PROGNOSIS, true)) throw new RuntimeException('Prognosis tidak valid.');
   $d['prognosis'] = $pg;
   $d['kontrol'] = hwTanggal($in['kontrol'] ?? '', 'Tanggal kontrol') ?? '';
   return $d;
}

function hwAmbilPeriksa(mysqli $k, int $idc, string $visit): ?array
{
   hwSiapkan($k);
   $r = hwQ($k, "SELECT * FROM hw_periksa WHERE id_customer = ? AND visit_ID = ? LIMIT 1", 'is', [$idc, $visit])[0] ?? null;
   if (!$r) return null;
   $r['data'] = json_decode((string) $r['data'], true) ?: [];
   return $r;
}

function hwSimpanPeriksa(mysqli $k, int $idc, string $visit, string $pasien, array $in, string $oleh): array
{
   hwSiapkan($k);
   $d = hwBersihkanPeriksa($in);
   $dokter = hwTeks($in['dokter'] ?? '', 100);
   $json = json_encode($d, JSON_UNESCAPED_UNICODE);
   $berat = $d['berat'];
   hwExec($k, "INSERT INTO hw_periksa (id_customer, id_patient, visit_ID, data, berat, dokter, diubah_oleh) VALUES (?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE data = VALUES(data), berat = VALUES(berat), dokter = VALUES(dokter), diubah_oleh = VALUES(diubah_oleh)",
      'isssdss', [$idc, $pasien, $visit, $json, $berat, $dokter, $oleh]);
   hwSalinKeKunjungan($k, $idc, $visit, $d);
   return ['data' => $d, 'dokter' => $dokter];
}

/**
 * RME Hewan = satu-satunya form pemeriksaan Klinik Hewan: ringkasannya disalin ke pasien_visit
 * (dibaca riwayat, resume, laporan, kasir). Hanya kolom yang terisi yang menimpa, sehingga keluhan
 * dan tanda vital dari pendaftaran tidak terhapus bila di RME Hewan dikosongkan.
 */
function hwSalinKeKunjungan(mysqli $k, int $idc, string $visit, array $d): void
{
   $teks = fn($v) => ($v === null || trim((string) $v) === '') ? null : trim((string) $v);
   $angka = fn($v) => ($v === null || $v === '') ? null : (string) (0 + $v);
   $tindakan = implode("\n", array_filter([$teks($d['tindakan'] ?? null), ($t = $teks($d['terapi'] ?? null)) !== null ? 'Terapi: ' . $t : null]));
   $nilai = [
      'berat_badan' => $angka($d['berat'] ?? null),
      'suhu' => $angka($d['suhu'] ?? null),
      'nadi' => $angka($d['nadi'] ?? null),
      'respirasi' => $angka($d['napas'] ?? null),
      'anamnesa' => $teks($d['anamnesis'] ?? null),
      'pemeriksaan_fisik' => $teks($d['pemeriksaan'] ?? null),
      'diagnosa' => $teks($d['diagnosis'] ?? null),
      'tindakan' => $tindakan !== '' ? $tindakan : null,
      'edukasi' => $teks($d['saran'] ?? null),
   ];
   $set = implode(', ', array_map(fn($c) => "$c = COALESCE(?, $c)", array_keys($nilai)));
   hwExec($k, "UPDATE pasien_visit SET $set WHERE visit_ID = ? AND id_customer = ?", str_repeat('s', count($nilai)) . 'si',
      array_merge(array_values($nilai), [$visit, $idc]));
}

/** Nilai awal RME Hewan dari pendaftaran (tanda vital & keluhan di pasien_visit) bila belum ada pemeriksaan. */
function hwAwalPendaftaran(mysqli $k, int $idc, string $visit): array
{
   $r = hwQ($k, "SELECT berat_badan, suhu, nadi, respirasi, anamnesa FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1", 'si', [$visit, $idc])[0] ?? [];
   $angka = fn($v) => is_numeric($v) && (float) $v > 0 ? (float) $v : null;
   return array_filter([
      'berat' => $angka($r['berat_badan'] ?? null),
      'suhu' => $angka($r['suhu'] ?? null),
      'nadi' => $angka($r['nadi'] ?? null),
      'napas' => $angka($r['respirasi'] ?? null),
      'anamnesis' => trim((string) ($r['anamnesa'] ?? '')) ?: null,
   ], fn($v) => $v !== null);
}

/** Riwayat pemeriksaan pasien (terbaru dulu). */
function hwRiwayat(mysqli $k, int $idc, string $pasien, int $batas = 30): array
{
   hwSiapkan($k);
   $rows = hwQ($k, "SELECT r.visit_ID, r.data, r.berat, r.dokter, pv.visit_date FROM hw_periksa r
      LEFT JOIN pasien_visit pv ON pv.visit_ID = r.visit_ID AND pv.id_customer = r.id_customer
      WHERE r.id_customer = ? AND r.id_patient = ? AND COALESCE(pv.visit_status, 1) <> 99 ORDER BY pv.visit_date DESC, r.id DESC LIMIT ?", 'isi', [$idc, $pasien, $batas]);
   foreach ($rows as &$r) $r['data'] = json_decode((string) $r['data'], true) ?: [];
   unset($r);
   return $rows;
}

/* ------------------------------------------------------------ vaksin ------------------------------------------------------------ */

function hwVaksinDaftar(mysqli $k, int $idc, string $pasien): array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT v.* FROM hw_vaksin v LEFT JOIN pasien_visit pv ON pv.visit_ID = v.visit_ID AND pv.id_customer = v.id_customer
      WHERE v.id_customer = ? AND v.id_patient = ? AND COALESCE(pv.visit_status, 1) <> 99 ORDER BY v.tanggal DESC, v.id DESC", 'is', [$idc, $pasien]);
}

function hwVaksinTambah(mysqli $k, int $idc, string $visit, array $kj, array $in, string $oleh): int
{
   hwSiapkan($k);
   $vaksin = hwTeks($in['vaksin'] ?? '', 100);
   if ($vaksin === '') throw new RuntimeException('Nama vaksin wajib diisi.');
   $tgl = substr((string) $kj['visit_date'], 0, 10) ?: date('Y-m-d');
   $next = hwTanggal($in['berikutnya'] ?? '', 'Jadwal vaksin berikutnya');
   if ($next !== null && ($next <= $tgl || $next > date('Y-m-d', strtotime($tgl . ' +3 years')))) {
      throw new RuntimeException('Jadwal berikutnya harus setelah tanggal vaksin dan paling lama 3 tahun.');
   }
   $batch = hwTeks($in['batch'] ?? '', 50);
   $dokter = hwTeks($in['dokter'] ?? '', 100);
   $cat = hwTeks($in['catatan'] ?? '', 255);
   $pasien = (string) $kj['id_patient'];
   if (hwQ($k, "SELECT 1 x FROM hw_vaksin WHERE id_customer = ? AND visit_ID = ? AND vaksin = ? LIMIT 1", 'iss', [$idc, $visit, $vaksin])) {
      throw new RuntimeException("Vaksin $vaksin sudah dicatat pada kunjungan ini.");
   }
   hwExec($k, "INSERT INTO hw_vaksin (id_customer, id_patient, visit_ID, vaksin, batch, tanggal, berikutnya, dokter, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
      'isssssssss', [$idc, $pasien, $visit, $vaksin, $batch, $tgl, $next, $dokter, $cat, $oleh]);
   return (int) $k->insert_id;
}

function hwVaksinHapus(mysqli $k, int $idc, string $visit, int $id): array
{
   hwSiapkan($k);
   $v = hwQ($k, "SELECT * FROM hw_vaksin WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
   if (!$v) throw new RuntimeException('Data vaksin tidak ditemukan.');
   if ($v['visit_ID'] !== $visit) throw new RuntimeException('Hanya vaksin yang dicatat pada kunjungan ini yang bisa dihapus.');
   hwExec($k, "DELETE FROM hw_vaksin WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
   return $v;
}

/**
 * Pengingat vaksin: vaksin terakhir per hewan & nama vaksin yang jadwal berikutnya jatuh dari 60 hari lalu s/d $hari ke depan.
 * Hewan meninggal dan kunjungan batal tidak ikut. Status: terlambat | hari_ini | akan_datang.
 */
function hwPengingatVaksin(mysqli $k, int $idc, int $hari = 14): array
{
   hwSiapkan($k);
   $hari = max(0, min(90, $hari));
   $dari = date('Y-m-d', strtotime('-60 days'));
   $sampai = date('Y-m-d', strtotime("+$hari days"));
   $rows = hwQ($k, "SELECT v.id, v.id_patient, v.vaksin, v.tanggal, v.berikutnya, p.patient_name AS hewan, p.nomor_rm, h.spesies,
         o.nama AS pemilik, o.telepon
      FROM hw_vaksin v
      JOIN hw_hewan h ON h.id_patient = v.id_patient AND h.id_customer = v.id_customer AND h.status = 'hidup'
      JOIN ms_patient p ON p.id_patient = v.id_patient AND p.id_customer = v.id_customer
      JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      LEFT JOIN pasien_visit pv ON pv.visit_ID = v.visit_ID AND pv.id_customer = v.id_customer
      WHERE v.id_customer = ? AND v.berikutnya BETWEEN ? AND ? AND COALESCE(pv.visit_status, 1) <> 99
        AND NOT EXISTS (SELECT 1 FROM hw_vaksin x LEFT JOIN pasien_visit xv ON xv.visit_ID = x.visit_ID AND xv.id_customer = x.id_customer
           WHERE x.id_customer = v.id_customer AND x.id_patient = v.id_patient AND x.vaksin = v.vaksin AND COALESCE(xv.visit_status, 1) <> 99
             AND (x.tanggal > v.tanggal OR (x.tanggal = v.tanggal AND x.id > v.id)))
      ORDER BY v.berikutnya, o.nama", 'iss', [$idc, $dari, $sampai]);
   $hariIni = date('Y-m-d');
   foreach ($rows as &$r) $r['status'] = $r['berikutnya'] < $hariIni ? 'terlambat' : ($r['berikutnya'] === $hariIni ? 'hari_ini' : 'akan_datang');
   unset($r);
   return $rows;
}

/* ------------------------------------------------------------ kandang & penitipan ------------------------------------------------------------ */

function hwKandangDaftar(mysqli $k, int $idc, bool $hanyaAktif = false): array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT kd.*, i.id AS id_inap, i.id_patient, i.masuk, i.rencana_keluar, i.jenis, i.tarif_malam AS tarif_inap, i.visit_ID, i.catatan,
         p.patient_name AS hewan, p.nomor_rm, h.spesies, o.nama AS pemilik, o.telepon
      FROM hw_kandang kd
      LEFT JOIN hw_inap i ON i.id_kandang = kd.id AND i.id_customer = kd.id_customer AND i.status = 'inap'
      LEFT JOIN ms_patient p ON p.id_patient = i.id_patient AND p.id_customer = i.id_customer
      LEFT JOIN hw_hewan h ON h.id_patient = i.id_patient AND h.id_customer = i.id_customer
      LEFT JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE kd.id_customer = ?" . ($hanyaAktif ? " AND kd.aktif = 1" : '') . " ORDER BY kd.aktif DESC, kd.nama", 'i', [$idc]);
}

function hwKandangAmbil(mysqli $k, int $idc, int $id): ?array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT * FROM hw_kandang WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
}

function hwKandangSimpan(mysqli $k, int $idc, array $in): int
{
   hwSiapkan($k);
   $id = (int) ($in['id'] ?? 0);
   $nama = hwTeks($in['nama'] ?? '', 50);
   $uk = (string) ($in['ukuran'] ?? 'Sedang');
   $tarif = filter_var($in['tarif_malam'] ?? null, FILTER_VALIDATE_INT);
   $ket = hwTeks($in['keterangan'] ?? '', 255);
   $aktif = ($in['aktif'] ?? '1') === '0' ? 0 : 1;
   if ($nama === '') throw new RuntimeException('Nama kandang wajib diisi.');
   if (!in_array($uk, HW_UKURAN, true)) throw new RuntimeException('Ukuran kandang tidak valid.');
   if ($tarif === false || $tarif < 0 || $tarif > 100000000) throw new RuntimeException('Tarif per malam tidak valid.');
   if (hwQ($k, "SELECT 1 x FROM hw_kandang WHERE id_customer = ? AND nama = ? AND id <> ? LIMIT 1", 'isi', [$idc, $nama, $id])) throw new RuntimeException('Nama kandang sudah dipakai.');
   if ($id > 0) {
      if (!hwKandangAmbil($k, $idc, $id)) throw new RuntimeException('Kandang tidak ditemukan.');
      if (!$aktif && hwQ($k, "SELECT 1 x FROM hw_inap WHERE id_kandang = ? AND id_customer = ? AND status = 'inap' LIMIT 1", 'ii', [$id, $idc])) {
         throw new RuntimeException('Kandang masih terisi, check-out hewannya dulu sebelum menonaktifkan.');
      }
      hwExec($k, "UPDATE hw_kandang SET nama = ?, ukuran = ?, tarif_malam = ?, keterangan = ?, aktif = ? WHERE id = ? AND id_customer = ?",
         'ssisiii', [$nama, $uk, $tarif, $ket, $aktif, $id, $idc]);
      return $id;
   }
   hwExec($k, "INSERT INTO hw_kandang (id_customer, nama, ukuran, tarif_malam, keterangan, aktif) VALUES (?, ?, ?, ?, ?, ?)", 'issisi', [$idc, $nama, $uk, $tarif, $ket, $aktif]);
   return (int) $k->insert_id;
}

function hwKandangHapus(mysqli $k, int $idc, int $id): array
{
   $kd = hwKandangAmbil($k, $idc, $id);
   if (!$kd) throw new RuntimeException('Kandang tidak ditemukan.');
   if (hwQ($k, "SELECT 1 x FROM hw_inap WHERE id_kandang = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])) {
      throw new RuntimeException('Kandang sudah punya riwayat penitipan, tidak bisa dihapus. Nonaktifkan saja.');
   }
   hwExec($k, "DELETE FROM hw_kandang WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
   return $kd;
}

function hwInapAmbil(mysqli $k, int $idc, int $id): ?array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT i.*, kd.nama AS kandang FROM hw_inap i LEFT JOIN hw_kandang kd ON kd.id = i.id_kandang AND kd.id_customer = i.id_customer
      WHERE i.id = ? AND i.id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
}

/** Penitipan / rawat inap pasien (terbaru dulu). */
function hwInapPasien(mysqli $k, int $idc, string $pasien): array
{
   hwSiapkan($k);
   return hwQ($k, "SELECT i.*, kd.nama AS kandang FROM hw_inap i LEFT JOIN hw_kandang kd ON kd.id = i.id_kandang AND kd.id_customer = i.id_customer
      WHERE i.id_customer = ? AND i.id_patient = ? ORDER BY i.status = 'inap' DESC, i.masuk DESC LIMIT 20", 'is', [$idc, $pasien]);
}

/** Jumlah malam: selisih tanggal kalender masuk -> keluar, minimal 1. */
function hwMalam(string $masuk, string $keluar): int
{
   $a = new DateTime(substr($masuk, 0, 10));
   $b = new DateTime(substr($keluar, 0, 10));
   return max(1, (int) $a->diff($b)->format('%r%a'));
}

/** Check-in hewan kunjungan ini ke kandang. Kunjungan harus belum lunas (tagihan dibuat saat check-out). */
function hwCheckIn(mysqli $k, int $idc, string $visit, array $kj, array $in, string $oleh): int
{
   hwSiapkan($k);
   if ((int) $kj['visit_status'] === 99) throw new RuntimeException('Kunjungan sudah dibatalkan.');
   if ((int) $kj['status_bayar'] === 1) throw new RuntimeException('Tagihan kunjungan ini sudah lunas. Daftarkan kunjungan baru untuk penitipan / rawat inap.');
   $pasien = (string) $kj['id_patient'];
   $h = hwHewanAmbil($k, $idc, $pasien);
   if (!$h) throw new RuntimeException('Data hewan belum ada. Lengkapi lewat menu Pemilik & Hewan.');
   if ($h['status'] !== 'hidup') throw new RuntimeException('Hewan berstatus meninggal.');
   $jenis = (string) ($in['jenis'] ?? 'penitipan');
   if (!isset(HW_INAP_JENIS[$jenis])) throw new RuntimeException('Jenis inap tidak valid.');
   $idKandang = (int) ($in['id_kandang'] ?? 0);
   $rencana = hwTanggal($in['rencana_keluar'] ?? '', 'Rencana keluar');
   if ($rencana !== null && $rencana < date('Y-m-d')) throw new RuntimeException('Rencana keluar tidak boleh sebelum hari ini.');
   $cat = hwTeks($in['catatan'] ?? '', 500);
   $k->begin_transaction();
   try {
      $kd = hwQ($k, "SELECT * FROM hw_kandang WHERE id = ? AND id_customer = ? LIMIT 1 FOR UPDATE", 'ii', [$idKandang, $idc])[0] ?? null;
      if (!$kd || !(int) $kd['aktif']) throw new RuntimeException('Kandang tidak ditemukan atau nonaktif.');
      if (hwQ($k, "SELECT 1 x FROM hw_inap WHERE id_kandang = ? AND id_customer = ? AND status = 'inap' LIMIT 1", 'ii', [$idKandang, $idc])) {
         throw new RuntimeException('Kandang ' . $kd['nama'] . ' sedang terisi.');
      }
      if (hwQ($k, "SELECT 1 x FROM hw_inap WHERE id_patient = ? AND id_customer = ? AND status = 'inap' LIMIT 1 FOR UPDATE", 'si', [$pasien, $idc])) {
         throw new RuntimeException('Hewan ini masih tercatat inap. Check-out dulu.');
      }
      $tarif = (int) $kd['tarif_malam'];
      hwExec($k, "INSERT INTO hw_inap (id_customer, id_patient, id_kandang, visit_ID, jenis, masuk, rencana_keluar, tarif_malam, catatan, dibuat_oleh)
         VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)", 'isisssiss', [$idc, $pasien, $idKandang, $visit, $jenis, $rencana, $tarif, $cat, $oleh]);
      $id = (int) $k->insert_id;
      $k->commit();
      return $id;
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
}

/**
 * Check-out: hitung malam, tambahkan 1 baris tagihan (tarif × malam) ke kunjungan check-in. $tagih=false = selesai tanpa tagihan
 * (mis. tagihan kunjungan sudah lunas lebih dulu). Kembalikan [inap, malam, total, id_billing, billing].
 */
function hwCheckOut(mysqli $k, int $idc, int $id, ?string $tglKeluar, bool $tagih, string $oleh): array
{
   hwSiapkan($k);
   $i = hwInapAmbil($k, $idc, $id);
   if (!$i) throw new RuntimeException('Data inap tidak ditemukan.');
   if ($i['status'] !== 'inap') throw new RuntimeException('Hewan ini sudah check-out / dibatalkan.');
   $keluar = hwTanggal($tglKeluar, 'Tanggal keluar') ?? date('Y-m-d');
   if ($keluar < substr((string) $i['masuk'], 0, 10)) throw new RuntimeException('Tanggal keluar tidak boleh sebelum tanggal masuk.');
   if ($keluar > date('Y-m-d')) throw new RuntimeException('Tanggal keluar tidak boleh di masa depan.');
   $malam = hwMalam((string) $i['masuk'], $keluar);
   $tarif = (int) $i['tarif_malam'];
   $total = $malam * $tarif;
   $kj = hwKunjungan($k, (string) $i['visit_ID'], $idc);
   if ($tagih && $total > 0) {
      if (!$kj || (int) $kj['visit_status'] === 99) throw new RuntimeException('Kunjungan check-in sudah dibatalkan. Pilih "selesai tanpa tagihan".');
      if ((int) $kj['status_bayar'] === 1) throw new RuntimeException('Tagihan kunjungan check-in sudah lunas. Batalkan pembayaran di kasir dulu, atau pilih "selesai tanpa tagihan".');
   }
   $keluarDt = $keluar === date('Y-m-d') ? date('Y-m-d H:i:s') : $keluar . ' 12:00:00';
   $idBilling = null;
   $billing = null;
   $k->begin_transaction();
   try {
      if ($tagih && $total > 0) {
         do {
            $nomor = 'BIL-' . random_int(100000, 999999); // format sama dengan controller/visit/billingController.php
            $ada = (bool) hwQ($k, "SELECT 1 x FROM pasien_billing WHERE billing_number = ? LIMIT 1", 's', [$nomor]);
         } while ($ada);
         $item = mb_substr(HW_INAP_JENIS[$i['jenis']] . ' ' . ($i['kandang'] ?? 'kandang') . " ($malam malam)", 0, 255);
         $kat = HW_KATEGORI_BILLING;
         $diskon = 0;
         $cat = HW_INAP_JENIS[$i['jenis']] . ' hewan';
         $vis = (string) $i['visit_ID'];
         hwExec($k, "INSERT INTO pasien_billing (billing_number, id_customer, id_visit, billing_item, billing_category, billing_price, billing_qty, billing_discount, billing_notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", 'sisssiiis', [$nomor, $idc, $vis, $item, $kat, $tarif, $malam, $diskon, $cat]);
         $idBilling = (int) $k->insert_id;
         $billing = ['billing_item' => $item, 'billing_category' => $kat, 'billing_price' => $tarif, 'billing_qty' => $malam];
      }
      if (hwExec($k, "UPDATE hw_inap SET status = 'selesai', keluar = ?, malam = ?, id_billing = ?, keluar_oleh = ? WHERE id = ? AND id_customer = ? AND status = 'inap'",
         'siisii', [$keluarDt, $malam, $idBilling, $oleh, $id, $idc]) !== 1) {
         throw new RuntimeException('Data inap sudah diubah pengguna lain.');
      }
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return ['inap' => $i, 'malam' => $malam, 'total' => $total, 'id_billing' => $idBilling, 'billing' => $billing];
}

/** Batalkan check-in (salah input): tanpa tagihan. */
function hwBatalInap(mysqli $k, int $idc, int $id, string $oleh): array
{
   $i = hwInapAmbil($k, $idc, $id);
   if (!$i) throw new RuntimeException('Data inap tidak ditemukan.');
   if ($i['status'] !== 'inap') throw new RuntimeException('Hanya hewan yang masih inap yang bisa dibatalkan.');
   if (hwExec($k, "UPDATE hw_inap SET status = 'batal', keluar = NOW(), keluar_oleh = ? WHERE id = ? AND id_customer = ? AND status = 'inap'", 'sii', [$oleh, $id, $idc]) !== 1) {
      throw new RuntimeException('Data inap sudah diubah pengguna lain.');
   }
   return $i;
}

/** Riwayat penitipan per bulan (masuk pada bulan itu) + ringkasan. */
function hwInapRiwayat(mysqli $k, int $idc, string $bulan): array
{
   hwSiapkan($k);
   if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulan)) throw new InvalidArgumentException('Bulan tidak valid.');
   $awal = $bulan . '-01';
   $akhir = date('Y-m-t', strtotime($awal));
   $rows = hwQ($k, "SELECT i.*, kd.nama AS kandang, p.patient_name AS hewan, p.nomor_rm, h.spesies, o.nama AS pemilik
      FROM hw_inap i LEFT JOIN hw_kandang kd ON kd.id = i.id_kandang AND kd.id_customer = i.id_customer
      LEFT JOIN ms_patient p ON p.id_patient = i.id_patient AND p.id_customer = i.id_customer
      LEFT JOIN hw_hewan h ON h.id_patient = i.id_patient AND h.id_customer = i.id_customer
      LEFT JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE i.id_customer = ? AND DATE(i.masuk) BETWEEN ? AND ? ORDER BY i.masuk DESC LIMIT 500", 'iss', [$idc, $awal, $akhir]);
   $ring = ['jumlah' => 0, 'malam' => 0, 'ditagih' => 0];
   foreach ($rows as $r) {
      if ($r['status'] === 'batal') continue;
      $ring['jumlah']++;
      if ($r['status'] === 'selesai') {
         $ring['malam'] += (int) $r['malam'];
         if ($r['id_billing']) $ring['ditagih'] += (int) $r['malam'] * (int) $r['tarif_malam'];
      }
   }
   return ['data' => $rows, 'ringkasan' => $ring];
}
