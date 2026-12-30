<?php
/**
 * RME Gigi (produk Klinik Gigi, setting_clinic.lini_produk = 'gigi'). Halaman: module/admin/rme_gigi.php,
 * API: controller/visit/rmeGigiController.php, cetak: module/admin/print/formulir_rme_gigi.php.
 *
 *  - gigi_status      : kondisi gigi per kunjungan (gigi, permukaan, kode odontogram). Status terkini per gigi = isian
 *                       kunjungan TERAKHIR yang mencatat gigi itu, jadi odontogram bersifat kumulatif lintas kunjungan.
 *  - gigi_pemeriksaan : pemeriksaan intraoral per kunjungan (oklusi, torus, palatum, diastema, anomali, OHI-S, dst.)
 *                       + snapshot DMF-T / def-t saat disimpan.
 *  - gigi_rencana     : rencana perawatan per pasien (per gigi). Saat ditandai selesai bisa langsung masuk tagihan
 *                       kunjungan (pasien_billing) memakai tarif klinik.
 *
 * Kode odontogram mengikuti nomenklatur formulir odontogram standar (huruf kecil 3 karakter).
 */

/** kode => [label, jenis: 'permukaan' (boleh per permukaan) | 'gigi' (seluruh gigi), warna] */
const RG_KODE = [
   'sou' => ['Normal / sehat', 'gigi', '#ffffff'],
   'car' => ['Karies', 'permukaan', '#111827'],
   'amf' => ['Tambalan amalgam', 'permukaan', '#6b7280'],
   'cof' => ['Tambalan komposit', 'permukaan', '#22c55e'],
   'gif' => ['Tambalan GIC', 'permukaan', '#14b8a6'],
   'fis' => ['Fissure sealant', 'permukaan', '#f472b6'],
   'inl' => ['Inlay', 'permukaan', '#a855f7'],
   'onl' => ['Onlay', 'permukaan', '#7c3aed'],
   'cfr' => ['Fraktur mahkota', 'gigi', '#f97316'],
   'nvt' => ['Gigi non-vital', 'gigi', '#facc15'],
   'rct' => ['Perawatan saluran akar', 'gigi', '#0ea5e9'],
   'rrx' => ['Sisa akar', 'gigi', '#dc2626'],
   'mis' => ['Gigi hilang', 'gigi', '#9ca3af'],
   'une' => ['Belum erupsi', 'gigi', '#e5e7eb'],
   'pre' => ['Erupsi sebagian', 'gigi', '#d1d5db'],
   'imx' => ['Impaksi', 'gigi', '#92400e'],
   'ano' => ['Anomali', 'gigi', '#c084fc'],
   'dia' => ['Diastema', 'gigi', '#fde68a'],
   'att' => ['Atrisi', 'gigi', '#fdba74'],
   'abr' => ['Abrasi', 'gigi', '#fcd34d'],
   'fmc' => ['Mahkota logam penuh', 'gigi', '#475569'],
   'poc' => ['Mahkota porselen', 'gigi', '#e2e8f0'],
   'mpc' => ['Mahkota logam-porselen', 'gigi', '#94a3b8'],
   'gmc' => ['Mahkota emas', 'gigi', '#eab308'],
   'ipx' => ['Implan', 'gigi', '#1e40af'],
   'meb' => ['Jembatan logam', 'gigi', '#334155'],
   'pob' => ['Jembatan porselen', 'gigi', '#cbd5e1'],
   'pon' => ['Pontik', 'gigi', '#64748b'],
   'abu' => ['Abutment', 'gigi', '#0f766e'],
   'prd' => ['Gigi tiruan sebagian', 'gigi', '#fb7185'],
   'fld' => ['Gigi tiruan penuh', 'gigi', '#e11d48'],
];
const RG_PERMUKAAN = ['M' => 'Mesial', 'D' => 'Distal', 'O' => 'Oklusal / insisal', 'L' => 'Lingual / palatal', 'B' => 'Bukal / labial'];
const RG_KODE_TAMBAL = ['amf', 'cof', 'gif', 'inl', 'onl', 'fmc', 'poc', 'mpc', 'gmc'];

/** Pilihan pemeriksaan intraoral (sesuai formulir odontogram). */
const RG_PERIKSA = [
   'oklusi' => ['Oklusi', ['Normal bite', 'Cross bite', 'Steep bite']],
   'torus_palatinus' => ['Torus palatinus', ['Tidak ada', 'Kecil', 'Sedang', 'Besar', 'Multiple']],
   'torus_mandibularis' => ['Torus mandibularis', ['Tidak ada', 'Sisi kiri', 'Sisi kanan', 'Kedua sisi']],
   'palatum' => ['Palatum', ['Dalam', 'Sedang', 'Rendah']],
   'gingiva' => ['Gingiva', ['Sehat', 'Gingivitis', 'Periodontitis']],
];
const RG_PERIKSA_TEKS = ['diastema' => 'Diastema', 'gigi_anomali' => 'Gigi anomali', 'lain' => 'Lain-lain', 'catatan' => 'Catatan pemeriksaan'];
const RG_PERIKSA_ANGKA = ['ohis_debris' => ['OHI-S debris', 0, 3], 'ohis_kalkulus' => ['OHI-S kalkulus', 0, 3],
   'foto' => ['Jumlah foto intraoral', 0, 50], 'rontgen_periapikal' => ['Jumlah rontgen periapikal', 0, 50], 'rontgen_panoramik' => ['Jumlah rontgen panoramik', 0, 10]];
const RG_STATUS_RENCANA = ['rencana', 'selesai', 'batal'];

/** Nomor gigi valid: tetap 11–48, susu 51–85. */
function rgGigiValid(int $no): bool
{
   $q = intdiv($no, 10);
   $p = $no % 10;
   return ($q >= 1 && $q <= 4 && $p >= 1 && $p <= 8) || ($q >= 5 && $q <= 8 && $p >= 1 && $p <= 5);
}

function rgSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   $k->query("CREATE TABLE IF NOT EXISTS gigi_status (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      id_patient VARCHAR(30) NOT NULL,
      visit_ID VARCHAR(40) NOT NULL,
      no_gigi TINYINT UNSIGNED NOT NULL,
      permukaan VARCHAR(1) NOT NULL DEFAULT '',
      kode VARCHAR(3) NOT NULL,
      catatan VARCHAR(255) NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_gs_pasien (id_customer, id_patient, no_gigi, id),
      KEY idx_gs_visit (id_customer, visit_ID)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $k->query("CREATE TABLE IF NOT EXISTS gigi_pemeriksaan (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      id_patient VARCHAR(30) NOT NULL,
      visit_ID VARCHAR(40) NOT NULL,
      data TEXT NOT NULL,
      dmft_d TINYINT UNSIGNED NOT NULL DEFAULT 0,
      dmft_m TINYINT UNSIGNED NOT NULL DEFAULT 0,
      dmft_f TINYINT UNSIGNED NOT NULL DEFAULT 0,
      deft_d TINYINT UNSIGNED NOT NULL DEFAULT 0,
      deft_e TINYINT UNSIGNED NOT NULL DEFAULT 0,
      deft_f TINYINT UNSIGNED NOT NULL DEFAULT 0,
      diubah_oleh VARCHAR(100) NULL,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_gp_visit (id_customer, visit_ID),
      KEY idx_gp_pasien (id_customer, id_patient)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $k->query("CREATE TABLE IF NOT EXISTS gigi_rencana (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_customer INT NOT NULL,
      id_patient VARCHAR(30) NOT NULL,
      visit_dibuat VARCHAR(40) NOT NULL,
      no_gigi TINYINT UNSIGNED NOT NULL DEFAULT 0,
      permukaan VARCHAR(5) NOT NULL DEFAULT '',
      diagnosa VARCHAR(255) NOT NULL DEFAULT '',
      tindakan VARCHAR(255) NOT NULL,
      id_tarif INT NULL,
      harga INT NOT NULL DEFAULT 0,
      status VARCHAR(10) NOT NULL DEFAULT 'rencana',
      visit_selesai VARCHAR(40) NULL,
      selesai_at DATETIME NULL,
      id_billing INT NULL,
      catatan VARCHAR(500) NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_gr_pasien (id_customer, id_patient, status)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   require_once __DIR__ . '/kolasi.php';
   kolasiSamakan($k, ['gigi_status', 'gigi_pemeriksaan', 'gigi_rencana']);
   $siap = true;
}

/** Kunjungan milik faskes -> [id_patient, visit_date, status_bayar, visit_status] atau null. */
function rgKunjungan(mysqli $k, string $visit, int $idc): ?array
{
   $st = $k->prepare("SELECT id_patient, visit_date, status_bayar, visit_status FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1");
   $st->bind_param('si', $visit, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r && (string) $r['id_patient'] !== '' ? $r : null;
}

/**
 * Status terkini semua gigi pasien: [no_gigi => ['visit_ID', 'tanggal', 'isi' => [[permukaan, kode, catatan], ...]]].
 * $sampai = visit_ID: hanya isian sampai kunjungan itu (untuk cetak ulang kunjungan lama); null = semua.
 */
function rgStatusTerkini(mysqli $k, int $idc, string $pasien, ?string $sampaiId = null): array
{
   $batas = PHP_INT_MAX;
   if ($sampaiId !== null) {
      $st = $k->prepare("SELECT MAX(id) FROM gigi_status WHERE id_customer = ? AND id_patient = ? AND visit_ID = ?");
      $st->bind_param('iss', $idc, $pasien, $sampaiId);
      $st->execute();
      $m = $st->get_result()->fetch_row()[0];
      $st->close();
      if ($m === null) { // kunjungan itu tidak mengisi odontogram: pakai isian kunjungan sampai tanggal kunjungan itu
         $st = $k->prepare("SELECT MAX(s.id) FROM gigi_status s
            JOIN pasien_visit pv ON pv.visit_ID = s.visit_ID AND pv.id_customer = s.id_customer
            WHERE s.id_customer = ? AND s.id_patient = ?
              AND pv.visit_date <= (SELECT visit_date FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1)");
         $st->bind_param('issi', $idc, $pasien, $sampaiId, $idc);
         $st->execute();
         $m = $st->get_result()->fetch_row()[0];
         $st->close();
      }
      $batas = (int) ($m ?? 0);
   }
   $st = $k->prepare("SELECT s.id, s.visit_ID, s.no_gigi, s.permukaan, s.kode, s.catatan, s.created_at
      FROM gigi_status s WHERE s.id_customer = ? AND s.id_patient = ? ORDER BY s.no_gigi, s.id");
   $st->bind_param('is', $idc, $pasien);
   $st->execute();
   $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   $akhir = []; // no_gigi => visit_ID dari isian terbaru
   foreach ($rows as $r) if ((int) $r['id'] <= $batas) $akhir[(int) $r['no_gigi']] = [$r['visit_ID'], (int) $r['id']];
   $hasil = [];
   foreach ($rows as $r) {
      $no = (int) $r['no_gigi'];
      if ((int) $r['id'] > $batas || !isset($akhir[$no]) || $akhir[$no][0] !== $r['visit_ID']) continue;
      $hasil[$no] ??= ['visit_ID' => $r['visit_ID'], 'tanggal' => $r['created_at'], 'isi' => []];
      $hasil[$no]['isi'][] = ['permukaan' => $r['permukaan'], 'kode' => $r['kode'], 'catatan' => (string) $r['catatan']];
   }
   return $hasil;
}

/** DMF-T (gigi tetap) dan def-t (gigi susu) dari status terkini. */
function rgDmf(array $status): array
{
   $h = ['dmft_d' => 0, 'dmft_m' => 0, 'dmft_f' => 0, 'deft_d' => 0, 'deft_e' => 0, 'deft_f' => 0];
   foreach ($status as $no => $s) {
      $kode = array_column($s['isi'], 'kode');
      $susu = intdiv((int) $no, 10) >= 5;
      $karies = in_array('car', $kode, true);
      $sisaAkar = in_array('rrx', $kode, true);
      $hilang = in_array('mis', $kode, true);
      $tambal = (bool) array_intersect($kode, RG_KODE_TAMBAL);
      if ($susu) {
         if ($karies) $h['deft_d']++;
         elseif ($sisaAkar) $h['deft_e']++;
         elseif ($tambal) $h['deft_f']++;
      } else {
         if ($karies || $sisaAkar) $h['dmft_d']++;
         elseif ($hilang) $h['dmft_m']++;
         elseif ($tambal) $h['dmft_f']++;
      }
   }
   return $h;
}

/**
 * Validasi isian satu gigi: [['permukaan' => ..., 'kode' => ..., 'catatan' => ...], ...] -> isian bersih.
 * Kode seluruh gigi wajib tanpa permukaan; kode permukaan boleh dengan/tanpa permukaan. 'sou' tidak boleh digabung.
 */
function rgBersihkanIsi(array $isi): array
{
   $bersih = [];
   $kunci = [];
   foreach ($isi as $x) {
      if (!is_array($x)) throw new RuntimeException('Isian gigi tidak valid.');
      $kode = strtolower(trim((string) ($x['kode'] ?? '')));
      $perm = strtoupper(trim((string) ($x['permukaan'] ?? '')));
      if (!isset(RG_KODE[$kode])) throw new RuntimeException("Kode odontogram \"$kode\" tidak dikenal.");
      if ($perm !== '' && !isset(RG_PERMUKAAN[$perm])) throw new RuntimeException('Permukaan gigi tidak valid.');
      if ($perm !== '' && RG_KODE[$kode][1] !== 'permukaan') throw new RuntimeException(RG_KODE[$kode][0] . ' berlaku untuk seluruh gigi, bukan per permukaan.');
      $k = $perm . '|' . $kode;
      if (isset($kunci[$k])) continue;
      $kunci[$k] = true;
      $bersih[] = ['permukaan' => $perm, 'kode' => $kode, 'catatan' => mb_substr(trim((string) ($x['catatan'] ?? '')), 0, 255)];
   }
   if (count($bersih) > 1 && in_array('sou', array_column($bersih, 'kode'), true)) throw new RuntimeException('"Normal / sehat" tidak bisa digabung dengan kondisi lain.');
   if (count($bersih) > 12) throw new RuntimeException('Terlalu banyak kondisi untuk satu gigi.');
   return $bersih;
}

/** Simpan kondisi satu gigi pada kunjungan ini (mengganti isian gigi itu di kunjungan yang sama). Isi kosong = hapus. */
function rgSimpanGigi(mysqli $k, int $idc, string $visit, string $pasien, int $no, array $isi, string $oleh): void
{
   if (!rgGigiValid($no)) throw new RuntimeException('Nomor gigi tidak valid.');
   $isi = rgBersihkanIsi($isi);
   $k->begin_transaction();
   try {
      $st = $k->prepare("DELETE FROM gigi_status WHERE id_customer = ? AND visit_ID = ? AND no_gigi = ?");
      $st->bind_param('isi', $idc, $visit, $no);
      $st->execute();
      $st->close();
      if ($isi) {
         $st = $k->prepare("INSERT INTO gigi_status (id_customer, id_patient, visit_ID, no_gigi, permukaan, kode, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
         foreach ($isi as $x) {
            $st->bind_param('ississss', $idc, $pasien, $visit, $no, $x['permukaan'], $x['kode'], $x['catatan'], $oleh);
            $st->execute();
         }
         $st->close();
      }
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
}

/** Bersihkan isian pemeriksaan intraoral. */
function rgBersihkanPeriksa(array $in): array
{
   $d = [];
   foreach (RG_PERIKSA as $f => [$label, $opsi]) {
      $v = trim((string) ($in[$f] ?? ''));
      if ($v !== '' && !in_array($v, $opsi, true)) throw new RuntimeException("Pilihan $label tidak valid.");
      $d[$f] = $v;
   }
   foreach (RG_PERIKSA_TEKS as $f => $label) $d[$f] = mb_substr(trim((string) ($in[$f] ?? '')), 0, 1000);
   foreach (RG_PERIKSA_ANGKA as $f => [$label, $min, $max]) {
      $v = trim((string) ($in[$f] ?? ''));
      if ($v === '') { $d[$f] = ''; continue; }
      if (!is_numeric($v) || (float) $v < $min || (float) $v > $max) throw new RuntimeException("{$label} harus {$min}–{$max}.");
      $d[$f] = (string) (0 + $v);
   }
   return $d;
}

function rgAmbilPeriksa(mysqli $k, int $idc, string $visit): ?array
{
   $st = $k->prepare("SELECT * FROM gigi_pemeriksaan WHERE id_customer = ? AND visit_ID = ? LIMIT 1");
   $st->bind_param('is', $idc, $visit);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$r) return null;
   $r['data'] = json_decode((string) $r['data'], true) ?: [];
   return $r;
}

function rgSimpanPeriksa(mysqli $k, int $idc, string $visit, string $pasien, array $in, string $oleh): array
{
   $d = rgBersihkanPeriksa($in);
   $dmf = rgDmf(rgStatusTerkini($k, $idc, $pasien));
   $json = json_encode($d, JSON_UNESCAPED_UNICODE);
   $st = $k->prepare("INSERT INTO gigi_pemeriksaan (id_customer, id_patient, visit_ID, data, dmft_d, dmft_m, dmft_f, deft_d, deft_e, deft_f, diubah_oleh)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ON DUPLICATE KEY UPDATE data = VALUES(data), dmft_d = VALUES(dmft_d), dmft_m = VALUES(dmft_m), dmft_f = VALUES(dmft_f),
         deft_d = VALUES(deft_d), deft_e = VALUES(deft_e), deft_f = VALUES(deft_f), diubah_oleh = VALUES(diubah_oleh)");
   $st->bind_param('isssiiiiiis', $idc, $pasien, $visit, $json, $dmf['dmft_d'], $dmf['dmft_m'], $dmf['dmft_f'], $dmf['deft_d'], $dmf['deft_e'], $dmf['deft_f'], $oleh);
   $st->execute();
   $st->close();
   return ['data' => $d] + $dmf;
}

function rgRencana(mysqli $k, int $idc, string $pasien): array
{
   $st = $k->prepare("SELECT r.*, pv.visit_date AS tanggal_dibuat FROM gigi_rencana r
      LEFT JOIN pasien_visit pv ON pv.visit_ID = r.visit_dibuat AND pv.id_customer = r.id_customer
      WHERE r.id_customer = ? AND r.id_patient = ? ORDER BY FIELD(r.status, 'rencana', 'selesai', 'batal'), r.no_gigi, r.id");
   $st->bind_param('is', $idc, $pasien);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

function rgRencanaAmbil(mysqli $k, int $idc, int $id): ?array
{
   $st = $k->prepare("SELECT * FROM gigi_rencana WHERE id = ? AND id_customer = ? LIMIT 1");
   $st->bind_param('ii', $id, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

/** Tarif aktif klinik (untuk rencana perawatan). */
function rgTarif(mysqli $k, int $idc): array
{
   try {
      $st = $k->prepare("SELECT id_tarif, tarif_name, tarif_amount FROM ms_tarif WHERE id_customer = ? AND COALESCE(tarif_status, '1') <> '0' ORDER BY tarif_name LIMIT 1000");
      $st->bind_param('i', $idc);
      $st->execute();
      $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      return $r;
   } catch (Throwable $e) {
      return [];
   }
}

function rgTarifAmbil(mysqli $k, int $idc, int $id): ?array
{
   foreach (rgTarif($k, $idc) as $t) if ((int) $t['id_tarif'] === $id) return $t;
   return null;
}

/** Tambah rencana perawatan. */
function rgRencanaTambah(mysqli $k, int $idc, string $visit, string $pasien, array $in, string $oleh): int
{
   $no = (int) ($in['no_gigi'] ?? 0);
   if ($no !== 0 && !rgGigiValid($no)) throw new RuntimeException('Nomor gigi tidak valid.');
   $perm = strtoupper(preg_replace('/[^MDOLB]/i', '', (string) ($in['permukaan'] ?? '')));
   $perm = implode('', array_unique(str_split($perm ?: ''))) ?: '';
   $idTarif = (int) ($in['id_tarif'] ?? 0);
   $tindakan = trim((string) ($in['tindakan'] ?? ''));
   $harga = 0;
   if ($idTarif > 0) {
      $t = rgTarifAmbil($k, $idc, $idTarif);
      if (!$t) throw new RuntimeException('Tarif tidak ditemukan atau nonaktif.');
      if ($tindakan === '') $tindakan = (string) $t['tarif_name'];
      $harga = (int) $t['tarif_amount'];
   } else {
      $idTarif = null;
   }
   if ($tindakan === '') throw new RuntimeException('Tindakan wajib diisi (pilih tarif atau tulis tindakan).');
   $tindakan = mb_substr($tindakan, 0, 255);
   $diagnosa = mb_substr(trim((string) ($in['diagnosa'] ?? '')), 0, 255);
   $catatan = mb_substr(trim((string) ($in['catatan'] ?? '')), 0, 500);
   $st = $k->prepare("INSERT INTO gigi_rencana (id_customer, id_patient, visit_dibuat, no_gigi, permukaan, diagnosa, tindakan, id_tarif, harga, catatan, dibuat_oleh)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
   $st->bind_param('ississsiiss', $idc, $pasien, $visit, $no, $perm, $diagnosa, $tindakan, $idTarif, $harga, $catatan, $oleh);
   $st->execute();
   $id = (int) $k->insert_id;
   $st->close();
   return $id;
}

/**
 * Tandai rencana selesai pada kunjungan ini. $tagih = masukkan ke tagihan kunjungan (pasien_billing) bila ada harga.
 * Kembalikan ['id_billing' => ?int].
 */
function rgRencanaSelesai(mysqli $k, int $idc, int $id, string $visit, array $kunjungan, bool $tagih): array
{
   $r = rgRencanaAmbil($k, $idc, $id);
   if (!$r) throw new RuntimeException('Rencana perawatan tidak ditemukan.');
   if ($r['status'] !== 'rencana') throw new RuntimeException('Rencana ini sudah ' . $r['status'] . '.');
   if ((string) $kunjungan['id_patient'] !== (string) $r['id_patient']) throw new RuntimeException('Rencana bukan milik pasien kunjungan ini.');
   $tagih = $tagih && (int) $r['harga'] > 0;
   if ($tagih && (int) $kunjungan['status_bayar'] === 1) throw new RuntimeException('Tagihan kunjungan ini sudah lunas. Tandai selesai tanpa ditagihkan, atau batalkan pembayaran di kasir dulu.');
   if ($tagih && (int) $kunjungan['visit_status'] === 99) throw new RuntimeException('Kunjungan sudah dibatalkan.');
   $k->begin_transaction();
   try {
      $idBilling = null;
      if ($tagih) {
         do {
            $nomor = 'BIL-' . random_int(100000, 999999); // format sama dengan controller/visit/billingController.php
            $c = $k->prepare("SELECT 1 FROM pasien_billing WHERE billing_number = ? LIMIT 1");
            $c->bind_param('s', $nomor);
            $c->execute();
            $ada = (bool) $c->get_result()->fetch_row();
            $c->close();
         } while ($ada);
         $item = mb_substr($r['tindakan'] . ($r['no_gigi'] ? ' (gigi ' . $r['no_gigi'] . ($r['permukaan'] ? ' ' . $r['permukaan'] : '') . ')' : ''), 0, 255);
         $kat = 'Tindakan';
         $harga = (int) $r['harga'];
         $qty = 1;
         $diskon = 0;
         $cat = 'Dari rencana perawatan gigi';
         $st = $k->prepare("INSERT INTO pasien_billing (billing_number, id_customer, id_visit, billing_item, billing_category, billing_price, billing_qty, billing_discount, billing_notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
         $st->bind_param('sisssiiis', $nomor, $idc, $visit, $item, $kat, $harga, $qty, $diskon, $cat);
         $st->execute();
         $idBilling = (int) $k->insert_id;
         $st->close();
      }
      $st = $k->prepare("UPDATE gigi_rencana SET status = 'selesai', visit_selesai = ?, selesai_at = NOW(), id_billing = ? WHERE id = ? AND id_customer = ? AND status = 'rencana'");
      $st->bind_param('siii', $visit, $idBilling, $id, $idc);
      $st->execute();
      if ($st->affected_rows !== 1) throw new RuntimeException('Rencana sudah diubah pengguna lain.');
      $st->close();
      $k->commit();
      return ['id_billing' => $idBilling];
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
}
