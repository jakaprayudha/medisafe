<?php
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/servicebpjs.php';
require_once __DIR__ . '/../../../utility/poliKlinik.php';
header('Content-Type: application/json');
$data = [];

foreach (poliDaftar($koneksi, (int) $idcustomer) as $row) {
    $data[] = [
        "kdPoli" => $row['kdPoli'],
        "nmPoli" => $row['nmPoli'],
        "poliSakit" => (bool)$row['poliSakit']
    ];
}

$response = [
    "success" => true,
    "code" => "200",
    "message" => "OK",
    "data" => $data
];

echo json_encode($response, JSON_PRETTY_PRINT);