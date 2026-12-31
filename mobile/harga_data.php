<?php
/**
 * Tarif tindakan & harga jual obat klinik untuk mobile/harga. JSON, hanya baca, tanpa data pasien.
 * GET -> { ok, tindakan: [{nama, harga}], obat: [{nama, ket, harga}] }
 * Harga sama dengan yang dipakai tagihan: ms_tarif.tarif_amount (controller/visit/tindakan.php) dan ms_pharmacy.pharmacy_sale (resep farmasi).
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
rkMulai();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if ($idc <= 0) rkJawab(['ok' => false, 'pesan' => 'Akun ini tidak terhubung ke klinik.', 'kode' => 403]);

try {
   $tindakan = [];
   // nama kembar: tarif terakhir yang berlaku, sama dengan saat ditambahkan ke tagihan
   foreach (rkQ($koneksi, "SELECT tarif_name, tarif_amount FROM ms_tarif WHERE id_customer = ? AND tarif_status = 1 AND tarif_name <> '' ORDER BY id_tarif", 'i', [$idc]) as $r) {
      $tindakan[$r['tarif_name']] = ['nama' => trim($r['tarif_name']), 'harga' => (int) $r['tarif_amount']];
   }
   $obat = [];
   foreach (rkQ($koneksi, "SELECT pharmacy_name_generic g, pharmacy_name_trade t, pharmacy_unit u, pharmacy_sale h FROM ms_pharmacy
      WHERE id_customer = ? AND NOT (pharmacy_status <=> '0')", 'i', [$idc]) as $r) {
      $g = trim((string) $r['g']);
      $t = trim((string) $r['t']);
      if ($g === '' && $t === '') continue;
      $obat[] = ['nama' => $g ?: $t, 'ket' => implode(', ', array_filter([$g !== '' && strcasecmp($g, $t) !== 0 && $t !== '-' ? $t : '', trim((string) $r['u']) !== '' ? 'per ' . trim((string) $r['u']) : ''])), 'harga' => (int) $r['h']];
   }
   $urut = fn($a, $b) => strcasecmp($a['nama'], $b['nama']);
   usort($tindakan, $urut);
   usort($obat, $urut);
   rkJawab(['ok' => true, 'tindakan' => $tindakan, 'obat' => $obat]);
} catch (Throwable $e) {
   error_log('[mobile/harga] ' . $e->getMessage());
   rkJawab(['ok' => false, 'pesan' => 'Daftar harga gagal dimuat. Coba lagi beberapa saat.', 'kode' => 500]);
}
