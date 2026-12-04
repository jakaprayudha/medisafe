<?php
/**
 * Fungsi bersama cetakan model 2 (module/cetak2/*): render formulir PHP -> PDF (dompdf),
 * penggantian scan tanda tangan petugas dengan QR TTE (utility/cetakTte.php) + tema model 2, dan cap footer verifikasi (FPDI).
 * Berkas ini hanya berisi fungsi; dipanggil dari module/cetak2/bundle_klaim.php.
 */

use Dompdf\Dompdf;
use Dompdf\Options;
use setasign\Fpdi\Fpdi;

/** Folder kerja sementara (PDF antara + cache font dompdf). */
function bkFolderTemp(): array
{
   $kandidat = ['/tmp', rtrim(sys_get_temp_dir(), '/'), rtrim(__DIR__ . '/../../../storage/tmp', '/')];
   foreach ($kandidat as $b) {
      if (!is_dir($b) || !is_writable($b)) continue;
      $dir = $b . '/medisafe_pdf2_' . md5(__DIR__) . '/';
      $font = $dir . 'fonts/';
      if ((is_dir($font) || @mkdir($font, 0755, true)) && is_writable($dir)) return [$dir, $font];
   }
   return [null, null];
}

/** Ubah PDF unggahan jadi PDF gambar (ghostscript) agar bisa dibaca parser FPDI gratis; sama dengan model 1. */
function bkRatakanPdf(string $masuk, string $tempDir, array &$sampah): string
{
   $keluar = $tempDir . 'flat_' . md5($masuk . '|' . @filemtime($masuk)) . '.pdf';
   if (is_file($keluar)) return $keluar;

   $bolehExec = function_exists('exec') && !in_array('exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true);
   if (!$bolehExec) return $masuk;
   $gs = '';
   foreach (['/opt/homebrew/bin/gs', '/usr/local/bin/gs', '/usr/bin/gs'] as $c) {
      if (@is_executable($c)) { $gs = $c; break; }
   }
   if ($gs === '') return $masuk;

   $pola = $tempDir . 'raster_' . md5($masuk) . '_%04d.png';
   exec($gs . ' -dBATCH -dNOPAUSE -dQUIET -sDEVICE=png16m -r200 -dPrinted=false'
      . ' -sOutputFile=' . escapeshellarg($pola) . ' ' . escapeshellarg($masuk) . ' 2>/dev/null', $o, $rc);
   $png = glob($tempDir . 'raster_' . md5($masuk) . '_*.png') ?: [];
   if ($rc !== 0 || !$png) return $masuk;

   sort($png);
   $f = new Fpdi();
   foreach ($png as $p) {
      $sampah[] = $p;
      [$w, $h] = getimagesize($p);
      $wMm = $w * 25.4 / 200;
      $hMm = $h * 25.4 / 200;
      $f->AddPage($wMm > $hMm ? 'L' : 'P', [$wMm, $hMm]);
      $f->Image($p, 0, 0, $wMm, $hMm);
   }
   if (file_put_contents($keluar, $f->Output('S')) === false) return $masuk;
   $sampah[] = $keluar;
   return $keluar;
}

/** Jumlah halaman PDF (null bila tidak bisa dibaca FPDI). */
function bkHitungHalaman(string $pdf): ?int
{
   try {
      return (new Fpdi())->setSourceFile($pdf);
   } catch (Throwable $e) {
      error_log('[bundle_klaim v2] Tidak bisa membaca ' . basename($pdf) . ': ' . $e->getMessage());
      return null;
   }
}

/**
 * Render satu formulir PHP menjadi PDF sementara. Formulir dijalankan dengan folder kerja = foldernya sendiri
 * (formulir lama memakai path relatif '../../../'), semua variabel global tersedia seperti model 1.
 * Mengembalikan path PDF atau null (galat dicatat ke error_log, tidak menghentikan bundle).
 */
function bkRenderFormulir(string $berkas, string $tempDir, string $fontDir, string $siteRoot): ?string
{
   extract($GLOBALS, EXTR_SKIP);
   if (!is_file($berkas)) return null;

   $cwd = getcwd();
   $lvl = ob_get_level();
   chdir(dirname($berkas));
   ob_start();
   try {
      include $berkas;
      $html = (string) ob_get_clean();
   } catch (Throwable $e) {
      while (ob_get_level() > $lvl) ob_end_clean();
      chdir($cwd);
      error_log('[bundle_klaim v2] Gagal menjalankan ' . basename($berkas) . ': ' . $e->getMessage());
      return null;
   }

   $html = tteGantiTtdHtml($html); // scan tanda tangan petugas -> QR TTE (utility/cetakTte.php)
   if (function_exists('m2Tema')) $html = m2Tema($html, true);

   preg_match_all('/<style[^>]*>(.*?)<\/style>/is', $html, $mm);
   $gaya = implode("\n", $mm[1] ?? []);
   $html = preg_replace('/<style[^>]*>.*?<\/style>/is', '', $html);
   $cssPdf = 'button, .btn, input[type="button"], input[type="submit"], .cpo-noprint, .noprint, .no-print, .dokmulti-noprint,
      .resume-noprint, .lab-noprint, .cetak-semua, .print-btn, svg, iframe { display: none !important; }';

   // path relatif (../../../uploads/..., ../style.css, ...) -> path absolut di dalam root aplikasi
   $folder = dirname(realpath($berkas));
   $html = preg_replace_callback('/\b(src|href)\s*=\s*(["\'])((?:\.\.\/)+[^"\']*)\2/i', function ($m) use ($folder, $siteRoot) {
      $q = '';
      $rel = $m[3];
      if (($p = strcspn($rel, '?#')) < strlen($rel)) { $q = substr($rel, $p); $rel = substr($rel, 0, $p); }
      $abs = realpath($folder . '/' . $rel);
      if ($abs === false || !str_starts_with($abs, rtrim($siteRoot, '/'))) return $m[0];
      return $m[1] . '="' . $abs . ($m[1] === 'href' ? $q : '') . '"';
   }, $html) ?? $html;
   chdir($cwd);

   if (stripos($html, '<!DOCTYPE') === false && stripos($html, '<html') === false) {
      $html = preg_replace('/<body(.*?)>/i', '<div$1>', $html);
      $html = str_ireplace('</body>', '</div>', $html);
      $html = "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><style>
@page { size: A4; margin: 15mm 20mm; }
html, body { margin: 0; padding: 0; font-family: 'Times New Roman', serif; font-size: 11pt; }
table { border-collapse: collapse; width: 100%; }
$gaya
$cssPdf
</style></head><body>$html</body></html>";
   } else {
      $html = str_ireplace('</head>', "<style>$gaya\n$cssPdf</style></head>", $html);
   }
   $html = preg_replace('/window\s*\.\s*print\s*\(\s*\)\s*;?/', '', $html);

   $hasil = bkHtmlKePdf($html, $tempDir, $fontDir, $siteRoot, 'form_' . pathinfo($berkas, PATHINFO_FILENAME));
   if (!$hasil) error_log('[bundle_klaim v2] Gagal render ' . basename($berkas));
   return $hasil;
}

/** HTML -> berkas PDF sementara via dompdf. */
function bkHtmlKePdf(string $html, string $tempDir, string $fontDir, string $siteRoot, string $awalan): ?string
{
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
      $path = $tempDir . $awalan . '_' . bin2hex(random_bytes(6)) . '.pdf';
      if (file_put_contents($path, $dom->output()) === false) return null;
      return $path;
   } catch (Throwable $e) {
      error_log('[bundle_klaim v2] dompdf: ' . $e->getMessage());
      return null;
   }
}

/**
 * Gabungkan PDF dan bubuhkan footer verifikasi di setiap halaman.
 * $bagian: daftar path PDF berurutan. Mengembalikan [isiPdf, jumlahHalaman, galat[]].
 */
function bkGabungDenganFooter(array $bagian, string $kodeTampil, string $urlVerifikasi): array
{
   $pdf = new Fpdi();
   $pdf->SetAutoPageBreak(false);
   $halaman = [];
   $galat = [];
   foreach ($bagian as $f) {
      try {
         $n = $pdf->setSourceFile($f);
         for ($i = 1; $i <= $n; $i++) {
            $tpl = $pdf->importPage($i);
            $halaman[] = [$tpl, $pdf->getTemplateSize($tpl)];
         }
      } catch (Throwable $e) {
         $galat[] = basename($f) . ': ' . $e->getMessage();
      }
   }
   $total = count($halaman);
   $teks = fn(string $s) => iconv('UTF-8', 'windows-1252//TRANSLIT', $s) ?: $s;
   foreach ($halaman as $no => [$tpl, $uk]) {
      $pdf->AddPage($uk['orientation'], [$uk['width'], $uk['height']]);
      $pdf->useTemplate($tpl);
      $w = $uk['width'];
      $y = $uk['height'] - 4.2;
      $pdf->SetDrawColor(15, 118, 110);
      $pdf->SetLineWidth(0.2);
      $pdf->Line(8, $y - 2.6, $w - 8, $y - 2.6);
      $pdf->SetFont('Helvetica', '', 6.2);
      $pdf->SetTextColor(90, 100, 110);
      $pdf->Text(8, $y, $teks('Dokumen ditandatangani secara elektronik. Kode verifikasi ' . $kodeTampil . ' - ' . $urlVerifikasi));
      $hal = $teks('Hal. ' . ($no + 1) . ' / ' . $total);
      $pdf->SetFont('Helvetica', 'B', 6.5);
      $pdf->Text($w - 8 - $pdf->GetStringWidth($hal), $y, $hal);
   }
   return [$total ? $pdf->Output('S') : '', $total, $galat];
}
