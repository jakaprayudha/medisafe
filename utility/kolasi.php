<?php
/**
 * Samakan collation tabel fitur baru dengan tabel aplikasi.
 *
 * Tabel aplikasi lama (pasien_visit, ms_patient, ...) di produksi memakai utf8mb4_general_ci, sedangkan tabel yang
 * dibuat tanpa COLLATE di MySQL 8/9 mendapat utf8mb4_0900_ai_ci. JOIN kolom teks antar keduanya gagal
 * "Illegal mix of collations" (error 1267). Fungsi ini mengubah tabel yang berbeda mengikuti collation kolom acuan
 * (bawaan pasien_visit.visit_ID). Satu query information_schema per daftar per request; ALTER hanya bila berbeda.
 * Jangan dipanggil di dalam transaksi (ALTER memicu implicit commit). Migrasi produksi: migrations/20261231_kolasi_produk.sql.
 */
function kolasiSamakan(mysqli $k, array $tabel, string $acuanTabel = 'pasien_visit', string $acuanKolom = 'visit_ID'): void
{
   static $sudah = [];
   $kunci = implode(',', $tabel) . '|' . $acuanTabel . '.' . $acuanKolom;
   if (isset($sudah[$kunci]) || !$tabel) return;
   $sudah[$kunci] = true;
   try {
      $st = $k->prepare("SELECT CHARACTER_SET_NAME, COLLATION_NAME FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
      $st->bind_param('ss', $acuanTabel, $acuanKolom);
      $st->execute();
      [$cs, $kol] = $st->get_result()->fetch_row() ?: [null, null];
      $st->close();
      if (!$cs || !preg_match('/^[a-z0-9_]+$/', (string) $cs) || !preg_match('/^[a-z0-9_]+$/', (string) $kol)) return;
      $in = implode(',', array_fill(0, count($tabel), '?'));
      $st = $k->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME IN ($in) AND TABLE_COLLATION <> ?");
      $args = array_merge(array_values($tabel), [$kol]);
      $st->bind_param(str_repeat('s', count($args)), ...$args);
      $st->execute();
      $beda = array_column($st->get_result()->fetch_all(MYSQLI_NUM), 0);
      $st->close();
      foreach ($beda as $t) {
         if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $t)) continue;
         $k->query("ALTER TABLE `$t` CONVERT TO CHARACTER SET $cs COLLATE $kol");
      }
   } catch (Throwable $e) {
      error_log('[kolasi] ' . $e->getMessage());
   }
}
