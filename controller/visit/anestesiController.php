<?php
/**
 * RME Anestesi & Sedasi per kunjungan (module/admin/anestesi). Tabel pasien_anestesi (migrations/20261208_pasien_anestesi.sql,
 * juga dibuat otomatis bila belum ada). Alur simpan / selesai / buka kunci / revisi: utility/rmeTahap.php.
 *
 *   GET    ?no=<visit_ID>                -> { status, data:[ringkasan], kunjungan:{prefill}, saran:{dokter, obat, cairan} }
 *   GET    ?no=..&id=<id_anestesi>       -> 1 rekam lengkap
 *   POST   ?no=..  JSON {id?, tahap, aksi: simpan|selesai|buka, rev:{umum, <tahap>}, umum:{..}, data:{..}, alasan?}
 *   DELETE ?no=..&id=..                  -> hapus rekam yang belum punya tahap selesai
 * Field divalidasi terhadap anSkema(); hitungan (IMT, lama, balans cairan, EBV/ABL, skor pemulihan) dihitung ulang di server.
 */
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/rmeTahap.php';
require_once __DIR__ . '/anestesiSchema.php';
require_once __DIR__ . '/../../utility/jenisKlinik.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pengguna = (string) ($_SESSION['fullname'] ?? ($_SESSION['username'] ?? ''));
$peran = (string) ($_SESSION['roles'] ?? '');
session_write_close();

const AN_PERAN_BUKA = ['dokter', 'admin', 'superadmin', 'administrator'];

if ($idc <= 0) rtTolak('Sesi berakhir, silakan login ulang.', null, 401);
jkWajibUtamaJson($koneksi, $idc);

try {
   anSiapDb($koneksi);
   $no = trim((string) ($_GET['no'] ?? ''));
   $k = rtKunjungan($koneksi, $no, $idc);
   if (!$k) rtTolak('Kunjungan tidak ditemukan untuk faskes ini.', null, 404);
   $cfg = anKonfigurasi();
   switch ($_SERVER['REQUEST_METHOD']) {
      case 'GET':
         if (isset($_GET['id'])) {
            $r = rtCari($koneksi, $cfg, (int) $_GET['id'], $no, $idc);
            if (!$r) rtTolak('Rekam anestesi tidak ditemukan.', null, 404);
            rtBalas(200, ['status' => 'success', 'data' => $r]);
         }
         anList($koneksi, $cfg, $no, $k, $idc, $pengguna, $peran);
         break;
      case 'POST':
         rtSimpan($koneksi, $cfg, $no, $k, $idc, $pengguna, $peran);
         break;
      case 'DELETE':
         rtHapus($koneksi, $cfg, (int) ($_GET['id'] ?? 0), $no, $idc);
         break;
      default:
         rtTolak('Method tidak diizinkan.', null, 405);
   }
} catch (Throwable $e) {
   error_log('[visit/anestesiController] ' . $e->getMessage() . ' @' . $e->getLine());
   rtTolak('Terjadi kesalahan pada server.', null, 500);
}

function anSiapDb(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS `pasien_anestesi` (
      `id_anestesi` INT NOT NULL AUTO_INCREMENT,
      `id_customer` INT NOT NULL,
      `visit_ID` VARCHAR(40) NOT NULL,
      `id_patient` INT DEFAULT NULL,
      `tanggal_tindakan` DATE NOT NULL,
      `kategori` VARCHAR(60) DEFAULT NULL,
      `tindakan` VARCHAR(255) DEFAULT NULL,
      `dokter_anestesi` VARCHAR(150) DEFAULT NULL,
      `teknik` VARCHAR(60) DEFAULT NULL,
      `asa` VARCHAR(20) DEFAULT NULL,
      `status` ENUM('Draft','Selesai','Ditunda') NOT NULL DEFAULT 'Draft',
      `tahap` JSON NOT NULL,
      `data` JSON NOT NULL,
      `created_by` VARCHAR(150) DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_by` VARCHAR(150) DEFAULT NULL,
      `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id_anestesi`),
      KEY `idx_anestesi_visit` (`visit_ID`, `id_customer`),
      KEY `idx_anestesi_patient` (`id_patient`, `id_customer`),
      KEY `idx_anestesi_tanggal` (`id_customer`, `tanggal_tindakan`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function anKonfigurasi(): array
{
   return [
      'tabel' => 'pasien_anestesi', 'pk' => 'id_anestesi', 'nama' => 'rekam anestesi',
      'tahap' => AN_TAHAP_URUT, 'field' => anFieldTahap(),
      'judul' => array_map(fn($s) => $s[0], array_intersect_key(anSkema(), array_flip(AN_TAHAP_URUT))),
      'prasyarat' => ['izin' => 'pra', 'induksi' => 'izin', 'intra' => 'induksi', 'pasca' => 'intra'],
      'peranBuka' => AN_PERAN_BUKA,
      'hitung' => fn(array $d, array $k) => anHitung($d, (string) $k['patient_gender'], $k['umur']),
      'validasiUmum' => function (array $u, array $k): void {
         $awal = substr((string) $k['visit_date'], 0, 10);
         if ($awal !== '' && $u['tanggal_tindakan'] < $awal) rtTolak('Tanggal tindakan tidak boleh sebelum tanggal kunjungan.', 'tanggal_tindakan');
         if ($u['tanggal_tindakan'] > date('Y-m-d', strtotime('+90 days'))) rtTolak('Tanggal tindakan terlalu jauh di masa depan.', 'tanggal_tindakan');
      },
      'cekSelesai' => 'anCekSelesai',
      'status' => function (array $d, array $info): string {
         $wajib = anTahapWajib($d);
         foreach ($wajib as $t) if (empty($info[$t]['selesai'])) return 'Draft';
         return $wajib === ['pra'] ? 'Ditunda' : 'Selesai';
      },
      'kolom' => fn(array $d) => [
         'tanggal_tindakan' => $d['tanggal_tindakan'], 'kategori' => $d['kategori'], 'tindakan' => $d['tindakan'],
         'dokter_anestesi' => $d['dokter_anestesi'],
         'teknik' => ($d['teknik_final'] ?? '') ?: (($d['rencana_teknik'] ?? '') ?: null),
         'asa' => ($d['asa'] ?? '') !== '' ? $d['asa'] . (($d['asa_e'] ?? '') === 'Ya' ? 'E' : '') : null,
      ],
   ];
}

function anList(mysqli $db, array $cfg, string $no, array $k, int $idc, string $pengguna, string $peran): void
{
   $data = rtDaftar($db, $cfg, $no, $idc, 'tanggal_tindakan, kategori, tindakan, dokter_anestesi, teknik, asa', 'tanggal_tindakan DESC, id_anestesi DESC');
   $gol = strtoupper(trim((string) ($k['patient_blood'] ?? '')));
   rtBalas(200, [
      'status' => 'success',
      'data' => $data,
      'kunjungan' => [
         'batal' => (int) $k['visit_status'] === 99,
         'tanggal' => substr((string) $k['visit_date'], 0, 10),
         'hari_ini' => date('Y-m-d'),
         'jk' => (string) $k['patient_gender'],
         'umur' => $k['umur'],
         'pengguna' => $pengguna,
         'boleh_buka' => in_array($peran, AN_PERAN_BUKA, true),
         'penanda_operasi' => rtJumlahPenanda($db, $no, $idc),
         'prefill' => array_filter([
            'dokter_operator' => (string) ($k['id_doctor'] ?? ''),
            'diagnosis_pra' => (string) ($k['diagnosa'] ?? ''),
            'bb' => rtAngka($k['berat_badan']), 'tb' => rtAngka($k['tinggi_badan']),
            'td_sistol' => rtAngka($k['sistole']), 'td_diastol' => rtAngka($k['diastole']), 'nadi' => rtAngka($k['nadi']),
            'rr' => rtAngka($k['respirasi']), 'suhu' => rtAngka($k['suhu']), 'spo2' => rtAngka($k['saturasi']),
            'alergi' => rtAlergi($k),
            'golongan_darah' => in_array(rtrim($gol, '+-'), ['A', 'B', 'AB', 'O'], true) ? rtrim($gol, '+-') : '',
         ], fn($v) => $v !== ''),
      ],
      'saran' => ['dokter' => rtSaranNama($db, $idc), 'obat' => anSaranObat(), 'cairan' => anSaranCairan()],
   ]);
}

/** Aturan klinis sebelum tahap ditandai selesai (setelah field 'wajib_selesai' & prasyarat dicek mesin). */
function anCekSelesai(string $tahap, array $d, array $info, callable $kosong): void
{
   $keRr = ($d['pindah_ke'] ?? '') === 'Ruang pulih (RR)';
   foreach (anFieldTahap()[$tahap] as $key => $def) {
      if (!empty($def['wajib_rr']) && $keRr && $kosong($key)) rtTolak($def['label'] . ' wajib diisi sebelum tahap ini ditandai selesai.', $key);
   }
   $sc = ($d['kategori'] ?? '') === 'Sectio caesarea (SC)';
   switch ($tahap) {
      case 'pra':
         if ($d['tanggal_pra'] > date('Y-m-d')) rtTolak('Tanggal asesmen pra-anestesi tidak boleh di masa depan.', 'tanggal_pra');
         if (in_array($d['kelayakan'], ['Ditunda', 'Tidak layak'], true) && $kosong('catatan_pra')) rtTolak('Tulis alasan anestesi ditunda / tidak layak.', 'catatan_pra');
         if ($sc) foreach (['gpa' => 'G P A', 'usia_kehamilan' => 'Usia kehamilan', 'indikasi_sc' => 'Indikasi SC'] as $f => $l) {
            if ($kosong($f)) rtTolak("$l wajib diisi untuk operasi SC.", $f);
         }
         break;
      case 'izin':
         if ($d['tanggal_izin'] > date('Y-m-d')) rtTolak('Tanggal persetujuan tidak boleh di masa depan.', 'tanggal_izin');
         if ($d['keputusan'] === 'Menolak' && $kosong('catatan_izin')) rtTolak('Tulis catatan / alasan penolakan.', 'catatan_izin');
         if ($d['keputusan'] === 'Setuju' && $kosong('teknik_disetujui')) rtTolak('Pilih teknik anestesi yang disetujui.', 'teknik_disetujui');
         break;
      case 'induksi':
         if (($d['keputusan'] ?? '') !== 'Setuju') rtTolak('Pasien / wali tidak menyetujui tindakan anestesi — induksi tidak dapat dicatat.');
         if ($d['perubahan_kondisi'] === 'Ada' && $kosong('perubahan_ket')) rtTolak('Jelaskan perubahan kondisi pasien.', 'perubahan_ket');
         $kurang = array_diff(['Identitas pasien', 'Prosedur / tindakan', 'Persetujuan tindakan (inform consent)', 'Mesin & obat anestesi telah dicek lengkap', 'Pulse oksimeter terpasang & berfungsi'], (array) $d['sign_in']);
         if ($kurang) rtTolak('Sign In belum lengkap: ' . implode(', ', $kurang) . '.', 'sign_in');
         break;
      case 'intra':
         $teknik = (string) ($d['teknik_final'] ?? '');
         if (str_starts_with($teknik, 'Anestesi umum') && $kosong('jalan_napas')) rtTolak('Isi pengelolaan jalan napas untuk anestesi umum.', 'jalan_napas');
         if (anTeknikRegional($teknik) && $teknik !== 'Blok saraf perifer' && $kosong('regional_obat')) rtTolak('Isi obat anestesi regional.', 'regional_obat');
         if ($teknik === 'Blok saraf perifer' && $kosong('regional_blok')) rtTolak('Isi keterangan blok saraf perifer.', 'regional_blok');
         if ($sc && $kosong('jam_lahir')) rtTolak('Jam bayi lahir wajib diisi untuk operasi SC.', 'jam_lahir');
         if (!$d['monitor_intra']) rtTolak('Isi minimal satu baris pemantauan hemodinamik.', 'monitor_intra');
         if (array_diff((array) $d['komplikasi_intra'], ['Tidak ada']) && $kosong('penanganan_komplikasi')) rtTolak('Tuliskan penanganan kejadian / komplikasi.', 'penanganan_komplikasi');
         break;
      case 'pasca':
         if ($keRr) {
            $skor = (string) $d['skor_dipakai'];
            if (str_starts_with($skor, 'Aldrete') && $d['aldrete_total'] === '') rtTolak('Lengkapi kelima komponen skor Aldrete.', 'ald_aktivitas');
            if (str_starts_with($skor, 'Bromage') && $kosong('bromage')) rtTolak('Isi skor Bromage.', 'bromage');
            if (str_starts_with($skor, 'Steward') && $d['steward_total'] === '') rtTolak('Lengkapi ketiga komponen skor Steward.', 'stw_kesadaran');
            if (str_starts_with((string) $d['kriteria_pindah'], 'Belum') && $d['pindah_rr'] !== 'ICU / HCU') {
               rtTolak('Pasien belum memenuhi kriteria pindah dari ruang pulih. Lanjutkan pemantauan atau pindahkan ke ICU / HCU.', 'skor_dipakai');
            }
         }
         if ($kosong('instr_analgetik') && $kosong('instr_monitor')) rtTolak('Isi instruksi pasca anestesi (minimal analgetik atau pemantauan).', 'instr_analgetik');
         break;
   }
}
