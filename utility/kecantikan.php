<?php
/**
 * Produk Klinik Kecantikan (setting_clinic.lini_produk = 'kecantikan') — lihat utility/liniProduk.php.
 *
 *  - est_paket         : master paket treatment (nama, jumlah sesi, harga, masa berlaku hari). module/admin/est_paket.
 *  - est_paket_pasien  : paket yang dibeli pasien. Dijual dari RME Estetika pada sebuah kunjungan -> 1 baris tagihan
 *                        (pasien_billing, kategori Lainnya) di kunjungan itu. sisa_sesi berkurang tiap pemakaian.
 *  - est_sesi          : pemakaian satu sesi paket pada kunjungan (terapis dicatat -> rekap terapis / dasar komisi).
 *  - est_treatment     : RME Estetika per kunjungan (Fitzpatrick, tipe kulit, keluhan, area, tindakan, produk & dosis, ...).
 *  - est_foto          : foto before / after / progres per kunjungan. File di uploads/estetika/ (nama acak), ditampilkan
 *                        lewat controller (cek sesi & faskes), bukan tautan langsung.
 * Halaman: module/admin/rme_estetika.php (API controller/visit/rmeEstetikaController.php), module/admin/est_paket*.php
 * (API controller/master/estPaketController.php), cetak module/admin/print/formulir_rme_estetika.php.
 */

const KS_FITZPATRICK = ['I' => 'I — selalu terbakar, tidak pernah cokelat', 'II' => 'II — mudah terbakar, sedikit cokelat', 'III' => 'III — kadang terbakar, cokelat merata',
   'IV' => 'IV — jarang terbakar, mudah cokelat', 'V' => 'V — sangat jarang terbakar (cokelat gelap)', 'VI' => 'VI — tidak pernah terbakar (sangat gelap)'];
const KS_TIPE_KULIT = ['Normal', 'Kering', 'Berminyak', 'Kombinasi', 'Sensitif'];
const KS_KELUHAN = ['Jerawat', 'Bekas jerawat', 'Flek / hiperpigmentasi', 'Melasma', 'Kerutan / garis halus', 'Kulit kendur', 'Pori besar', 'Kusam',
   'Kemerahan', 'Kulit kering / dehidrasi', 'Rambut rontok', 'Bulu berlebih', 'Selulit', 'Lemak lokal', 'Lainnya'];
const KS_AREA = ['Wajah', 'Dahi', 'Area mata', 'Pipi', 'Hidung', 'Bibir', 'Dagu', 'Leher', 'Ketiak', 'Lengan', 'Tangan', 'Punggung', 'Perut', 'Bokong', 'Kaki', 'Kulit kepala'];
const KS_TEKS = ['tindakan' => ['Tindakan / treatment', 500], 'produk_dosis' => ['Produk, dosis & nomor batch', 500], 'reaksi' => ['Reaksi / efek samping', 500],
   'saran' => ['Saran perawatan di rumah', 1000], 'catatan' => ['Catatan', 1000]];
const KS_FOTO_JENIS = ['before' => 'Before', 'after' => 'After', 'progres' => 'Progres'];
const KS_FOTO_DIR_WEB = 'uploads/estetika/';
const KS_FOTO_MAKS = 10 * 1024 * 1024;
const KS_KATEGORI_BILLING = 'Lainnya';   // kategori pasien_billing yang dikenal kasir (BL_KATEGORI)

function ksSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   foreach (ksDdl() as $sql) $k->query($sql);
   require_once __DIR__ . '/kolasi.php';
   kolasiSamakan($k, ['est_paket', 'est_paket_pasien', 'est_sesi', 'est_treatment', 'est_foto']);
   $siap = true;
}

/** DDL tabel (dipakai juga migrations/20261226_klinik_kecantikan.sql). */
function ksDdl(): array
{
   return [
      "CREATE TABLE IF NOT EXISTS est_paket (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         nama VARCHAR(100) NOT NULL,
         jumlah_sesi INT NOT NULL,
         harga INT NOT NULL DEFAULT 0,
         masa_hari INT NOT NULL DEFAULT 0,
         keterangan VARCHAR(255) NULL,
         aktif TINYINT(1) NOT NULL DEFAULT 1,
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_ep_cust (id_customer, aktif)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS est_paket_pasien (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         id_paket INT NOT NULL,
         nama VARCHAR(100) NOT NULL,
         jumlah_sesi INT NOT NULL,
         sisa_sesi INT NOT NULL,
         harga INT NOT NULL DEFAULT 0,
         visit_beli VARCHAR(40) NOT NULL,
         id_billing INT NULL,
         kadaluarsa DATE NULL,
         status VARCHAR(10) NOT NULL DEFAULT 'aktif',
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_epp_pasien (id_customer, id_patient, status),
         KEY idx_epp_visit (id_customer, visit_beli)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS est_sesi (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_paket_pasien INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         visit_ID VARCHAR(40) NOT NULL,
         terapis VARCHAR(100) NULL,
         catatan VARCHAR(255) NULL,
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         UNIQUE KEY uq_es_paket_visit (id_paket_pasien, visit_ID),
         KEY idx_es_cust (id_customer, created_at)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS est_treatment (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         visit_ID VARCHAR(40) NOT NULL,
         data TEXT NOT NULL,
         terapis VARCHAR(100) NULL,
         diubah_oleh VARCHAR(100) NULL,
         updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
         UNIQUE KEY uq_et_visit (id_customer, visit_ID),
         KEY idx_et_pasien (id_customer, id_patient)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
      "CREATE TABLE IF NOT EXISTS est_foto (
         id INT AUTO_INCREMENT PRIMARY KEY,
         id_customer INT NOT NULL,
         id_patient VARCHAR(30) NOT NULL,
         visit_ID VARCHAR(40) NOT NULL,
         jenis VARCHAR(10) NOT NULL,
         area VARCHAR(50) NULL,
         file VARCHAR(100) NOT NULL,
         keterangan VARCHAR(255) NULL,
         dibuat_oleh VARCHAR(100) NULL,
         created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
         KEY idx_ef_pasien (id_customer, id_patient)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
   ];
}

function ksQ(mysqli $k, string $sql, string $t = '', array $a = []): array
{
   $st = $k->prepare($sql);
   if ($t !== '') $st->bind_param($t, ...$a);
   $st->execute();
   $r = $st->get_result();
   $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $rows;
}

function ksExec(mysqli $k, string $sql, string $t, array $a): int
{
   $st = $k->prepare($sql);
   $st->bind_param($t, ...$a);
   $st->execute();
   $n = $st->affected_rows;
   $st->close();
   return $n;
}

/** Kunjungan milik faskes -> [id_patient, visit_date, status_bayar, visit_status] atau null. */
function ksKunjungan(mysqli $k, string $visit, int $idc): ?array
{
   $r = ksQ($k, "SELECT id_patient, visit_date, status_bayar, visit_status FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1", 'si', [$visit, $idc])[0] ?? null;
   return $r && (string) $r['id_patient'] !== '' ? $r : null;
}

/* ------------------------------------------------------------ master paket ------------------------------------------------------------ */

function ksPaketDaftar(mysqli $k, int $idc, bool $hanyaAktif = false): array
{
   ksSiapkan($k);
   return ksQ($k, "SELECT p.*, (SELECT COUNT(*) FROM est_paket_pasien x WHERE x.id_paket = p.id AND x.id_customer = p.id_customer AND x.status = 'aktif') AS terjual
      FROM est_paket p WHERE p.id_customer = ?" . ($hanyaAktif ? " AND p.aktif = 1" : '') . " ORDER BY p.aktif DESC, p.nama", 'i', [$idc]);
}

function ksPaketAmbil(mysqli $k, int $idc, int $id): ?array
{
   ksSiapkan($k);
   return ksQ($k, "SELECT * FROM est_paket WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
}

function ksPaketSimpan(mysqli $k, int $idc, array $in, string $oleh): int
{
   ksSiapkan($k);
   $id = (int) ($in['id'] ?? 0);
   $nama = mb_substr(trim((string) ($in['nama'] ?? '')), 0, 100);
   $sesi = filter_var($in['jumlah_sesi'] ?? null, FILTER_VALIDATE_INT);
   $harga = filter_var($in['harga'] ?? null, FILTER_VALIDATE_INT);
   $masa = filter_var(($in['masa_hari'] ?? '') === '' ? 0 : $in['masa_hari'], FILTER_VALIDATE_INT);
   $ket = mb_substr(trim((string) ($in['keterangan'] ?? '')), 0, 255);
   $aktif = ($in['aktif'] ?? '1') === '0' ? 0 : 1;
   if ($nama === '') throw new RuntimeException('Nama paket wajib diisi.');
   if ($sesi === false || $sesi < 1 || $sesi > 100) throw new RuntimeException('Jumlah sesi harus 1–100.');
   if ($harga === false || $harga < 0 || $harga > 1000000000) throw new RuntimeException('Harga paket tidak valid.');
   if ($masa === false || $masa < 0 || $masa > 3650) throw new RuntimeException('Masa berlaku harus 0–3650 hari (0 = tanpa batas).');
   if ($id > 0) {
      if (!ksPaketAmbil($k, $idc, $id)) throw new RuntimeException('Paket tidak ditemukan.');
      ksExec($k, "UPDATE est_paket SET nama = ?, jumlah_sesi = ?, harga = ?, masa_hari = ?, keterangan = ?, aktif = ? WHERE id = ? AND id_customer = ?",
         'siiisiii', [$nama, $sesi, $harga, $masa, $ket, $aktif, $id, $idc]);
      return $id;
   }
   ksExec($k, "INSERT INTO est_paket (id_customer, nama, jumlah_sesi, harga, masa_hari, keterangan, aktif, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
      'isiiisis', [$idc, $nama, $sesi, $harga, $masa, $ket, $aktif, $oleh]);
   return (int) $k->insert_id;
}

/** Hapus paket hanya bila belum pernah dijual; selain itu cukup dinonaktifkan. */
function ksPaketHapus(mysqli $k, int $idc, int $id): void
{
   ksSiapkan($k);
   if (!ksPaketAmbil($k, $idc, $id)) throw new RuntimeException('Paket tidak ditemukan.');
   $dijual = (int) (ksQ($k, "SELECT COUNT(*) n FROM est_paket_pasien WHERE id_paket = ? AND id_customer = ?", 'ii', [$id, $idc])[0]['n'] ?? 0);
   if ($dijual) throw new RuntimeException("Paket sudah dijual $dijual kali, tidak bisa dihapus. Nonaktifkan saja agar tidak bisa dijual lagi.");
   ksExec($k, "DELETE FROM est_paket WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
}

/* ------------------------------------------------------------ paket pasien ------------------------------------------------------------ */

/** Status tampilan paket pasien: aktif | habis | kadaluarsa | batal. */
function ksStatusPaket(array $p, ?string $per = null): string
{
   if ($p['status'] === 'batal') return 'batal';
   if ((int) $p['sisa_sesi'] <= 0) return 'habis';
   if ($p['kadaluarsa'] && $p['kadaluarsa'] < ($per ?? date('Y-m-d'))) return 'kadaluarsa';
   return 'aktif';
}

/** Paket milik pasien (+ riwayat sesi). */
function ksPaketPasien(mysqli $k, int $idc, string $pasien, ?string $per = null): array
{
   ksSiapkan($k);
   $rows = ksQ($k, "SELECT pp.*, pv.visit_date AS tanggal_beli FROM est_paket_pasien pp
      LEFT JOIN pasien_visit pv ON pv.visit_ID = pp.visit_beli AND pv.id_customer = pp.id_customer
      WHERE pp.id_customer = ? AND pp.id_patient = ? ORDER BY pp.status = 'batal', pp.id DESC", 'is', [$idc, $pasien]);
   $sesi = [];
   foreach (ksQ($k, "SELECT s.id, s.id_paket_pasien, s.visit_ID, s.terapis, s.catatan, s.created_at, pv.visit_date FROM est_sesi s
         LEFT JOIN pasien_visit pv ON pv.visit_ID = s.visit_ID AND pv.id_customer = s.id_customer
         WHERE s.id_customer = ? AND s.id_patient = ? ORDER BY s.id", 'is', [$idc, $pasien]) as $s) $sesi[(int) $s['id_paket_pasien']][] = $s;
   foreach ($rows as &$r) {
      $r['tampil'] = ksStatusPaket($r, $per);
      $r['sesi'] = $sesi[(int) $r['id']] ?? [];
   }
   unset($r);
   return $rows;
}

function ksPaketPasienAmbil(mysqli $k, int $idc, int $id): ?array
{
   ksSiapkan($k);
   return ksQ($k, "SELECT * FROM est_paket_pasien WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
}

function ksTolakBayar(array $kj): void
{
   if ((int) $kj['visit_status'] === 99) throw new RuntimeException('Kunjungan sudah dibatalkan.');
   if ((int) $kj['status_bayar'] === 1) throw new RuntimeException('Tagihan kunjungan ini sudah lunas. Jual paket pada kunjungan yang belum dibayar.');
}

/** Jual paket pada kunjungan: baris tagihan + paket pasien dalam satu transaksi. Kembalikan [id_paket_pasien, id_billing]. */
function ksJualPaket(mysqli $k, int $idc, string $visit, array $kj, int $idPaket, string $oleh): array
{
   ksTolakBayar($kj);
   $p = ksPaketAmbil($k, $idc, $idPaket);
   if (!$p || !(int) $p['aktif']) throw new RuntimeException('Paket tidak ditemukan atau nonaktif.');
   $tgl = substr((string) $kj['visit_date'], 0, 10) ?: date('Y-m-d');
   $kad = (int) $p['masa_hari'] > 0 ? date('Y-m-d', strtotime($tgl . ' +' . (int) $p['masa_hari'] . ' days')) : null;
   $pasien = (string) $kj['id_patient'];
   $k->begin_transaction();
   try {
      $idBilling = null;
      if ((int) $p['harga'] > 0) {
         do {
            $nomor = 'BIL-' . random_int(100000, 999999); // format sama dengan controller/visit/billingController.php
            $ada = (bool) ksQ($k, "SELECT 1 x FROM pasien_billing WHERE billing_number = ? LIMIT 1", 's', [$nomor]);
         } while ($ada);
         $item = mb_substr('Paket ' . $p['nama'] . ' (' . (int) $p['jumlah_sesi'] . ' sesi)', 0, 255);
         $kat = KS_KATEGORI_BILLING;
         $harga = (int) $p['harga'];
         $qty = 1;
         $diskon = 0;
         $cat = 'Penjualan paket treatment';
         ksExec($k, "INSERT INTO pasien_billing (billing_number, id_customer, id_visit, billing_item, billing_category, billing_price, billing_qty, billing_discount, billing_notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", 'sisssiiis', [$nomor, $idc, $visit, $item, $kat, $harga, $qty, $diskon, $cat]);
         $idBilling = (int) $k->insert_id;
      }
      ksExec($k, "INSERT INTO est_paket_pasien (id_customer, id_patient, id_paket, nama, jumlah_sesi, sisa_sesi, harga, visit_beli, id_billing, kadaluarsa, dibuat_oleh)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 'isisiiisiss',
         [$idc, $pasien, $idPaket, $p['nama'], (int) $p['jumlah_sesi'], (int) $p['jumlah_sesi'], (int) $p['harga'], $visit, $idBilling, $kad, $oleh]);
      $id = (int) $k->insert_id;
      $k->commit();
      return ['id' => $id, 'id_billing' => $idBilling, 'paket' => $p];
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
}

/** Batalkan penjualan paket: hanya bila belum ada sesi terpakai dan tagihan kunjungan pembelian belum lunas. */
function ksBatalPaket(mysqli $k, int $idc, int $id): array
{
   $pp = ksPaketPasienAmbil($k, $idc, $id);
   if (!$pp) throw new RuntimeException('Paket pasien tidak ditemukan.');
   if ($pp['status'] === 'batal') throw new RuntimeException('Paket ini sudah dibatalkan.');
   if ((int) $pp['sisa_sesi'] !== (int) $pp['jumlah_sesi']) throw new RuntimeException('Paket sudah dipakai, tidak bisa dibatalkan.');
   $kj = ksKunjungan($k, (string) $pp['visit_beli'], $idc);
   if ($kj && (int) $kj['status_bayar'] === 1) throw new RuntimeException('Tagihan kunjungan pembelian sudah lunas. Batalkan pembayaran di kasir dulu.');
   $billing = null;
   $k->begin_transaction();
   try {
      if ($pp['id_billing']) {
         $billing = ksQ($k, "SELECT * FROM pasien_billing WHERE id_billing = ? AND id_customer = ? LIMIT 1", 'ii', [(int) $pp['id_billing'], $idc])[0] ?? null;
         ksExec($k, "DELETE FROM pasien_billing WHERE id_billing = ? AND id_customer = ?", 'ii', [(int) $pp['id_billing'], $idc]);
      }
      if (ksExec($k, "UPDATE est_paket_pasien SET status = 'batal' WHERE id = ? AND id_customer = ? AND status = 'aktif' AND sisa_sesi = jumlah_sesi", 'ii', [$id, $idc]) !== 1) {
         throw new RuntimeException('Paket sudah diubah pengguna lain.');
      }
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return ['paket' => $pp, 'billing' => $billing];
}

/** Pakai satu sesi paket pada kunjungan ini. */
function ksPakaiSesi(mysqli $k, int $idc, string $visit, array $kj, int $id, string $terapis, string $catatan, string $oleh): int
{
   if ((int) $kj['visit_status'] === 99) throw new RuntimeException('Kunjungan sudah dibatalkan.');
   $pp = ksPaketPasienAmbil($k, $idc, $id);
   if (!$pp || (string) $pp['id_patient'] !== (string) $kj['id_patient']) throw new RuntimeException('Paket tidak ditemukan untuk pasien ini.');
   $tgl = substr((string) $kj['visit_date'], 0, 10) ?: date('Y-m-d');
   $st = ksStatusPaket($pp, $tgl);
   if ($st !== 'aktif') throw new RuntimeException('Paket ' . $pp['nama'] . ' sudah ' . $st . '.');
   if (ksQ($k, "SELECT 1 x FROM est_sesi WHERE id_paket_pasien = ? AND visit_ID = ? LIMIT 1", 'is', [$id, $visit])) throw new RuntimeException('Sesi paket ini sudah dipakai pada kunjungan ini.');
   $terapis = mb_substr(trim($terapis), 0, 100);
   $catatan = mb_substr(trim($catatan), 0, 255);
   $pasien = (string) $kj['id_patient'];
   $k->begin_transaction();
   try {
      if (ksExec($k, "UPDATE est_paket_pasien SET sisa_sesi = sisa_sesi - 1 WHERE id = ? AND id_customer = ? AND status = 'aktif' AND sisa_sesi > 0", 'ii', [$id, $idc]) !== 1) {
         throw new RuntimeException('Sisa sesi paket sudah habis.');
      }
      ksExec($k, "INSERT INTO est_sesi (id_customer, id_paket_pasien, id_patient, visit_ID, terapis, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?)",
         'iisssss', [$idc, $id, $pasien, $visit, $terapis, $catatan, $oleh]);
      $sid = (int) $k->insert_id;
      $k->commit();
      return $sid;
   } catch (mysqli_sql_exception $e) {
      $k->rollback();
      if ((int) $e->getCode() === 1062) throw new RuntimeException('Sesi paket ini sudah dipakai pada kunjungan ini.');
      throw $e;
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
}

/** Batalkan pemakaian sesi — hanya sesi yang dicatat pada kunjungan ini. */
function ksBatalSesi(mysqli $k, int $idc, string $visit, int $idSesi): array
{
   ksSiapkan($k);
   $s = ksQ($k, "SELECT * FROM est_sesi WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$idSesi, $idc])[0] ?? null;
   if (!$s) throw new RuntimeException('Pemakaian sesi tidak ditemukan.');
   if ($s['visit_ID'] !== $visit) throw new RuntimeException('Hanya pemakaian sesi pada kunjungan ini yang bisa dibatalkan.');
   $k->begin_transaction();
   try {
      ksExec($k, "DELETE FROM est_sesi WHERE id = ? AND id_customer = ?", 'ii', [$idSesi, $idc]);
      ksExec($k, "UPDATE est_paket_pasien SET sisa_sesi = LEAST(jumlah_sesi, sisa_sesi + 1) WHERE id = ? AND id_customer = ?", 'ii', [(int) $s['id_paket_pasien'], $idc]);
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return $s;
}

/* ------------------------------------------------------------ RME Estetika ------------------------------------------------------------ */

function ksBersihkanTreatment(array $in): array
{
   $d = [];
   $fz = trim((string) ($in['fitzpatrick'] ?? ''));
   if ($fz !== '' && !isset(KS_FITZPATRICK[$fz])) throw new RuntimeException('Tipe Fitzpatrick tidak valid.');
   $d['fitzpatrick'] = $fz;
   $tk = trim((string) ($in['tipe_kulit'] ?? ''));
   if ($tk !== '' && !in_array($tk, KS_TIPE_KULIT, true)) throw new RuntimeException('Tipe kulit tidak valid.');
   $d['tipe_kulit'] = $tk;
   foreach (['keluhan' => KS_KELUHAN, 'area' => KS_AREA] as $f => $opsi) {
      $v = $in[$f] ?? [];
      if (is_string($v)) $v = $v === '' ? [] : (json_decode($v, true) ?? explode(',', $v));
      if (!is_array($v)) throw new RuntimeException('Isian ' . $f . ' tidak valid.');
      $v = array_values(array_unique(array_map('strval', $v)));
      foreach ($v as $x) if (!in_array($x, $opsi, true)) throw new RuntimeException('Pilihan ' . $f . ' "' . mb_substr($x, 0, 40) . '" tidak valid.');
      $d[$f] = $v;
   }
   foreach (KS_TEKS as $f => [$label, $maks]) $d[$f] = mb_substr(trim((string) ($in[$f] ?? '')), 0, $maks);
   $kontrol = trim((string) ($in['kontrol'] ?? ''));
   if ($kontrol !== '') {
      $t = DateTime::createFromFormat('!Y-m-d', $kontrol);
      if (!$t || $t->format('Y-m-d') !== $kontrol) throw new RuntimeException('Tanggal kontrol tidak valid.');
   }
   $d['kontrol'] = $kontrol;
   return $d;
}

function ksAmbilTreatment(mysqli $k, int $idc, string $visit): ?array
{
   ksSiapkan($k);
   $r = ksQ($k, "SELECT * FROM est_treatment WHERE id_customer = ? AND visit_ID = ? LIMIT 1", 'is', [$idc, $visit])[0] ?? null;
   if (!$r) return null;
   $r['data'] = json_decode((string) $r['data'], true) ?: [];
   return $r;
}

function ksSimpanTreatment(mysqli $k, int $idc, string $visit, string $pasien, array $in, string $oleh): array
{
   ksSiapkan($k);
   $d = ksBersihkanTreatment($in);
   $terapis = mb_substr(trim((string) ($in['terapis'] ?? '')), 0, 100);
   $json = json_encode($d, JSON_UNESCAPED_UNICODE);
   ksExec($k, "INSERT INTO est_treatment (id_customer, id_patient, visit_ID, data, terapis, diubah_oleh) VALUES (?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE data = VALUES(data), terapis = VALUES(terapis), diubah_oleh = VALUES(diubah_oleh)", 'isssss', [$idc, $pasien, $visit, $json, $terapis, $oleh]);
   return ['data' => $d, 'terapis' => $terapis];
}

/** Ringkasan treatment kunjungan sebelumnya (riwayat di RME). */
function ksRiwayat(mysqli $k, int $idc, string $pasien, int $batas = 20): array
{
   ksSiapkan($k);
   $rows = ksQ($k, "SELECT t.visit_ID, t.data, t.terapis, pv.visit_date FROM est_treatment t
      LEFT JOIN pasien_visit pv ON pv.visit_ID = t.visit_ID AND pv.id_customer = t.id_customer
      WHERE t.id_customer = ? AND t.id_patient = ? ORDER BY pv.visit_date DESC, t.id DESC LIMIT ?", 'isi', [$idc, $pasien, $batas]);
   foreach ($rows as &$r) $r['data'] = json_decode((string) $r['data'], true) ?: [];
   unset($r);
   return $rows;
}

/* ------------------------------------------------------------ foto ------------------------------------------------------------ */

function ksFotoDir(): string
{
   return __DIR__ . '/../' . KS_FOTO_DIR_WEB;
}

function ksFotoDaftar(mysqli $k, int $idc, string $pasien): array
{
   ksSiapkan($k);
   return ksQ($k, "SELECT f.id, f.visit_ID, f.jenis, f.area, f.keterangan, f.created_at, pv.visit_date FROM est_foto f
      LEFT JOIN pasien_visit pv ON pv.visit_ID = f.visit_ID AND pv.id_customer = f.id_customer
      WHERE f.id_customer = ? AND f.id_patient = ? ORDER BY pv.visit_date DESC, f.id DESC", 'is', [$idc, $pasien]);
}

function ksFotoAmbil(mysqli $k, int $idc, int $id): ?array
{
   ksSiapkan($k);
   return ksQ($k, "SELECT * FROM est_foto WHERE id = ? AND id_customer = ? LIMIT 1", 'ii', [$id, $idc])[0] ?? null;
}

/** Simpan foto unggahan ($f = elemen $_FILES). */
function ksFotoUnggah(mysqli $k, int $idc, string $visit, string $pasien, ?array $f, array $in, string $oleh): int
{
   ksSiapkan($k);
   $jenis = (string) ($in['jenis'] ?? '');
   if (!isset(KS_FOTO_JENIS[$jenis])) throw new RuntimeException('Jenis foto harus before, after, atau progres.');
   $area = trim((string) ($in['area'] ?? ''));
   if ($area !== '' && !in_array($area, KS_AREA, true)) throw new RuntimeException('Area foto tidak valid.');
   $ket = mb_substr(trim((string) ($in['keterangan'] ?? '')), 0, 255);
   if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Pilih foto terlebih dahulu.');
   if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new RuntimeException('Ukuran foto melebihi batas unggah server.');
   if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Foto gagal diunggah, coba lagi.');
   if ($f['size'] > KS_FOTO_MAKS) throw new RuntimeException('Ukuran foto maksimal 10 MB.');
   $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
   $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
   if (!$ext || !@getimagesize($f['tmp_name'])) throw new RuntimeException('File harus foto JPG, PNG, atau WEBP.');
   $dir = ksFotoDir();
   if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Folder unggahan tidak bisa dibuat.');
   $nama = 'est_' . bin2hex(random_bytes(16)) . '.' . $ext;
   if (!move_uploaded_file($f['tmp_name'], $dir . $nama)) throw new RuntimeException('Gagal menyimpan file foto.');
   try {
      ksExec($k, "INSERT INTO est_foto (id_customer, id_patient, visit_ID, jenis, area, file, keterangan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
         'isssssss', [$idc, $pasien, $visit, $jenis, $area, $nama, $ket, $oleh]);
      return (int) $k->insert_id;
   } catch (Throwable $e) {
      @unlink($dir . $nama);
      throw $e;
   }
}

/** Hapus foto (hanya foto kunjungan ini) beserta filenya. */
function ksFotoHapus(mysqli $k, int $idc, string $visit, int $id): array
{
   $f = ksFotoAmbil($k, $idc, $id);
   if (!$f) throw new RuntimeException('Foto tidak ditemukan.');
   if ($f['visit_ID'] !== $visit) throw new RuntimeException('Hanya foto kunjungan ini yang bisa dihapus dari sini.');
   ksExec($k, "DELETE FROM est_foto WHERE id = ? AND id_customer = ?", 'ii', [$id, $idc]);
   if (preg_match('/^est_[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $f['file'])) @unlink(ksFotoDir() . $f['file']);
   return $f;
}

/** Kirim isi file foto (setelah dicek milik faskes). */
function ksFotoKirim(array $f): void
{
   $file = (string) $f['file'];
   $path = ksFotoDir() . $file;
   if (!preg_match('/^est_[a-f0-9]{32}\.(jpg|png|webp)$/', $file, $m) || !is_file($path)) {
      http_response_code(404);
      exit('Foto tidak ditemukan.');
   }
   header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$m[1]]);
   header('Content-Length: ' . filesize($path));
   header('Cache-Control: private, max-age=86400');
   header('X-Content-Type-Options: nosniff');
   readfile($path);
   exit;
}

/* ------------------------------------------------------------ rekap terapis ------------------------------------------------------------ */

/** Jumlah sesi paket & RME treatment per terapis dalam satu bulan (dasar komisi). */
function ksRekapTerapis(mysqli $k, int $idc, string $bulan): array
{
   ksSiapkan($k);
   if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) throw new InvalidArgumentException('Bulan tidak valid.');
   $dari = $bulan . '-01';
   $sampai = date('Y-m-t', strtotime($dari));
   $hasil = [];
   $tambah = function (string $t, string $kolom, int $n, int $nilai = 0) use (&$hasil) {
      $t = trim($t) !== '' ? trim($t) : '(tanpa nama terapis)';
      $hasil[$t] ??= ['terapis' => $t, 'sesi_paket' => 0, 'nilai_sesi' => 0, 'treatment' => 0];
      $hasil[$t][$kolom] += $n;
      $hasil[$t]['nilai_sesi'] += $nilai;
   };
   // nilai sesi = harga paket / jumlah sesi (perkiraan pendapatan per sesi yang dikerjakan)
   foreach (ksQ($k, "SELECT COALESCE(s.terapis, '') t, COUNT(*) n, SUM(ROUND(pp.harga / GREATEST(pp.jumlah_sesi, 1))) nilai
         FROM est_sesi s JOIN est_paket_pasien pp ON pp.id = s.id_paket_pasien AND pp.id_customer = s.id_customer
         JOIN pasien_visit pv ON pv.visit_ID = s.visit_ID AND pv.id_customer = s.id_customer
         WHERE s.id_customer = ? AND pv.visit_date BETWEEN ? AND ? AND (pv.visit_status IS NULL OR pv.visit_status <> 99)
         GROUP BY COALESCE(s.terapis, '')", 'iss', [$idc, $dari, $sampai]) as $r) $tambah($r['t'], 'sesi_paket', (int) $r['n'], (int) $r['nilai']);
   foreach (ksQ($k, "SELECT COALESCE(t.terapis, '') t, COUNT(*) n FROM est_treatment t
         JOIN pasien_visit pv ON pv.visit_ID = t.visit_ID AND pv.id_customer = t.id_customer
         WHERE t.id_customer = ? AND pv.visit_date BETWEEN ? AND ? AND (pv.visit_status IS NULL OR pv.visit_status <> 99)
         GROUP BY COALESCE(t.terapis, '')", 'iss', [$idc, $dari, $sampai]) as $r) $tambah($r['t'], 'treatment', (int) $r['n']);
   ksort($hasil, SORT_NATURAL | SORT_FLAG_CASE);
   return array_values($hasil);
}

/** Daftar paket pasien seluruh faskes (halaman Paket Pasien). */
function ksPaketSemua(mysqli $k, int $idc, string $cari = '', string $status = ''): array
{
   ksSiapkan($k);
   $sql = "SELECT pp.*, p.patient_name, p.nomor_rm, pv.visit_date AS tanggal_beli,
         (SELECT MAX(pv2.visit_date) FROM est_sesi s JOIN pasien_visit pv2 ON pv2.visit_ID = s.visit_ID AND pv2.id_customer = s.id_customer WHERE s.id_paket_pasien = pp.id) AS terakhir_dipakai
      FROM est_paket_pasien pp
      LEFT JOIN ms_patient p ON p.id_patient = pp.id_patient
      LEFT JOIN pasien_visit pv ON pv.visit_ID = pp.visit_beli AND pv.id_customer = pp.id_customer
      WHERE pp.id_customer = ?";
   $t = 'i';
   $a = [$idc];
   $cari = mb_substr(trim($cari), 0, 60);
   if ($cari !== '') {
      $sql .= " AND (p.patient_name LIKE ? OR p.nomor_rm LIKE ? OR pp.nama LIKE ?)";
      $l = '%' . addcslashes($cari, '%_\\') . '%';
      $t .= 'sss';
      array_push($a, $l, $l, $l);
   }
   $sql .= " ORDER BY pp.id DESC LIMIT 500";
   $rows = ksQ($k, $sql, $t, $a);
   foreach ($rows as &$r) $r['tampil'] = ksStatusPaket($r);
   unset($r);
   if ($status !== '') $rows = array_values(array_filter($rows, fn($r) => $r['tampil'] === $status));
   return $rows;
}
