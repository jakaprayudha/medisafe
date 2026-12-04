<?php
/**
 * Hook CETAKAN MODEL 2 (Modern + TTE). Dipasang di baris pertama setiap berkas cetak RME:
 *   <?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; ?>
 *
 * Bila berkas cetak dibuka langsung (bukan di-include bundle) dan faskes memilih Model 2 (Setting > Faskes),
 * keluaran HTML formulir model 1 diubah menjadi model 2:
 *   - kop modern (kop model 1 memanggil module/cetak2/inc/kop.php saat CETAK_M2_AKTIF),
 *   - scan tanda tangan petugas -> QR TTE per penandatangan (server; formulir yang mengisi tanda tangan lewat
 *     JavaScript ditangani skrip di halaman -> module/cetak2/tte_qr.php),
 *   - tema baru (huruf sans-serif, warna teal), kota faskes menggantikan teks "Deli Serdang" yang tertulis tetap,
 *   - blok verifikasi di akhir dokumen (QR dokumen + kode), terbitan dicatat di cetak_dokumen.
 * Bila sudah ada versi khusus module/cetak2/<nama>.php, versi itu yang dijalankan.
 * Model 1: hook tidak melakukan apa pun. Parameter ?cetak_model=1|2 memaksa model (untuk membandingkan).
 */

require_once __DIR__ . '/modelCetakan.php';

/** Dokumen yang TIDAK diubah hook ini (format eksternal / struk thermal / bundle punya versi sendiri). */
const CETAK_M2_KECUALI = '/^(struk.*|e-ticket-admisi|formulir_sep|formulir_lbp|bundle_klaim)$/';

/** Sisipkan tema model 2 ke HTML. $pdf = true untuk render dompdf (bundle): tanpa skrip & blok verifikasi. */
function m2Tema(string $html, bool $pdf = false, string $tambahanBody = ''): string
{
   // formulir model 2 khusus (module/cetak2/*, ditandai data-m2-asli) sudah punya desain sendiri -> hanya gaya dasar
   $asli = stripos($html, 'data-m2-asli') !== false;
   $css = '<style id="m2-tema">
      html, body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }'
      . ($asli ? '' : '
      /* input (checkbox/radio) dikecualikan: dompdf menggambar centangnya dengan huruf simbol -> Helvetica jadi "?" */
      body, body *:not(input) { font-family: Helvetica, Arial, sans-serif !important; }
      body { color: #1f2937; }
      h1, h2, h3, h4, h5 { color: #0f3d3a; }
      th { background-color: #eef7f5; color: #0f3d3a; }
      td, th { border-color: #9cc3bd !important; }
      hr { border-color: #0f766e; }') . '
      .m2-sym { font-family: "DejaVu Sans", "Segoe UI Symbol", sans-serif !important; }
      .m2-verif { font-family: Helvetica, Arial, sans-serif; margin: 18px auto 0; max-width: 760px; border-top: 1.5px solid #0f766e;
         padding-top: 8px; page-break-inside: avoid; break-inside: avoid; }
      .m2-verif table { border-collapse: collapse; width: 100%; border: 0; }
      .m2-verif td { border: 0 !important; padding: 0; vertical-align: middle; font-size: 7.5pt; color: #4b5563; line-height: 1.45; }
      .m2-verif b { color: #0f3d3a; }
   </style>';
   // kota faskes menggantikan "Deli Serdang" yang tertulis tetap di beberapa formulir (resume rawat inap/poli)
   $kota = function_exists('m2Faskes') ? trim((string) (m2Faskes()['faskes_city'] ?? '')) : '';
   if ($kota !== '') $html = str_replace('Deli Serdang, ', $kota . ', ', $html);
   $html = m2BungkusSimbol($html);
   $html = stripos($html, '</head>') !== false ? preg_replace('/<\/head>/i', $css . '</head>', $html, 1)
      : (preg_match('/<body[^>]*>/i', $html) ? preg_replace('/(<body[^>]*>)/i', '$1' . $css, $html, 1) : $css . $html);
   if ($pdf || $tambahanBody === '') return str_replace('<!--m2-verif-->', '', $html);
   if (str_contains($html, '<!--m2-verif-->')) return str_replace('<!--m2-verif-->', $tambahanBody, $html); // posisi pilihan formulir
   return stripos($html, '</body>') !== false ? preg_replace('/<\/body>(?![\s\S]*<\/body>)/i', $tambahanBody . '</body>', $html, 1) : $html . $tambahanBody;
}

/**
 * Simbol (☐ ☑ ✓ ✗ ● ■ → …) di teks dibungkus <span class="m2-sym"> agar memakai huruf yang punya glyph-nya
 * (Helvetica di dompdf tidak punya -> tampil "?"). Hanya teks di luar tag, <script>, <style>, <title>, <textarea>.
 */
function m2BungkusSimbol(string $html): string
{
   $rentang = '\x{2190}-\x{21FF}\x{2200}-\x{22FF}\x{25A0}-\x{25FF}\x{2600}-\x{27BF}';
   $entitas = function ($m) {
      $cp = isset($m[2]) && $m[2] !== '' ? hexdec($m[2]) : (int) $m[1];
      return ($cp >= 0x2190 && $cp <= 0x22FF) || ($cp >= 0x25A0 && $cp <= 0x27BF) ? '<span class="m2-sym">' . $m[0] . '</span>' : $m[0];
   };
   $bag = preg_split('/(<script\b[\s\S]*?<\/script>|<style\b[\s\S]*?<\/style>|<title\b[\s\S]*?<\/title>|<textarea\b[\s\S]*?<\/textarea>|<!--[\s\S]*?-->|<[^>]+>)/i', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
   if ($bag === false) return $html;
   foreach ($bag as $i => $t) {
      if ($i % 2 === 1 || $t === '') continue; // tag/script/style
      $t2 = preg_replace('/[' . $rentang . ']+/u', '<span class="m2-sym">$0</span>', $t);
      $t2 = preg_replace_callback('/&#(?:(\d+)|x([0-9a-f]+));/i', $entitas, $t2 ?? $t);
      if ($t2 !== null) $bag[$i] = $t2;
   }
   return implode('', $bag);
}

/** Nama dokumen untuk judul terbitan (fallback bila <title> kosong). */
function m2LabelDoc(string $doc): string
{
   $l = trim(str_replace(['formulir_', 'surat-', '_', '-'], ['', 'surat ', ' ', ' '], $doc));
   return ucwords($l);
}

/** Akhir request: ubah HTML model 1 menjadi model 2. */
function m2Selesai(int $level, string $doc): void
{
   if (ob_get_level() < $level) return; // buffer sudah ditutup formulir
   $ekor = '';
   while (ob_get_level() > $level) $ekor = (string) ob_get_clean() . $ekor;
   $html = (string) ob_get_clean() . $ekor;

   $jenis = '';
   foreach (headers_list() as $h) {
      if (stripos($h, 'content-type:') === 0) $jenis = strtolower($h);
   }
   $kode = http_response_code();
   if (($jenis !== '' && !str_contains($jenis, 'text/html')) || ($kode && $kode >= 300) || !str_contains($html, '<')) {
      echo $html;
      return;
   }

   $k = &tteKonteks();
   try {
      $html = tteGantiTtdHtml($html);
      $f = function_exists('m2Faskes') ? m2Faskes() : [];

      $dok = $k['dok'];
      $url = tteUrlVerifikasi($dok['kode']);
      require_once __DIR__ . '/../module/admin/print/qr_local.php';
      $qr = qrDataUri($url, 160);
      $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
      $titik = tteUrlDasar() . 'module/cetak2/tte_qr.php?d=' . rawurlencode($dok['kode']) . '&f=';
      $blok = '<div class="m2-verif"><table><tr>'
         . ($qr !== '' ? '<td style="width:58px;"><img src="' . $qr . '" style="width:50px;height:50px;display:block;" alt="QR verifikasi"></td>' : '')
         . '<td>Dokumen elektronik ' . $e($f['clinic_name'] ?? '') . '. Tanda tangan petugas berupa QR tanda tangan elektronik.<br>'
         . 'Kode verifikasi <b>' . $e(tteKodeTampil($dok['kode'])) . '</b> &middot; ' . $e(tteUrlCek()) . '</td>'
         . '</tr></table></div>'
         // tanda tangan yang diisi JavaScript setelah halaman dimuat -> QR TTE
         . '<script>(function(){var T=' . json_encode($titik) . ';function g(i){if(i.dataset.m2tte)return;var s=i.getAttribute("src")||"";var m=s.match(/uploads\/ttd_faskes\/([^?#"\']+)/);if(!m||/^data:/.test(s))return;i.dataset.m2tte=1;i.removeAttribute("onerror");i.style.display="none";var td=i.closest("td"),c=(i.className||"")+" "+(i.alt||"")+" "+(i.parentNode&&i.parentNode.className||""),lw=td?(parseInt(td.style.width)||td.offsetWidth):0,p=/paraf|small|kecil|cppt-ttd|ttd-sm|mini/i.test(c)||(lw>0&&lw<170);fetch(T+encodeURIComponent(decodeURIComponent(m[1]))+"&h="+(p?"p":"s"),{credentials:"same-origin"}).then(function(r){if(!r.ok)throw 0;return r.text();}).then(function(h){var w=document.createElement("span");w.className="m2-tte-js";w.style.display="inline-block";w.innerHTML=h;i.replaceWith(w);}).catch(function(){i.style.display="none";});}'
         . 'function a(r){(r.querySelectorAll?r:document).querySelectorAll("img").forEach(g);}a(document);new MutationObserver(function(ms){ms.forEach(function(x){if(x.type==="attributes")g(x.target);else x.addedNodes.forEach(function(n){if(n.nodeType===1){if(n.tagName==="IMG")g(n);else a(n);}});});}).observe(document.documentElement,{subtree:true,childList:true,attributes:true,attributeFilter:["src"]});})();</script>';
      $html = m2Tema($html, false, $blok);

      $judul = preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $t) ? trim(html_entity_decode(strip_tags($t[1]), ENT_QUOTES)) : '';
      tteDokumenSelesai($k['db'], (int) $dok['id'], null, null, $judul !== '' ? $judul : m2LabelDoc($doc));
   } catch (Throwable $ex) {
      error_log('[cetak model 2] ' . $ex->getMessage());
   }
   echo $html;
}

/* ============================================================================
 * AKTIVASI (sekali, hanya untuk berkas cetak yang dibuka langsung)
 * ========================================================================= */
if (!defined('CETAK_M2_AKTIF') && PHP_SAPI !== 'cli' && !defined('CETAK_M2_DICEK')) {
   define('CETAK_M2_DICEK', true);
   // skrip yang dibuka browser (bukan get_included_files()[0]: bisa berupa auto_prepend_file, mis. Herd)
   $m2Utama = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
   $m2Root = realpath(cetakAkar());
   $m2Doc = $m2Utama ? basename($m2Utama, '.php') : '';
   $m2Rel = ($m2Utama && $m2Root && str_starts_with($m2Utama, $m2Root . DIRECTORY_SEPARATOR))
      ? str_replace(DIRECTORY_SEPARATOR, '/', dirname(substr($m2Utama, strlen($m2Root) + 1))) : '';

   if (in_array($m2Rel, CETAK_DIR_V1, true) && preg_match(CETAK_POLA_DOC, $m2Doc) && !preg_match(CETAK_M2_KECUALI, $m2Doc)) {
      require_once $m2Root . '/database/connect.php'; // sesi + login (halaman cetak memang wajib login)
      $m2Idc = (int) ($_SESSION['id_customer'] ?? 0);
      $m2Paksa = (int) ($_GET['cetak_model'] ?? 0);
      $m2Model = in_array($m2Paksa, [CETAK_MODEL_STANDAR, CETAK_MODEL_TTE], true) ? $m2Paksa
         : (isset($koneksi) && $koneksi instanceof mysqli ? cetakModel($koneksi, $m2Idc) : CETAK_MODEL_STANDAR);

      if (!headers_sent()) header('X-Model-Cetakan: ' . $m2Model); // cek cepat di DevTools > Network
      if ($m2Model === CETAK_MODEL_TTE && $m2Idc > 0 && !empty($_SESSION['uid_user'])) {
         require_once __DIR__ . '/cetakTte.php';
         $m2Visit = (string) ($_GET['no'] ?? $_GET['visit'] ?? $_GET['visit_ID'] ?? '');
         $m2Pasien = null;
         if ($m2Visit !== '') {
            try {
               $st = $koneksi->prepare("SELECT pt.patient_name, pt.nomor_rm FROM pasien_visit v LEFT JOIN ms_patient pt ON pt.id_patient = v.id_patient
                  WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
               $st->bind_param('si', $m2Visit, $m2Idc);
               $st->execute();
               $m2Pasien = $st->get_result()->fetch_assoc() ?: null;
               $st->close();
            } catch (Throwable $e) {
               $m2Pasien = null;
            }
         }
         $m2Dok = tteDokumenBaru($koneksi, $m2Idc, $m2Doc, m2LabelDoc($m2Doc), [
            'visit_ID' => $m2Visit !== '' ? $m2Visit : null,
            'nomor_rm' => $m2Pasien['nomor_rm'] ?? (isset($_GET['rm']) ? (string) $_GET['rm'] : null),
            'nama_pasien' => $m2Pasien['patient_name'] ?? null,
            'uid_user' => (string) $_SESSION['uid_user'],
            'dibuat_oleh' => (string) ($_SESSION['username'] ?? ''),
         ]);

         if (!$m2Dok && !headers_sent()) header('X-Model-Cetakan: 1; tte-gagal'); // tabel cetak_dokumen tidak bisa ditulis
         if ($m2Dok) { // gagal mencatat -> tetap tampil model 1
            define('CETAK_M2_AKTIF', true);
            // path relatif ke root untuk gambar (logo, dll.) mengikuti URL yang dibuka browser, bukan folder kerja
            define('CETAK_M2_AKAR', str_repeat('../', substr_count($m2Rel, '/') + 1));
            tteKonteksMulai($koneksi, $m2Dok, $m2Idc);
            require_once $m2Root . '/module/cetak2/inc/kop.php';
            // formulir yang memakai cariTtdDokter(): tanda tangan dokter -> QR TTE (dideklarasikan sebelum helper dimuat)
            if (!function_exists('cariTtdDokter')) {
               function cariTtdDokter($koneksi, $namaDokter, $idCustomer): ?string
               {
                  return tteBerkasQr(tteDariNama((string) $namaDokter));
               }
            }
            ob_start();
            register_shutdown_function('m2Selesai', ob_get_level(), $m2Doc);
            // versi khusus model 2 sudah dibuat (module/cetak2/<nama>.php) -> jalankan versi itu, bukan formulir model 1
            if (cetakAdaV2($m2Doc)) {
               chdir($m2Root . '/' . CETAK_DIR_V2);
               require $m2Root . '/' . CETAK_DIR_V2 . '/' . $m2Doc . '.php';
               exit;
            }
         }
      }
   }
   unset($m2Utama, $m2Root, $m2Doc, $m2Rel, $st);
}
