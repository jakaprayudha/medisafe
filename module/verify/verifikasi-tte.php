<?php
/**
 * Verifikasi dokumen elektronik cetakan model 2 (tujuan QR TTE & kode verifikasi di footer).
 * Halaman PUBLIK: nama berkas 'verifikasi-tte.php' harus ada di $public_pages database/connect.php.
 *   ?k=<kode dokumen | kode tanda tangan>  (20 karakter; tanda hubung/spasi diabaikan)
 * Data pasien ditampilkan tersamar. Kecocokan isi berkas PDF diperiksa di browser (SHA-256), berkas tidak diunggah.
 */
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../../utility/cetakTte.php';
mysqli_report(MYSQLI_REPORT_OFF);
session_write_close();
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$masuk = (string) ($_GET['k'] ?? '');
$kode = tteKodeBersih($masuk);
$dok = null;
$penanda = [];
$sorot = null;

if ($kode !== '') {
   tteSiapkan($koneksi);
   $st = $koneksi->prepare("SELECT id_dokumen FROM cetak_tte WHERE kode = ? LIMIT 1");
   $idDok = null;
   if ($st) {
      $st->bind_param('s', $kode);
      $st->execute();
      $r = $st->get_result()->fetch_assoc();
      $st->close();
      if ($r) { $idDok = (int) $r['id_dokumen']; $sorot = $kode; }
   }
   $st = $idDok
      ? $koneksi->prepare("SELECT d.*, sc.clinic_name FROM cetak_dokumen d LEFT JOIN setting_clinic sc ON sc.id_customer = d.id_customer WHERE d.id_dokumen = ? LIMIT 1")
      : $koneksi->prepare("SELECT d.*, sc.clinic_name FROM cetak_dokumen d LEFT JOIN setting_clinic sc ON sc.id_customer = d.id_customer WHERE d.kode = ? LIMIT 1");
   if ($st) {
      $idDok ? $st->bind_param('i', $idDok) : $st->bind_param('s', $kode);
      $st->execute();
      $dok = $st->get_result()->fetch_assoc() ?: null;
      $st->close();
   }
   if ($dok && empty($dok['selesai_pada'])) $dok = null; // terbitan yang gagal dibuat tidak dianggap sah
   if ($dok) {
      $st = $koneksi->prepare("SELECT kode, nama, peran, status_ekyc, ekyc_verified_at, dibuat_pada FROM cetak_tte WHERE id_dokumen = ? ORDER BY id_tte");
      $st->bind_param('i', $dok['id_dokumen']);
      $st->execute();
      $penanda = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
   }
}

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$samarNama = function (?string $n): string {
   $kata = preg_split('/\s+/', trim((string) $n), -1, PREG_SPLIT_NO_EMPTY);
   return $kata ? implode(' ', array_map(fn($k) => mb_substr($k, 0, 1) . str_repeat('*', max(2, min(5, mb_strlen($k) - 1))), $kata)) : '-';
};
$samarRm = function (?string $rm): string {
   $rm = (string) $rm;
   $n = mb_strlen($rm);
   return $n <= 3 ? str_repeat('*', $n) : str_repeat('*', $n - 3) . mb_substr($rm, -3);
};
$tgl = function (?string $t): string {
   if (!$t || !strtotime($t)) return '-';
   $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
   $s = strtotime($t);
   return date('j', $s) . ' ' . $b[(int) date('n', $s)] . ' ' . date('Y H:i', $s) . ' WIB';
};
$status = $kode === '' ? ($masuk === '' ? 'kosong' : 'format') : ($dok ? 'sah' : 'tidak');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Verifikasi Dokumen Elektronik</title>
<style>
   * { box-sizing: border-box; }
   body { margin: 0; background: #eef4f3; font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #1f2937; }
   .wrap { max-width: 640px; margin: 0 auto; padding: 28px 16px 48px; }
   .kartu { background: #fff; border-radius: 18px; box-shadow: 0 10px 30px rgba(15, 61, 58, .08); overflow: hidden; }
   .kepala { padding: 26px 24px; color: #fff; text-align: center; }
   .kepala.sah { background: linear-gradient(135deg, #0f766e, #14b8a6); }
   .kepala.tidak { background: linear-gradient(135deg, #b91c1c, #ef4444); }
   .kepala.netral { background: linear-gradient(135deg, #0f3d3a, #0f766e); }
   .ikon { width: 56px; height: 56px; border-radius: 50%; background: rgba(255,255,255,.18); display: inline-flex; align-items: center; justify-content: center; font-size: 28px; }
   .kepala h1 { font-size: 19px; margin: 12px 0 4px; }
   .kepala p { margin: 0; opacity: .9; font-size: 13.5px; }
   .isi { padding: 20px 24px 24px; }
   .baris { display: flex; justify-content: space-between; gap: 16px; padding: 9px 0; border-bottom: 1px solid #eef2f2; font-size: 14px; }
   .baris span:first-child { color: #6b7280; }
   .baris span:last-child { font-weight: 600; text-align: right; word-break: break-word; }
   h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .8px; color: #0f766e; margin: 22px 0 8px; }
   .ttd { border: 1px solid #e3ecea; border-radius: 12px; padding: 12px 14px; margin-bottom: 8px; }
   .ttd.sorot { border-color: #0f766e; box-shadow: 0 0 0 3px #ccfbf1; }
   .ttd b { font-size: 15px; }
   .ttd small { display: block; color: #6b7280; margin-top: 2px; }
   .lencana { display: inline-block; border-radius: 999px; padding: 3px 10px; font-size: 12px; font-weight: 600; margin-top: 7px; }
   .ok { background: #dcfce7; color: #166534; } .proses { background: #fef9c3; color: #854d0e; } .tolak, .belum { background: #f3f4f6; color: #4b5563; }
   .kode { font-family: ui-monospace, Menlo, Consolas, monospace; letter-spacing: .5px; }
   form.cari { display: flex; gap: 8px; margin-top: 4px; }
   input[type=text] { flex: 1; padding: 11px 12px; border: 1px solid #cfdcda; border-radius: 10px; font-size: 15px; text-transform: uppercase; }
   button, .tombol { background: #0f766e; color: #fff; border: 0; border-radius: 10px; padding: 11px 16px; font-size: 14px; font-weight: 600; cursor: pointer; }
   .cocok { background: #f6fbfa; border: 1px dashed #99d5cf; border-radius: 12px; padding: 14px; font-size: 13.5px; }
   .cocok input { margin-top: 8px; font-size: 13px; }
   #hasilCocok { margin-top: 8px; font-weight: 600; }
   .catatan { font-size: 12px; color: #6b7280; margin-top: 18px; line-height: 1.5; }
   .hash { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 11px; word-break: break-all; color: #4b5563; }
</style>
</head>
<body>
<div class="wrap">
   <div class="kartu">
      <?php if ($status === 'sah'): ?>
         <div class="kepala sah">
            <div class="ikon">✓</div>
            <h1>Dokumen Elektronik Sah</h1>
            <p>Dokumen ini tercatat diterbitkan oleh <?= $e($dok['clinic_name'] ?: 'faskes') ?></p>
         </div>
         <div class="isi">
            <div class="baris"><span>Dokumen</span><span><?= $e($dok['judul']) ?></span></div>
            <div class="baris"><span>Kode verifikasi</span><span class="kode"><?= $e(tteKodeTampil($dok['kode'])) ?></span></div>
            <div class="baris"><span>Faskes penerbit</span><span><?= $e($dok['clinic_name'] ?: '-') ?></span></div>
            <div class="baris"><span>Diterbitkan</span><span><?= $e($tgl($dok['selesai_pada'])) ?></span></div>
            <div class="baris"><span>Pasien</span><span><?= $e($samarNama($dok['nama_pasien'])) ?></span></div>
            <div class="baris"><span>No. rekam medis</span><span><?= $e($samarRm($dok['nomor_rm'])) ?></span></div>
            <?php if ($dok['jumlah_halaman'] !== null): ?><div class="baris"><span>Jumlah halaman</span><span><?= (int) $dok['jumlah_halaman'] ?></span></div><?php endif; ?>

            <h2>Penandatangan elektronik</h2>
            <?php if (!$penanda): ?>
               <div class="ttd"><small>Tidak ada penandatangan tercatat.</small></div>
            <?php endif; ?>
            <?php foreach ($penanda as $p): [$lbl, $kls] = tteLabelEkyc($p['status_ekyc']); ?>
               <div class="ttd<?= $sorot === $p['kode'] ? ' sorot' : '' ?>">
                  <b><?= $e($p['nama']) ?></b>
                  <small><?= $e($p['peran'] ?: 'Petugas') ?> · ditandatangani <?= $e($tgl($p['dibuat_pada'])) ?></small>
                  <span class="lencana <?= $e($kls) ?>"><?= $e($lbl) ?><?= $kls === 'ok' && $p['ekyc_verified_at'] ? ' · ' . $e(date('d/m/Y', strtotime($p['ekyc_verified_at']))) : '' ?></span>
                  <?php if ($sorot === $p['kode']): ?><small style="color:#0f766e;margin-top:6px;">QR yang Anda pindai adalah tanda tangan ini.</small><?php endif; ?>
               </div>
            <?php endforeach; ?>

            <?php if (!empty($dok['sha256'])): ?>
               <h2>Cocokkan berkas</h2>
               <div class="cocok">
                  Pilih berkas PDF yang Anda terima untuk memastikan isinya sama persis dengan yang diterbitkan.
                  Berkas diperiksa di perangkat Anda dan <b>tidak diunggah</b>.
                  <br><input type="file" id="berkasCocok" accept="application/pdf">
                  <div id="hasilCocok"></div>
                  <div class="hash" style="margin-top:8px;">SHA-256: <?= $e($dok['sha256']) ?></div>
               </div>
            <?php endif; ?>
            <p class="catatan">Tanda tangan pada dokumen ini berupa QR tanda tangan elektronik (tanpa gambar tanda tangan).
               Status eKYC menunjukkan hasil verifikasi identitas penandatangan (KTP + liveness wajah) di faskes pada saat dokumen diterbitkan.</p>
         </div>
      <?php else: ?>
         <div class="kepala <?= $status === 'kosong' ? 'netral' : 'tidak' ?>">
            <div class="ikon"><?= $status === 'kosong' ? '🔍' : '✕' ?></div>
            <h1><?= $status === 'kosong' ? 'Verifikasi Dokumen Elektronik' : 'Dokumen Tidak Ditemukan' ?></h1>
            <p><?= $status === 'kosong' ? 'Masukkan kode verifikasi yang tertera pada dokumen.'
               : ($status === 'format' ? 'Format kode verifikasi tidak valid (20 karakter).' : 'Kode verifikasi tidak terdaftar. Dokumen mungkin tidak asli.') ?></p>
         </div>
         <div class="isi">
            <form class="cari" method="get">
               <input type="text" name="k" placeholder="XXXXX-XXXXX-XXXXX-XXXXX" value="<?= $e($masuk) ?>" maxlength="40" autocomplete="off" required>
               <button type="submit">Periksa</button>
            </form>
            <p class="catatan">Kode verifikasi tercetak di bagian bawah setiap halaman dokumen dan di sampul berkas.</p>
         </div>
      <?php endif; ?>
   </div>
</div>
<?php if ($status === 'sah' && !empty($dok['sha256'])): ?>
<script>
   (function () {
      var harap = <?= json_encode($dok['sha256']) ?>;
      var inp = document.getElementById('berkasCocok'), out = document.getElementById('hasilCocok');
      inp.addEventListener('change', function () {
         var f = inp.files[0];
         if (!f) return;
         if (!window.crypto || !crypto.subtle) { out.style.color = '#854d0e'; out.textContent = 'Browser tidak mendukung pemeriksaan (butuh koneksi HTTPS).'; return; }
         out.style.color = '#4b5563'; out.textContent = 'Memeriksa…';
         f.arrayBuffer().then(function (b) { return crypto.subtle.digest('SHA-256', b); }).then(function (h) {
            var hex = Array.from(new Uint8Array(h)).map(function (x) { return x.toString(16).padStart(2, '0'); }).join('');
            if (hex === harap) { out.style.color = '#166534'; out.textContent = '✓ Berkas cocok — isi sama persis dengan dokumen yang diterbitkan.'; }
            else { out.style.color = '#b91c1c'; out.textContent = '✕ Berkas tidak cocok — berkas berbeda atau telah diubah.'; }
         }).catch(function () { out.style.color = '#b91c1c'; out.textContent = 'Gagal membaca berkas.'; });
      });
   })();
</script>
<?php endif; ?>
</body>
</html>
