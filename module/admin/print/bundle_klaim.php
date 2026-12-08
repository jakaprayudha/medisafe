<?php

/**
 * Bundle Klaim PDF
 *
 * Menggabungkan semua formulir klaim + file PDF upload menjadi satu PDF
 * yang ditampilkan inline di browser.
 */

require '../../../vendor/autoload.php';
require_once '../../../database/connect.php';
require_once '../../admin/getdataclinic.php';
require_once __DIR__ . '/../../../controller/visit/operationMarkerStore.php';
require_once __DIR__ . '/bundle_klaim_progress_lib.php';

// session hanya dibaca: lepas kuncinya agar request lain (termasuk polling progres) tidak tertahan selama PDF dibuat
session_write_close();

set_time_limit(300);
$memLimit = trim((string)ini_get('memory_limit'));
if ($memLimit !== '' && $memLimit !== '-1') {
    $memBytes = (int)$memLimit
        * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][strtolower(substr($memLimit, -1))] ?? 1);
    if ($memBytes < 512 * 1048576) {
        ini_set('memory_limit', '512M');
    }
}

use Dompdf\Dompdf;
use Dompdf\Options;
use setasign\Fpdi\Fpdi;

// =============================================================================
// PARAMETER & VALIDASI
// =============================================================================

$visit = $_GET['no'] ?? '';
$rm    = $_GET['rm'] ?? '';
$progres = new KlaimProgres((string) ($_GET['progress'] ?? ''));

if (empty($visit) || empty($rm)) {
    die('Parameter tidak lengkap — tambahkan ?no=VISIT_ID&rm=NOMOR_RM');
}

// =============================================================================
// TEMP DIRECTORY
// =============================================================================

$tempBase = '/tmp';
if (!is_dir($tempBase) || !is_writable($tempBase)) {
    $tempBase = rtrim(sys_get_temp_dir(), '/');
}
if (!is_dir($tempBase) || !is_writable($tempBase)) {
    $tempBase = rtrim(__DIR__ . '/../../../storage/tmp', '/');
}
$tempDir = $tempBase . '/medisafe_pdf_' . md5(__DIR__) . '/';
$fontDir = $tempDir . 'fonts/';

if (!is_dir($tempDir)) {
    if (!mkdir($tempDir, 0755, true) && !is_dir($tempDir)) {
        die('Gagal membuat folder temporary sistem.');
    }
}
if (!is_dir($fontDir)) {
    if (!mkdir($fontDir, 0755, true) && !is_dir($fontDir)) {
        die('Gagal membuat folder font temporary.');
    }
}

$tempPaths = [];
register_shutdown_function(function () use (&$tempPaths, $tempDir) {
    foreach ($tempPaths as $path) {
        if (is_file($path)) @unlink($path);
    }
    foreach (glob($tempDir . '*.pdf') as $stale) {
        if (is_file($stale) && filemtime($stale) < time() - 3600) {
            @unlink($stale);
        }
    }
});

// =============================================================================
// CEK DATA KONDISIONAL
// =============================================================================

// EKG dicek per kunjungan (milik faskes sesi) — nomor_rm di ekg_results bisa berbeda format dengan ?rm
$ekgStmt = $koneksi->prepare("SELECT e.id_ekg FROM ekg_results e
     JOIN pasien_visit v ON v.visit_ID = e.visit_ID AND v.id_customer = ?
     WHERE e.visit_ID = ? ORDER BY e.id_ekg DESC LIMIT 1");
$ekgIdc = (int) ($_SESSION['id_customer'] ?? 0);
$ekgStmt->bind_param('is', $ekgIdc, $visit);
$ekgStmt->execute();
$dataekg = $ekgStmt->get_result()->fetch_array();
$ekgStmt->close();

$datatriase = mysqli_fetch_array(mysqli_query(
    $koneksi,
    "SELECT id_triase FROM pasien_triase
     WHERE visit_ID='$visit' AND nomor_rm='$rm'
     ORDER BY id_triase DESC LIMIT 1"
));

$visitInfo = mysqli_fetch_assoc(mysqli_query(
    $koneksi,
    "SELECT id_patient, file_spp, file_fkpp FROM pasien_visit WHERE visit_ID='$visit' AND id_customer='$id_customer' LIMIT 1"
));

$debugMode  = !empty($_GET['debug']);
$fpdiErrors = [];

// =============================================================================
// HELPER: Flatten PDF ke format kompatibel FPDI free parser
// Coba ghostscript dulu, fallback ke Imagick (PDF → PNG per halaman → PDF baru)
// =============================================================================

function flattenPdfForFpdi(string $inputPath, string $tempDir, array &$tempPaths): string
{
    $outputPath = $tempDir . 'flat_' . md5($inputPath) . '.pdf';
    if (is_file($outputPath)) {
        return $outputPath;
    }

    $canExec = function_exists('exec') && !in_array('exec', array_map('trim', explode(',', ini_get('disable_functions'))));
    if (!$canExec) return $inputPath;

    $gsBin = '';
    foreach (['/opt/homebrew/bin/gs', '/usr/local/bin/gs', '/usr/bin/gs'] as $c) {
        if (@is_executable($c)) {
            $gsBin = $c;
            break;
        }
    }
    if (!$gsBin) return $inputPath;

    // Rasterisasi tiap halaman ke PNG agar annotation (tanda tangan) ikut ter-render
    $pngPattern = $tempDir . 'raster_' . md5($inputPath) . '_%04d.png';
    exec($gsBin . ' -dBATCH -dNOPAUSE -dQUIET -sDEVICE=png16m -r200 -dPrinted=false'
        . ' -sOutputFile=' . escapeshellarg($pngPattern)
        . ' ' . escapeshellarg($inputPath) . ' 2>/dev/null', $out, $rc);

    $pngFiles = glob($tempDir . 'raster_' . md5($inputPath) . '_*.png');
    if ($rc !== 0 || empty($pngFiles)) return $inputPath;

    sort($pngFiles);
    $fpdf = new \setasign\Fpdi\Fpdi();
    foreach ($pngFiles as $png) {
        $tempPaths[] = $png;
        [$wPx, $hPx] = getimagesize($png);
        $wMm = $wPx * 25.4 / 200;
        $hMm = $hPx * 25.4 / 200;
        $fpdf->AddPage($wMm > $hMm ? 'L' : 'P', [$wMm, $hMm]);
        $fpdf->Image($png, 0, 0, $wMm, $hMm);
    }

    if (file_put_contents($outputPath, $fpdf->Output('S')) !== false) {
        $tempPaths[] = $outputPath;
        return $outputPath;
    }

    return $inputPath;
}

// =============================================================================
// HELPER: Render formulir PHP → PDF sementara via dompdf
// =============================================================================

function renderFormulirToPdf(string $file, string $tempDir, string $fontDir, string $siteRoot): ?string
{
    extract($GLOBALS);

    if (!file_exists($file)) {
        error_log("[bundle_klaim] File tidak ditemukan: $file");
        return null;
    }

    ob_start();
    include $file;
    $html = ob_get_clean();

    preg_match_all('/<style[^>]*>(.*?)<\/style>/is', $html, $matches);
    $extractedStyles = implode("\n", $matches[1] ?? []);
    $html = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $html);

    $pdfOnlyCss = '
        button, .btn, input[type="button"], input[type="submit"],
        .cpo-noprint, .noprint, .no-print, .dokmulti-noprint, .resume-noprint, .lab-noprint,
        .cetak-semua, .print-btn, svg { display: none !important; }
        iframe { display: none !important; }
    ';

    $fileUri = rtrim($siteRoot, '/') . '/';
    $html = preg_replace('/(src|href)=["\']\.\.\/\.\.\/\.\.\/(.*?)["\']/i', '$1="' . $fileUri . '$2"', $html);
    $html = preg_replace('/(src|href)=["\']\.\.\/\.\.\/(.*?)["\']/i', '$1="' . $fileUri . 'module/$2"', $html);
    $html = preg_replace('/(src|href)=["\']\.\.\/(.*?)["\']/i', '$1="' . $fileUri . 'module/admin/$2"', $html);

    if (stripos($html, '<!DOCTYPE') === false && stripos($html, '<html') === false) {
        $html = preg_replace('/<body(.*?)>/i', '<div$1>', $html);
        $html = str_ireplace('</body>', '</div>', $html);

        $html = "<!DOCTYPE html>
<html lang='id'>
<head>
<meta charset='UTF-8'>
<style>
@page { size: A4; margin: 15mm 20mm; }
html, body { margin: 0; padding: 0; font-family: 'Times New Roman', serif; font-size: 11pt; }
table { border-collapse: collapse; width: 100%; }
$extractedStyles
$pdfOnlyCss
</style>
</head>
<body>$html</body>
</html>";
    } else {
        $html = str_ireplace('</head>', "<style>$extractedStyles \n $pdfOnlyCss</style></head>", $html);
    }

    $html = preg_replace('/window\s*\.\s*print\s*\(\s*\)\s*;?/', '', $html);

    try {
        $opt = new Options();
        $opt->set('isHtml5ParserEnabled', true);
        $opt->set('isRemoteEnabled', true);
        $opt->set('defaultFont', 'times');
        $opt->set('tempDir', $tempDir);
        $opt->set('fontDir', $fontDir);
        $opt->set('fontCache', $fontDir);
        $opt->set('chroot', $siteRoot);

        $dom = new Dompdf($opt);
        $dom->setBasePath($siteRoot);
        $dom->loadHtml($html);
        $dom->setPaper('A4', 'portrait');
        $dom->render();

        $tempPath = $tempDir . 'form_' . pathinfo($file, PATHINFO_FILENAME) . '_' . uniqid() . '.pdf';
        file_put_contents($tempPath, $dom->output());
        unset($dom);

        return $tempPath;
    } catch (Exception $e) {
        error_log("[bundle_klaim] Gagal render $file: " . $e->getMessage());
        return null;
    }
}

// =============================================================================
// SUSUN DAFTAR FORMULIR PHP
// =============================================================================

if ($visitInfo) {
    $_GET['id_patient'] = $visitInfo['id_patient'];
}

$phpForms = [
    'formulir_dokumen.php',
    'formulir_pasien.php',
];

if ($datatriase) {
    $phpForms[] = 'formulir_triase.php';
}

$phpForms = array_merge($phpForms, [
    'formulir_pengantar_ranap.php',
    'formulir_cpo.php',
    'formulir_cppt.php',
    'formulir_lab.php',
    'formulir_resume_v2.php',
]);

if ($dataekg) {
    $phpForms[] = 'formulir_ekg.php';
}

$operationMarkerBundle = true;
try {
    $markerCountStmt = $koneksi->prepare("SELECT COUNT(*) AS total FROM operation_markers
        WHERE visit_ID = ? AND id_customer = ?");
    $markerCountStmt->bind_param('si', $visit, $_SESSION['id_customer']);
    $markerCountStmt->execute();
    if ((int) $markerCountStmt->get_result()->fetch_assoc()['total'] > 0) {
        $phpForms[] = 'formulir_penanda_operasi.php';
    }
} catch (mysqli_sql_exception $error) {
    error_log('[bundle_klaim] Operation marker: ' . $error->getMessage());
    http_response_code(500);
    exit('Gagal membaca dokumen penanda operasi. Jalankan migrasi database sebelum membuat Bundle Klaim.');
}
// rekam anestesi yang sudah final (Selesai / Ditunda)
try {
    if ($koneksi->query("SHOW TABLES LIKE 'pasien_anestesi'")->fetch_row()) {
        $anStmt = $koneksi->prepare("SELECT 1 FROM pasien_anestesi WHERE visit_ID = ? AND id_customer = ? AND status <> 'Draft' LIMIT 1");
        $anStmt->bind_param('si', $visit, $_SESSION['id_customer']);
        $anStmt->execute();
        if ($anStmt->get_result()->fetch_row()) $phpForms[] = 'formulir_anestesi.php';
        $anStmt->close();
    }
} catch (mysqli_sql_exception $error) {
    error_log('[bundle_klaim] Anestesi: ' . $error->getMessage());
}
// rekam operasi yang sudah final (Selesai / Batal)
try {
    if ($koneksi->query("SHOW TABLES LIKE 'pasien_operasi'")->fetch_row()) {
        $opStmt = $koneksi->prepare("SELECT 1 FROM pasien_operasi WHERE visit_ID = ? AND id_customer = ? AND status <> 'Draft' LIMIT 1");
        $opStmt->bind_param('si', $visit, $_SESSION['id_customer']);
        $opStmt->execute();
        if ($opStmt->get_result()->fetch_row()) $phpForms[] = 'formulir_operasi.php';
        $opStmt->close();
    }
} catch (mysqli_sql_exception $error) {
    error_log('[bundle_klaim] Operasi: ' . $error->getMessage());
}
// hasil USG (poli / rawat inap / persalinan)
try {
    if ($koneksi->query("SHOW TABLES LIKE 'usg_results'")->fetch_row()) {
        $usStmt = $koneksi->prepare("SELECT 1 FROM usg_results WHERE visit_ID = ? LIMIT 1");
        $usStmt->bind_param('s', $visit);
        $usStmt->execute();
        if ($usStmt->get_result()->fetch_row()) $phpForms[] = 'formulir_usg.php';
        $usStmt->close();
    }
} catch (mysqli_sql_exception $error) {
    error_log('[bundle_klaim] USG: ' . $error->getMessage());
}
// catatan RME (asesmen keperawatan, edukasi, rekonsiliasi obat, perencanaan pulang, serah terima)
try {
    if ($koneksi->query("SHOW TABLES LIKE 'rme_catatan'")->fetch_row()) {
        $rcStmt = $koneksi->prepare("SELECT DISTINCT jenis FROM rme_catatan WHERE visit_ID = ? AND id_customer = ?");
        $rcStmt->bind_param('si', $visit, $_SESSION['id_customer']);
        $rcStmt->execute();
        $rcAda = array_column($rcStmt->get_result()->fetch_all(MYSQLI_NUM), 0);
        $rcStmt->close();
        foreach (['asesmen_kep' => 'formulir_asesmen_keperawatan.php', 'edukasi' => 'formulir_edukasi_pasien.php', 'rekonsiliasi' => 'formulir_rekonsiliasi_obat.php',
            'pulang' => 'formulir_perencanaan_pulang.php', 'serah_terima' => 'formulir_serah_terima.php'] as $rcJ => $rcF) {
            if (in_array($rcJ, $rcAda, true)) $phpForms[] = $rcF;
        }
    }
} catch (mysqli_sql_exception $error) {
    error_log('[bundle_klaim] Catatan RME: ' . $error->getMessage());
}

// =============================================================================
// DAFTAR LANGKAH (untuk progres di layar)
// =============================================================================

$labelForm = [
    'formulir_dokumen.php'          => 'Dokumentasi perawatan',
    'formulir_pasien.php'           => 'Identitas pasien',
    'formulir_triase.php'           => 'Triase',
    'formulir_pengantar_ranap.php'  => 'Surat pengantar rawat inap',
    'formulir_cpo.php'              => 'Catatan pemberian obat (CPO)',
    'formulir_cppt.php'             => 'CPPT',
    'formulir_lab.php'              => 'Hasil laboratorium',
    'formulir_resume_v2.php'        => 'Resume medis',
    'formulir_ekg.php'              => 'Hasil EKG',
    'formulir_penanda_operasi.php'  => 'Penanda lokasi operasi',
    'formulir_anestesi.php'         => 'Rekam anestesi & sedasi',
    'formulir_operasi.php'          => 'Rekam operasi',
    'formulir_usg.php'              => 'Hasil USG',
    'formulir_asesmen_keperawatan.php' => 'Asesmen keperawatan',
    'formulir_edukasi_pasien.php'   => 'Edukasi pasien & keluarga',
    'formulir_rekonsiliasi_obat.php' => 'Rekonsiliasi obat',
    'formulir_perencanaan_pulang.php' => 'Perencanaan pulang',
    'formulir_serah_terima.php'     => 'Serah terima / transfer pasien',
];
$dokLain = [];
$qDokLain = mysqli_query(
    $koneksi,
    "
    SELECT dokumen_path, judul_dokumen
    FROM pasien_dokumen_klaim_lainnya
    WHERE visit_ID='$visit'
    ORDER BY id_dokumen ASC
"
);
while ($qDokLain && ($dok = mysqli_fetch_assoc($qDokLain))) $dokLain[] = $dok;

$langkah = [];
foreach ($phpForms as $file) $langkah['f:' . $file] = $labelForm[$file] ?? ucwords(str_replace(['formulir_', '_', '.php'], ['', ' ', ''], $file));
foreach (['file_spp' => 'SEP', 'file_fkpp' => 'FKPP'] as $col => $label) {
    if (!empty($visitInfo[$col])) $langkah['u:' . $col] = $label . ' (unggahan)';
}
foreach ($dokLain as $i => $dok) $langkah['d:' . $i] = trim((string) ($dok['judul_dokumen'] ?? '')) ?: 'Dokumen klaim lainnya ' . ($i + 1);
$langkah['gabung'] = 'Menggabungkan menjadi satu PDF';
$progres->mulai($langkah);

// =============================================================================
// RENDER FORMULIR → PDF SEMENTARA
// =============================================================================

$siteRoot = realpath(__DIR__ . '/../../../') . '/';
$allPdfs = [];

foreach ($phpForms as $file) {
    $progres->proses('f:' . $file);
    $path = renderFormulirToPdf($file, $tempDir, $fontDir, $siteRoot);
    if (!$path && $file === 'formulir_penanda_operasi.php') {
        $progres->gagal('f:' . $file, 'Gagal membuat PDF penanda operasi.');
        http_response_code(500);
        exit('Gagal membuat PDF penanda operasi. Bundle Klaim tidak dibuat agar dokumen tidak terlewat.');
    }
    if ($path) {
        $allPdfs[]   = $path;
        $tempPaths[] = $path;
        $progres->selesai('f:' . $file);
    } else {
        $progres->lewati('f:' . $file, 'tidak dapat dibuat');
    }
}

// =============================================================================
// TAMBAHKAN SEP & FKPP (file_spp / file_fkpp dari pasien_visit)
// =============================================================================

$uploadDir = realpath(__DIR__ . '/../../../uploads/dokumen/') . '/';

foreach (['file_spp' => 'SEP', 'file_fkpp' => 'FKPP'] as $col => $label) {
    $filename = $visitInfo[$col] ?? '';
    if (!empty($filename)) {
        $progres->proses('u:' . $col);
        $fullPath = $uploadDir . $filename;
        if (is_readable($fullPath)) {
            $allPdfs[] = flattenPdfForFpdi($fullPath, $tempDir, $tempPaths);
            $progres->selesai('u:' . $col);
        } else {
            error_log("[bundle_klaim] $label tidak ditemukan: $fullPath");
            $progres->lewati('u:' . $col, 'berkas tidak ditemukan');
        }
    }
}

// =============================================================================
// TAMBAHKAN DOKUMEN KLAIM LAINNYA
// =============================================================================

foreach ($dokLain as $iDok => $dok) {

    $progres->proses('d:' . $iDok);
    $pathDok = trim($dok['dokumen_path'] ?? '');

    if (empty($pathDok)) {
        $progres->lewati('d:' . $iDok, 'berkas kosong');
        continue;
    }

    // path absolut
    $fullPath = realpath(
        __DIR__ . '/../../../' . $pathDok
    );

    if (!$fullPath || !is_readable($fullPath)) {

        error_log(
            "[bundle_klaim] Dokumen lainnya tidak ditemukan: " .
                $pathDok
        );
        $progres->lewati('d:' . $iDok, 'berkas tidak ditemukan');

        continue;
    }

    // hanya PDF
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

    if ($ext !== 'pdf') {

        error_log(
            "[bundle_klaim] Skip non PDF: " .
                $fullPath
        );
        $progres->lewati('d:' . $iDok, 'bukan PDF');

        continue;
    }

    // flatten agar kompatibel fpdi
    $allPdfs[] = flattenPdfForFpdi(
        $fullPath,
        $tempDir,
        $tempPaths
    );
    $progres->selesai('d:' . $iDok);
}

// =============================================================================
// MERGE SEMUA PDF MENGGUNAKAN FPDI
// =============================================================================

if (empty($allPdfs)) {
    $progres->gagal('gabung', 'Tidak ada dokumen yang dapat digabungkan.');
    die('Tidak ada dokumen yang dapat digabungkan untuk visit: ' . htmlspecialchars($visit));
}

$progres->proses('gabung');
$pdf = new Fpdi();

foreach ($allPdfs as $filePath) {
    try {
        $pageCount = $pdf->setSourceFile($filePath);
        for ($i = 1; $i <= $pageCount; $i++) {
            $tplId = $pdf->importPage($i);
            $size  = $pdf->getTemplateSize($tplId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplId);
        }
    } catch (Exception $e) {
        $msg = basename($filePath) . ': ' . $e->getMessage();
        error_log("[bundle_klaim] Gagal merge $msg");
        $fpdiErrors[] = $msg;
    }
}

// =============================================================================
// OUTPUT PDF KE BROWSER
// =============================================================================

if ($debugMode) {
    echo '<pre style="font-family:monospace;font-size:13px;padding:20px">';
    echo "=== BUNDLE KLAIM DEBUG ===\n\n";
    echo "visit       : $visit\n";
    echo "rm          : $rm\n";
    echo "id_customer : $id_customer\n\n";
    echo "--- visitInfo ---\n";
    print_r($visitInfo);
    echo "\nfile_spp    : " . ($visitInfo['file_spp']  ?? '(null/kosong)') . "\n";
    echo "file_fkpp   : " . ($visitInfo['file_fkpp'] ?? '(null/kosong)') . "\n";
    echo "\nuploadDir   : $uploadDir\n";
    $gsCheck = '';
    foreach (['/opt/homebrew/bin/gs', '/usr/local/bin/gs', '/usr/bin/gs'] as $g) {
        if (is_executable($g)) {
            $gsCheck = $g;
            break;
        }
    }
    echo "\ngs binary   : " . ($gsCheck ?: '(tidak ditemukan)') . "\n";
    echo "\n--- allPdfs (" . count($allPdfs) . ") ---\n";
    foreach ($allPdfs as $p) echo "  $p\n";
    echo "\n--- FPDI errors (" . count($fpdiErrors) . ") ---\n";
    echo $fpdiErrors ? implode("\n", $fpdiErrors) . "\n" : "(tidak ada error)\n";
    echo '</pre>';
    exit;
}

$progres->selesai('gabung');
$progres->tuntas();
header('Content-Type: application/pdf');
$download = $_GET['download'] ?? '';

if ($download == 1) {
    header('Content-Disposition: attachment; filename="Bundle_Klaim_' . $rm . '_' . $visit . '.pdf"');
} else {
    header('Content-Disposition: inline; filename="Bundle_Klaim_' . $rm . '_' . $visit . '.pdf"');
}
// header('Content-Disposition: inline; filename="Bundle_Klaim_' . $rm . '_' . $visit . '.pdf"');
echo $pdf->Output('S');
exit;
