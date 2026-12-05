<?php
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/servicebpjs.php';
header('Content-Type: application/json');
$url = $_POST['url'] ?? '';
// klinik umum (layanan BPJS nonaktif): referensi PCare tidak tersedia
if (!bpjsAktif()) {
    echo json_encode(['list' => [], 'count' => 0, 'message' => BPJS_PESAN_NONAKTIF]);
    exit;
}
$result = bpjsGet($url);
echo json_encode($result['data']);
