<?php
/**
 * RME Operasi per kunjungan (module/admin/operasi). Tabel pasien_operasi (migrations/20261208_pasien_operasi.sql,
 * juga dibuat otomatis bila belum ada). Alur simpan / selesai / buka kunci / revisi: utility/rmeTahap.php.
 *
 *   GET    ?no=<visit_ID>                -> { status, data:[ringkasan], kunjungan:{prefill}, anestesi:[rekam anestesi kunjungan], saran }
 *   GET    ?no=..&id=<id_operasi>        -> 1 rekam lengkap
 *   POST   ?no=..  JSON {id?, tahap, aksi: simpan|selesai|buka, rev:{umum, <tahap>}, umum:{..}, data:{..}, alasan?}
 *   DELETE ?no=..&id=..                  -> hapus rekam yang belum punya tahap selesai
 * Rekam operasi dapat dihubungkan ke satu rekam anestesi (pasien_anestesi) kunjungan yang sama: identitas & data
 * bersama (waktu operasi, perdarahan, bayi SC) diisi awal dari sana, dan Time Out mensyaratkan Sign In anestesi selesai.
 */
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/rmeTahap.php';
require_once __DIR__ . '/operasiSchema.php';
require_once __DIR__ . '/../../utility/jenisKlinik.php';
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$pengguna = (string) ($_SESSION['fullname'] ?? ($_SESSION['username'] ?? ''));
$peran = (string) ($_SESSION['roles'] ?? '');
session_write_close();

const OP_PERAN_BUKA = ['dokter', 'admin', 'superadmin', 'administrator'];
/** Data rekam anestesi yang disalin ke rekam operasi bila masih kosong. */
const OP_SALIN_ANESTESI = ['gpa', 'usia_kehamilan', 'indikasi_sc', 'alergi', 'jam_mulai_operasi', 'jam_selesai_operasi', 'perdarahan',
   'jam_lahir', 'jk_bayi', 'bb_bayi', 'apgar_1', 'apgar_5', 'perawat_sirkuler'];

if ($idc <= 0) rtTolak('Sesi berakhir, silakan login ulang.', null, 401);
jkWajibUtamaJson($koneksi, $idc);

try {
   opSiapDb($koneksi);
   $no = trim((string) ($_GET['no'] ?? ''));
   $k = rtKunjungan($koneksi, $no, $idc);
   if (!$k) rtTolak('Kunjungan tidak ditemukan untuk faskes ini.', null, 404);
   $cfg = opKonfigurasi($koneksi, $no, $idc);
   switch ($_SERVER['REQUEST_METHOD']) {
      case 'GET':
         if (isset($_GET['id'])) {
            $r = rtCari($koneksi, $cfg, (int) $_GET['id'], $no, $idc);
            if (!$r) rtTolak('Rekam operasi tidak ditemukan.', null, 404);
            rtBalas(200, ['status' => 'success', 'data' => $r]);
         }
         opList($koneksi, $cfg, $no, $k, $idc, $pengguna, $peran);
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
   error_log('[visit/operasiController] ' . $e->getMessage() . ' @' . $e->getLine());
   rtTolak('Terjadi kesalahan pada server.', null, 500);
}

function opSiapDb(mysqli $db): void
{
   $db->query("CREATE TABLE IF NOT EXISTS `pasien_operasi` (
      `id_operasi` INT NOT NULL AUTO_INCREMENT,
      `id_customer` INT NOT NULL,
      `visit_ID` VARCHAR(40) NOT NULL,
      `id_patient` INT DEFAULT NULL,
      `id_anestesi` INT DEFAULT NULL,
      `tanggal_tindakan` DATE NOT NULL,
      `kategori` VARCHAR(60) DEFAULT NULL,
      `tindakan` VARCHAR(255) DEFAULT NULL,
      `dokter_operator` VARCHAR(150) DEFAULT NULL,
      `klasifikasi_luka` VARCHAR(40) DEFAULT NULL,
      `status` ENUM('Draft','Selesai','Batal') NOT NULL DEFAULT 'Draft',
      `tahap` JSON NOT NULL,
      `data` JSON NOT NULL,
      `created_by` VARCHAR(150) DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_by` VARCHAR(150) DEFAULT NULL,
      `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id_operasi`),
      KEY `idx_operasi_visit` (`visit_ID`, `id_customer`),
      KEY `idx_operasi_patient` (`id_patient`, `id_customer`),
      KEY `idx_operasi_tanggal` (`id_customer`, `tanggal_tindakan`),
      KEY `idx_operasi_anestesi` (`id_anestesi`)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

function opAdaTabelAnestesi(mysqli $db): bool
{
   static $ada = null;
   return $ada ??= (bool) $db->query("SHOW TABLES LIKE 'pasien_anestesi'")->fetch_row();
}

/** Rekam anestesi kunjungan (untuk dihubungkan); $id > 0 -> hanya rekam itu. */
function opRekamAnestesi(mysqli $db, string $no, int $idc, int $id = 0): array
{
   if (!opAdaTabelAnestesi($db)) return [];
   $sql = "SELECT a.id_anestesi, a.tanggal_tindakan, a.tindakan, a.dokter_anestesi, a.status, a.tahap, a.data,
         (SELECT o.id_operasi FROM pasien_operasi o WHERE o.id_anestesi = a.id_anestesi AND o.id_customer = a.id_customer LIMIT 1) AS id_operasi
      FROM pasien_anestesi a WHERE a.visit_ID = ? AND a.id_customer = ?" . ($id > 0 ? ' AND a.id_anestesi = ?' : '') . " ORDER BY a.tanggal_tindakan DESC, a.id_anestesi DESC";
   $st = $db->prepare($sql);
   if ($id > 0) $st->bind_param('sii', $no, $idc, $id);
   else $st->bind_param('si', $no, $idc);
   $st->execute();
   $hasil = [];
   foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
      $d = json_decode((string) $r['data'], true) ?: [];
      $t = json_decode((string) $r['tahap'], true) ?: [];
      $hasil[] = [
         'id' => (int) $r['id_anestesi'],
         'label' => 'AN-' . $r['id_anestesi'] . ' · ' . $r['tanggal_tindakan'] . ' · ' . $r['tindakan'] . ' · ' . $r['dokter_anestesi'] . ' (' . $r['status'] . ')',
         'id_operasi' => $r['id_operasi'] !== null ? (int) $r['id_operasi'] : null,
         'umum' => array_filter([
            'tanggal_tindakan' => (string) $r['tanggal_tindakan'], 'kategori' => $d['kategori'] ?? '', 'sifat' => $d['sifat'] ?? '',
            'ruang' => $d['ruang'] ?? '', 'tindakan' => $d['tindakan'] ?? '', 'diagnosis_pra' => $d['diagnosis_pra'] ?? '',
            'dokter_operator' => $d['dokter_operator'] ?? '', 'dokter_anestesi' => $d['dokter_anestesi'] ?? '',
            'teknik_anestesi' => ($d['teknik_final'] ?? '') ?: ($d['rencana_teknik'] ?? ''),
         ], fn($v) => $v !== ''),
         'salin' => array_filter(array_intersect_key($d, array_flip(OP_SALIN_ANESTESI)), fn($v) => $v !== '' && $v !== []),
         'sign_in' => [
            'selesai' => $t['induksi']['selesai'] ?? null,
            'jam' => (string) ($d['jam_sign_in'] ?? ''),
            'item' => (array) ($d['sign_in'] ?? []),
         ],
      ];
   }
   $st->close();
   return $hasil;
}

function opKonfigurasi(mysqli $db, string $no, int $idc): array
{
   return [
      'tabel' => 'pasien_operasi', 'pk' => 'id_operasi', 'nama' => 'rekam operasi',
      'tahap' => OP_TAHAP_URUT, 'field' => opFieldTahap(),
      'judul' => array_map(fn($s) => $s[0], array_intersect_key(opSkema(), array_flip(OP_TAHAP_URUT))),
      'prasyarat' => ['izin' => 'pra', 'persiapan' => 'izin', 'timeout' => 'persiapan', 'laporan' => 'timeout', 'signout' => 'laporan'],
      'peranBuka' => OP_PERAN_BUKA,
      'hitung' => fn(array $d, array $k) => opHitung($d),
      'validasiUmum' => function (array $u, array $k, int $id) use ($db, $no, $idc): void {
         $awal = substr((string) $k['visit_date'], 0, 10);
         if ($awal !== '' && $u['tanggal_tindakan'] < $awal) rtTolak('Tanggal tindakan tidak boleh sebelum tanggal kunjungan.', 'tanggal_tindakan');
         if ($u['tanggal_tindakan'] > date('Y-m-d', strtotime('+90 days'))) rtTolak('Tanggal tindakan terlalu jauh di masa depan.', 'tanggal_tindakan');
         if ($u['id_anestesi'] !== '') {
            $an = ctype_digit($u['id_anestesi']) ? opRekamAnestesi($db, $no, $idc, (int) $u['id_anestesi']) : [];
            if (!$an) rtTolak('Rekam anestesi terkait tidak ditemukan pada kunjungan ini.', 'id_anestesi');
            if ($an[0]['id_operasi'] !== null && $an[0]['id_operasi'] !== $id) {
               rtTolak('Rekam anestesi ini sudah dihubungkan ke rekam operasi lain (OP-' . $an[0]['id_operasi'] . ').', 'id_anestesi');
            }
         }
      },
      'cekSelesai' => fn(string $t, array $d, array $info, callable $kosong) => opCekSelesai($db, $no, $idc, $t, $d, $kosong),
      'status' => function (array $d, array $info): string {
         foreach (opTahapWajib($d) as $t) if (empty($info[$t]['selesai'])) return 'Draft';
         return ($d['keputusan'] ?? '') === 'Menolak' ? 'Batal' : 'Selesai';
      },
      'kolom' => fn(array $d) => [
         'id_anestesi' => ($d['id_anestesi'] ?? '') !== '' ? (int) $d['id_anestesi'] : null,
         'tanggal_tindakan' => $d['tanggal_tindakan'], 'kategori' => $d['kategori'], 'tindakan' => $d['tindakan'],
         'dokter_operator' => $d['dokter_operator'],
         'klasifikasi_luka' => ($d['klasifikasi_luka'] ?? '') ?: null,
      ],
   ];
}

function opList(mysqli $db, array $cfg, string $no, array $k, int $idc, string $pengguna, string $peran): void
{
   $data = rtDaftar($db, $cfg, $no, $idc, 'id_anestesi, tanggal_tindakan, kategori, tindakan, dokter_operator, klasifikasi_luka', 'tanggal_tindakan DESC, id_operasi DESC');
   rtBalas(200, [
      'status' => 'success',
      'data' => $data,
      'anestesi' => opRekamAnestesi($db, $no, $idc),
      'kunjungan' => [
         'batal' => (int) $k['visit_status'] === 99,
         'tanggal' => substr((string) $k['visit_date'], 0, 10),
         'hari_ini' => date('Y-m-d'),
         'jk' => (string) $k['patient_gender'],
         'umur' => $k['umur'],
         'pengguna' => $pengguna,
         'boleh_buka' => in_array($peran, OP_PERAN_BUKA, true),
         'penanda_operasi' => rtJumlahPenanda($db, $no, $idc),
         'prefill' => array_filter([
            'dokter_operator' => (string) ($k['id_doctor'] ?? ''),
            'diagnosis_pra' => (string) ($k['diagnosa'] ?? ''),
            'alergi' => rtAlergi($k),
            'po_td_sistol' => rtAngka($k['sistole']), 'po_td_diastol' => rtAngka($k['diastole']), 'po_nadi' => rtAngka($k['nadi']),
            'po_rr' => rtAngka($k['respirasi']), 'po_suhu' => rtAngka($k['suhu']),
         ], fn($v) => $v !== ''),
      ],
      'saran' => ['dokter' => rtSaranNama($db, $idc), 'tindakan' => opSaranTindakan()],
   ]);
}

/** Aturan klinis sebelum tahap ditandai selesai (setelah field 'wajib_selesai' & prasyarat dicek mesin). */
function opCekSelesai(mysqli $db, string $no, int $idc, string $tahap, array $d, callable $kosong): void
{
   $sc = ($d['kategori'] ?? '') === 'Sectio caesarea (SC)';
   switch ($tahap) {
      case 'pra':
         if ($d['tanggal_pra'] > date('Y-m-d')) rtTolak('Tanggal asesmen pra-bedah tidak boleh di masa depan.', 'tanggal_pra');
         if ($sc) foreach (['gpa' => 'G P A', 'usia_kehamilan' => 'Usia kehamilan', 'indikasi_sc' => 'Indikasi SC'] as $f => $l) {
            if ($kosong($f)) rtTolak("$l wajib diisi untuk operasi SC.", $f);
         }
         break;
      case 'izin':
         if ($d['tanggal_izin'] > date('Y-m-d')) rtTolak('Tanggal persetujuan tidak boleh di masa depan.', 'tanggal_izin');
         if ($d['keputusan'] === 'Menolak' && $kosong('catatan_izin')) rtTolak('Tulis catatan / alasan penolakan.', 'catatan_izin');
         if ($d['keputusan'] === 'Setuju') {
            $kurang = array_diff(['Tindakan yang akan dilakukan', 'Risiko & komplikasi'], (array) $d['info_diberikan']);
            if ($kurang) rtTolak('Informasi wajib belum dijelaskan: ' . implode(', ', $kurang) . '.', 'info_diberikan');
         }
         break;
      case 'persiapan':
         if (($d['keputusan'] ?? '') !== 'Setuju') rtTolak('Pasien / wali tidak menyetujui tindakan operasi — persiapan operasi tidak dapat dicatat.');
         if ($d['tanggal_serah'] > date('Y-m-d')) rtTolak('Tanggal serah terima tidak boleh di masa depan.', 'tanggal_serah');
         $wajib = ['Identitas & gelang pasien sesuai', 'Persetujuan tindakan operasi ditandatangani'];
         if (($d['penandaan_lokasi'] ?? '') !== 'Tidak perlu (organ tunggal / tanpa sisi)') $wajib[] = 'Lokasi operasi ditandai';
         if (($d['id_anestesi'] ?? '') !== '' || ($d['dokter_anestesi'] ?? '') !== '') $wajib[] = 'Persetujuan anestesi ditandatangani';
         $kurang = array_diff($wajib, (array) $d['persiapan']);
         if ($kurang) rtTolak('Persiapan belum lengkap: ' . implode(', ', $kurang) . '.', 'persiapan');
         break;
      case 'timeout':
         if (($d['id_anestesi'] ?? '') !== '') {
            $an = opRekamAnestesi($db, $no, $idc, (int) $d['id_anestesi']);
            if (!$an || empty($an[0]['sign_in']['selesai'])) {
               rtTolak('Sign In belum selesai: tandai selesai tahap "Pra-Induksi & Sign In" di Rekam Anestesi AN-' . (int) $d['id_anestesi'] . ' terlebih dahulu.', 'id_anestesi');
            }
         } else {
            $kurang = array_diff(opSignInWajib(), (array) $d['sign_in_manual']);
            if ($kurang) rtTolak('Sign In belum lengkap: ' . implode(', ', $kurang) . '. (Atau hubungkan rekam anestesi yang sudah mencatat Sign In.)', 'sign_in_manual');
            if ($kosong('jam_sign_in_manual')) rtTolak('Isi jam sign in.', 'jam_sign_in_manual');
         }
         $kurang = array_diff(opTimeOutWajib(), (array) $d['time_out']);
         if ($kurang) rtTolak('Time Out belum lengkap: ' . implode(', ', $kurang) . '.', 'time_out');
         if ($d['antibiotik'] === 'Sudah diberikan') {
            if ($kosong('nama_antibiotik')) rtTolak('Isi nama & dosis antibiotik profilaksis.', 'nama_antibiotik');
            if ($kosong('jam_antibiotik')) rtTolak('Isi jam pemberian antibiotik profilaksis.', 'jam_antibiotik');
         }
         if ($d['sterilitas'] === 'Bermasalah' && $kosong('masalah_alat')) rtTolak('Jelaskan masalah sterilitas / peralatan.', 'masalah_alat');
         break;
      case 'laporan':
         if ($sc) foreach (['jam_lahir' => 'Jam bayi lahir', 'jk_bayi' => 'Jenis kelamin bayi', 'bb_bayi' => 'Berat lahir', 'apgar_1' => 'APGAR menit 1', 'apgar_5' => 'APGAR menit 5', 'plasenta' => 'Plasenta'] as $f => $l) {
            if ($kosong($f)) rtTolak("$l wajib diisi untuk operasi SC.", $f);
         }
         if ($d['drain'] === 'Ya' && $kosong('drain_ket')) rtTolak('Isi jenis & lokasi drain.', 'drain_ket');
         if (!in_array($d['spesimen'], ['Tidak ada', ''], true) && $kosong('spesimen_ket')) rtTolak('Isi jenis jaringan / spesimen.', 'spesimen_ket');
         if (array_diff((array) $d['komplikasi'], ['Tidak ada']) && $kosong('komplikasi_ket')) rtTolak('Tuliskan keterangan & penanganan komplikasi.', 'komplikasi_ket');
         if (str_contains((string) $d['uraian'], '…')) rtTolak('Uraian operasi masih memuat isian templat "…" yang belum dilengkapi.', 'uraian');
         break;
      case 'signout':
         if (!$d['hitung_alat'] || $d['hasil_hitung'] === '') rtTolak('Isi penghitungan kasa, jarum & instrumen (minimal kasa).', 'hitung_alat');
         $tidakSesuai = str_starts_with((string) $d['hasil_hitung'], 'Tidak sesuai');
         $wajib = opSignOutWajib();
         if ($tidakSesuai) {
            if ($kosong('tindakan_hitung')) rtTolak('Penghitungan tidak sesuai — tulis tindak lanjutnya (mis. eksplorasi ulang, foto rontgen).', 'tindakan_hitung');
            if (in_array('Jumlah kasa, jarum & instrumen lengkap', (array) $d['sign_out'], true)) rtTolak('Penghitungan tidak sesuai, jadi "Jumlah kasa, jarum & instrumen lengkap" tidak dapat dikonfirmasi.', 'sign_out');
            $wajib = array_diff($wajib, ['Jumlah kasa, jarum & instrumen lengkap']);
         }
         $kurang = array_diff($wajib, (array) $d['sign_out']);
         if ($kurang) rtTolak('Sign Out belum lengkap: ' . implode(', ', $kurang) . '.', 'sign_out');
         if ($kosong('instr_obat') && $kosong('instr_pemantauan')) rtTolak('Isi instruksi pasca bedah (minimal terapi atau pemantauan).', 'instr_obat');
         break;
   }
}
