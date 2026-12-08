<?php
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/servicebpjs.php';
header('Content-Type: application/json');
$url = $_POST['url'] ?? '';

// klinik umum (layanan BPJS nonaktif): referensi PCare tidak tersedia.
// Dokter & poli diambil dari master klinik sendiri (format sama dengan PCare) supaya dropdown tetap terisi.
if (!bpjsAktif()) {
    $idc = (int) ($_SESSION['id_customer'] ?? $idcustomer ?? 0);
    $list = [];
    $ambil = function (string $sql) use ($koneksi, $idc): array {
        $st = $koneksi->prepare($sql);
        if (!$st) return [];
        $st->bind_param('i', $idc);
        $st->execute();
        $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        return $r;
    };
    if ($idc > 0 && preg_match('#^dokter/#', $url)) {
        // satu baris per dokter (dokter yang praktik di beberapa poli punya kode yang sama)
        $list = $ambil("SELECT doctor_code AS kdDokter, MIN(doctor_name) AS nmDokter FROM ms_doctor
            WHERE id_customer = ? AND COALESCE(doctor_status, 1) = 1 AND doctor_code <> '' GROUP BY doctor_code ORDER BY nmDokter");
    } elseif ($idc > 0 && preg_match('#^poli/#', $url)) {
        $list = $ambil("SELECT poli_code AS kdPoli, poli_name AS nmPoli, 'true' AS poliSakit FROM ms_poli
            WHERE id_customer = ? AND COALESCE(poli_status, 1) = 1 AND poli_code <> '' ORDER BY poli_name");
    }
    echo json_encode(['list' => $list, 'count' => count($list), 'message' => $list ? 'Data master klinik (layanan BPJS nonaktif)' : BPJS_PESAN_NONAKTIF], JSON_UNESCAPED_UNICODE);
    exit;
}
$result = bpjsGet($url);
echo json_encode($result['data']);
