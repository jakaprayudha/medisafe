<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/serviceantrian.php';

$visit_id = $_POST['visit_id'] ?? '';
$type = (string) ($_POST['type'] ?? '');
$status_hadir = $_POST['statushadir'] ?? '1';
if ($status_hadir != '1'){
    require_once __DIR__ . '/../../utility/visitLog.php';
    $snapHadir = logKunjunganSnapshot($koneksi, 'visit_ID', $visit_id, (int) $idcustomer);
    $up = $koneksi->prepare("UPDATE pasien_visit SET visit_status = '99' WHERE visit_ID = ? AND id_customer = ?");
    $up->bind_param('ss', $visit_id, $idcustomer);
    $up->execute();
    $ubahHadir = $up->affected_rows;
    $up->close();
    if ($ubahHadir > 0 && $snapHadir) {
        logKunjungan($koneksi, 'tidak_hadir', $snapHadir, 'Ditandai tidak hadir dari daftar pemeriksaan dokter', ['visit_status' => (int) $snapHadir['visit_status']], ['visit_status' => 99]);
    }
}
// klinik umum (layanan BPJS nonaktif): tidak ada antrean Mobile JKN yang perlu dipanggil
if (str_contains($type, "BPJS") && $status_antrol) {
    $stmt = $koneksi->prepare("SELECT pv.visit_date, pv.noKartu, ms.kdPoli FROM pasien_visit AS pv INNER JOIN master_poli AS ms ON ms.nmPoli = pv.id_poli WHERE visit_ID = ? AND id_customer = ?");
    $stmt->bind_param('ss', $visit_id, $idcustomer);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $payload = [
        "tanggalperiksa" => $data['visit_date'] ?? null,
        "kodepoli" => $data['kdPoli'] ?? null,
        "nomorkartu" => $data['noKartu'] ?? null,
        "status" => (int)$status_hadir,
        "waktu" => round(microtime(true) * 1000)
    ];
    // echo json_encode($payload, JSON_PRETTY_PRINT);
    $result = antrolPost('/antrean/panggil', $payload);
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Berhasil',
            'result' => $result
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Gagal update',
            'result' => $result
        ]);
    }
} else {
    echo json_encode([
        'success' => true,
        'message' => 'Berhasil',
    ]);
}