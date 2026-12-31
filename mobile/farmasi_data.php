<?php
/**
 * Data pelengkap farmasi untuk mobile/resep & mobile/obat. JSON, hanya baca, dibatasi klinik yang sedang login.
 * GET ?pasien=<visit_ID> -> { ok, pasien }  identitas kunjungan + alergi (sama dengan module/admin/farmasi_order_detail)
 * GET ?obat=1            -> { ok, obat: [{id, nama, unit, harga}] }  obat aktif klinik untuk ditambahkan ke resep
 * GET ?stok=1            -> { ok, stok: { id_pharmacy: [stok saat ini, status, satuan] } }  rumus farmasiStokReport()
 * GET ?margin=1          -> { ok, margin: {obat, bmhp} }  null = harga jual diisi manual
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
rkMulai();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if ($idc <= 0) rkJawab(['ok' => false, 'pesan' => 'Akun ini tidak terhubung ke klinik.', 'kode' => 403]);

try {
   if (isset($_GET['pasien'])) {
      $p = rkSatu($koneksi, "SELECT pv.visit_ID, pv.visit_date, pv.visit_time, pv.visit_antrian, pv.id_doctor, pv.id_poli, pv.source_hub, pv.id_provider,
            COALESCE(NULLIF(TRIM(mp.patient_name), ''), pv.patient_name_pcare) nama, mp.nomor_rm, mp.patient_gender, mp.patient_datebirth, mp.patient_allergy alergi, prv.provider_name
         FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
         WHERE pv.visit_ID = ? AND pv.id_customer = ? LIMIT 1", 'si', [(string) $_GET['pasien'], $idc]);
      if (!$p) rkJawab(['ok' => false, 'pesan' => 'Kunjungan tidak ditemukan di klinik ini.', 'kode' => 404]);
      $a = trim((string) $p['alergi']);
      $p['alergi'] = !preg_match('/[\p{L}\p{N}]/u', $a) || preg_match('/^(tidak( ada)?|tdk|-|none|nihil|0)$/i', $a) ? '' : $a;
      rkJawab(['ok' => true, 'pasien' => $p]);
   }
   if (isset($_GET['obat'])) {
      $isi = fn($v) => preg_match('/[\p{L}\p{N}]/u', (string) $v) ? trim((string) $v) : '';
      $obat = [];
      foreach (rkQ($koneksi, "SELECT id_pharmacy, pharmacy_name_generic g, pharmacy_name_trade t, pharmacy_unit u, pharmacy_sale h
         FROM ms_pharmacy WHERE pharmacy_status = '1' AND id_customer = ? ORDER BY pharmacy_name_generic", 'i', [$idc]) as $r) {
         $g = $isi($r['g']);
         $t = $isi($r['t']);
         if ($g === '' && $t === '') continue;
         $obat[] = ['id' => (int) $r['id_pharmacy'], 'nama' => $g ?: $t, 'dagang' => $g !== '' && strcasecmp($g, $t) !== 0 ? $t : '', 'unit' => $isi($r['u']), 'harga' => (int) $r['h']];
      }
      rkJawab(['ok' => true, 'obat' => $obat]);
   }
   if (isset($_GET['stok'])) {
      require_once __DIR__ . '/../controller/report/farmasiStokService.php';
      $hari = date('Y-m-d');
      $stok = [];
      foreach (farmasiStokReport($koneksi, (string) $idc, $hari, $hari)['data'] as $r) {
         $stok[$r['id_pharmacy']] = [$r['stok_saat_ini'], $r['status_code'], farmasiStokIsi($r['pharmacy_unit']) ?: ''];
      }
      rkJawab(['ok' => true, 'stok' => (object) $stok]);
   }
   if (isset($_GET['margin'])) {
      require_once __DIR__ . '/../controller/master/marginHarga.php';
      rkJawab(['ok' => true, 'margin' => marginFaskes($koneksi, $idc)]);
   }
   rkJawab(['ok' => false, 'pesan' => 'Permintaan tidak dikenal.', 'kode' => 400]);
} catch (Throwable $e) {
   error_log('[mobile/farmasi] ' . $e->getMessage());
   rkJawab(['ok' => false, 'pesan' => 'Data gagal dimuat. Coba lagi beberapa saat.', 'kode' => 500]);
}
