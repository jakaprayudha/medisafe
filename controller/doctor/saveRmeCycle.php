<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['uid_user']) || empty($_SESSION['id_customer'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Session berakhir. Silakan login kembali.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan.']);
    exit;
}
if (!is_string($_POST['rme_cycle_token'] ?? null) ||
    !hash_equals($_SESSION['rme_cycle_token'] ?? '', $_POST['rme_cycle_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token formulir tidak valid. Muat ulang halaman.']);
    exit;
}
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/rmeCycleService.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../admisi/services/view.php';
require_once __DIR__ . '/../admisi/services/servicebpjs.php';

try {
    $result = saveRmeCycle($koneksi, $_POST, (int) $_SESSION['id_customer'], static function (array $post): array {
        global $koneksi;
        $_POST = $post;
        ob_start();
        try {
            require __DIR__ . '/../admisi/services/doctor/insertKunjungan.php';
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $hasil = json_decode((string) $output, true);
        if (!is_array($hasil)) {
            // warning/notice PHP (display_errors aktif) tercetak sebelum JSON: ambil objek JSON terakhir
            $pos = strrpos((string) $output, "\n{");
            $pos = $pos === false ? strpos((string) $output, '{') : $pos + 1;
            if ($pos !== false) {
                error_log('[saveRmeCycle] output insertKunjungan tidak murni JSON: ' . mb_substr(substr((string) $output, 0, $pos), 0, 500));
                $hasil = json_decode(substr((string) $output, $pos), true);
            }
        }
        if (!is_array($hasil)) throw new JsonException('Respons insertKunjungan tidak valid');
        return $hasil;
    });
    // kunjungan PCare sudah dicatat oleh insertKunjungan.php; di sini hanya resep yang ditandai terkirim ke farmasi
    if (($result['prescriptions_sent'] ?? 0) > 0) {
        $vid = (string) ($_POST['nomor_visit'] ?? '');
        logAktivitas($koneksi, 'farmasi', 'ubah_status', ['tipe' => 'resep', 'id' => $vid, 'label' => 'Resep kunjungan', 'visit_ID' => $vid],
            $result['prescriptions_sent'] . ' resep dikirim ke farmasi (simpan satu siklus RME)', ['status_permintaan' => 0], ['status_permintaan' => 1]);
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $error) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => $error->getMessage()]);
} catch (Throwable $error) {
    error_log('RME cycle save: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Simpan satu siklus gagal. Resep belum ditandai terkirim. Periksa status kunjungan sebelum mencoba kembali atau hubungi administrator.']);
}
