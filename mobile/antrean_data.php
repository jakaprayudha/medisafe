<?php
/**
 * Antrean loket pendaftaran hari ini untuk mobile/panggil & mobile/tiket. JSON, hanya baca, dibatasi klinik yang sedang login.
 * GET -> { ok, menunggu: [{id, no, nama}], dipanggil: [{id, no, nama, loket}], selesai: jumlah }
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
rkMulai();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if ($idc <= 0) rkJawab(['ok' => false, 'pesan' => 'Akun ini tidak terhubung ke klinik.', 'kode' => 403]);
date_default_timezone_set('Asia/Jakarta');
try {
   $rows = rkQ($koneksi, "SELECT id_queue id, no_antrian no, COALESCE(nama_pasien, '') nama, status, counter loket FROM transaction_queue
      WHERE id_customer = ? AND queue_date = ? ORDER BY id_queue", 'is', [$idc, date('Y-m-d')]);
} catch (Throwable $e) {
   error_log('[mobile/antrean_data] ' . $e->getMessage());
   rkJawab(['ok' => false, 'pesan' => 'Antrean gagal dimuat.', 'kode' => 500]);
}
$ambil = fn(string $s) => array_values(array_filter($rows, fn($r) => $r['status'] === $s));
rkJawab(['ok' => true, 'menunggu' => $ambil('menunggu'), 'dipanggil' => $ambil('dipanggil'), 'selesai' => count($ambil('selesai'))]);
