<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Lax',
  ]);
  session_start();
}

if (empty($_SESSION['uid_user']) || empty($_SESSION['id_customer'])) {
  session_write_close();
  http_response_code(401);
  echo json_encode([
    'status'  => 'error',
    'message' => 'Session telah berakhir',
  ]);
  exit;
}

$now = time();
$_SESSION['kiosk_ping'] = $now;
session_write_close();

echo json_encode([
  'status'  => 'success',
  'message' => 'Session aktif',
  'data'    => ['ts' => $now],
]);
