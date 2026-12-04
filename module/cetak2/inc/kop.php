<?php
/**
 * Kop cetakan MODEL 2. Dipanggil oleh kop model 1 (module/admin/print/kopsurat.php, module/admin/print/kop-surat.php,
 * module/letter/print/kop-surat.php) bila CETAK_M2_AKTIF, sehingga semua formulir/surat otomatis ikut kop baru.
 * Hanya tabel + gaya inline (aman untuk browser & dompdf); kelas berawalan m2- agar tidak bentrok dengan CSS formulir.
 */
require_once __DIR__ . '/../../../utility/logoPemda.php';

/** Path relatif ke root aplikasi untuk src gambar: dari URL berkas cetak (hook) atau folder kerja (bundle PDF). */
function m2Akar(): string
{
   if (defined('CETAK_M2_AKAR')) return CETAK_M2_AKAR; // dibuka browser lewat hook (URL berkas model 1)
   $root = realpath(__DIR__ . '/../../..');
   $cwd = realpath(getcwd());
   if (!$root || !$cwd || !str_starts_with($cwd, $root)) return '../../../';
   $rel = trim(substr($cwd, strlen($root)), DIRECTORY_SEPARATOR);
   return $rel === '' ? '' : str_repeat('../', substr_count($rel, DIRECTORY_SEPARATOR) + 1);
}

/** Data faskes sesi (setting_clinic + ms_faskes), sekali per request. */
function m2Faskes(): array
{
   static $f = null;
   if ($f !== null) return $f;
   $f = [];
   global $koneksi;
   $idc = (int) ($_SESSION['id_customer'] ?? 0);
   if (!($koneksi instanceof mysqli) || $idc <= 0) return $f;
   try {
      $st = $koneksi->prepare("SELECT * FROM setting_clinic LEFT JOIN ms_faskes ON ms_faskes.id_clinic = setting_clinic.id WHERE setting_clinic.id_customer = ? LIMIT 1");
      $st->bind_param('i', $idc);
      $st->execute();
      $f = $st->get_result()->fetch_assoc() ?: [];
      $st->close();
   } catch (Throwable $e) {
      error_log('[cetak m2 kop] ' . $e->getMessage());
   }
   return $f;
}

function m2LogoKlinik(array $f, string $akar): ?string
{
   $img = trim((string) ($f['image_clinic'] ?? ''));
   if ($img === '' || !is_file(__DIR__ . '/../../../uploads/' . $img)) return null;
   return $akar . 'uploads/' . rawurlencode($img);
}

function m2LogoPemda(array $f, string $akar): ?string
{
   $src = logoPemdaSrc($f ?: null, '');
   if (!$src || !is_file(__DIR__ . '/../../../' . rawurldecode($src))) return null;
   return $akar . $src;
}

/** Kop surat (pengganti kopsurat.php & kop surat letter). */
function m2KopSurat(): string
{
   $f = m2Faskes();
   $akar = m2Akar();
   $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
   $logo = m2LogoKlinik($f, $akar);
   $pemda = m2LogoPemda($f, $akar);
   $alamat = trim(implode(', ', array_filter([trim((string) ($f['faskes_address'] ?? '')), trim((string) ($f['faskes_city'] ?? ''))])));
   if (!empty($f['faskes_prov'])) $alamat .= ' - ' . $f['faskes_prov'];
   $telp = trim((string) ($f['faskes_phone'] ?? '')) ?: trim((string) ($f['pic_phone'] ?? ''));
   $kontak = implode(' &nbsp;|&nbsp; ', array_filter([$telp !== '' ? 'Telp. ' . $e($telp) : '', !empty($f['pic_email']) ? $e($f['pic_email']) : '']));
   $fn = "font-family:Helvetica,Arial,sans-serif;";
   ob_start(); ?>
<div class="m2-kop" style="<?= $fn ?>margin:0 0 12px;">
   <table style="width:100%;border-collapse:collapse;border:0;margin:0;">
      <tr>
         <td style="width:66px;border:0;padding:0;vertical-align:middle;">
            <?php if ($logo): ?><img src="<?= $e($logo) ?>" style="width:58px;height:auto;display:block;" alt=""><?php endif; ?>
         </td>
         <td style="border:0;padding:0 8px;vertical-align:middle;text-align:left;">
            <div style="<?= $fn ?>font-size:15pt;font-weight:bold;color:#0f3d3a;letter-spacing:.3px;line-height:1.2;"><?= $e(strtoupper((string) ($f['clinic_name'] ?? ''))) ?></div>
            <div style="<?= $fn ?>font-size:8.5pt;color:#4b5563;line-height:1.45;margin-top:2px;">
               <?= $e($alamat) ?><?php if ($kontak !== ''): ?><br><?= $kontak ?><?php endif; ?>
            </div>
         </td>
         <td style="width:62px;border:0;padding:0;vertical-align:middle;text-align:right;">
            <?php if ($pemda): ?><img src="<?= $e($pemda) ?>" style="width:54px;height:auto;display:inline-block;" alt=""><?php endif; ?>
         </td>
      </tr>
   </table>
   <div style="height:3px;background:#0f766e;margin-top:7px;font-size:0;line-height:0;">&nbsp;</div>
   <div style="height:1px;background:#99d5cf;margin-top:2px;font-size:0;line-height:0;">&nbsp;</div>
</div>
<?php
   return (string) ob_get_clean();
}

/**
 * Kop formulir dengan judul + panel identitas pasien (pengganti module/admin/print/kop-surat.php).
 * $baris: [[label, nilai], ...]
 */
function m2KopFormulir(string $judul, string $subjudul, array $baris): string
{
   $f = m2Faskes();
   $akar = m2Akar();
   $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
   $logo = m2LogoKlinik($f, $akar);
   $fn = "font-family:Helvetica,Arial,sans-serif;";
   ob_start(); ?>
<div class="m2-kop" style="<?= $fn ?>margin:0 auto 10px;max-width:760px;">
   <table style="width:100%;border-collapse:collapse;border:0;margin:0;">
      <tr>
         <td style="width:30%;border:0;padding:0 8px 0 0;vertical-align:middle;">
            <table style="border-collapse:collapse;border:0;margin:0;width:auto;">
               <tr>
                  <?php if ($logo): ?><td style="border:0;padding:0 6px 0 0;vertical-align:middle;"><img src="<?= $e($logo) ?>" style="width:42px;height:auto;display:block;" alt=""></td><?php endif; ?>
                  <td style="border:0;padding:0;vertical-align:middle;<?= $fn ?>font-size:8.5pt;font-weight:bold;color:#0f3d3a;line-height:1.25;"><?= $e($f['clinic_name'] ?? '') ?>
                     <div style="font-weight:normal;color:#6b7280;font-size:7pt;"><?= $e($f['faskes_city'] ?? '') ?></div>
                  </td>
               </tr>
            </table>
         </td>
         <td style="border:0;padding:0 6px;vertical-align:middle;text-align:center;">
            <div style="<?= $fn ?>font-size:12.5pt;font-weight:bold;color:#0f3d3a;text-transform:uppercase;letter-spacing:.4px;line-height:1.25;"><?= $e($judul) ?></div>
            <?php if (trim($subjudul) !== ''): ?><div style="<?= $fn ?>font-size:8.5pt;color:#0f766e;margin-top:2px;"><?= $e($subjudul) ?></div><?php endif; ?>
         </td>
         <td style="width:36%;border:0;padding:0;vertical-align:middle;">
            <table style="width:100%;border-collapse:separate;border-spacing:0;border:1px solid #cfe3e0;border-radius:6px;background:#f6fbfa;margin:0;">
               <?php foreach ($baris as $i => [$l, $v]): ?>
                  <tr>
                     <td style="border:0;padding:<?= $i ? '1px' : '5px' ?> 8px <?= $i === count($baris) - 1 ? '5px' : '1px' ?>;<?= $fn ?>font-size:7.6pt;color:#6b7280;width:34%;"><?= $e($l) ?></td>
                     <td style="border:0;padding:<?= $i ? '1px' : '5px' ?> 8px <?= $i === count($baris) - 1 ? '5px' : '1px' ?> 0;<?= $fn ?>font-size:7.8pt;color:#111827;font-weight:bold;"><?= $e($v !== '' && $v !== null ? $v : '-') ?></td>
                  </tr>
               <?php endforeach; ?>
            </table>
         </td>
      </tr>
   </table>
   <div style="height:2px;background:#0f766e;margin-top:7px;font-size:0;line-height:0;">&nbsp;</div>
</div>
<?php
   return (string) ob_get_clean();
}
