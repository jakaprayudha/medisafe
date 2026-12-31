<?php
/**
 * Akun admin klinik sebuah faskes (tombol user di module/administrator/master-faskes). Hanya superadmin/administrator.
 * Dulu: tanpa cek role, id_customer disisipkan langsung ke SQL, dan seluruh kolom ms_users (termasuk password)
 * dikirim ke browser. Sekarang hanya nama & username admin klinik (sama dengan yang diubah userAdminController.php).
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../../utility/security.php';
header('Content-Type: application/json');
requireRole(['superadmin', 'administrator']);
session_write_close();

$idCustomer = (int) ($_GET['id_customer'] ?? 0);
$data = null;
if ($idCustomer > 0) {
   $st = $koneksi->prepare("SELECT fullname, username FROM ms_users WHERE id_customer = ? AND roles = 'admin' ORDER BY id_user LIMIT 1");
   $st->bind_param('i', $idCustomer);
   $st->execute();
   $data = $st->get_result()->fetch_assoc();
   $st->close();
}

echo json_encode($data ? ['status' => 'success', 'data' => $data] : ['status' => 'empty']);
