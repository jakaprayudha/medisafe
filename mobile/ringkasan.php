<?php
/**
 * Ringkasan "hari ini" untuk Beranda aplikasi mobile, sesuai role yang login. JSON, hanya baca.
 *
 * GET ?rentang=7|30 -> { ok, judul, sub, url, kartu: [{label, nilai, ket, warna, ikon}], daftar: {judul, kosong, item: [{a, b, c}]},
 *                       grafik?: {judul, rentang, tanggal[], label[], seri: [{nama, data[], tipe bar|line, satuan n|rp, sumbu y|y2}]} }
 * Query mengikuti halaman web masing-masing role (lihat komentar per blok) dan selalu dibatasi id_customer sesi.
 * Wajib login (database/connect.php). Selalu HTTP 200 (server produksi mengganti isi respons 4xx/5xx).
 */
require __DIR__ . '/../database/connect.php';

require_once __DIR__ . '/_data.php';
rkMulai();

function rkKartu(string $label, $nilai, string $ket, string $warna, string $ikon): array
{
   return ['label' => $label, 'nilai' => $nilai, 'ket' => $ket, 'warna' => $warna, 'ikon' => $ikon];
}

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$role = (string) ($_SESSION['roles'] ?? '');
$hari = date('Y-m-d');
$besok = date('Y-m-d', strtotime('+1 day'));
$namaUser = (string) ($_SESSION['fullname'] ?? '');
$kodeDokter = (string) ($_SESSION['kode_dokter'] ?? '');

$hasil = ['ok' => true, 'judul' => 'Hari ini', 'sub' => '', 'url' => '', 'kartu' => [], 'daftar' => null];

try {
   switch ($role) {
      // ---------- dokter: antrean pasien sendiri (controller/doctor/registrasiController.php) ----------
      case 'dokter':
         $w = "pv.id_customer = ? AND pv.visit_date = ? AND pv.source_hub <> 'Rawat Inap' AND NOT (pv.created_user <=> 'JKNSehat')";
         $t = 'is';
         $p = [$idc, $hari];
         [$fs, $ft, $fp] = rkFilterDokter($namaUser, $kodeDokter);
         $w .= $fs;
         $t .= $ft;
         $p = array_merge($p, $fp);
         $h = rkSatu($koneksi, "SELECT SUM(pv.visit_status = 0) menunggu, SUM(pv.visit_status = 1) diperiksa, SUM(pv.visit_status = 4) selesai FROM pasien_visit pv WHERE $w", $t, $p);
         $hasil['judul'] = 'Pasien Anda hari ini';
         $hasil['url'] = 'periksa';
         $hasil['kartu'] = [
            rkKartu('Menunggu', (int) ($h['menunggu'] ?? 0), 'pasien', 'biru', 'jam'),
            rkKartu('Diperiksa', (int) ($h['diperiksa'] ?? 0), 'pasien', 'kuning', 'stetoskop'),
            rkKartu('Selesai', (int) ($h['selesai'] ?? 0), 'pasien', 'hijau', 'cek'),
         ];
         $rows = rkQ($koneksi, "SELECT pv.visit_antrian a, " . RK_NAMA . " b, pv.id_poli c FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE $w AND pv.visit_status IN (0, 1) ORDER BY " . RK_URUT_ANTREAN . " LIMIT 3", $t, $p);
         $hasil['daftar'] = ['judul' => 'Pasien berikutnya', 'kosong' => 'Tidak ada pasien menunggu.', 'item' => $rows];
         break;

      // ---------- perawat/bidan: pengkajian (controller/nurse/registrasiController.php) ----------
      case 'perawat':
      case 'bidan':
         $w = "pv.id_customer = ? AND pv.visit_date = ? AND pv.source_hub <> 'Rawat Inap' AND pv.visit_status NOT IN (10, 99)";
         $h = rkSatu($koneksi, "SELECT SUM(pv.visit_status IN (0, 1)) menunggu, SUM(pv.visit_status = 4) selesai, COUNT(*) total FROM pasien_visit pv WHERE $w", 'is', [$idc, $hari]);
         $hasil['judul'] = 'Pelayanan hari ini';
         $hasil['url'] = 'periksa';
         $hasil['kartu'] = [
            rkKartu('Menunggu', (int) ($h['menunggu'] ?? 0), 'pasien', 'biru', 'jam'),
            rkKartu('Selesai', (int) ($h['selesai'] ?? 0), 'pasien', 'hijau', 'cek'),
            rkKartu('Kunjungan', (int) ($h['total'] ?? 0), 'total', 'ungu', 'pegawai'),
         ];
         $rows = rkQ($koneksi, "SELECT pv.visit_antrian a, " . RK_NAMA . " b, pv.id_doctor c FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE $w AND pv.visit_status IN (0, 1) ORDER BY " . RK_URUT_ANTREAN . " LIMIT 3", 'is', [$idc, $hari]);
         $hasil['daftar'] = ['judul' => 'Antrean berikutnya', 'kosong' => 'Tidak ada pasien menunggu.', 'item' => $rows];
         break;

      // ---------- resepsionis: pendaftaran (controller/visit/registrasiService.php, adminDashboard pasien baru) ----------
      case 'receptionis':
         $h = rkSatu($koneksi, "SELECT SUM(visit_status NOT IN (10, 99)) total, SUM(visit_status = 10) checkin FROM pasien_visit WHERE id_customer = ? AND visit_date = ?", 'is', [$idc, $hari]);
         $baru = rkSatu($koneksi, "SELECT COUNT(*) n FROM (SELECT pv.id_patient FROM pasien_visit pv WHERE pv.id_customer = ? AND pv.id_patient <> '' AND pv.visit_status <> 99
            GROUP BY pv.id_patient HAVING MIN(pv.visit_date) >= ? AND MIN(pv.visit_date) < ?) x", 'iss', [$idc, $hari, $besok]);
         $hasil['judul'] = 'Pendaftaran hari ini';
         $hasil['url'] = 'kunjungan';
         $hasil['kartu'] = [
            rkKartu('Kunjungan', (int) ($h['total'] ?? 0), 'terdaftar', 'biru', 'daftar'),
            rkKartu('Pasien baru', (int) ($baru['n'] ?? 0), 'orang', 'hijau', 'akun'),
            rkKartu('Belum check-in', (int) ($h['checkin'] ?? 0), 'Mobile JKN', 'kuning', 'jam'),
         ];
         $rows = rkQ($koneksi, "SELECT pv.visit_antrian a, " . RK_NAMA . " b, pv.id_poli c FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE pv.id_customer = ? AND pv.visit_date = ? AND pv.visit_status NOT IN (10, 99) ORDER BY pv.id_visit DESC LIMIT 3", 'is', [$idc, $hari]);
         $hasil['daftar'] = ['judul' => 'Pendaftaran terakhir', 'kosong' => 'Belum ada pendaftaran hari ini.', 'item' => $rows];
         break;

      // ---------- kasir: tagihan (controller/visit/kasirList.php) ----------
      case 'kasir':
         $h = rkSatu($koneksi, "SELECT SUM(COALESCE(status_bayar, 0) <> 1) tunggu, SUM(status_bayar = 1) lunas, SUM(CASE WHEN status_bayar = 1 THEN amount_results ELSE 0 END) uang
            FROM pasien_visit WHERE id_customer = ? AND visit_status = 4 AND visit_date = ?", 'is', [$idc, $hari]);
         $hasil['judul'] = 'Kasir hari ini';
         $hasil['url'] = 'kasir';
         $hasil['kartu'] = [
            rkKartu('Belum bayar', (int) ($h['tunggu'] ?? 0), 'tagihan', 'kuning', 'kasir'),
            rkKartu('Lunas', (int) ($h['lunas'] ?? 0), 'transaksi', 'hijau', 'cek'),
            rkKartu('Diterima', rkRp((float) ($h['uang'] ?? 0)), 'hari ini', 'biru', 'laporan'),
         ];
         $rows = rkQ($koneksi, "SELECT pv.visit_antrian a, " . RK_NAMA . " b, prv.provider_name c FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
            WHERE pv.id_customer = ? AND pv.visit_status = 4 AND pv.visit_date = ? AND COALESCE(pv.status_bayar, 0) <> 1 ORDER BY pv.visit_time LIMIT 3", 'is', [$idc, $hari]);
         $hasil['daftar'] = ['judul' => 'Menunggu pembayaran', 'kosong' => 'Semua tagihan hari ini sudah lunas.', 'item' => $rows];
         break;

      // ---------- apoteker: permintaan resep (controller/farmasi/permintaanResepList.php) ----------
      case 'apoteker':
         // per kunjungan: selesai bila semua tiket 3; menunggu bila ada tiket 1; disiapkan bila ada tiket 2 (draft dokter = 0 diabaikan)
         $per = "SELECT pp.id_visit, MIN(pp.status_permintaan) mn, MAX(pp.status_permintaan) mx, SUM(pp.status_permintaan = 1) s1, SUM(pp.status_permintaan = 2) s2
            FROM permintaan_pharmacy pp WHERE pp.id_customer = ? AND pp.created_at >= ? AND pp.created_at < ? GROUP BY pp.id_visit";
         $h = rkSatu($koneksi, "SELECT SUM(s1 > 0) tunggu, SUM(s1 = 0 AND s2 > 0) siap, SUM(mn = 3) selesai FROM ($per) x", 'iss', [$idc, $hari, $besok]);
         $hasil['judul'] = 'Resep hari ini';
         $hasil['url'] = 'resep';
         $hasil['kartu'] = [
            rkKartu('Menunggu', (int) ($h['tunggu'] ?? 0), 'resep', 'kuning', 'resep'),
            rkKartu('Disiapkan', (int) ($h['siap'] ?? 0), 'resep', 'biru', 'stok'),
            rkKartu('Selesai', (int) ($h['selesai'] ?? 0), 'resep', 'hijau', 'cek'),
         ];
         $rows = rkQ($koneksi, "SELECT pv.visit_antrian a, " . RK_NAMA . " b, pv.id_doctor c FROM ($per) x
            JOIN pasien_visit pv ON pv.visit_ID = x.id_visit AND pv.id_customer = ? LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE x.s1 > 0 ORDER BY pv.visit_time LIMIT 3", 'issi', [$idc, $hari, $besok, $idc]);
         $hasil['daftar'] = ['judul' => 'Resep menunggu', 'kosong' => 'Tidak ada resep menunggu.', 'item' => $rows];
         break;

      // ---------- analis lab: permintaan lab (controller/lab/permintaanLabList.php; selesai = ada hasil) ----------
      case 'analislab':
         $per = "SELECT vi.id_visit, COUNT(*) total, SUM(EXISTS (SELECT 1 FROM laboratorium_result lr WHERE lr.id_inspection = vi.id_inspection AND TRIM(COALESCE(lr.hasil, '')) <> '')) ada
            FROM visit_inspection vi WHERE vi.id_customer = ? AND vi.created_at >= ? AND vi.created_at < ? GROUP BY vi.id_visit";
         $h = rkSatu($koneksi, "SELECT SUM(ada = 0) tunggu, SUM(ada > 0 AND ada < total) proses, SUM(ada = total) selesai FROM ($per) x", 'iss', [$idc, $hari, $besok]);
         $hasil['judul'] = 'Laboratorium hari ini';
         $hasil['url'] = 'lab';
         $hasil['kartu'] = [
            rkKartu('Menunggu', (int) ($h['tunggu'] ?? 0), 'pasien', 'kuning', 'lab'),
            rkKartu('Diproses', (int) ($h['proses'] ?? 0), 'pasien', 'biru', 'jam'),
            rkKartu('Selesai', (int) ($h['selesai'] ?? 0), 'pasien', 'hijau', 'cek'),
         ];
         $rows = rkQ($koneksi, "SELECT pv.visit_antrian a, " . RK_NAMA . " b, CONCAT(x.ada, '/', x.total, ' hasil') c FROM ($per) x
            JOIN pasien_visit pv ON pv.visit_ID = x.id_visit AND pv.id_customer = ? LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE x.ada < x.total ORDER BY pv.visit_time LIMIT 3", 'issi', [$idc, $hari, $besok, $idc]);
         $hasil['daftar'] = ['judul' => 'Belum ada hasil', 'kosong' => 'Semua pemeriksaan sudah ada hasil.', 'item' => $rows];
         break;

      // ---------- HRD: kepegawaian (controller/hrd/hrdController.php ringkasan) ----------
      case 'hrd':
         require_once __DIR__ . '/../utility/hrd.php';
         hrdSiapTabel($koneksi);
         $a = rkSatu($koneksi, "SELECT COUNT(*) n FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1", 'i', [$idc]);
         $c = rkSatu($koneksi, "SELECT (SELECT COUNT(*) FROM hrd_cuti WHERE id_customer = ? AND status = 'diajukan') cuti, (SELECT COUNT(*) FROM hrd_pengajuan WHERE id_customer = ? AND status = 'diajukan') aju", 'ii', [$idc, $idc]);
         $aju = (int) ($c['aju'] ?? 0);
         $j = rkSatu($koneksi, "SELECT COUNT(*) n FROM hrd_jadwal j JOIN hrd_pegawai p ON p.id = j.id_pegawai AND p.aktif = 1 WHERE j.id_customer = ? AND j.tanggal = ? AND j.id_shift IS NOT NULL", 'is', [$idc, $hari]);
         $hasil['judul'] = 'Kepegawaian';
         $hasil['url'] = $aju && !(int) ($c['cuti'] ?? 0) ? 'antrean#pengajuan' : 'antrean';
         $hasil['kartu'] = [
            rkKartu('Pegawai aktif', (int) ($a['n'] ?? 0), 'orang', 'biru', 'pegawai'),
            rkKartu('Terjadwal', (int) ($j['n'] ?? 0), 'hari ini', 'hijau', 'kalender'),
            rkKartu('Pengajuan', (int) ($c['cuti'] ?? 0) + $aju, 'perlu diproses', 'kuning', 'cuti'),
         ];
         $rows = rkQ($koneksi, "SELECT DATE_FORMAT(x.t, '%d/%m') a, p.nama b, x.k c FROM (
               SELECT id_pegawai, tgl_mulai t, CONCAT('Cuti/izin ', hari, ' hari') k FROM hrd_cuti WHERE id_customer = ? AND status = 'diajukan'
               UNION ALL SELECT id_pegawai, tanggal, IF(jenis = 'lembur', 'Lembur', 'Koreksi absensi') FROM hrd_pengajuan WHERE id_customer = ? AND status = 'diajukan'
            ) x JOIN hrd_pegawai p ON p.id = x.id_pegawai ORDER BY x.t LIMIT 3", 'ii', [$idc, $idc]);
         $hasil['daftar'] = ['judul' => 'Menunggu persetujuan', 'kosong' => 'Tidak ada pengajuan yang menunggu.', 'item' => $rows];
         break;

      // ---------- console (kiosk antrean): transaction_queue ----------
      case 'console':
         $h = rkSatu($koneksi, "SELECT COUNT(*) total, SUM(status = 'menunggu') tunggu, SUM(status IN ('dipanggil', 'selesai')) panggil FROM transaction_queue WHERE id_customer = ? AND queue_date = ?", 'is', [$idc, $hari]);
         $hasil['judul'] = 'Antrean hari ini';
         $hasil['url'] = 'panggil';
         $hasil['kartu'] = [
            rkKartu('Tiket', (int) ($h['total'] ?? 0), 'diambil', 'biru', 'tiket'),
            rkKartu('Menunggu', (int) ($h['tunggu'] ?? 0), 'antrean', 'kuning', 'jam'),
            rkKartu('Dipanggil', (int) ($h['panggil'] ?? 0), 'antrean', 'hijau', 'panggil'),
         ];
         $rows = rkQ($koneksi, "SELECT no_antrian a, COALESCE(NULLIF(nama_pasien, ''), 'Tanpa nama') b, id_poli c FROM transaction_queue
            WHERE id_customer = ? AND queue_date = ? AND status = 'menunggu' ORDER BY id_queue LIMIT 3", 'is', [$idc, $hari]);
         $hasil['daftar'] = ['judul' => 'Antrean berikutnya', 'kosong' => 'Tidak ada antrean menunggu.', 'item' => $rows];
         break;

      // ---------- admin/superadmin/administrator ----------
      default:
         if (!in_array($role, ['admin', 'superadmin', 'administrator'], true)) rkJawab(['ok' => false, 'pesan' => 'Ringkasan tidak tersedia untuk peran ini.']);
         if ($idc <= 0) {
            // akun pusat (tanpa klinik): ringkasan seluruh faskes (administratorDashboardController.php)
            $f = rkSatu($koneksi, "SELECT COUNT(*) n FROM ms_faskes WHERE faskes_status = 1");
            $h = rkSatu($koneksi, "SELECT SUM(visit_status <> 99) total, COUNT(DISTINCT id_customer) aktif FROM pasien_visit WHERE visit_date = ?", 's', [$hari]);
            $hasil['judul'] = 'Seluruh faskes hari ini';
            $hasil['url'] = $role === 'superadmin' ? 'dashboard' : 'antrean';
            $hasil['kartu'] = [
               rkKartu('Faskes aktif', (int) ($f['n'] ?? 0), 'terdaftar', 'biru', 'faskes'),
               rkKartu('Melayani', (int) ($h['aktif'] ?? 0), 'faskes hari ini', 'hijau', 'monitor'),
               rkKartu('Kunjungan', (int) ($h['total'] ?? 0), 'semua faskes', 'ungu', 'pegawai'),
            ];
            break;
         }
         // admin klinik: kunjungan = semua selain batal, sama dengan controller/dashboard/adminDashboard.php
         $h = rkSatu($koneksi, "SELECT SUM(visit_status <> 99) total, SUM(visit_status = 4) selesai, SUM(CASE WHEN status_bayar = 1 THEN amount_results ELSE 0 END) uang
            FROM pasien_visit WHERE id_customer = ? AND visit_date = ?", 'is', [$idc, $hari]);
         $hasil['judul'] = 'Klinik hari ini';
         $hasil['url'] = $role === 'administrator' ? 'antrean' : 'dashboard';
         $hasil['kartu'] = [
            rkKartu('Kunjungan', (int) ($h['total'] ?? 0), 'pasien', 'biru', 'pegawai'),
            rkKartu('Selesai', (int) ($h['selesai'] ?? 0), 'dilayani', 'hijau', 'cek'),
            rkKartu('Pendapatan', rkRp((float) ($h['uang'] ?? 0)), 'lunas hari ini', 'kuning', 'laporan'),
         ];
         $rows = rkQ($koneksi, "SELECT COUNT(*) a, COALESCE(NULLIF(id_poli, ''), 'Tanpa poli') b, CONCAT(SUM(visit_status = 4), ' selesai') c
            FROM pasien_visit WHERE id_customer = ? AND visit_date = ? AND visit_status <> 99 GROUP BY id_poli ORDER BY COUNT(*) DESC LIMIT 4", 'is', [$idc, $hari]);
         $hasil['daftar'] = ['judul' => 'Kunjungan per poli', 'kosong' => 'Belum ada kunjungan hari ini.', 'item' => $rows];
   }
   // komposisi hari ini untuk grafik donut: hanya angka yang saling membagi (bukan total vs bagian)
   $ambil = fn(array $idx) => array_values(array_map(fn($i) => ['label' => $hasil['kartu'][$i]['label'], 'nilai' => (int) $hasil['kartu'][$i]['nilai'], 'warna' => $hasil['kartu'][$i]['warna']], $idx));
   $petaKomposisi = ['dokter' => [0, 1, 2], 'perawat' => [0, 1], 'bidan' => [0, 1], 'kasir' => [0, 1], 'apoteker' => [0, 1, 2], 'analislab' => [0, 1, 2], 'console' => [1, 2]];
   if (isset($petaKomposisi[$role])) {
      $hasil['komposisi'] = ['judul' => 'Status hari ini', 'data' => $ambil($petaKomposisi[$role])];
   } elseif (in_array($role, ['admin', 'superadmin', 'administrator'], true) && !empty($hasil['daftar']['item'])) {
      $warna = ['biru', 'hijau', 'kuning', 'ungu'];
      $hasil['komposisi'] = ['judul' => 'Kunjungan per poli', 'data' => array_map(fn($r, $i) => ['label' => $r['b'], 'nilai' => (int) $r['a'], 'warna' => $warna[$i % 4]], $hasil['daftar']['item'], array_keys($hasil['daftar']['item']))];
   }
} catch (Throwable $e) {
   // tabel modul belum ada / skema berbeda: Beranda tetap tampil tanpa ringkasan
   error_log('mobile/ringkasan ' . $role . ': ' . $e->getMessage());
   rkJawab(['ok' => false, 'gagal' => in_array($role, ['admin', 'superadmin', 'administrator'], true), 'pesan' => 'Ringkasan belum tersedia.']);
}

// ---------- grafik tren 7/30 hari (GET rentang=7|30) ----------
// Terpisah dari ringkasan di atas: bila gagal, kartu & daftar tetap tampil, hanya grafik yang tidak ada.
$rentang = (int) ($_GET['rentang'] ?? 7) === 30 ? 30 : 7;
$dari = date('Y-m-d', strtotime('-' . ($rentang - 1) . ' day'));
$tanggal = [];
for ($i = $rentang - 1; $i >= 0; $i--) $tanggal[] = date('Y-m-d', strtotime("-$i day"));
$bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/** Isi deret per tanggal (tanggal tanpa data = 0). $rows: [{tgl, kolom...}] */
function rkDeret(array $rows, array $tanggal, string $kolom): array
{
   $m = [];
   foreach ($rows as $r) $m[$r['tgl']] = (float) $r[$kolom];
   return array_map(fn($t) => $m[$t] ?? 0, $tanggal);
}
function rkSeri(string $nama, array $data, string $tipe = 'bar', string $satuan = 'n', string $sumbu = 'y'): array
{
   return ['nama' => $nama, 'data' => $data, 'tipe' => $tipe, 'satuan' => $satuan, 'sumbu' => $sumbu];
}

try {
   $g = null;
   $pv = "pv.id_customer = ? AND pv.visit_date BETWEEN ? AND ? AND pv.visit_status NOT IN (10, 99)";
   switch ($role) {
      case 'dokter':
      case 'perawat':
      case 'bidan':
      case 'receptionis':
         $w = $pv;
         $t = 'iss';
         $p = [$idc, $dari, $hari];
         if ($role === 'dokter') {
            [$fs, $ft, $fp] = rkFilterDokter($namaUser, $kodeDokter);
            $w .= " AND NOT (pv.created_user <=> 'JKNSehat')" . $fs;
            $t .= $ft;
            $p = array_merge($p, $fp);
         }
         $rows = rkQ($koneksi, "SELECT pv.visit_date tgl, COUNT(*) n, SUM(pv.visit_status IN (3, 4)) s FROM pasien_visit pv WHERE $w GROUP BY pv.visit_date", $t, $p);
         $g = ['judul' => $role === 'dokter' ? 'Pasien Anda' : ($role === 'receptionis' ? 'Pendaftaran' : 'Kunjungan'),
            'seri' => [rkSeri($role === 'receptionis' ? 'Terdaftar' : 'Kunjungan', rkDeret($rows, $tanggal, 'n')), rkSeri('Selesai', rkDeret($rows, $tanggal, 's'), 'line')]];
         break;
      case 'kasir':
         $rows = rkQ($koneksi, "SELECT pv.visit_date tgl, SUM(CASE WHEN pv.status_bayar = 1 THEN pv.amount_results ELSE 0 END) uang, SUM(pv.status_bayar = 1) n
            FROM pasien_visit pv WHERE pv.id_customer = ? AND pv.visit_status = 4 AND pv.visit_date BETWEEN ? AND ? GROUP BY pv.visit_date", 'iss', [$idc, $dari, $hari]);
         $g = ['judul' => 'Pembayaran', 'seri' => [rkSeri('Diterima', rkDeret($rows, $tanggal, 'uang'), 'bar', 'rp'), rkSeri('Transaksi', rkDeret($rows, $tanggal, 'n'), 'line', 'n', 'y2')]];
         break;
      case 'apoteker':
         $rows = rkQ($koneksi, "SELECT DATE(created_at) tgl, COUNT(DISTINCT id_visit) n, COUNT(DISTINCT CASE WHEN status_permintaan = 3 THEN id_visit END) s
            FROM permintaan_pharmacy WHERE id_customer = ? AND created_at >= ? AND created_at < ? AND status_permintaan > 0 GROUP BY DATE(created_at)", 'iss', [$idc, $dari, $besok]);
         $g = ['judul' => 'Resep', 'seri' => [rkSeri('Resep masuk', rkDeret($rows, $tanggal, 'n')), rkSeri('Diserahkan', rkDeret($rows, $tanggal, 's'), 'line')]];
         break;
      case 'analislab':
         $rows = rkQ($koneksi, "SELECT DATE(vi.created_at) tgl, COUNT(DISTINCT vi.id_visit) n, COUNT(*) j FROM visit_inspection vi
            WHERE vi.id_customer = ? AND vi.created_at >= ? AND vi.created_at < ? GROUP BY DATE(vi.created_at)", 'iss', [$idc, $dari, $besok]);
         $g = ['judul' => 'Pemeriksaan lab', 'seri' => [rkSeri('Pasien', rkDeret($rows, $tanggal, 'n')), rkSeri('Item periksa', rkDeret($rows, $tanggal, 'j'), 'line')]];
         break;
      case 'hrd':
         $rows = rkQ($koneksi, "SELECT a.tanggal tgl, SUM(a.jam_masuk IS NOT NULL) n, SUM(a.status IN ('izin', 'sakit', 'cuti')) i FROM hrd_absensi a
            WHERE a.id_customer = ? AND a.tanggal BETWEEN ? AND ? GROUP BY a.tanggal", 'iss', [$idc, $dari, $hari]);
         $g = ['judul' => 'Kehadiran pegawai', 'seri' => [rkSeri('Hadir', rkDeret($rows, $tanggal, 'n')), rkSeri('Izin/sakit/cuti', rkDeret($rows, $tanggal, 'i'), 'line')]];
         break;
      case 'console':
         $rows = rkQ($koneksi, "SELECT queue_date tgl, COUNT(*) n FROM transaction_queue WHERE id_customer = ? AND queue_date BETWEEN ? AND ? GROUP BY queue_date", 'iss', [$idc, $dari, $hari]);
         $g = ['judul' => 'Tiket antrean', 'seri' => [rkSeri('Tiket', rkDeret($rows, $tanggal, 'n'))]];
         break;
      default:
         if (!in_array($role, ['admin', 'superadmin', 'administrator'], true)) break;
         if ($idc <= 0) {
            $rows = rkQ($koneksi, "SELECT visit_date tgl, COUNT(*) n, COUNT(DISTINCT id_customer) f FROM pasien_visit WHERE visit_date BETWEEN ? AND ? AND visit_status NOT IN (10, 99) GROUP BY visit_date", 'ss', [$dari, $hari]);
            $g = ['judul' => 'Kunjungan seluruh faskes', 'seri' => [rkSeri('Kunjungan', rkDeret($rows, $tanggal, 'n')), rkSeri('Faskes melayani', rkDeret($rows, $tanggal, 'f'), 'line', 'n', 'y2')]];
            break;
         }
         $rows = rkQ($koneksi, "SELECT pv.visit_date tgl, COUNT(*) n, SUM(CASE WHEN pv.status_bayar = 1 THEN pv.amount_results ELSE 0 END) uang
            FROM pasien_visit pv WHERE pv.id_customer = ? AND pv.visit_date BETWEEN ? AND ? AND pv.visit_status <> 99 GROUP BY pv.visit_date", 'iss', [$idc, $dari, $hari]);
         $g = ['judul' => 'Kunjungan & pendapatan', 'seri' => [rkSeri('Kunjungan', rkDeret($rows, $tanggal, 'n')), rkSeri('Pendapatan', rkDeret($rows, $tanggal, 'uang'), 'line', 'rp', 'y2')]];
   }
   if ($g) {
      $g['rentang'] = $rentang;
      $g['tanggal'] = $tanggal;
      $g['label'] = array_map(fn($t) => (int) substr($t, 8, 2) . ' ' . $bln[(int) substr($t, 5, 2)], $tanggal);
      $hasil['grafik'] = $g;
   }
} catch (Throwable $e) {
   error_log('mobile/ringkasan grafik ' . $role . ': ' . $e->getMessage());
}

rkJawab($hasil);
