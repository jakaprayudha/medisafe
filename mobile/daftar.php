<?php
/**
 * Daftar kerja hari ini untuk halaman Antrean aplikasi mobile (menu bawah posisi 2), sesuai role. JSON, hanya baca.
 * (File API sengaja bukan antrean.php: nama itu publik di database/connect.php dan dipakai halaman mobile/antrean.)
 *
 * GET ?tab=<kunci> -> { ok, judul, sub, tab, tabs: [{kunci, label, jumlah}], ringkas: [{label, nilai}],
 *                       item: [{a, b, c, d, url, id?, aksi?}], kosong, semua }
 *   a = lencana kiri (no. antrean / jumlah), b = judul, c = keterangan, d = info kanan (jam / nominal),
 *   url = halaman aplikasi untuk menindaklanjuti item (relatif dari /mobile/), aksi = HRD: bisa disetujui/ditolak.
 * Status mengikuti halaman web masing-masing role; selalu dibatasi id_customer sesi. Persetujuan cuti HRD
 * memakai API yang sudah ada (controller/hrd/hrdController.php aksi cuti_putus), bukan endpoint ini.
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
rkMulai();

const AN_BATAS = 100; // item per tab
const AN_ROLE_ADMIN = ['admin', 'superadmin', 'administrator'];
const AN_JENIS_CUTI = ['cuti_tahunan' => 'Cuti tahunan', 'cuti_khusus' => 'Cuti khusus', 'izin' => 'Izin', 'sakit' => 'Sakit'];

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$role = (string) ($_SESSION['roles'] ?? '');
$hari = date('Y-m-d');
$besok = date('Y-m-d', strtotime('+1 day'));
$tabMinta = preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? ''));

/** Pilih tab yang diminta bila ada, selain itu tab pertama. */
function anTab(array $tabs, string $minta): string
{
   foreach ($tabs as $t) if ($t['kunci'] === $minta) return $minta;
   return $tabs[0]['kunci'];
}
function anUrl(string $file, array $q): string
{
   return $file . '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986);
}
function anRp(float $n): string
{
   return 'Rp ' . number_format($n, 0, ',', '.');
}

$hasil = ['ok' => true, 'judul' => 'Antrean', 'sub' => 'Hari ini', 'tab' => '', 'tabs' => [], 'ringkas' => [], 'item' => [], 'kosong' => 'Tidak ada data.', 'semua' => ''];

try {
   switch ($role) {
      // ---------- dokter & perawat/bidan: pasien hari ini -> mobile/rekam-medis ----------
      case 'dokter':
      case 'perawat':
      case 'bidan':
         $dokter = $role === 'dokter';
         $w = "pv.id_customer = ? AND pv.visit_date = ? AND pv.source_hub <> 'Rawat Inap' AND pv.visit_status NOT IN (10, 99)";
         $t = 'is';
         $p = [$idc, $hari];
         if ($dokter) {
            // sama dengan controller/doctor/registrasiController.php: tanpa pendaftaran JKNSehat, hanya pasien sendiri
            $w .= " AND NOT (pv.created_user <=> 'JKNSehat')";
            [$fs, $ft, $fp] = rkFilterDokter((string) ($_SESSION['fullname'] ?? ''), (string) ($_SESSION['kode_dokter'] ?? ''));
            $w .= $fs;
            $t .= $ft;
            $p = array_merge($p, $fp);
         }
         $h = rkSatu($koneksi, "SELECT SUM(pv.visit_status = 0) s0, SUM(pv.visit_status = 1) s1, SUM(pv.visit_status = 4) s4 FROM pasien_visit pv WHERE $w", $t, $p);
         $hasil['tabs'] = $dokter
            ? [['kunci' => 'tunggu', 'label' => 'Menunggu', 'jumlah' => (int) ($h['s0'] ?? 0)],
               ['kunci' => 'periksa', 'label' => 'Diperiksa', 'jumlah' => (int) ($h['s1'] ?? 0)],
               ['kunci' => 'selesai', 'label' => 'Selesai', 'jumlah' => (int) ($h['s4'] ?? 0)]]
            : [['kunci' => 'tunggu', 'label' => 'Menunggu', 'jumlah' => (int) ($h['s0'] ?? 0) + (int) ($h['s1'] ?? 0)],
               ['kunci' => 'selesai', 'label' => 'Selesai', 'jumlah' => (int) ($h['s4'] ?? 0)]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $kond = ['tunggu' => $dokter ? 'pv.visit_status = 0' : 'pv.visit_status IN (0, 1)', 'periksa' => 'pv.visit_status = 1', 'selesai' => 'pv.visit_status = 4'][$tab];
         $ket = $dokter ? "CONCAT_WS(' · ', NULLIF(pv.id_poli, ''), prv.provider_name)" : "CONCAT_WS(' · ', NULLIF(pv.id_doctor, ''), NULLIF(pv.id_poli, ''))";
         $rows = rkQ($koneksi, "SELECT pv.visit_ID, mp.nomor_rm, pv.visit_antrian a, " . RK_NAMA . " b, $ket c, TIME_FORMAT(pv.visit_time, '%H:%i') d
            FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
            WHERE $w AND $kond ORDER BY " . RK_URUT_ANTREAN . " LIMIT " . AN_BATAS, $t, $p);
         foreach ($rows as $r) {
            $hasil['item'][] = ['a' => $r['a'], 'b' => $r['b'], 'c' => $r['c'], 'd' => $r['d'], 'url' => anUrl('rekam-medis', ['no' => $r['visit_ID'], 'rm' => (string) $r['nomor_rm']])];
         }
         $hasil['judul'] = $dokter ? 'Antrean pasien saya' : 'Antrean pengkajian';
         $hasil['kosong'] = ['tunggu' => 'Tidak ada pasien menunggu.', 'periksa' => 'Tidak ada pasien yang sedang diperiksa.', 'selesai' => 'Belum ada pasien selesai hari ini.'][$tab];
         $hasil['semua'] = 'periksa';
         break;

      // ---------- resepsionis: pendaftaran hari ini (controller/visit/registrasiService.php) ----------
      case 'receptionis':
         $w = 'pv.id_customer = ? AND pv.visit_date = ?';
         $h = rkSatu($koneksi, "SELECT SUM(pv.visit_status NOT IN (10, 99)) daftar, SUM(pv.visit_status = 10) checkin, SUM(pv.visit_status IN (3, 4)) selesai FROM pasien_visit pv WHERE $w", 'is', [$idc, $hari]);
         $hasil['tabs'] = [['kunci' => 'daftar', 'label' => 'Terdaftar', 'jumlah' => (int) ($h['daftar'] ?? 0)],
            ['kunci' => 'checkin', 'label' => 'Belum check-in', 'jumlah' => (int) ($h['checkin'] ?? 0)],
            ['kunci' => 'selesai', 'label' => 'Selesai', 'jumlah' => (int) ($h['selesai'] ?? 0)]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $kond = ['daftar' => 'pv.visit_status NOT IN (10, 99)', 'checkin' => 'pv.visit_status = 10', 'selesai' => 'pv.visit_status IN (3, 4)'][$tab];
         $rows = rkQ($koneksi, "SELECT pv.visit_ID, pv.visit_antrian a, " . RK_NAMA . " b, CONCAT_WS(' · ', NULLIF(pv.id_poli, ''), prv.provider_name) c, TIME_FORMAT(pv.visit_time, '%H:%i') d
            FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
            WHERE $w AND $kond ORDER BY pv.id_visit DESC LIMIT " . AN_BATAS, 'is', [$idc, $hari]);
         foreach ($rows as $r) $hasil['item'][] = ['a' => $r['a'], 'b' => $r['b'], 'c' => $r['c'], 'd' => $r['d'], 'url' => anUrl('kunjungan', ['no' => $r['visit_ID']])];
         $hasil['judul'] = 'Pendaftaran hari ini';
         $hasil['kosong'] = ['daftar' => 'Belum ada pendaftaran hari ini.', 'checkin' => 'Tidak ada booking Mobile JKN yang menunggu check-in.', 'selesai' => 'Belum ada kunjungan selesai.'][$tab];
         $hasil['semua'] = 'kunjungan';
         break;

      // ---------- kasir: tagihan hari ini (controller/visit/kasirList.php) -> mobile/kasir ----------
      case 'kasir':
         $w = 'pv.id_customer = ? AND pv.visit_status = 4 AND pv.visit_date = ?';
         $h = rkSatu($koneksi, "SELECT SUM(COALESCE(pv.status_bayar, 0) <> 1) belum, SUM(pv.status_bayar = 1) lunas,
            SUM(CASE WHEN pv.status_bayar = 1 THEN pv.amount_results ELSE 0 END) uang FROM pasien_visit pv WHERE $w", 'is', [$idc, $hari]);
         $hasil['tabs'] = [['kunci' => 'belum', 'label' => 'Belum bayar', 'jumlah' => (int) ($h['belum'] ?? 0)],
            ['kunci' => 'lunas', 'label' => 'Lunas', 'jumlah' => (int) ($h['lunas'] ?? 0)]];
         $hasil['ringkas'] = [['label' => 'Diterima hari ini', 'nilai' => anRp((float) ($h['uang'] ?? 0))]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $kond = $tab === 'lunas' ? 'pv.status_bayar = 1' : 'COALESCE(pv.status_bayar, 0) <> 1';
         $rows = rkQ($koneksi, "SELECT pv.visit_ID, mp.nomor_rm, pv.visit_antrian a, " . RK_NAMA . " b, CONCAT_WS(' · ', prv.provider_name, NULLIF(pv.id_poli, '')) c,
            TIME_FORMAT(pv.visit_time, '%H:%i') jam, pv.amount_results uang
            FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
            WHERE $w AND $kond ORDER BY pv.visit_time LIMIT " . AN_BATAS, 'is', [$idc, $hari]);
         foreach ($rows as $r) {
            $hasil['item'][] = ['a' => $r['a'], 'b' => $r['b'], 'c' => $r['c'], 'd' => $tab === 'lunas' ? anRp((float) $r['uang']) : $r['jam'],
               'url' => anUrl('kasir', ['no' => $r['visit_ID']])];
         }
         $hasil['judul'] = 'Tagihan hari ini';
         $hasil['kosong'] = $tab === 'lunas' ? 'Belum ada pembayaran hari ini.' : 'Semua tagihan hari ini sudah lunas.';
         $hasil['semua'] = 'kasir';
         break;

      // ---------- apoteker: permintaan resep (controller/farmasi/permintaanResepList.php) -> mobile/resep ----------
      case 'apoteker':
         // per kunjungan: selesai bila semua tiket 3; menunggu bila ada tiket 1; disiapkan bila ada tiket 2 (draft dokter = 0 diabaikan)
         $per = "SELECT pp.id_visit, MIN(pp.id_permintaan_farmasi) idp, MIN(pp.created_at) masuk, MIN(pp.status_permintaan) mn,
               SUM(pp.status_permintaan = 1) s1, SUM(pp.status_permintaan = 2) s2
            FROM permintaan_pharmacy pp WHERE pp.id_customer = ? AND pp.created_at >= ? AND pp.created_at < ? GROUP BY pp.id_visit";
         $h = rkSatu($koneksi, "SELECT SUM(s1 > 0) tunggu, SUM(s1 = 0 AND s2 > 0) siap, SUM(mn = 3) selesai FROM ($per) x", 'iss', [$idc, $hari, $besok]);
         $hasil['tabs'] = [['kunci' => 'tunggu', 'label' => 'Menunggu', 'jumlah' => (int) ($h['tunggu'] ?? 0)],
            ['kunci' => 'siap', 'label' => 'Disiapkan', 'jumlah' => (int) ($h['siap'] ?? 0)],
            ['kunci' => 'selesai', 'label' => 'Selesai', 'jumlah' => (int) ($h['selesai'] ?? 0)]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $kond = ['tunggu' => 'x.s1 > 0', 'siap' => 'x.s1 = 0 AND x.s2 > 0', 'selesai' => 'x.mn = 3'][$tab];
         $rows = rkQ($koneksi, "SELECT pv.visit_ID, mp.nomor_rm, x.idp, pv.visit_antrian a, " . RK_NAMA . " b,
               CONCAT_WS(' · ', NULLIF(pv.id_doctor, ''), NULLIF(pv.id_poli, '')) c, DATE_FORMAT(x.masuk, '%H:%i') d
            FROM ($per) x JOIN pasien_visit pv ON pv.visit_ID = x.id_visit AND pv.id_customer = ? LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE $kond ORDER BY x.masuk LIMIT " . AN_BATAS, 'issi', [$idc, $hari, $besok, $idc]);
         foreach ($rows as $r) {
            $hasil['item'][] = ['a' => $r['a'], 'b' => $r['b'], 'c' => $r['c'], 'd' => $r['d'],
               'url' => anUrl('resep', ['no' => $r['visit_ID']])];
         }
         $hasil['judul'] = 'Antrean resep';
         $hasil['kosong'] = ['tunggu' => 'Tidak ada resep menunggu.', 'siap' => 'Tidak ada resep yang sedang disiapkan.', 'selesai' => 'Belum ada resep selesai hari ini.'][$tab];
         $hasil['semua'] = 'resep';
         break;

      // ---------- analis lab: permintaan lab (controller/lab/permintaanLabList.php; selesai = ada hasil) -> permintaan-lab-detail ----------
      case 'analislab':
         $ada = "EXISTS (SELECT 1 FROM laboratorium_result lr WHERE lr.id_inspection = vi.id_inspection AND TRIM(COALESCE(lr.hasil, '')) <> '')";
         $per = "SELECT vi.id_visit, COUNT(*) total, SUM($ada) ada, MIN(vi.id_inspection) idi, MIN(CASE WHEN NOT $ada THEN vi.id_inspection END) idk, MIN(vi.created_at) masuk
            FROM visit_inspection vi WHERE vi.id_customer = ? AND vi.created_at >= ? AND vi.created_at < ? GROUP BY vi.id_visit";
         $h = rkSatu($koneksi, "SELECT SUM(ada = 0) tunggu, SUM(ada > 0 AND ada < total) proses, SUM(ada = total) selesai FROM ($per) x", 'iss', [$idc, $hari, $besok]);
         $hasil['tabs'] = [['kunci' => 'tunggu', 'label' => 'Menunggu', 'jumlah' => (int) ($h['tunggu'] ?? 0)],
            ['kunci' => 'proses', 'label' => 'Sebagian', 'jumlah' => (int) ($h['proses'] ?? 0)],
            ['kunci' => 'selesai', 'label' => 'Selesai', 'jumlah' => (int) ($h['selesai'] ?? 0)]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $kond = ['tunggu' => 'x.ada = 0', 'proses' => 'x.ada > 0 AND x.ada < x.total', 'selesai' => 'x.ada = x.total'][$tab];
         $rows = rkQ($koneksi, "SELECT pv.visit_ID, mp.nomor_rm, COALESCE(x.idk, x.idi) idl, pv.visit_antrian a, " . RK_NAMA . " b,
               CONCAT(x.ada, '/', x.total, ' hasil', IF(NULLIF(pv.id_doctor, '') IS NULL, '', CONCAT(' · ', pv.id_doctor))) c, DATE_FORMAT(x.masuk, '%H:%i') d
            FROM ($per) x JOIN pasien_visit pv ON pv.visit_ID = x.id_visit AND pv.id_customer = ? LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient
            WHERE $kond ORDER BY x.masuk LIMIT " . AN_BATAS, 'issi', [$idc, $hari, $besok, $idc]);
         foreach ($rows as $r) {
            $hasil['item'][] = ['a' => $r['a'], 'b' => $r['b'], 'c' => $r['c'], 'd' => $r['d'],
               'url' => anUrl('lab', ['no' => $r['visit_ID'], 'id' => $r['idl']])];
         }
         $hasil['judul'] = 'Antrean laboratorium';
         $hasil['kosong'] = ['tunggu' => 'Tidak ada pemeriksaan menunggu.', 'proses' => 'Tidak ada pemeriksaan yang hasilnya sebagian.', 'selesai' => 'Belum ada pemeriksaan selesai hari ini.'][$tab];
         $hasil['semua'] = 'lab';
         break;

      // ---------- HRD: persetujuan cuti (keputusan lewat hrdController aksi cuti_putus) ----------
      case 'hrd':
         require_once __DIR__ . '/../utility/hrd.php';
         hrdSiapTabel($koneksi);
         $aju = rkSatu($koneksi, "SELECT COUNT(*) n FROM hrd_pengajuan WHERE id_customer = ? AND status = 'diajukan'", 'i', [$idc]);
         $h = rkSatu($koneksi, "SELECT SUM(status = 'diajukan') diajukan,
               SUM(status = 'disetujui' AND diputuskan_at >= NOW() - INTERVAL 60 DAY) disetujui, SUM(status = 'ditolak' AND diputuskan_at >= NOW() - INTERVAL 60 DAY) ditolak
            FROM hrd_cuti WHERE id_customer = ?", 'i', [$idc]);
         $hasil['tabs'] = [['kunci' => 'diajukan', 'label' => 'Cuti', 'jumlah' => (int) ($h['diajukan'] ?? 0)],
            ['kunci' => 'pengajuan', 'label' => 'Koreksi & lembur', 'jumlah' => (int) ($aju['n'] ?? 0)],
            ['kunci' => 'disetujui', 'label' => 'Disetujui', 'jumlah' => (int) ($h['disetujui'] ?? 0)],
            ['kunci' => 'ditolak', 'label' => 'Ditolak', 'jumlah' => (int) ($h['ditolak'] ?? 0)]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
         $tgl = fn($d) => (int) substr($d, 8, 2) . ' ' . $bln[(int) substr($d, 5, 2)];
         if ($tab === 'pengajuan') {
            $jm = fn($d) => substr((string) $d, 11, 5);
            foreach (rkQ($koneksi, "SELECT g.*, p.nama FROM hrd_pengajuan g JOIN hrd_pegawai p ON p.id = g.id_pegawai WHERE g.id_customer = ? AND g.status = 'diajukan' ORDER BY g.tanggal LIMIT " . AN_BATAS, 'i', [$idc]) as $r) {
               $isi = $r['jenis'] === 'lembur' ? 'Lembur ' . $jm($r['jam_mulai']) . '–' . $jm($r['jam_selesai']) . ' (' . hrdDurasi((int) $r['menit']) . ')'
                  : 'Koreksi: ' . implode(', ', array_filter([$r['jam_mulai'] ? 'masuk ' . $jm($r['jam_mulai']) : '', $r['jam_selesai'] ? 'pulang ' . $jm($r['jam_selesai']) : '']));
               $hasil['item'][] = ['id' => (int) $r['id'], 'a' => $tgl($r['tanggal']), 'b' => $r['nama'], 'c' => $isi . ($r['alasan'] ? ' · ' . $r['alasan'] : ''), 'd' => '', 'url' => '', 'aksi' => true, 'putus' => 'pengajuan_putus'];
            }
            $hasil['judul'] = 'Persetujuan';
            $hasil['sub'] = 'Pengajuan pegawai';
            $hasil['kosong'] = 'Tidak ada koreksi atau lembur yang menunggu.';
            $hasil['semua'] = 'hrd?m=pengajuan';
            break;
         }
         $rows = rkQ($koneksi, "SELECT c.id, c.jenis, c.hari, c.alasan, c.catatan, c.tgl_mulai, c.tgl_selesai, p.nama
            FROM hrd_cuti c JOIN hrd_pegawai p ON p.id = c.id_pegawai
            WHERE c.id_customer = ? AND c.status = ?" . ($tab === 'diajukan' ? ' ORDER BY c.tgl_mulai' : ' AND c.diputuskan_at >= NOW() - INTERVAL 60 DAY ORDER BY c.diputuskan_at DESC') . " LIMIT " . AN_BATAS,
            'is', [$idc, $tab]);
         foreach ($rows as $r) {
            $ket = (AN_JENIS_CUTI[$r['jenis']] ?? $r['jenis']) . ' · ' . (int) $r['hari'] . ' hari';
            $catat = $tab === 'diajukan' ? $r['alasan'] : $r['catatan'];
            $hasil['item'][] = ['id' => (int) $r['id'], 'a' => $tgl($r['tgl_mulai']), 'b' => $r['nama'],
               'c' => $ket . ($catat ? ' · ' . $catat : ''), 'd' => $r['tgl_mulai'] === $r['tgl_selesai'] ? '' : 's/d ' . $tgl($r['tgl_selesai']),
               'url' => '', 'aksi' => $tab === 'diajukan'];
         }
         $hasil['judul'] = 'Persetujuan';
         $hasil['sub'] = 'Pengajuan pegawai';
         $hasil['kosong'] = ['diajukan' => 'Tidak ada pengajuan yang menunggu.', 'disetujui' => 'Belum ada yang disetujui 60 hari terakhir.', 'ditolak' => 'Belum ada yang ditolak 60 hari terakhir.'][$tab];
         $hasil['semua'] = 'hrd?m=cuti';
         break;

      // ---------- admin: laporan hari ini (controller/dashboard/adminDashboard.php) ----------
      default:
         if (!in_array($role, AN_ROLE_ADMIN, true)) rkJawab(['ok' => false, 'pesan' => 'Halaman ini tidak tersedia untuk peran Anda.']);
         if ($idc <= 0) {
            // akun pusat: kunjungan hari ini per faskes
            $rows = rkQ($koneksi, "SELECT pv.id_customer, COUNT(*) n, SUM(pv.visit_status = 4) selesai,
                  (SELECT sc.clinic_name FROM setting_clinic sc WHERE sc.id_customer = pv.id_customer ORDER BY sc.id LIMIT 1) nama
               FROM pasien_visit pv WHERE pv.visit_date = ? AND pv.visit_status NOT IN (10, 99) GROUP BY pv.id_customer ORDER BY n DESC LIMIT " . AN_BATAS, 's', [$hari]);
            $hasil['tabs'] = [['kunci' => 'faskes', 'label' => 'Per faskes', 'jumlah' => count($rows)]];
            $hasil['tab'] = 'faskes';
            foreach ($rows as $r) $hasil['item'][] = ['a' => (int) $r['n'], 'b' => $r['nama'] ?: ('Faskes #' . $r['id_customer']), 'c' => (int) $r['selesai'] . ' selesai', 'd' => '', 'url' => ''];
            $hasil['judul'] = 'Laporan seluruh faskes';
            $hasil['kosong'] = 'Belum ada kunjungan hari ini.';
            $hasil['semua'] = $role === 'superadmin' ? 'monitoring' : 'faskes';
            break;
         }
         $w = 'pv.id_customer = ? AND pv.visit_date = ? AND pv.visit_status <> 99'; // sama dengan dashboard
         $h = rkSatu($koneksi, "SELECT COUNT(*) total, SUM(pv.visit_status = 4) selesai, SUM(CASE WHEN pv.status_bayar = 1 THEN pv.amount_results ELSE 0 END) uang FROM pasien_visit pv WHERE $w", 'is', [$idc, $hari]);
         $hasil['ringkas'] = [['label' => 'Kunjungan', 'nilai' => (int) ($h['total'] ?? 0)], ['label' => 'Selesai', 'nilai' => (int) ($h['selesai'] ?? 0)],
            ['label' => 'Pendapatan', 'nilai' => rkRp((float) ($h['uang'] ?? 0))]];
         $kolom = ['poli' => "COALESCE(NULLIF(pv.id_poli, ''), 'Tanpa poli')", 'dokter' => "COALESCE(NULLIF(pv.id_doctor, ''), 'Tanpa dokter')", 'penjamin' => "COALESCE(prv.provider_name, 'Lainnya')"];
         $hasil['tabs'] = [['kunci' => 'poli', 'label' => 'Per poli', 'jumlah' => null], ['kunci' => 'dokter', 'label' => 'Per dokter', 'jumlah' => null], ['kunci' => 'penjamin', 'label' => 'Penjamin', 'jumlah' => null]];
         $tab = anTab($hasil['tabs'], $tabMinta);
         $rows = rkQ($koneksi, "SELECT {$kolom[$tab]} nama, COUNT(*) n, SUM(pv.visit_status = 4) selesai, SUM(CASE WHEN pv.status_bayar = 1 THEN pv.amount_results ELSE 0 END) uang
            FROM pasien_visit pv LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider WHERE $w GROUP BY nama ORDER BY n DESC LIMIT " . AN_BATAS, 'is', [$idc, $hari]);
         foreach ($rows as $r) $hasil['item'][] = ['a' => (int) $r['n'], 'b' => $r['nama'], 'c' => (int) $r['selesai'] . ' selesai', 'd' => rkRp((float) $r['uang']), 'url' => ''];
         $hasil['judul'] = 'Laporan hari ini';
         $hasil['kosong'] = 'Belum ada kunjungan hari ini.';
         $hasil['semua'] = $role === 'administrator' ? '' : 'dashboard';
   }
   if ($hasil['tab'] === '' && $hasil['tabs']) $hasil['tab'] = $tab ?? $hasil['tabs'][0]['kunci'];
} catch (Throwable $e) {
   // tabel modul belum ada / skema berbeda
   error_log('mobile/daftar ' . $role . ': ' . $e->getMessage());
   rkJawab(['ok' => false, 'pesan' => $role === 'hrd' ? 'Modul HRD belum aktif di faskes ini.' : 'Data belum tersedia.']);
}

rkJawab($hasil);
