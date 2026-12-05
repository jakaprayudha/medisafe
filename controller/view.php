<?php
require "../../database/connect.php";
@session_start();
// audit halaman yang dibuka superadmin/administrator (termasuk saat "masuk sebagai" user klinik)
require_once __DIR__ . '/../utility/auditAkses.php';
auditHalaman();
function tampildata($query)
{
   global $koneksi;
   $result = mysqli_query($koneksi, $query);
   $rows = [];
   while ($row = mysqli_fetch_assoc($result)) {
      $rows[] = $row;
   }
   return $rows;
}
