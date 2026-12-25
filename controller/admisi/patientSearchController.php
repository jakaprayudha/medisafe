<?php
/**
 * Pencarian pasien (select2 / modal pendaftaran cepat).  GET search=...
 * Dulu tanpa LIMIT (kata 2 huruf mengembalikan ribuan baris) dan tidak bisa mencari nomor RM.
 * Klinik Hewan (utility/hewan.php): juga mencari nama / telepon pemilik, dan mengembalikan `keterangan` = "spesies · pemilik".
 */
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
header('Content-Type: application/json; charset=utf-8');

$search = trim((string) ($_GET['search'] ?? ''));
$id_customer = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if ($id_customer <= 0 || mb_strlen($search) < 2) {
   echo json_encode(['status' => 'success', 'data' => []]);
   exit;
}

$like = '%' . addcslashes($search, '%_\\') . '%';
$awal = addcslashes($search, '%_\\') . '%';
if (klinikHewan($koneksi, $id_customer)) {
   require_once __DIR__ . '/../../utility/hewan.php';
   hwSiapkan($koneksi);
   $digit = preg_replace('/\D/', '', $search);
   $telp = strlen($digit) >= 4 ? '%' . (str_starts_with($digit, '62') ? substr($digit, 2) : ltrim($digit, '0')) . '%' : '-';
   $stmt = $koneksi->prepare("SELECT p.id_patient, p.patient_name, p.nomor_rm, p.patient_datebirth, p.patient_nik, p.patient_bpjs, p.patient_gender,
         CONCAT_WS(' · ', h.spesies, NULLIF(h.ras, ''), CONCAT('pemilik ', o.nama), IF(h.status = 'meninggal', 'meninggal', NULL)) AS keterangan
      FROM ms_patient p
      LEFT JOIN hw_hewan h ON h.id_patient = p.id_patient AND h.id_customer = p.id_customer
      LEFT JOIN hw_pemilik o ON o.id = h.id_pemilik AND o.id_customer = h.id_customer
      WHERE p.id_customer = ? AND (p.patient_name LIKE ? OR p.nomor_rm = ? OR o.nama LIKE ? OR o.telepon LIKE ? OR h.microchip = ?)
      ORDER BY (p.nomor_rm = ?) DESC, (p.patient_name LIKE ?) DESC, p.patient_name
      LIMIT 20");
   $stmt->bind_param("isssssss", $id_customer, $like, $search, $like, $telp, $search, $search, $awal);
   $stmt->execute();
   $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
   $stmt->close();
   echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE);
   exit;
}
$stmt = $koneksi->prepare("SELECT id_patient, patient_name, nomor_rm, patient_datebirth, patient_nik, patient_bpjs, patient_gender
   FROM ms_patient
   WHERE id_customer = ? AND (patient_name LIKE ? OR nomor_rm = ? OR patient_nik LIKE ? OR patient_bpjs LIKE ?)
   ORDER BY (nomor_rm = ?) DESC, (patient_name LIKE ?) DESC, patient_name
   LIMIT 20");
$stmt->bind_param("issssss", $id_customer, $like, $search, $awal, $awal, $search, $awal);
$stmt->execute();
$data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

echo json_encode(['status' => 'success', 'data' => $data], JSON_UNESCAPED_UNICODE);
