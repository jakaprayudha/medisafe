<?php
/**
 * Rincian satu kunjungan pendaftaran untuk mobile/kunjungan. JSON, hanya baca, dibatasi klinik yang sedang login.
 * GET ?no=<visit_ID> -> { ok, kunjungan }
 * Hanya admin dan user yang punya menu Registrasi Poliklinik (utility/aksesMenu.php), karena berisi keluhan dan tanda vital.
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
require_once __DIR__ . '/../utility/aksesMenu.php';
rkMulai();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$role = (string) ($_SESSION['roles'] ?? '');
if ($idc <= 0) rkJawab(['ok' => false, 'pesan' => 'Akun ini tidak terhubung ke klinik.', 'kode' => 403]);
if (!in_array($role, ['admin', 'superadmin', 'administrator'], true) && !in_array('admisi/registrasi-poliklinik', amUserLogin($koneksi) ?? amBawaan($role), true)) {
   rkJawab(['ok' => false, 'pesan' => 'Akun Anda tidak punya akses ke data pendaftaran.', 'kode' => 403]);
}
session_write_close();
try {
   $k = rkSatu($koneksi, "SELECT pv.id_visit, pv.visit_ID, pv.id_patient, pv.visit_date, pv.visit_time, pv.visit_antrian, pv.visit_status, pv.id_doctor, pv.id_poli,
         pv.id_provider, pv.created_user, pv.noKartu, pv.anamnesa, pv.sistole, pv.diastole, pv.suhu, pv.nadi, pv.respirasi, pv.saturasi,
         pv.tinggi_badan, pv.berat_badan, pv.lingkar_perut, pv.bmi, pv.bmi_keterangan,
         COALESCE(NULLIF(TRIM(mp.patient_name), ''), pv.patient_name_pcare) nama, mp.nomor_rm, mp.patient_gender, mp.patient_datebirth, mp.patient_bpjs, mp.patient_phone, prv.provider_name
      FROM pasien_visit pv LEFT JOIN ms_patient mp ON mp.id_patient = pv.id_patient LEFT JOIN ms_provider prv ON prv.id_provider = pv.id_provider
      WHERE pv.visit_ID = ? AND pv.id_customer = ? LIMIT 1", 'si', [(string) ($_GET['no'] ?? ''), $idc]);
} catch (Throwable $e) {
   error_log('[mobile/kunjungan_data] ' . $e->getMessage());
   rkJawab(['ok' => false, 'pesan' => 'Rincian kunjungan gagal dimuat.', 'kode' => 500]);
}
if (!$k) rkJawab(['ok' => false, 'pesan' => 'Kunjungan tidak ditemukan di klinik ini.', 'kode' => 404]);
$k['id_visit'] = (int) $k['id_visit'];
$k['visit_status'] = (int) $k['visit_status'];
rkJawab(['ok' => true, 'kunjungan' => $k]);
