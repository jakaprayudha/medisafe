<?php
header('Content-Type: application/json');
header('Cache-Control: no-store');
require_once __DIR__ . '/../../database/connect.php';
date_default_timezone_set('Asia/Jakarta');
$today   = date('Y-m-d');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$id_customer = $_SESSION['id_customer'] ?? '';
$response = ['data' => []];
$listQuery = "SELECT pv.visit_ID, pv.patient_name_pcare, pv.id_poli, ap.status, pv.visit_antrian FROM pasien_visit AS pv INNER JOIN antrian_poli AS ap ON pv.visit_ID = ap.nomor_visit WHERE pv.visit_date = '$today' AND ap.status = '0' AND pv.id_customer = '$id_customer' ORDER BY pv.created_at ASC";
$list = mysqli_query($koneksi, $listQuery);
if ($list) {
    while ($row = mysqli_fetch_assoc($list)) {
        $response['data'][] = [
            'id'          => $row['visit_ID'],
            'no_antrian'  => $row['visit_antrian'],
            'nama_pasien' => $row['patient_name_pcare'],
            'poli'        => $row['id_poli'],
            'status'      => $row['status'],
        ];
    }
}
echo json_encode($response);
