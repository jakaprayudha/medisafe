<?php
/**
 * Daftar produk (lini produk) MediSafe + paket harga yang diatur superadmin/administrator.
 * Halaman: module/administrator/produk (API controller/master/produkController.php).
 * Harga dipakai sebagai usulan di form Tagihan Langganan (module/administrator/tagihan): pilih paket -> jumlah terisi.
 *
 * Tabel produk_harga: beberapa paket per lini (mis. Bulanan, Tahunan, Biaya implementasi).
 *   periode: bulan (harga per bulan) | tahun (harga per tahun) | sekali (biaya sekali bayar, mis. setup/pelatihan).
 */
require_once __DIR__ . '/liniProduk.php';

const PH_PERIODE = ['bulan' => 'per bulan', 'tahun' => 'per tahun', 'sekali' => 'sekali bayar'];
const PH_RS = 'rumah_sakit';
/** Collation tabel aplikasi di produksi (ms_users, setting_clinic); phSamakanKolasi() mengikuti ms_users.uid_user bila berbeda. */
const PH_KOLASI = 'utf8mb4_general_ci';
/** Ringkasan tiap produk untuk halaman daftar produk (lini = setting_clinic.lini_produk). */
const PH_PRODUK = [
   LP_KLINIK => ['ikon' => 'mdi:hospital-building', 'warna' => '#5d87ff', 'status' => 'tersedia',
      'ket' => 'Klinik pratama / utama: pendaftaran, antrean, RME lengkap (KIA, imunisasi, persalinan), farmasi, lab, kasir, rawat inap, BPJS PCare & Satu Sehat.'],
   LP_PRAKTIK => ['ikon' => 'mdi:doctor', 'warna' => '#0ea5e9', 'status' => 'tersedia',
      'ket' => 'Praktik mandiri dokter: satu akun, menu ringkas. Poli, dokter, jadwal & akun login langsung dibuat saat pendaftaran.'],
   LP_GIGI => ['ikon' => 'mdi:tooth-outline', 'warna' => '#06b6d4', 'status' => 'tersedia',
      'ket' => 'Klinik gigi: RME Gigi (odontogram kumulatif, pemeriksaan intraoral, DMF-T, rencana perawatan → tagihan).'],
   LP_PUSKESMAS => ['ikon' => 'mdi:hospital-marker', 'warna' => '#f59e0b', 'status' => 'tersedia',
      'ket' => 'Puskesmas: menu klinik lengkap + Laporan LB1, unit jejaring (Pustu, Posyandu), RME Gigi untuk poli gigi.'],
   LP_KECANTIKAN => ['ikon' => 'mdi:face-woman-shimmer', 'warna' => '#db2777', 'status' => 'tersedia',
      'ket' => 'Klinik kecantikan: RME Estetika, foto before–after, paket treatment per sesi, rekap terapis.'],
   LP_HEWAN => ['ikon' => 'mdi:paw', 'warna' => '#16a34a', 'status' => 'tersedia',
      'ket' => 'Klinik hewan: pemilik & hewan, RME Hewan, kalkulator dosis, vaksinasi & pengingat, kandang & penitipan.'],
   PH_RS => ['ikon' => 'mdi:hospital', 'warna' => '#64748b', 'status' => 'pengembangan',
      'ket' => 'Rumah sakit: IGD, kamar operasi, VClaim / INA-CBG, laporan SIRS RL. Masih dalam pengembangan; harga boleh disiapkan lebih dulu.'],
];

function phNama(string $lini): string
{
   return $lini === PH_RS ? 'Rumah Sakit' : (LP_DAFTAR[$lini] ?? $lini);
}

function phSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   $k->query(phDdl());
   $k->query(pdDdl());
   phSamakanKolasi($k);
   $siap = true;
}

/**
 * Tabel baru bisa terbentuk dengan collation default server (MySQL 8/9: utf8mb4_0900_ai_ci), padahal tabel aplikasi di produksi
 * utf8mb4_general_ci: JOIN produk_demo.uid_user = ms_users.uid_user gagal "Illegal mix of collations" (1267).
 * Samakan produk_harga & produk_demo dengan collation ms_users.uid_user (tabel kecil, sekali per request bila berbeda).
 * Migrasi: migrations/20261230_produk_kolasi.sql.
 */
function phSamakanKolasi(mysqli $k): void
{
   try {
      $c = $k->query("SELECT CHARACTER_SET_NAME, COLLATION_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_users' AND COLUMN_NAME = 'uid_user' LIMIT 1");
      [$cs, $kol] = ($c ? $c->fetch_row() : null) ?: ['utf8mb4', PH_KOLASI];
      if (!preg_match('/^[a-z0-9_]+$/', (string) $cs) || !preg_match('/^[a-z0-9_]+$/', (string) $kol)) return;
      $st = $k->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME IN ('produk_harga', 'produk_demo') AND TABLE_COLLATION <> ?");
      $st->bind_param('s', $kol);
      $st->execute();
      foreach ($st->get_result()->fetch_all(MYSQLI_NUM) as [$t]) {
         $k->query("ALTER TABLE `$t` CONVERT TO CHARACTER SET $cs COLLATE $kol");
      }
      $st->close();
   } catch (Throwable $e) {
      error_log('[produkHarga] kolasi: ' . $e->getMessage());
   }
}

/** Faskes demo per produk (utility/produkDemo.php, tombol "Buka aplikasi"). DDL dipakai juga migrations/20261229_produk_demo.sql. */
function pdDdl(): string
{
   return "CREATE TABLE IF NOT EXISTS produk_demo (
      lini VARCHAR(20) NOT NULL PRIMARY KEY,
      id_customer INT NOT NULL,
      uid_user VARCHAR(64) NOT NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_pd_idc (id_customer)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
}

/** DDL (dipakai juga migrations/20261228_produk_harga.sql). */
function phDdl(): string
{
   return "CREATE TABLE IF NOT EXISTS produk_harga (
      id INT AUTO_INCREMENT PRIMARY KEY,
      lini VARCHAR(20) NOT NULL,
      nama_paket VARCHAR(60) NOT NULL,
      periode VARCHAR(10) NOT NULL DEFAULT 'bulan',
      harga DECIMAL(15,2) NOT NULL DEFAULT 0,
      keterangan VARCHAR(255) NULL,
      aktif TINYINT(1) NOT NULL DEFAULT 1,
      urutan INT NOT NULL DEFAULT 0,
      diubah_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      KEY idx_ph_lini (lini, aktif, urutan)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
}

function phQ(mysqli $k, string $sql, string $t = '', array $a = []): array
{
   $st = $k->prepare($sql);
   if ($t !== '') $st->bind_param($t, ...$a);
   $st->execute();
   $r = $st->get_result();
   $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $rows;
}

function phHargaAmbil(mysqli $k, int $id): ?array
{
   phSiapkan($k);
   return phQ($k, "SELECT * FROM produk_harga WHERE id = ? LIMIT 1", 'i', [$id])[0] ?? null;
}

/** Paket harga per lini: [lini => [paket...]]. */
function phHargaSemua(mysqli $k, bool $hanyaAktif = false): array
{
   phSiapkan($k);
   $out = [];
   foreach (phQ($k, "SELECT * FROM produk_harga" . ($hanyaAktif ? " WHERE aktif = 1" : '') . " ORDER BY lini, urutan, FIELD(periode, 'bulan', 'tahun', 'sekali'), id") as $r) {
      $r['harga'] = (float) $r['harga'];
      $out[$r['lini']][] = $r;
   }
   return $out;
}

/** Daftar produk + jumlah faskes (aktif & seluruhnya, faskes terhapus status 99 tidak dihitung) + paket harga. */
function phProduk(mysqli $k): array
{
   lpSiapkanKolom($k);
   phSiapkan($k);
   $jumlah = [];
   // setting_clinic bisa punya baris ganda per id_customer: hitung per id_customer; faskes demo (produk_demo) tidak dihitung
   foreach (phQ($k, "SELECT lini_produk, COUNT(DISTINCT id_customer) total, COUNT(DISTINCT CASE WHEN COALESCE(status, 1) = 1 THEN id_customer END) aktif
         FROM setting_clinic WHERE COALESCE(status, 1) <> 99 AND id_customer NOT IN (SELECT id_customer FROM produk_demo) GROUP BY lini_produk") as $r) {
      $l = lpNormal($r['lini_produk']);
      $jumlah[$l]['total'] = ($jumlah[$l]['total'] ?? 0) + (int) $r['total'];
      $jumlah[$l]['aktif'] = ($jumlah[$l]['aktif'] ?? 0) + (int) $r['aktif'];
   }
   $harga = phHargaSemua($k);
   $demo = [];
   foreach (phQ($k, "SELECT d.lini, d.id_customer FROM produk_demo d JOIN setting_clinic sc ON sc.id_customer = d.id_customer AND COALESCE(sc.status, 1) <> 99") as $r) $demo[$r['lini']] = (int) $r['id_customer'];
   $out = [];
   foreach (PH_PRODUK as $lini => $p) {
      $out[] = $p + ['lini' => $lini, 'nama' => phNama($lini), 'faskes' => (int) ($jumlah[$lini]['total'] ?? 0), 'faskes_aktif' => (int) ($jumlah[$lini]['aktif'] ?? 0),
         'harga' => $harga[$lini] ?? [], 'demo' => $demo[$lini] ?? null, 'bisa_buka' => isset(LP_DAFTAR[$lini])];
   }
   return $out;
}

function phHargaSimpan(mysqli $k, array $in, string $oleh): int
{
   phSiapkan($k);
   $id = (int) ($in['id'] ?? 0);
   $lini = (string) ($in['lini'] ?? '');
   if (!isset(PH_PRODUK[$lini])) throw new RuntimeException('Produk tidak dikenal.');
   $nama = mb_substr(trim((string) ($in['nama_paket'] ?? '')), 0, 60);
   if ($nama === '') throw new RuntimeException('Nama paket wajib diisi.');
   $periode = (string) ($in['periode'] ?? '');
   if (!isset(PH_PERIODE[$periode])) throw new RuntimeException('Periode harga tidak valid.');
   // angka bulat; titik hanya diterima sebagai pemisah ribuan (5.000.000), bukan desimal
   $hargaIn = str_replace(' ', '', trim((string) ($in['harga'] ?? '')));
   if (preg_match('/^\d{1,3}(\.\d{3})+$/', $hargaIn)) $hargaIn = str_replace('.', '', $hargaIn);
   if ($hargaIn === '' || !preg_match('/^\d+$/', $hargaIn) || (float) $hargaIn > 9999999999) throw new RuntimeException('Harga harus angka bulat 0 – 9.999.999.999.');
   $harga = (float) $hargaIn;
   $ket = mb_substr(trim((string) ($in['keterangan'] ?? '')), 0, 255);
   $aktif = ($in['aktif'] ?? '1') === '0' ? 0 : 1;
   $urutan = (int) filter_var($in['urutan'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0, 'min_range' => -999, 'max_range' => 999]]);
   $ada = phQ($k, "SELECT id FROM produk_harga WHERE lini = ? AND nama_paket = ? AND periode = ? AND id <> ? LIMIT 1", 'sssi', [$lini, $nama, $periode, $id]);
   if ($ada) throw new RuntimeException('Paket dengan nama & periode yang sama sudah ada untuk produk ini.');
   if ($id > 0) {
      $lama = phHargaAmbil($k, $id);
      if (!$lama) throw new RuntimeException('Paket harga tidak ditemukan.');
      if ($lama['lini'] !== $lini) throw new RuntimeException('Produk paket tidak bisa dipindah.');
      $st = $k->prepare("UPDATE produk_harga SET nama_paket = ?, periode = ?, harga = ?, keterangan = ?, aktif = ?, urutan = ?, diubah_oleh = ? WHERE id = ?");
      $st->bind_param('ssdsiisi', $nama, $periode, $harga, $ket, $aktif, $urutan, $oleh, $id);
      $st->execute();
      $st->close();
      return $id;
   }
   $st = $k->prepare("INSERT INTO produk_harga (lini, nama_paket, periode, harga, keterangan, aktif, urutan, diubah_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
   $st->bind_param('sssdsiis', $lini, $nama, $periode, $harga, $ket, $aktif, $urutan, $oleh);
   $st->execute();
   $id = (int) $st->insert_id;
   $st->close();
   return $id;
}

function phHargaHapus(mysqli $k, int $id): array
{
   $p = phHargaAmbil($k, $id);
   if (!$p) throw new RuntimeException('Paket harga tidak ditemukan.');
   $st = $k->prepare("DELETE FROM produk_harga WHERE id = ?");
   $st->bind_param('i', $id);
   $st->execute();
   $st->close();
   return $p;
}

/**
 * Jumlah tagihan dari paket untuk periode (bulan): bulan -> harga × bulan; tahun -> harga × bulan / 12 (dibulatkan); sekali -> harga.
 * Sama dengan perhitungan di module/administrator/tagihan (JS).
 */
function phJumlahPeriode(array $paket, int $bulan): float
{
   $h = (float) $paket['harga'];
   return match ($paket['periode']) {
      'bulan' => $h * max(1, $bulan),
      'tahun' => round($h * max(1, $bulan) / 12),
      default => $h,
   };
}
