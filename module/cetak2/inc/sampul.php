<?php
/**
 * Sampul bundle klaim model 2 (dompdf: hanya tabel + CSS sederhana, tanpa flex/grid).
 * $s = [
 *   'faskes' => [nama, alamat, telp, email, logo (path absolut|null), logo_pemda (path absolut|null)],
 *   'judul', 'subjudul', 'kode_tampil', 'diterbitkan',
 *   'pasien' => [[label, nilai], ...],
 *   'isi' => [[no, label, halaman], ...],
 *   'tte' => null | [nama, peran, waktu, url, ekyc_label, ekyc_kelas],
 *   'url_verifikasi'
 * ]
 */
function bkHtmlSampul(array $s): string
{
   $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
   $f = $s['faskes'];
   ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
   @page { size: A4; margin: 14mm 16mm 16mm 16mm; }
   * { box-sizing: border-box; }
   body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 8.6pt; color: #1f2937; }
   table { border-collapse: collapse; width: 100%; }
   td { vertical-align: top; }
   .kop td { vertical-align: middle; }
   .kop .nama { font-size: 14pt; font-weight: bold; color: #0f3d3a; letter-spacing: .3px; }
   .kop .alamat { font-size: 7.6pt; color: #4b5563; line-height: 1.45; }
   .garis { height: 3px; background: #0f766e; margin: 8px 0 0; }
   .garis2 { height: 1px; background: #99d5cf; margin: 2px 0 14px; }
   .judul { font-size: 16pt; font-weight: bold; color: #0f3d3a; letter-spacing: .5px; }
   .sub { font-size: 8.4pt; color: #6b7280; margin-top: 2px; }
   .lencana { display: inline-block; background: #ccfbf1; color: #0f766e; border-radius: 9px; padding: 2px 8px; font-size: 7.2pt; font-weight: bold; }
   .kode { font-family: 'DejaVu Sans Mono', monospace; font-size: 8pt; color: #0f3d3a; }
   .kartu { border: 1px solid #d1e7e4; border-radius: 6px; background: #f8fbfb; }
   .kartu-judul { font-size: 7.4pt; font-weight: bold; color: #0f766e; text-transform: uppercase; letter-spacing: .8px; padding: 8px 12px 4px; }
   .id td { padding: 3px 12px; }
   .id .lbl { color: #6b7280; width: 26%; font-size: 7.8pt; }
   .id .nil { font-weight: bold; color: #111827; width: 24%; }
   .isi th { background: #0f766e; color: #fff; font-size: 7.6pt; text-align: left; padding: 5px 10px; }
   .isi td { padding: 5px 10px; border-bottom: 1px solid #e5eeee; }
   .isi .no { width: 28px; color: #6b7280; }
   .isi .hal { width: 70px; text-align: right; color: #0f3d3a; font-weight: bold; }
   .isi tr.ganjil td { background: #f6fbfa; }
   .tte { border: 1.2px solid #0f766e; border-radius: 8px; }
   .tte td { vertical-align: middle; }
   .tte .ket { font-size: 7pt; color: #0f766e; font-weight: bold; text-transform: uppercase; letter-spacing: .6px; }
   .tte .nm { font-size: 11pt; font-weight: bold; color: #111827; margin-top: 3px; }
   .tte .pr { font-size: 8pt; color: #4b5563; }
   .tte .wkt { font-size: 7.4pt; color: #6b7280; margin-top: 4px; }
   .ek { display: inline-block; border-radius: 8px; padding: 2px 7px; font-size: 7pt; font-weight: bold; margin-top: 5px; }
   .ek-ok { background: #dcfce7; color: #166534; }
   .ek-proses { background: #fef9c3; color: #854d0e; }
   .ek-tolak, .ek-belum { background: #f3f4f6; color: #4b5563; }
   .catatan { font-size: 7pt; color: #6b7280; line-height: 1.5; }
</style>
</head>
<body>
   <table class="kop">
      <tr>
         <td style="width:64px;">
            <?php if (!empty($f['logo'])): ?><img src="<?= $e($f['logo']) ?>" style="width:56px;height:auto;"><?php endif; ?>
         </td>
         <td style="padding-left:6px;">
            <div class="nama"><?= $e(strtoupper((string) $f['nama'])) ?></div>
            <div class="alamat">
               <?= $e($f['alamat']) ?><?php if (!empty($f['telp'])): ?> &nbsp;|&nbsp; Telp. <?= $e($f['telp']) ?><?php endif; ?>
               <?php if (!empty($f['email'])): ?><br><?= $e($f['email']) ?><?php endif; ?>
            </div>
         </td>
         <td style="width:64px;text-align:right;">
            <?php if (!empty($f['logo_pemda'])): ?><img src="<?= $e($f['logo_pemda']) ?>" style="width:52px;height:auto;"><?php endif; ?>
         </td>
      </tr>
   </table>
   <div class="garis"></div>
   <div class="garis2"></div>

   <table>
      <tr>
         <td>
            <div class="judul"><?= $e($s['judul']) ?></div>
            <div class="sub"><?= $e($s['subjudul']) ?></div>
         </td>
         <td style="text-align:right;width:46%;">
            <span class="lencana">DOKUMEN ELEKTRONIK</span>
            <div class="sub" style="margin-top:5px;">Kode verifikasi</div>
            <div class="kode"><?= $e($s['kode_tampil']) ?></div>
            <div class="sub">Diterbitkan <?= $e($s['diterbitkan']) ?></div>
         </td>
      </tr>
   </table>

   <div class="kartu" style="margin-top:14px;">
      <div class="kartu-judul">Identitas Pasien &amp; Kunjungan</div>
      <table class="id" style="margin-bottom:6px;">
         <?php foreach (array_chunk($s['pasien'], 2) as $baris): ?>
            <tr>
               <?php foreach ($baris as [$l, $v]): ?>
                  <td class="lbl"><?= $e($l) ?></td>
                  <td class="nil"><?= $e($v !== '' && $v !== null ? $v : '-') ?></td>
               <?php endforeach; ?>
               <?php if (count($baris) < 2): ?><td class="lbl"></td><td class="nil"></td><?php endif; ?>
            </tr>
         <?php endforeach; ?>
      </table>
   </div>

   <div class="kartu" style="margin-top:12px;background:#fff;">
      <div class="kartu-judul">Daftar Isi Berkas Klaim</div>
      <table class="isi">
         <tr><th style="width:28px;">No</th><th>Dokumen</th><th style="width:70px;text-align:right;">Halaman</th></tr>
         <?php foreach ($s['isi'] as $i => [$no, $label, $hal]): ?>
            <tr class="<?= $i % 2 ? 'ganjil' : '' ?>">
               <td class="no"><?= $e($no) ?></td>
               <td><?= $e($label) ?></td>
               <td class="hal"><?= $e($hal) ?></td>
            </tr>
         <?php endforeach; ?>
      </table>
   </div>

   <?php if (!empty($s['tte'])): $t = $s['tte']; ?>
      <table class="tte" style="margin-top:16px;">
         <tr>
            <td style="width:112px;padding:10px;">
               <img src="<?= $e(qrDataUri($t['url'], 220)) ?>" style="width:94px;height:94px;">
            </td>
            <td style="padding:10px 12px 10px 4px;">
               <div class="ket">Ditandatangani secara elektronik oleh</div>
               <div class="nm"><?= $e($t['nama']) ?></div>
               <div class="pr"><?= $e($t['peran']) ?></div>
               <div class="wkt"><?= $e($t['waktu']) ?></div>
               <span class="ek ek-<?= $e($t['ekyc_kelas']) ?>"><?= $e($t['ekyc_label']) ?></span>
            </td>
            <td style="width:38%;padding:10px 12px;border-left:1px solid #d1e7e4;">
               <div class="catatan">
                  Pindai QR untuk memastikan keaslian dokumen dan penandatangan, atau buka
                  <b><?= $e($s['url_verifikasi']) ?></b> lalu masukkan kode verifikasi di atas.
                  Setiap tanda tangan petugas pada berkas ini berupa QR TTE yang dapat diverifikasi.
               </div>
            </td>
         </tr>
      </table>
   <?php else: ?>
      <div class="catatan" style="margin-top:16px;">
         Verifikasi keaslian berkas: buka <b><?= $e($s['url_verifikasi']) ?></b> dan masukkan kode verifikasi di atas.
      </div>
   <?php endif; ?>
</body>
</html>
<?php
   return (string) ob_get_clean();
}
