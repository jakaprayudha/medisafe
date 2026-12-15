<?php
/**
 * Kode verifikasi QR surat (module/letter/print/* -> module/letter/verifikasi-*.php).
 *
 * Dulu QR berisi md5(id surat); id berurutan sehingga link surat lain mudah ditebak dan halaman verifikasi publik
 * menampilkan data pribadi pasien. Sekarang:
 * - QR baru memakai kode acak 32 karakter per surat (tabel surat_verifikasi, tabel surat lama tidak diubah).
 * - Link lama (md5) tetap dikenali agar surat yang sudah tercetak tetap bisa diverifikasi, tetapi hanya
 *   menampilkan ringkasan (data klinis disembunyikan).
 * - Identitas pasien di halaman verifikasi selalu disamarkan (nama sebagian, NIK sebagian, tanpa alamat/tanggal lahir).
 */

/** jenis -> tabel surat */
const VS_TABEL = ['sakit' => 'surat_sakit', 'sehat' => 'surat_sehat', 'berobat' => 'surat_berobat', 'kematian' => 'surat_kematian',
   'mata' => 'surat_pemeriksaan_mata', 'rawatinap' => 'surat_rawat_inap'];
const VS_DISEMBUNYIKAN = '(disembunyikan)';

function vsSiapTabel(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS surat_verifikasi (
      id INT AUTO_INCREMENT PRIMARY KEY,
      jenis VARCHAR(20) NOT NULL,
      id_surat INT NOT NULL,
      kode CHAR(32) NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uk_kode (kode),
      UNIQUE KEY uk_surat (jenis, id_surat)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

/** Kode verifikasi surat (dibuat sekali, dipakai ulang setiap cetak). Gagal -> md5(id) seperti sebelumnya. */
function vsKode(mysqli $db, string $jenis, int $idSurat): string
{
   try {
      vsSiapTabel($db);
      for ($i = 0; $i < 2; $i++) {
         $st = $db->prepare("SELECT kode FROM surat_verifikasi WHERE jenis = ? AND id_surat = ?");
         $st->bind_param('si', $jenis, $idSurat);
         $st->execute();
         $kode = $st->get_result()->fetch_row()[0] ?? null;
         $st->close();
         if ($kode) return $kode;
         $baru = bin2hex(random_bytes(16));
         $ins = $db->prepare("INSERT IGNORE INTO surat_verifikasi (jenis, id_surat, kode) VALUES (?, ?, ?)");
         $ins->bind_param('sis', $jenis, $idSurat, $baru);
         $ins->execute();
         $ins->close();
      }
   } catch (Throwable $e) {
      error_log('[verifikasiSurat] kode: ' . $e->getMessage());
   }
   return md5((string) $idSurat);
}

/** URL verifikasi untuk QR. $halaman: nama file verifikasi tanpa .php, mis. 'verifikasi-surat-sakit'. */
function vsUrl(mysqli $db, string $jenis, int $idSurat, string $halaman): string
{
   return 'https://app.medisafe.id/module/letter/' . $halaman . '?id=' . urlencode(vsKode($db, $jenis, $idSurat));
}

/**
 * Terjemahkan parameter ?id= halaman verifikasi menjadi id surat.
 * Mengembalikan [id (string, '' bila tidak ditemukan), legacy]: legacy=true bila link lama md5(id) -> data klinis disembunyikan.
 */
function vsCari(mysqli $db, string $jenis, string $param): array
{
   $param = strtolower(trim($param));
   $tabel = VS_TABEL[$jenis] ?? null;
   if (!$tabel || !preg_match('/^[a-f0-9]{32}$/', $param)) return ['', false];
   try {
      if ($db->query("SHOW TABLES LIKE 'surat_verifikasi'")->fetch_row()) {
         $st = $db->prepare("SELECT id_surat FROM surat_verifikasi WHERE kode = ? AND jenis = ?");
         $st->bind_param('ss', $param, $jenis);
         $st->execute();
         $id = $st->get_result()->fetch_row()[0] ?? null;
         $st->close();
         if ($id !== null) return [(string) $id, false];
      }
      // link lama: QR surat yang tercetak sebelum kode acak
      $st = $db->prepare("SELECT id FROM `$tabel` WHERE MD5(id) = ? LIMIT 1");
      $st->bind_param('s', $param);
      $st->execute();
      $id = $st->get_result()->fetch_row()[0] ?? null;
      $st->close();
      if ($id !== null) return [(string) $id, true];
   } catch (Throwable $e) {
      error_log('[verifikasiSurat] cari: ' . $e->getMessage());
   }
   return ['', false];
}

/**
 * Diagnosa Surat Keterangan Rawat Inap; dipakai cetakan DAN halaman verifikasi QR agar selalu sama.
 * Urutan: diagnosa utama dari resume medis -> diagnosa kunjungan (masuk) -> diagnosa PCare (kdDiag1) -> yang tersimpan di surat.
 */
function vsDiagnosaRanap(mysqli $db, $idVisit, string $tersimpan = ''): string
{
   try {
      $st = $db->prepare("SELECT diagnosa_utama, diagnosa, kdDiag1, nmDiag1 FROM pasien_visit WHERE id_visit = ? LIMIT 1");
      $st->bind_param('s', $idVisit);
      $st->execute();
      $v = $st->get_result()->fetch_assoc() ?: [];
      $st->close();
      // format lama bisa memuat beberapa diagnosa dipisah ";" -> yang pertama adalah diagnosa utama
      $dx = trim(explode(';', (string) ($v['diagnosa_utama'] ?? ''))[0]) ?: trim((string) ($v['diagnosa'] ?? ''));
      if ($dx !== '') {
         if (str_contains($dx, ' - ')) return $dx;
         $st = $db->prepare("SELECT code, icd10 FROM icd_10 WHERE code = ? LIMIT 1");
         $st->bind_param('s', $dx);
         $st->execute();
         $icd = $st->get_result()->fetch_assoc();
         $st->close();
         return $icd ? $icd['code'] . ' - ' . $icd['icd10'] : $dx;
      }
      if (trim((string) ($v['kdDiag1'] ?? '')) !== '') return trim($v['kdDiag1'] . ' - ' . ($v['nmDiag1'] ?? ''), ' -');
   } catch (Throwable $e) {
      error_log('[verifikasiSurat] diagnosa ranap: ' . $e->getMessage());
   }
   return trim($tersimpan) !== '' ? trim($tersimpan) : '-';
}

/** "Budi Santoso" -> "Bu** Sa*****" */
function vsSamarNama($nama): string
{
   $nama = trim((string) $nama);
   if ($nama === '' || $nama === '-') return '-';
   return implode(' ', array_map(function ($k) {
      $n = mb_strlen($k);
      return $n <= 2 ? mb_substr($k, 0, 1) . str_repeat('*', max(0, $n - 1)) : mb_substr($k, 0, 2) . str_repeat('*', $n - 2);
   }, preg_split('/\s+/u', $nama)));
}

/** NIK / nomor RM: tampilkan 4 awal & 2 akhir. */
function vsSamarNomor($v): string
{
   $v = trim((string) $v);
   $n = strlen($v);
   if ($v === '' || $v === '-') return '-';
   if ($n <= 6) return str_repeat('*', $n);
   return substr($v, 0, 4) . str_repeat('*', $n - 6) . substr($v, -2);
}
