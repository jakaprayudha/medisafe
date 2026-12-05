<?php
/**
 * Data peta penyebaran klien (faskes pengguna MediSafe) untuk module/administrator/peta-klien. Hanya superadmin.
 * GET -> {data: [...faskes], provinsi: {nama: [lat, lng]}}
 *
 * Koordinat: setting_satusehat.latitude/longitude (diisi di Master Satu Sehat). Bila kosong, titik tengah provinsi
 * (ditandai perkiraan=true). Provinsi: ms_faskes.faskes_prov (toleran salah ketik, mis. "Sumatra") -> nama kota/alamat
 * -> koordinat terdekat -> bawaan Sumatera Utara (PK_PROVINSI_BAWAAN).
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
requireRole(['superadmin', 'administrator']);
session_write_close();

function pkBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

/** Titik tengah (perkiraan) 38 provinsi. */
const PK_PROVINSI = [
   'Aceh' => [4.36, 96.94], 'Sumatera Utara' => [2.19, 99.38], 'Sumatera Barat' => [-0.74, 100.80], 'Riau' => [0.29, 101.71],
   'Jambi' => [-1.61, 103.61], 'Sumatera Selatan' => [-3.32, 103.91], 'Bengkulu' => [-3.79, 102.26], 'Lampung' => [-4.56, 105.41],
   'Kepulauan Bangka Belitung' => [-2.74, 106.44], 'Kepulauan Riau' => [3.95, 108.14], 'DKI Jakarta' => [-6.21, 106.85],
   'Jawa Barat' => [-6.89, 107.64], 'Jawa Tengah' => [-7.15, 110.14], 'DI Yogyakarta' => [-7.80, 110.37], 'Jawa Timur' => [-7.54, 112.24],
   'Banten' => [-6.41, 106.06], 'Bali' => [-8.41, 115.19], 'Nusa Tenggara Barat' => [-8.65, 117.36], 'Nusa Tenggara Timur' => [-8.66, 121.08],
   'Kalimantan Barat' => [-0.28, 111.48], 'Kalimantan Tengah' => [-1.68, 113.38], 'Kalimantan Selatan' => [-3.09, 115.28],
   'Kalimantan Timur' => [0.54, 116.42], 'Kalimantan Utara' => [3.07, 116.04], 'Sulawesi Utara' => [0.62, 123.98],
   'Sulawesi Tengah' => [-1.43, 121.45], 'Sulawesi Selatan' => [-3.67, 119.97], 'Sulawesi Tenggara' => [-4.14, 122.17],
   'Gorontalo' => [0.70, 122.45], 'Sulawesi Barat' => [-2.84, 119.23], 'Maluku' => [-3.24, 130.15], 'Maluku Utara' => [1.57, 127.81],
   'Papua Barat' => [-1.34, 133.17], 'Papua Barat Daya' => [-1.08, 132.20], 'Papua' => [-2.53, 140.72], 'Papua Selatan' => [-7.50, 139.50],
   'Papua Tengah' => [-3.70, 136.40], 'Papua Pegunungan' => [-4.10, 138.90],
];
/** Kode wilayah BPS provinsi (bila faskes_prov tersimpan sebagai kode). */
const PK_KODE = [
   '11' => 'Aceh', '12' => 'Sumatera Utara', '13' => 'Sumatera Barat', '14' => 'Riau', '15' => 'Jambi', '16' => 'Sumatera Selatan',
   '17' => 'Bengkulu', '18' => 'Lampung', '19' => 'Kepulauan Bangka Belitung', '21' => 'Kepulauan Riau', '31' => 'DKI Jakarta',
   '32' => 'Jawa Barat', '33' => 'Jawa Tengah', '34' => 'DI Yogyakarta', '35' => 'Jawa Timur', '36' => 'Banten', '51' => 'Bali',
   '52' => 'Nusa Tenggara Barat', '53' => 'Nusa Tenggara Timur', '61' => 'Kalimantan Barat', '62' => 'Kalimantan Tengah',
   '63' => 'Kalimantan Selatan', '64' => 'Kalimantan Timur', '65' => 'Kalimantan Utara', '71' => 'Sulawesi Utara', '72' => 'Sulawesi Tengah',
   '73' => 'Sulawesi Selatan', '74' => 'Sulawesi Tenggara', '75' => 'Gorontalo', '76' => 'Sulawesi Barat', '81' => 'Maluku',
   '82' => 'Maluku Utara', '91' => 'Papua Barat', '92' => 'Papua Barat Daya', '94' => 'Papua', '93' => 'Papua Selatan',
   '95' => 'Papua Tengah', '96' => 'Papua Pegunungan',
];

/** Nama provinsi baku dari teks bebas / kode BPS; '' bila tidak dikenali. */
function pkProvinsi(string $teks): string
{
   $t = trim($teks);
   if ($t === '') return '';
   if (preg_match('/^(\d{2})/', $t, $m) && isset(PK_KODE[$m[1]])) return PK_KODE[$m[1]];
   $k = strtolower(preg_replace('/[^a-z ]/i', ' ', $t));
   $k = trim(preg_replace('/\s+/', ' ', preg_replace('/\b(provinsi|prov|propinsi)\b/', ' ', $k)));
   $alias = [
      'nad' => 'Aceh', 'nanggroe aceh darussalam' => 'Aceh', 'sumut' => 'Sumatera Utara', 'sumbar' => 'Sumatera Barat', 'sumsel' => 'Sumatera Selatan',
      'babel' => 'Kepulauan Bangka Belitung', 'bangka belitung' => 'Kepulauan Bangka Belitung', 'kepri' => 'Kepulauan Riau',
      'jakarta' => 'DKI Jakarta', 'dki' => 'DKI Jakarta', 'jabar' => 'Jawa Barat', 'jateng' => 'Jawa Tengah', 'jatim' => 'Jawa Timur',
      'yogyakarta' => 'DI Yogyakarta', 'diy' => 'DI Yogyakarta', 'daerah istimewa yogyakarta' => 'DI Yogyakarta', 'd i yogyakarta' => 'DI Yogyakarta',
      'ntb' => 'Nusa Tenggara Barat', 'ntt' => 'Nusa Tenggara Timur', 'kalbar' => 'Kalimantan Barat', 'kalteng' => 'Kalimantan Tengah',
      'kalsel' => 'Kalimantan Selatan', 'kaltim' => 'Kalimantan Timur', 'kaltara' => 'Kalimantan Utara', 'sulut' => 'Sulawesi Utara',
      'sulteng' => 'Sulawesi Tengah', 'sulsel' => 'Sulawesi Selatan', 'sultra' => 'Sulawesi Tenggara', 'sulbar' => 'Sulawesi Barat',
      'malut' => 'Maluku Utara', 'pabar' => 'Papua Barat',
   ];
   // ejaan lain / salah ketik umum: "sumatra", "sumtera", "sumatera utra", "kalimatan" ...
   $k = preg_replace(['/\bsumatra\b/', '/\bsum[a]?t[e]?ra\b/', '/\bkalimatan\b/', '/\bsulawes\b/'], ['sumatera', 'sumatera', 'kalimantan', 'sulawesi'], $k);
   if (isset($alias[$k])) return $alias[$k];
   foreach (array_keys(PK_PROVINSI) as $nama) if (strtolower($nama) === $k) return $nama;
   // "dki jakarta raya", "jawa barat " dll.: cocokkan nama terpanjang yang termuat
   $hasil = '';
   foreach (array_keys(PK_PROVINSI) as $nama) {
      $n = strtolower($nama);
      if (str_contains($k, $n) && strlen($n) > strlen($hasil)) $hasil = $nama;
   }
   if ($hasil !== '') return $hasil;
   // salah ketik: nama provinsi paling mirip (selisih maks. 2 huruf, nama >= 6 huruf)
   $terbaik = '';
   $jarak = 3;
   foreach (array_keys(PK_PROVINSI) as $nama) {
      $n = strtolower($nama);
      if (strlen($n) < 6) continue;
      $d = levenshtein($k, $n);
      if ($d < $jarak) { $jarak = $d; $terbaik = $nama; }
   }
   return $terbaik;
}

/**
 * Provinsi dari nama kota/kabupaten/kecamatan yang termuat di teks (kota, alamat, nama klinik).
 * Diutamakan Sumatera Utara (sebagian besar klien), ditambah kota besar provinsi lain.
 */
const PK_KOTA = [
   'Sumatera Utara' => ['medan', 'binjai', 'tebing tinggi', 'tebingtinggi', 'pematangsiantar', 'pematang siantar', 'siantar', 'tanjungbalai',
      'tanjung balai', 'sibolga', 'padangsidimpuan', 'padang sidimpuan', 'gunungsitoli', 'gunung sitoli', 'deli serdang', 'deliserdang',
      'lubuk pakam', 'lubukpakam', 'serdang bedagai', 'sergai', 'sei rampah', 'perbaungan', 'langkat', 'stabat', 'tanjung pura', 'karo',
      'kabanjahe', 'berastagi', 'brastagi', 'simalungun', 'asahan', 'kisaran', 'batu bara', 'batubara', 'labuhanbatu', 'labuhan batu',
      'rantau prapat', 'rantauprapat', 'aek kanopan', 'kota pinang', 'dairi', 'sidikalang', 'pakpak bharat', 'humbang hasundutan',
      'dolok sanggul', 'doloksanggul', 'toba', 'balige', 'samosir', 'pangururan', 'tapanuli', 'tarutung', 'mandailing natal', 'panyabungan',
      'padang lawas', 'sibuhuan', 'gunung tua', 'nias', 'percut', 'tanjung morawa', 'tanjungmorawa', 'belawan', 'patumbak', 'sunggal',
      'tembung', 'marelan', 'helvetia', 'padang bulan', 'amplas', 'delitua', 'deli tua', 'namorambe', 'pancur batu', 'hamparan perak',
      'pantai labu', 'beringin', 'batang kuis', 'kualanamu', 'binjei', 'sumut'],
   'Aceh' => ['banda aceh', 'lhokseumawe', 'langsa', 'sabang', 'meulaboh', 'takengon', 'bireuen', 'kutacane', 'aceh'],
   'Sumatera Barat' => ['padang', 'bukittinggi', 'payakumbuh', 'solok', 'pariaman', 'sawahlunto', 'padang panjang'],
   'Riau' => ['pekanbaru', 'dumai', 'kampar', 'siak', 'bengkalis', 'rokan'],
   'Kepulauan Riau' => ['batam', 'tanjungpinang', 'tanjung pinang', 'karimun', 'bintan'],
   'Sumatera Selatan' => ['palembang', 'prabumulih', 'lubuklinggau', 'lubuk linggau', 'pagar alam'],
   'Lampung' => ['bandar lampung', 'metro', 'lampung'],
   'Kepulauan Bangka Belitung' => ['pangkalpinang', 'pangkal pinang', 'bangka', 'belitung'],
   'DKI Jakarta' => ['jakarta'],
   'Jawa Barat' => ['bandung', 'bekasi', 'bogor', 'depok', 'cirebon', 'tasikmalaya', 'sukabumi', 'karawang', 'cimahi'],
   'Banten' => ['tangerang', 'serang', 'cilegon'],
   'Jawa Tengah' => ['semarang', 'solo', 'surakarta', 'magelang', 'pekalongan', 'tegal', 'purwokerto'],
   'DI Yogyakarta' => ['yogyakarta', 'jogja', 'jogjakarta', 'sleman', 'bantul'],
   'Jawa Timur' => ['surabaya', 'malang', 'sidoarjo', 'kediri', 'madiun', 'jember', 'gresik'],
   'Bali' => ['denpasar', 'badung', 'gianyar', 'tabanan'],
   'Sulawesi Selatan' => ['makassar', 'parepare', 'pare pare'],
   'Kalimantan Timur' => ['samarinda', 'balikpapan'],
   'Kalimantan Barat' => ['pontianak'],
   'Kalimantan Selatan' => ['banjarmasin', 'banjarbaru'],
   'Sulawesi Utara' => ['manado'],
];
/** Provinsi bila wilayah faskes kosong sama sekali (semua klien tanpa wilayah berada di Sumatera Utara). */
const PK_PROVINSI_BAWAAN = 'Sumatera Utara';

function pkProvinsiDariTeks(string ...$teks): string
{
   static $kunci = null;
   if ($kunci === null) {
      $kunci = [];
      foreach (PK_KOTA as $prov => $daftar) foreach ($daftar as $kota) $kunci[$kota] = $prov;
      uksort($kunci, fn($a, $b) => strlen($b) <=> strlen($a)); // "padang bulan" (Medan) sebelum "padang"
   }
   foreach ($teks as $t) {
      $t = ' ' . strtolower(preg_replace('/[^a-z ]/i', ' ', $t)) . ' ';
      if (trim($t) === '') continue;
      foreach ($kunci as $kota => $prov) if (preg_match('/\b' . preg_quote($kota, '/') . '\b/', $t)) return $prov;
   }
   return '';
}

/** Provinsi terdekat dari koordinat (perkiraan, hanya untuk label/statistik). */
function pkProvinsiTerdekat(float $lat, float $lng): string
{
   $hasil = '';
   $min = INF;
   foreach (PK_PROVINSI as $nama => [$a, $b]) {
      $d = ($lat - $a) ** 2 + ($lng - $b) ** 2;
      if ($d < $min) { $min = $d; $hasil = $nama; }
   }
   return $hasil;
}

function pkAdaTabel(mysqli $k, string $t): bool
{
   $r = $k->query("SHOW TABLES LIKE '" . $k->real_escape_string($t) . "'");
   return $r && $r->num_rows > 0;
}
function pkAdaKolom(mysqli $k, string $t, string $c): bool
{
   $r = $k->query("SHOW COLUMNS FROM `$t` LIKE '" . $k->real_escape_string($c) . "'");
   return $r && $r->num_rows > 0;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') pkBalas(['status' => 'error', 'message' => 'Metode tidak diizinkan'], 405);

try {
   $adaSS = pkAdaTabel($koneksi, 'setting_satusehat');
   $adaBpjs = pkAdaKolom($koneksi, 'setting_clinic', 'layanan_bpjs');
   $sql = "SELECT sc.id_customer, sc.clinic_name, sc.status,
         mf.faskes_code, mf.faskes_address, mf.faskes_prov, mf.faskes_city, mf.faskes_district, mf.faskes_village,
         mf.pic_name, mf.pic_phone, mf.contract_start, mf.contract_end"
      . ($adaSS ? ", ss.latitude, ss.longitude, ss.city AS ss_city, ss.location_display" : ", NULL latitude, NULL longitude, NULL ss_city, NULL location_display")
      . ($adaBpjs ? ", sc.layanan_bpjs" : ", 1 layanan_bpjs")
      . " FROM setting_clinic sc
         LEFT JOIN ms_faskes mf ON mf.id_clinic = sc.id"
      . ($adaSS ? " LEFT JOIN setting_satusehat ss ON ss.id_customer = sc.id_customer" : "")
      . " WHERE sc.status != 99
         ORDER BY sc.clinic_name, sc.id_customer";
   $r = $koneksi->query($sql);
   if (!$r) throw new RuntimeException($koneksi->error);
   $rows = $r->fetch_all(MYSQLI_ASSOC);

   // aktivitas: kunjungan 30 hari terakhir & jumlah pasien per faskes
   $kunj = [];
   $q = $koneksi->query("SELECT id_customer, COUNT(*) n, MAX(visit_date) akhir FROM pasien_visit
      WHERE visit_date >= CURDATE() - INTERVAL 30 DAY AND COALESCE(visit_status, 0) <> 99 GROUP BY id_customer");
   if ($q) foreach ($q->fetch_all(MYSQLI_ASSOC) as $x) $kunj[(string) $x['id_customer']] = $x;
   $pasien = [];
   $q = $koneksi->query("SELECT id_customer, COUNT(*) n FROM ms_patient GROUP BY id_customer");
   if ($q) foreach ($q->fetch_all(MYSQLI_ASSOC) as $x) $pasien[(string) $x['id_customer']] = (int) $x['n'];

   $hariIni = date('Y-m-d');
   $data = [];
   $sudah = [];
   foreach ($rows as $x) {
      $idc = (string) $x['id_customer'];
      if (isset($sudah[$idc])) continue; // satu baris per faskes (ms_faskes / setting_satusehat bisa ganda)
      $sudah[$idc] = true;
      $lat = is_numeric(str_replace(',', '.', (string) $x['latitude'])) ? (float) str_replace(',', '.', $x['latitude']) : null;
      $lng = is_numeric(str_replace(',', '.', (string) $x['longitude'])) ? (float) str_replace(',', '.', $x['longitude']) : null;
      if ($lat !== null && $lng !== null && ($lat == 0.0 && $lng == 0.0 || abs($lat) > 90 || abs($lng) > 180)) $lat = $lng = null;
      // provinsi: isian provinsi -> nama kota/alamat/nama klinik -> koordinat -> bawaan Sumatera Utara
      $prov = pkProvinsi((string) $x['faskes_prov']);
      $sumberProv = $prov !== '' ? 'isian' : '';
      if ($prov === '') {
         $prov = pkProvinsiDariTeks((string) $x['faskes_city'], (string) $x['ss_city'], (string) $x['faskes_district'],
            (string) $x['faskes_address'], (string) $x['location_display'], (string) $x['clinic_name']);
         if ($prov !== '') $sumberProv = 'kota';
      }
      if ($prov === '' && $lat !== null && $lng !== null) {
         $prov = pkProvinsiTerdekat($lat, $lng);
         $sumberProv = 'koordinat';
      }
      if ($prov === '') {
         $prov = PK_PROVINSI_BAWAAN;
         $sumberProv = 'bawaan';
      }
      $perkiraan = false;
      if ($lat === null || $lng === null) {
         [$lat, $lng] = PK_PROVINSI[$prov];
         $perkiraan = true;
      }
      $akhir = (string) ($x['contract_end'] ?? '');
      $akhir = preg_match('/^\d{4}-\d{2}-\d{2}/', $akhir) && $akhir !== '0000-00-00' ? substr($akhir, 0, 10) : '';
      $kontrak = $akhir === '' ? 'tanpa' : ($akhir < $hariIni ? 'habis' : ((strtotime($akhir) - time()) / 86400 <= 30 ? 'segera' : 'aktif'));
      $kota = trim((string) ($x['faskes_city'] ?: $x['ss_city']));
      $data[] = [
         'id' => (int) $idc,
         'nama' => (string) $x['clinic_name'],
         'kode' => (string) $x['faskes_code'],
         'aktif' => (string) $x['status'] === '1',
         'bpjs' => (int) $x['layanan_bpjs'] === 1,
         'provinsi' => $prov,
         'provinsi_sumber' => $sumberProv, // isian | kota | koordinat | bawaan
         'kota' => $kota,
         'kecamatan' => trim((string) $x['faskes_district']),
         'alamat' => trim((string) ($x['faskes_address'] ?: $x['location_display'])),
         'pic' => trim((string) $x['pic_name']),
         'telp' => trim((string) $x['pic_phone']),
         'lat' => $lat,
         'lng' => $lng,
         'perkiraan' => $perkiraan,
         'kontrak' => $kontrak,
         'kontrak_akhir' => $akhir,
         'kunjungan_30' => (int) ($kunj[$idc]['n'] ?? 0),
         'kunjungan_akhir' => $kunj[$idc]['akhir'] ?? null,
         'pasien' => $pasien[$idc] ?? 0,
      ];
   }
   pkBalas(['status' => 'success', 'data' => $data, 'provinsi' => PK_PROVINSI]);
} catch (Throwable $e) {
   error_log('[petaKlien] ' . $e->getMessage());
   pkBalas(['status' => 'error', 'message' => 'Gagal memuat data peta klien.'], 500);
}
