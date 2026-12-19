<?php
require "../../database/connect.php";
@session_start();
// akun console (kiosk anjungan) hanya boleh membuka halaman Ambil Antrean
if (($_SESSION['roles'] ?? '') === 'console' && basename($_SERVER['PHP_SELF']) !== 'counter-ticket.php') {
   header('Location: ../admisi/counter-ticket'); // semua halaman pemakai view.php ada di module/<folder>/
   exit;
}
// audit halaman yang dibuka superadmin/administrator (termasuk saat "masuk sebagai" user klinik)
require_once __DIR__ . '/../utility/auditAkses.php';
auditHalaman();
// user yang menunya dibatasi admin tidak bisa membuka halaman menu lain lewat URL
require_once __DIR__ . '/../utility/aksesMenu.php';
amJagaHalaman($koneksi);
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
