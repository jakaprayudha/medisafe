<?php
/**
 * WA Blast superadmin: kirim satu pesan ke banyak nomor (PIC faskes dan/atau nomor manual) lewat WhatsApp gateway
 * bersama (Fonnte / Watzap / Wablas / Webhook — pengaturan di kk_setting, utility/kesehatanKlien.php).
 *
 *  - wa_blast        : satu kiriman (judul, pesan template, jeda, jumlah terkirim/gagal, status)
 *  - wa_blast_target : satu baris per nomor (status antri -> proses -> terkirim | gagal)
 *
 * Pengiriman bertahap: browser memanggil wbKirimBerikut() berulang. Server menjaga jeda minimal antar pesan per blast
 * (wbIzinKirim), jadi dua tab yang terbuka tidak membuat pengiriman lebih cepat dari jeda — melindungi nomor dari
 * blokir WhatsApp dan batas gateway (Watzap: 30 pesan/menit per nomor).
 * Dipakai controller/master/waBlastController.php dan module/administrator/wa-blast.php.
 */
require_once __DIR__ . '/kesehatanKlien.php';

const WB_MAKS_TARGET = 2000;
const WB_MAKS_PESAN = 4000;
const WB_JEDA_MIN = 3;
const WB_JEDA_MAKS = 300;
const WB_JEDA_BAWAAN = 10;
const WB_STATUS = ['berjalan', 'jeda', 'selesai', 'batal'];

function wbSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   $k->query("CREATE TABLE IF NOT EXISTS wa_blast (
      id INT AUTO_INCREMENT PRIMARY KEY,
      judul VARCHAR(150) NOT NULL,
      pesan TEXT NOT NULL,
      gateway VARCHAR(20) NOT NULL DEFAULT '',
      jeda_detik INT NOT NULL DEFAULT 10,
      total INT NOT NULL DEFAULT 0,
      terkirim INT NOT NULL DEFAULT 0,
      gagal INT NOT NULL DEFAULT 0,
      status VARCHAR(10) NOT NULL DEFAULT 'berjalan',
      terakhir_kirim DATETIME(3) NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      selesai_at DATETIME NULL,
      KEY idx_wb_status (status, created_at)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $k->query("CREATE TABLE IF NOT EXISTS wa_blast_target (
      id INT AUTO_INCREMENT PRIMARY KEY,
      id_blast INT NOT NULL,
      id_customer INT NULL,
      nama VARCHAR(150) NOT NULL DEFAULT '',
      klinik VARCHAR(150) NOT NULL DEFAULT '',
      nomor VARCHAR(20) NOT NULL,
      status VARCHAR(10) NOT NULL DEFAULT 'antri',
      keterangan VARCHAR(300) NULL,
      kunci VARCHAR(32) NULL,
      diproses_at DATETIME NULL,
      dikirim_at DATETIME NULL,
      KEY idx_wbt_antri (id_blast, status, id),
      UNIQUE KEY uq_wbt_nomor (id_blast, nomor)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $siap = true;
}

/** Daftar faskes beserta PIC & nomor WA (untuk memilih penerima). */
function wbDaftarFaskes(mysqli $k): array
{
   $adaBpjs = kkAdaKolom($k, 'setting_clinic', 'layanan_bpjs');
   $adaLini = kkAdaKolom($k, 'setting_clinic', 'lini_produk');
   $rows = kkBaris($k, "SELECT sc.id_customer, sc.clinic_name, sc.status"
      . ($adaBpjs ? ", sc.layanan_bpjs" : ", 1 layanan_bpjs") . ($adaLini ? ", sc.lini_produk" : ", 'klinik' lini_produk") . ",
         mf.pic_name, mf.pic_phone, mf.contract_end
      FROM setting_clinic sc LEFT JOIN ms_faskes mf ON mf.id_clinic = sc.id
      WHERE sc.status != 99 ORDER BY sc.id");
   $hasil = [];
   $sudah = [];
   foreach ($rows as $r) {
      $idc = (int) $r['id_customer'];
      if (isset($sudah[$idc])) continue; // id_customer ganda (data lama): pakai baris asli (id terkecil)
      $sudah[$idc] = true;
      $akhir = (string) ($r['contract_end'] ?? '');
      $kontrak = ($akhir === '' || $akhir < '1971-01-01') ? 'tanpa' : ($akhir < date('Y-m-d') ? 'habis' : 'aktif');
      $hasil[] = [
         'id_customer' => $idc,
         'klinik' => (string) $r['clinic_name'],
         'pic' => (string) ($r['pic_name'] ?? ''),
         'nomor' => kkNomorWa((string) ($r['pic_phone'] ?? '')),
         'aktif' => (string) $r['status'] !== '0',
         'bpjs' => (int) $r['layanan_bpjs'] === 1,
         'lini' => in_array($r['lini_produk'] ?? '', ['praktik', 'gigi', 'puskesmas', 'kecantikan', 'hewan'], true) ? $r['lini_produk'] : 'klinik',
         'kontrak' => $kontrak,
      ];
   }
   usort($hasil, fn($x, $y) => strcasecmp($x['klinik'], $y['klinik']) ?: $x['id_customer'] <=> $y['id_customer']);
   return $hasil;
}

/** "08123,Nama" per baris -> [[nomor, nama], ...] + daftar baris tidak valid. */
function wbParseManual(string $teks): array
{
   $ok = $salah = [];
   foreach (preg_split('/\r\n|\r|\n/', $teks) as $baris) {
      $baris = trim($baris);
      if ($baris === '') continue;
      $bag = preg_split('/[,;\t]/', $baris, 2);
      $no = kkNomorWa($bag[0]);
      if ($no === '') { $salah[] = mb_substr($baris, 0, 40); continue; }
      $ok[] = [$no, trim(mb_substr($bag[1] ?? '', 0, 150))];
   }
   return [$ok, $salah];
}

/** Isi variabel template: {nama} {pic} {klinik}. */
function wbIsiPesan(string $tpl, array $t): string
{
   $nama = trim((string) ($t['nama'] ?? ''));
   return strtr($tpl, [
      '{nama}' => $nama !== '' ? $nama : 'Bapak/Ibu',
      '{pic}' => $nama !== '' ? $nama : 'Bapak/Ibu',
      '{klinik}' => trim((string) ($t['klinik'] ?? '')) ?: '-',
   ]);
}

/**
 * Buat blast. $faskes = daftar id_customer (nomor diambil ulang dari database, bukan dari browser),
 * $manual = teks nomor manual. Kembalikan [id_blast, ringkasan] atau melempar RuntimeException.
 */
function wbBuat(mysqli $k, string $judul, string $pesan, int $jeda, array $faskes, string $manual, string $gateway, string $oleh): array
{
   wbSiapkan($k);
   $judul = trim(mb_substr($judul, 0, 150));
   $pesan = trim($pesan);
   if ($judul === '') throw new RuntimeException('Judul blast wajib diisi.');
   if ($pesan === '') throw new RuntimeException('Pesan wajib diisi.');
   if (mb_strlen($pesan) > WB_MAKS_PESAN) throw new RuntimeException('Pesan maksimal ' . WB_MAKS_PESAN . ' karakter.');
   $jeda = max(WB_JEDA_MIN, min(WB_JEDA_MAKS, $jeda));

   $target = [];   // nomor => baris (dedup per nomor)
   $tanpaNomor = 0;
   if ($faskes) {
      $pilih = array_flip(array_map('intval', $faskes));
      foreach (wbDaftarFaskes($k) as $f) {
         if (!isset($pilih[$f['id_customer']])) continue;
         if ($f['nomor'] === '') { $tanpaNomor++; continue; }
         $target[$f['nomor']] ??= ['id_customer' => $f['id_customer'], 'nama' => $f['pic'], 'klinik' => $f['klinik'], 'nomor' => $f['nomor']];
      }
   }
   [$man, $salah] = wbParseManual($manual);
   foreach ($man as [$no, $nama]) $target[$no] ??= ['id_customer' => null, 'nama' => $nama, 'klinik' => '', 'nomor' => $no];

   if (!$target) throw new RuntimeException('Tidak ada nomor WhatsApp valid yang dipilih.' . ($tanpaNomor ? " ($tanpaNomor faskes belum punya nomor PIC.)" : ''));
   if (count($target) > WB_MAKS_TARGET) throw new RuntimeException('Maksimal ' . WB_MAKS_TARGET . ' nomor per blast.');

   $k->begin_transaction();
   try {
      $st = $k->prepare("INSERT INTO wa_blast (judul, pesan, gateway, jeda_detik, total, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?)");
      $total = count($target);
      $st->bind_param('sssiis', $judul, $pesan, $gateway, $jeda, $total, $oleh);
      $st->execute();
      $id = (int) $k->insert_id;
      $st->close();
      $st = $k->prepare("INSERT INTO wa_blast_target (id_blast, id_customer, nama, klinik, nomor) VALUES (?, ?, ?, ?, ?)");
      foreach ($target as $t) {
         $st->bind_param('iisss', $id, $t['id_customer'], $t['nama'], $t['klinik'], $t['nomor']);
         $st->execute();
      }
      $st->close();
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return [$id, ['total' => count($target), 'tanpa_nomor' => $tanpaNomor, 'manual_salah' => $salah]];
}

function wbAmbil(mysqli $k, int $id): ?array
{
   wbSiapkan($k);
   $st = $k->prepare("SELECT * FROM wa_blast WHERE id = ?");
   $st->bind_param('i', $id);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   return $r ?: null;
}

/** Hitung ulang terkirim/gagal dari target, tandai selesai bila antrean habis. */
function wbSegarkan(mysqli $k, int $id): ?array
{
   $k->query("UPDATE wa_blast b SET
         terkirim = (SELECT COUNT(*) FROM wa_blast_target t WHERE t.id_blast = b.id AND t.status = 'terkirim'),
         gagal = (SELECT COUNT(*) FROM wa_blast_target t WHERE t.id_blast = b.id AND t.status = 'gagal')
      WHERE b.id = " . (int) $id);
   $k->query("UPDATE wa_blast b SET status = 'selesai', selesai_at = NOW()
      WHERE b.id = " . (int) $id . " AND b.status IN ('berjalan', 'jeda')
        AND NOT EXISTS (SELECT 1 FROM wa_blast_target t WHERE t.id_blast = b.id AND t.status IN ('antri', 'proses'))");
   return wbAmbil($k, $id);
}

/**
 * Jaga jeda minimal: true bila boleh mengirim sekarang (sekaligus mencatat waktu kirim).
 * Atomik, jadi permintaan bersamaan dari dua tab hanya satu yang lolos.
 */
function wbIzinKirim(mysqli $k, int $id): bool
{
   $st = $k->prepare("UPDATE wa_blast SET terakhir_kirim = NOW(3)
      WHERE id = ? AND status = 'berjalan'
        AND (terakhir_kirim IS NULL OR terakhir_kirim <= NOW(3) - INTERVAL (jeda_detik * 1000 - 500) * 1000 MICROSECOND)");
   $st->bind_param('i', $id);
   $st->execute();
   $ok = $st->affected_rows === 1;
   $st->close();
   return $ok;
}

/**
 * Kirim satu pesan berikutnya dari antrean blast. Kembalikan
 * ['hasil' => 'terkirim'|'gagal'|'tunggu'|'habis'|'berhenti', 'target' => ?, 'pesan' => ?, 'blast' => row].
 */
function wbKirimBerikut(mysqli $k, int $id, array $setting): array
{
   $b = wbAmbil($k, $id);
   if (!$b) throw new RuntimeException('Blast tidak ditemukan.');
   if ($b['status'] !== 'berjalan') return ['hasil' => 'berhenti', 'blast' => $b];

   // target yang tertinggal di 'proses' > 2 menit (permintaan terputus): status kirim tidak pasti -> gagal, tidak dikirim ulang
   $k->query("UPDATE wa_blast_target SET status = 'gagal', keterangan = 'Status tidak pasti (proses terputus) — tidak dikirim ulang agar tidak dobel'
      WHERE id_blast = " . (int) $id . " AND status = 'proses' AND diproses_at < NOW() - INTERVAL 2 MINUTE");

   $ada = $k->query("SELECT 1 FROM wa_blast_target WHERE id_blast = " . (int) $id . " AND status = 'antri' LIMIT 1")->fetch_row();
   if (!$ada) return ['hasil' => 'habis', 'blast' => wbSegarkan($k, $id)];

   if (!wbIzinKirim($k, $id)) {
      $b = wbAmbil($k, $id);
      return ['hasil' => $b['status'] === 'berjalan' ? 'tunggu' : 'berhenti', 'blast' => $b];
   }

   // klaim satu target secara atomik
   $kunci = bin2hex(random_bytes(16));
   $st = $k->prepare("UPDATE wa_blast_target SET status = 'proses', kunci = ?, diproses_at = NOW()
      WHERE id_blast = ? AND status = 'antri' ORDER BY id LIMIT 1");
   $st->bind_param('si', $kunci, $id);
   $st->execute();
   $dapat = $st->affected_rows === 1;
   $st->close();
   if (!$dapat) return ['hasil' => 'habis', 'blast' => wbSegarkan($k, $id)];
   $st = $k->prepare("SELECT * FROM wa_blast_target WHERE id_blast = ? AND kunci = ? LIMIT 1");
   $st->bind_param('is', $id, $kunci);
   $st->execute();
   $t = $st->get_result()->fetch_assoc();
   $st->close();

   try {
      [$ok, $ket] = kkKirimWa($setting, $t['nomor'], wbIsiPesan($b['pesan'], $t));
   } catch (Throwable $e) {
      [$ok, $ket] = [false, 'Error: ' . $e->getMessage()];
   }
   $status = $ok ? 'terkirim' : 'gagal';
   $ket = mb_substr((string) $ket, 0, 300);
   $st = $k->prepare("UPDATE wa_blast_target SET status = ?, keterangan = ?, dikirim_at = NOW(), kunci = NULL WHERE id = ?");
   $tid = (int) $t['id'];
   $st->bind_param('ssi', $status, $ket, $tid);
   $st->execute();
   $st->close();

   return ['hasil' => $status, 'pesan' => $ket, 'target' => ['nomor' => $t['nomor'], 'nama' => $t['nama'], 'klinik' => $t['klinik']], 'blast' => wbSegarkan($k, $id)];
}

/** Ubah status blast: jeda | lanjut | batal. */
function wbUbahStatus(mysqli $k, int $id, string $aksi): array
{
   $b = wbAmbil($k, $id);
   if (!$b) throw new RuntimeException('Blast tidak ditemukan.');
   $ke = ['jeda' => 'jeda', 'lanjut' => 'berjalan', 'batal' => 'batal'][$aksi] ?? null;
   if (!$ke) throw new RuntimeException('Aksi tidak dikenal.');
   if (in_array($b['status'], ['selesai', 'batal'], true)) throw new RuntimeException('Blast sudah ' . $b['status'] . '.');
   $st = $k->prepare("UPDATE wa_blast SET status = ?, selesai_at = IF(? = 'batal', NOW(), selesai_at) WHERE id = ? AND status IN ('berjalan', 'jeda')");
   $st->bind_param('ssi', $ke, $ke, $id);
   $st->execute();
   $st->close();
   if ($ke === 'batal') {
      $k->query("UPDATE wa_blast_target SET status = 'gagal', keterangan = 'Dibatalkan sebelum dikirim' WHERE id_blast = " . (int) $id . " AND status = 'antri'");
   }
   return wbSegarkan($k, $id);
}

/** Kirim ulang nomor yang gagal: buat antrean lagi untuk target gagal di blast yang sama. */
function wbUlangGagal(mysqli $k, int $id): int
{
   $b = wbAmbil($k, $id);
   if (!$b) throw new RuntimeException('Blast tidak ditemukan.');
   // yang statusnya tidak pasti (mungkin sudah sampai) tidak diulang agar penerima tidak menerima dua kali
   $k->query("UPDATE wa_blast_target SET status = 'antri', keterangan = NULL, dikirim_at = NULL
      WHERE id_blast = " . (int) $id . " AND status = 'gagal' AND (keterangan IS NULL OR keterangan NOT LIKE 'Status tidak pasti%')");
   $n = $k->affected_rows;
   if ($n > 0) $k->query("UPDATE wa_blast SET status = 'berjalan', selesai_at = NULL WHERE id = " . (int) $id);
   wbSegarkan($k, $id);
   return $n;
}
