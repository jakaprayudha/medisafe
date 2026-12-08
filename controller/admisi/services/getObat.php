<?php
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/servicebpjs.php';
header('Content-Type: application/json');
$q = trim((string) ($_GET['keyword'] ?? ''));
if ($q === '') {
    echo json_encode(['success' => false, 'message' => 'Kata kunci obat wajib diisi', 'data' => []]);
    exit;
}
$result = bpjsGet('/obat/dpho/' . rawurlencode($q) . '/0/50');
$list = $result['data']['list'] ?? null;
// layanan BPJS nonaktif / PCare gagal: kembalikan daftar kosong + pesan, bukan warning PHP
echo json_encode([
    'success' => is_array($list),
    'message' => is_array($list) ? '' : ($result['message'] ?? 'Gagal mengambil daftar obat BPJS'),
    'data' => is_array($list) ? $list : []
], JSON_PRETTY_PRINT);