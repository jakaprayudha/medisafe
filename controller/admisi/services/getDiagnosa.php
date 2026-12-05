<?php
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/servicebpjs.php';
header('Content-Type: application/json');
$kunci = $_GET['q'] ?? '';
if (!is_string($kunci) || trim($kunci) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Kata kunci diagnosa wajib diisi', 'data' => []]);
    exit;
}
// klinik umum (layanan BPJS nonaktif): cari di tabel ICD-10 lokal, format sama dengan respons PCare
if (!bpjsAktif()) {
    $q = mb_substr(trim($kunci), 0, 80);
    $st = $koneksi->prepare("SELECT UPPER(TRIM(code)) AS kdDiag, TRIM(icd10) AS nmDiag FROM icd_10
        WHERE code LIKE ? OR icd10 LIKE ? ORDER BY (code LIKE ?) DESC, code LIMIT 100");
    $awal = $q . '%';
    $isi = '%' . $q . '%';
    $st->bind_param('sss', $awal, $isi, $awal);
    $st->execute();
    $list = [];
    foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
        if ($r['kdDiag'] === '') continue;
        $list[] = ['kdDiag' => $r['kdDiag'], 'nmDiag' => $r['nmDiag'], 'nonSpesialis' => null, 'lokal' => true];
    }
    $st->close();
    echo json_encode(['success' => true, 'data' => $list, 'sumber' => 'lokal']);
    exit;
}
$result = bpjsGet('/diagnosa/' . rawurlencode(trim($kunci)) . '/0/100');
if (!$result['success'] || !isset($result['data']['list']) || !is_array($result['data']['list'])) {
    http_response_code(502);
    echo json_encode([
        'success' => false,
        'message' => $result['success'] ? 'Format diagnosa BPJS tidak valid' : ($result['message'] ?? 'Gagal mengambil diagnosa BPJS'),
        'data' => []
    ]);
    exit;
}
echo json_encode([
    'success' => true,
    'data' => $result['data']['list']
], JSON_PRETTY_PRINT);