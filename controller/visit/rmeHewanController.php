<?php
/**
 * RME Hewan (produk Klinik Hewan) — lihat utility/hewan.php. Semua aksi per kunjungan (no = visit_ID).
 *  GET  aksi=data no                         -> hewan & pemilik, pemeriksaan kunjungan ini, riwayat, vaksin, inap, kandang kosong, opsi
 *  POST aksi=simpan_periksa no ...           -> berat suhu nadi napas crt bcs mukosa hidrasi anamnesis pemeriksaan diagnosis
 *                                               diagnosis_banding tindakan terapi prognosis saran kontrol dokter
 *  POST aksi=tambah_vaksin no vaksin batch berikutnya dokter catatan / aksi=hapus_vaksin no id
 *  POST aksi=checkin no id_kandang jenis rencana_keluar catatan
 *  POST aksi=checkout no id tanggal_keluar tagih / aksi=batal_inap no id   (hanya inap milik hewan kunjungan ini)
 * Hanya untuk faskes produk Klinik Hewan (403 BUKAN_KLINIK_HEWAN).
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
require_once __DIR__ . '/../../utility/hewan.php';
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function rhBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$peran = (string) ($_SESSION['roles'] ?? '');
$oleh = (string) ($_SESSION['fullname'] ?? $_SESSION['username'] ?? '');
session_write_close();
if ($idc <= 0) rhBalas(['status' => 'error', 'message' => 'Sesi berakhir, silakan login ulang.'], 401);
if (!in_array($peran, ['dokter', 'perawat', 'bidan', 'admin'], true)) rhBalas(['status' => 'error', 'message' => 'Peran Anda tidak boleh membuka RME Hewan.'], 403);
lpWajibHewanJson($koneksi, $idc);

$metode = $_SERVER['REQUEST_METHOD'];
$in = $metode === 'POST' ? $_POST : $_GET;
$aksi = (string) ($in['aksi'] ?? '');
$visit = trim((string) ($in['no'] ?? ''));

try {
   hwSiapkan($koneksi);
   $kj = $visit !== '' ? hwKunjungan($koneksi, $visit, $idc) : null;
   if (!$kj) rhBalas(['status' => 'error', 'message' => 'Kunjungan tidak ditemukan untuk faskes ini.'], 404);
   $pasien = (string) $kj['id_patient'];
   $batal = (int) $kj['visit_status'] === 99;
   $tgl = substr((string) $kj['visit_date'], 0, 10);
   $log = fn(string $a, string $label, string $ket, ?array $lama, ?array $baru) =>
      logAktivitas($koneksi, 'klinis', $a, ['tipe' => 'rme_hewan', 'label' => $label, 'visit_ID' => $visit], $ket, $lama, $baru);
   $hewan = hwHewanAmbil($koneksi, $idc, $pasien);

   if ($metode === 'GET') {
      if ($aksi !== 'data') rhBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
      $p = hwAmbilPeriksa($koneksi, $idc, $visit);
      $dokter = array_values(array_unique(array_filter(array_merge(
         array_column(hwQ($koneksi, "SELECT doctor_name FROM ms_doctor WHERE id_customer = ? AND COALESCE(doctor_status, 1) = 1 ORDER BY doctor_name", 'i', [$idc]), 'doctor_name'),
         array_column(hwQ($koneksi, "SELECT fullname FROM ms_users WHERE id_customer = ? AND COALESCE(status, 1) = 1 AND roles IN ('dokter','perawat','admin') ORDER BY fullname", 'i', [$idc]), 'fullname')
      ))));
      if ($hewan) $hewan['umur'] = hwUmur($hewan['patient_datebirth'], $hewan['tgl_meninggal'] ?: $tgl);
      rhBalas([
         'status' => 'success',
         'kunjungan' => ['visit_ID' => $visit, 'tanggal' => $tgl, 'lunas' => (int) $kj['status_bayar'] === 1, 'batal' => $batal],
         'hewan' => $hewan,
         'periksa' => $p ? $p['data'] + ['dokter' => (string) $p['dokter']] : null,
         'awal' => $p ? null : hwAwalPendaftaran($koneksi, $idc, $visit),
         'riwayat' => array_values(array_filter(hwRiwayat($koneksi, $idc, $pasien), fn($r) => $r['visit_ID'] !== $visit)),
         'vaksin' => hwVaksinDaftar($koneksi, $idc, $pasien),
         'inap' => hwInapPasien($koneksi, $idc, $pasien),
         'kandang' => array_values(array_map(fn($k) => ['id' => (int) $k['id'], 'nama' => $k['nama'], 'ukuran' => $k['ukuran'], 'tarif_malam' => (int) $k['tarif_malam']],
            array_filter(hwKandangDaftar($koneksi, $idc, true), fn($k) => !$k['id_inap']))),
         'dokter' => $dokter,
         'opsi' => ['normal' => HW_NORMAL, 'vaksin' => HW_VAKSIN, 'mukosa' => HW_MUKOSA, 'hidrasi' => HW_HIDRASI, 'prognosis' => HW_PROGNOSIS, 'inap_jenis' => HW_INAP_JENIS, 'angka' => HW_ANGKA],
      ]);
   }

   if ($metode !== 'POST') rhBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);
   if ($batal) rhBalas(['status' => 'error', 'message' => 'Kunjungan sudah dibatalkan, RME Hewan tidak bisa diubah.'], 422);
   $milikIni = function (int $id) use ($koneksi, $idc, $pasien): array {
      $i = hwInapAmbil($koneksi, $idc, $id);
      if (!$i || (string) $i['id_patient'] !== $pasien) throw new RuntimeException('Data inap tidak ditemukan untuk hewan ini.');
      return $i;
   };

   switch ($aksi) {
      case 'simpan_periksa':
         $lama = hwAmbilPeriksa($koneksi, $idc, $visit);
         $r = hwSimpanPeriksa($koneksi, $idc, $visit, $pasien, $in, $oleh);
         $log($lama ? 'ubah' : 'tambah', 'RME Hewan', 'Pemeriksaan hewan disimpan', $lama ? $lama['data'] + ['dokter' => $lama['dokter']] : null, $r['data'] + ['dokter' => $r['dokter']]);
         rhBalas(['status' => 'success', 'message' => 'Pemeriksaan disimpan', 'periksa' => $r['data'] + ['dokter' => $r['dokter']]]);
      case 'tambah_vaksin':
         if (!$hewan) throw new RuntimeException('Data hewan belum ada. Lengkapi lewat menu Pemilik & Hewan.');
         hwVaksinTambah($koneksi, $idc, $visit, $kj, $in, $oleh);
         $log('tambah', 'Vaksin ' . hwTeks($in['vaksin'] ?? '', 100), 'Vaksinasi hewan dicatat', null,
            ['vaksin' => hwTeks($in['vaksin'] ?? '', 100), 'batch' => hwTeks($in['batch'] ?? '', 50), 'berikutnya' => (string) ($in['berikutnya'] ?? '')]);
         rhBalas(['status' => 'success', 'message' => 'Vaksin dicatat', 'vaksin' => hwVaksinDaftar($koneksi, $idc, $pasien)]);
      case 'hapus_vaksin':
         $v = hwVaksinHapus($koneksi, $idc, $visit, (int) ($in['id'] ?? 0));
         $log('hapus', 'Vaksin ' . $v['vaksin'], 'Catatan vaksin dihapus', ['vaksin' => $v['vaksin'], 'batch' => $v['batch'], 'berikutnya' => $v['berikutnya']], null);
         rhBalas(['status' => 'success', 'message' => 'Catatan vaksin dihapus', 'vaksin' => hwVaksinDaftar($koneksi, $idc, $pasien)]);
      case 'checkin':
         $id = hwCheckIn($koneksi, $idc, $visit, $kj, $in, $oleh);
         $i = hwInapAmbil($koneksi, $idc, $id);
         $log('tambah', HW_INAP_JENIS[$i['jenis']] . ' ' . $i['kandang'], 'Check-in hewan', null, ['kandang' => $i['kandang'], 'jenis' => $i['jenis'], 'tarif_malam' => (int) $i['tarif_malam'], 'rencana_keluar' => $i['rencana_keluar']]);
         rhBalas(['status' => 'success', 'message' => 'Check-in ke ' . $i['kandang'], 'inap' => hwInapPasien($koneksi, $idc, $pasien)]);
      case 'checkout':
         $milikIni((int) ($in['id'] ?? 0));
         $h = hwCheckOut($koneksi, $idc, (int) ($in['id'] ?? 0), (string) ($in['tanggal_keluar'] ?? ''), ($in['tagih'] ?? '1') !== '0', $oleh);
         if ($h['id_billing']) logTagihan($koneksi, 'tambah', $h['id_billing'], (string) $h['inap']['visit_ID'], null, $h['billing'], 'Penitipan hewan');
         $log('ubah', HW_INAP_JENIS[$h['inap']['jenis']] . ' ' . $h['inap']['kandang'], 'Check-out ' . $h['malam'] . ' malam' . ($h['id_billing'] ? ', masuk tagihan' : ($h['total'] > 0 ? ', tanpa tagihan' : '')),
            ['status' => 'inap'], ['status' => 'selesai', 'malam' => $h['malam'], 'total' => $h['total'], 'ditagih' => (bool) $h['id_billing']]);
         rhBalas(['status' => 'success', 'message' => 'Check-out ' . $h['malam'] . ' malam' . ($h['id_billing'] ? ' · masuk tagihan' : ''), 'inap' => hwInapPasien($koneksi, $idc, $pasien)]);
      case 'batal_inap':
         $milikIni((int) ($in['id'] ?? 0));
         $i = hwBatalInap($koneksi, $idc, (int) ($in['id'] ?? 0), $oleh);
         $log('ubah', HW_INAP_JENIS[$i['jenis']] . ' ' . $i['kandang'], 'Check-in dibatalkan', ['status' => 'inap'], ['status' => 'batal']);
         rhBalas(['status' => 'success', 'message' => 'Check-in dibatalkan', 'inap' => hwInapPasien($koneksi, $idc, $pasien)]);
   }
   rhBalas(['status' => 'error', 'message' => 'Aksi tidak dikenal'], 400);
} catch (mysqli_sql_exception $e) {
   error_log('[rmeHewan] ' . $e->getMessage());
   rhBalas(['status' => 'error', 'message' => 'Terjadi kesalahan database.'], 500);
} catch (RuntimeException $e) {
   rhBalas(['status' => 'error', 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
   error_log('[rmeHewan] ' . $e->getMessage());
   rhBalas(['status' => 'error', 'message' => 'Terjadi kesalahan server.'], 500);
}
