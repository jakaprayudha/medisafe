<?php
header('Content-Type: application/json');
include '../../database/connect.php';
require_once __DIR__ . '/../../utility/jawabMobile.php';
require_once __DIR__ . '/../socket/sendSocket.php';
require_once __DIR__ . '/../../utility/activityLog.php';
mysqli_report(MYSQLI_REPORT_OFF);
$id_customer = (string) ($_SESSION['id_customer'] ?? '');
date_default_timezone_set('Asia/Jakarta');
$today = date('Y-m-d');

$input = json_decode(file_get_contents('php://input'), true);

$jenis = strtoupper(trim($input['jenis_layanan'] ?? '')); // BPJS / UMUM
$nama  = trim($input['nama_pasien'] ?? '');
$idPoli = (int)($input['id_poli'] ?? 0);

if (!$jenis) {
   http_response_code(400);
   echo json_encode([
      'status' => 'error',
      'message' => 'Jenis layanan wajib dipilih'
   ]);
   exit;
}

/* =========================
   PREFIX NOMOR ANTRIAN
========================= */
if ($jenis === 'BPJS') {
   $prefix = 'B';
   if ($nama === '') {
      $nama = 'Pasien Baru BPJS';
   }
} elseif ($jenis === 'UMUM') {
   $prefix = 'U';
   if ($nama === '') {
      $nama = 'Pasien Umum';
   }
} else {
   http_response_code(400);
   echo json_encode([
      'status' => 'error',
      'message' => 'Jenis layanan tidak valid'
   ]);
   exit;
}

/* =========================
   GENERATE NOMOR ANTRIAN
   (PER HARI + PER JENIS + PER FASKES)
========================= */
$st = $koneksi->prepare("SELECT COUNT(*) AS total FROM transaction_queue WHERE queue_date = ? AND no_antrian LIKE ? AND id_customer = ?");
$pola = $prefix . '-%';
$st->bind_param('sss', $today, $pola, $id_customer);
$st->execute();
$row = $st->get_result()->fetch_assoc();
$st->close();
$urut = (int)$row['total'] + 1;

$noAntrian = $prefix . '-' . str_pad($urut, 3, '0', STR_PAD_LEFT);

/* =========================
   INSERT DATA ANTRIAN
========================= */
$st = $koneksi->prepare("INSERT INTO transaction_queue (no_antrian, nama_pasien, id_poli, status, queue_date, id_customer) VALUES (?, ?, ?, 'menunggu', ?, ?)");
$insert = $st && $st->bind_param('ssiss', $noAntrian, $nama, $idPoli, $today, $id_customer) && $st->execute();
$idQueue = $insert ? $st->insert_id : null;
if (!$insert) {
   error_log('admisiTicket INSERT gagal: ' . ($st ? $st->error : $koneksi->error));
}
if ($st) {
   $st->close();
}

if (!$insert) {
   http_response_code(500);
   echo json_encode([
      'status' => 'error',
      'message' => 'Gagal menyimpan antrean'
   ]);
   exit;
}
logAktivitas($koneksi, 'antrean', 'ambil_tiket', ['tipe' => 'antrean_admisi', 'id' => $idQueue, 'label' => "$noAntrian · $nama"],
   "Tiket antrean admisi $jenis", null, ['no_antrian' => $noAntrian, 'nama_pasien' => $nama, 'id_poli' => $idPoli, 'jenis' => $jenis]);
trigger([
   "rs_id" => $id_customer,
   "target_role" => "ADMISI",
]);
echo json_encode([
   'status' => 'success',
   'no_antrian' => $noAntrian,
   'nama_pasien' => $nama,
   'poli' => $idPoli
]);
