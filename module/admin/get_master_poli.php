<?php
include "../../database/connect.php";
require_once __DIR__ . "/../../utility/poliKlinik.php";
header("Content-Type: application/json");
$id_customer=$_SESSION["id_customer"];
$data=poliDaftar($koneksi, (int) $id_customer, false);
echo json_encode([
    "success"=>true,
    "data"=>$data
]);