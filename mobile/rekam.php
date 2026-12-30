<?php
/**
 * Data halaman Rekam medis aplikasi mobile (mobile/rekam-medis, form-periksa, rme). JSON, hanya baca.
 *
 * GET ?no=<visit_ID> -> { ok, pasien, kunjungan, vital, rme: a|b, form, hewan, icare,
 *                        menu: [{nama, isi: [{hal, label, ikon, url}]}], selesai: {tombol, label, teks} }
 *  - Susunan menu diambil dari menu RME web (module/admin/menu_rme.php / menu_rmeb.php) supaya selalu sama:
 *    menu baru di web otomatis muncul di aplikasi, termasuk penyesuaian per lini produk dan jenis klinik.
 *  - Selalu dibatasi faskes di sesi; nomor kunjungan faskes lain dijawab "tidak ditemukan".
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
require_once __DIR__ . '/../utility/liniProduk.php';
require_once __DIR__ . '/../utility/visitGuard.php';
rkMulai();

const RM_ROLE = ['dokter', 'perawat', 'bidan', 'admin', 'superadmin'];
const RM_IKON = [
   'odontogram' => 'gigi', 'rme_gigi' => 'gigi', 'rme_estetika' => 'estetika', 'rme_hewan' => 'hewan',
   'riwayat' => 'riwayat', 'rme_new' => 'buku', 'permintaan_farmasi' => 'pil', 'resep' => 'resep',
   'vaksin' => 'suntik', 'imunisasi' => 'suntik', 'penunjang' => 'lab', 'form_usg' => 'usg', 'billing' => 'tindakan',
   'penanda_operasi' => 'tandai', 'anestesi' => 'suhu', 'operasi' => 'operasi', 'persalinan_anc' => 'bayi',
   'edukasi_pasien' => 'catatan', 'form_dinkes_balita' => 'bayi', 'rawat_inap' => 'bed',
];

$idc = (int) ($_SESSION['id_customer'] ?? 0);
$role = (string) ($_SESSION['roles'] ?? '');
if (!in_array($role, RM_ROLE, true)) rkJawab(['ok' => false, 'pesan' => 'Rekam medis hanya untuk dokter, perawat, dan bidan.', 'kode' => 403]);
$no = trim((string) ($_GET['no'] ?? ''));
if ($no === '') rkJawab(['ok' => false, 'pesan' => 'Nomor kunjungan tidak ada.', 'kode' => 400]);

try {
   $d = rkSatu($koneksi, "SELECT pv.*, mp.patient_name, mp.nomor_rm, mp.patient_gender, mp.patient_datebirth, mp.patient_foto, mp.face_image,
         mp.patient_nik, mp.patient_bpjs, mp.Sprolanis, mp.SPRB, prv.provider_name
      FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
      WHERE pv.visit_ID = ? AND pv.id_customer = ? LIMIT 1", 'si', [$no, $idc]);
   if (!$d) rkJawab(['ok' => false, 'pesan' => 'Kunjungan tidak ditemukan di faskes ini.', 'kode' => 404]);

   $isi = fn($k) => ($v = trim((string) ($d[$k] ?? ''))) === '' || $v === 'null' ? '' : $v;
   $angka = fn($k) => is_numeric($isi($k)) && (float) $isi($k) == 0.0 ? '' : $isi($k); // 0 = belum diukur
   $rm = $isi('nomor_rm');
   $file = rkFileRme($koneksi, $idc);
   $hewan = klinikHewan($koneksi, $idc);
   $rme = $file === 'kunjungan' ? 'a' : 'b';

   // umur saat kunjungan
   $umur = '';
   $lahir = DateTime::createFromFormat('!Y-m-d', substr($isi('patient_datebirth'), 0, 10));
   if ($lahir) {
      $u = $lahir->diff(new DateTime(substr($isi('visit_date') ?: 'now', 0, 10)));
      $umur = $u->y > 0 ? $u->y . ' th' . ($u->y < 18 && $u->m ? ' ' . $u->m . ' bln' : '') : ($u->m > 0 ? $u->m . ' bln' : $u->d . ' hr');
   }

   // foto: foto pasien, lalu foto wajah (sama dengan kartu pasien web)
   $foto = [];
   if ($isi('patient_foto') !== '') $foto[] = '../uploads/patient/' . rawurlencode($isi('patient_foto'));
   if ($isi('face_image') !== '') $foto[] = '../uploads/faces/' . rawurlencode(basename(str_replace('\\', '/', $isi('face_image'))));

   $pasien = [
      'nama' => $isi('patient_name_pcare') ?: $isi('patient_name'), 'rm' => $rm, 'gender' => $isi('patient_gender'), 'umur' => $umur,
      'lahir' => $lahir ? $lahir->format('Y-m-d') : '', 'nik' => $isi('patient_nik'), 'bpjs' => $isi('noKartu') ?: $isi('patient_bpjs'),
      'prolanis' => $isi('Sprolanis'), 'prb' => $isi('SPRB'), 'foto' => $foto,
   ];
   $dHewan = null;
   if ($hewan) {
      require_once __DIR__ . '/../utility/hewan.php';
      $dHewan = hwKartu($koneksi, $idc, (string) $d['id_patient']);
      $pasien['nik'] = $pasien['bpjs'] = $pasien['prolanis'] = $pasien['prb'] = '';
   }

   // alergi dari pemeriksaan pasien umum (kode 00 = tidak ada); kunjungan PCare menyimpannya di pcare_kunjungan
   $al = $d;
   if ($isi('noKunjung') !== '') {
      $pk = rkSatu($koneksi, "SELECT alergiMakan, alergiUdara, alergiObat FROM pcare_kunjungan WHERE noKunjungan = ? LIMIT 1", 's', [$isi('noKunjung')]);
      if ($pk) $al = $pk + $d;
   }
   $alergi = [];
   foreach ([['alergiObat', 'desAlObat', 'Obat'], ['alergiMakan', 'desAlMakan', 'Makanan'], ['alergiUdara', 'desAlUdara', 'Udara']] as [$k, $ket, $label]) {
      $v = trim((string) ($al[$k] ?? ''));
      if ($v !== '' && $v !== '00') $alergi[] = $label . ($isi($ket) !== '' ? ': ' . $isi($ket) : '');
   }

   if ($hewan) {
      $jk = strtoupper(substr($pasien['gender'], 0, 1));
      $pasien['gender'] = in_array($jk, ['L', 'J'], true) ? 'Jantan' : (in_array($jk, ['P', 'B'], true) ? 'Betina' : '');
      $alergi = trim((string) ($dHewan['alergi'] ?? '')) !== '' ? [trim((string) $dHewan['alergi'])] : [];
   }

   $td = $isi('tekanan_darah');
   if ($td === '' || $td === '0/0') $td = $angka('sistole') !== '' ? $isi('sistole') . '/' . $isi('diastole') : '';
   $vital = array_values(array_filter([
      ['label' => 'Tensi', 'nilai' => $td, 'satuan' => 'mmHg'], ['label' => 'Nadi', 'nilai' => $angka('nadi'), 'satuan' => 'x/mnt'],
      ['label' => 'Suhu', 'nilai' => $angka('suhu'), 'satuan' => '°C'], ['label' => 'SpO₂', 'nilai' => $angka('saturasi'), 'satuan' => '%'],
      ['label' => 'Napas', 'nilai' => $angka('respirasi'), 'satuan' => 'x/mnt'], ['label' => 'Berat', 'nilai' => $angka('berat_badan'), 'satuan' => 'kg'],
   ], fn($v) => $v['nilai'] !== ''));

   // menu dari berkas menu web; tampilannya dibuang, yang dipakai hanya susunan $mtKelompok dan $mtSelesai
   $mtKelompok = [];
   $mtSelesai = false;
   $_GET['rm'] = $rm;
   $lvl = ob_get_level();
   ob_start();
   (function () use (&$mtKelompok, &$mtSelesai, $rme, $koneksi) {
      require __DIR__ . '/../module/admin/' . ($rme === 'a' ? 'menu_rme.php' : 'menu_rmeb.php');
   })();
   while (ob_get_level() > $lvl) ob_end_clean();

   $q = http_build_query(['no' => $no, 'rm' => $rm, 'rme' => $rme], '', '&', PHP_QUERY_RFC3986);
   $form = $hewan ? 'rme?hal=rme_hewan&' . $q : ($rme === 'a' ? 'form-periksa?' : 'form-periksa-b?') . $q;
   $menu = [];
   foreach ($mtKelompok as [$nama, , $daftarHal]) {
      $isiMenu = [];
      foreach ($daftarHal as $hal => $label) {
         if ($hal === $file || ($hewan && $hal === 'rme_hewan')) continue; // tombol utama
         $isiMenu[] = ['hal' => $hal, 'label' => $label, 'ikon' => RM_IKON[$hal] ?? 'catatan', 'url' => 'rme?hal=' . $hal . '&' . $q];
      }
      if ($isiMenu) $menu[] = ['nama' => $nama, 'isi' => $isiMenu];
   }

   // kerangka anamnesis form tipe b (daftar sama dengan module/admin/pemeriksaan_b)
   $kerangka = $rme === 'b' ? rkQ($koneksi, "SELECT id_anamnesa id, anamnesa_name nama FROM ms_framework_anamnesa WHERE anamnesa_status = '1'") : [];

   $st = (int) $d['visit_status'];
   $tutup = kunjunganSelesai($st);
   $dx = $isi('kdDiag1') !== '' ? $isi('kdDiag1') . ' ' . $isi('nmDiag1') : $isi('diagnosa');
   rkJawab([
      'ok' => true, 'pasien' => $pasien, 'hewan' => $dHewan, 'alergi' => $alergi, 'vital' => $vital, 'rme' => $rme, 'form' => $form,
      'kunjungan' => [
         'id' => (int) $d['id_visit'], 'no' => $no, 'tanggal' => substr($isi('visit_date'), 0, 10), 'jam' => substr($isi('visit_time'), 0, 5), 'antrean' => $isi('visit_antrian'),
         'poli' => $isi('id_poli'), 'dokter' => $isi('id_doctor'), 'bayar' => $isi('provider_name'), 'status' => $st, 'diagnosa' => $dx,
         'catatan' => $isi('catatan_screening') ?: $isi('visit_notes'),
      ],
      'icare' => $role === 'dokter' && $isi('id_provider') === '1',
      'menu' => $menu, 'kerangka' => $kerangka,
      'selesai' => [
         'tombol' => $mtSelesai && $st !== 99 && (!$tutup || bolehBukaKunciSelesai()),
         'label' => $tutup ? 'Selesaikan ulang (admin)' : 'Selesaikan pemeriksaan',
         'teks' => $tutup ? 'Pemeriksaan selesai' : ($st === 99 ? 'Kunjungan batal' : ''),
      ],
   ]);
} catch (Throwable $e) {
   error_log('[mobile/rekam] ' . $e->getMessage() . ' @' . $e->getFile() . ':' . $e->getLine());
   rkJawab(['ok' => false, 'pesan' => 'Gagal memuat rekam medis.', 'kode' => 500]);
}
