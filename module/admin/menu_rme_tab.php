<?php
/**
 * Tampilan menu atas RME berkelompok, dipakai menu_rme (poli), menu_rmeb (poli B), menu_rme_inap (rawat inap),
 * dan menu_persalinan.
 * Baris atas = kelompok, baris bawah = isi kelompok yang dipilih (tanpa muat ulang). Satu kelompok saja = satu baris.
 *   $mtRme      : kode rme di URL (a / b / c)
 *   $mtParam    : parameter URL tambahan (opsional), mis. ['menu' => 'persalinan']
 *   $mtJudul    : nama menu untuk pembaca layar
 *   $mtKelompok : [[nama, ikon, [halaman => label]], ...]; kelompok kosong tidak ditampilkan
 *   $mtSelesai  : tampilkan tombol Selesaikan Pemeriksaan (trigger_pulang)
 *   $mtKembali  : tujuan tombol Kembali, null = tanpa tombol
 */
if (!isset($mtRme, $mtJudul, $mtKelompok, $mtSelesai)) exit;
$mtKembali = $mtKembali ?? null;
$mtKelompok = array_values(array_filter($mtKelompok, fn($k) => $k[2]));
// file aktif (SCRIPT_FILENAME selalu berakhiran .php); halaman rincian ikut menu induknya
$mtAktif = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?: $_SERVER['PHP_SELF']), '.php');
if ($mtAktif === 'permintaan_farmasi_details') $mtAktif = 'permintaan_farmasi';
$mtQuery = http_build_query(['no' => (string) ($_GET['no'] ?? ''), 'rm' => (string) ($_GET['rm'] ?? ''), 'rme' => $mtRme] + ($mtParam ?? []));
$mtBuka = 0; // kelompok yang terbuka: milik halaman aktif, atau yang pertama
foreach ($mtKelompok as $mtI => [, , $mtIsi]) {
   if (isset($mtIsi[$mtAktif])) $mtBuka = $mtI;
}
$mtH = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<style>
   .mt-menu { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 14px; overflow: hidden; }
   .mt-menu .mt-atas { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
   .mt-menu .mt-kelompok { display: flex; flex-wrap: wrap; gap: 4px; }
   .mt-menu .mt-kel { border: 0; background: transparent; color: #475569; font-weight: 600; font-size: .88rem; border-radius: 10px; padding: 8px 12px; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
   .mt-menu .mt-kel i { font-size: 1.1rem; }
   .mt-menu .mt-kel:hover { background: #f1f5f9; color: #0f172a; }
   .mt-menu .mt-kel[aria-expanded="true"] { background: #e0e7ff; color: #3730a3; }
   .mt-menu .mt-aksi { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-left: auto; }
   .mt-menu .mt-aksi .nav-link { border: 1px solid #cbd5e1; border-radius: 10px; padding: 7px 12px; font-size: .85rem; font-weight: 600; color: #334155; background: #fff; white-space: nowrap; }
   .mt-menu .mt-aksi #btnSelesai { border-color: #047857; background: #047857; color: #fff !important; }
   .mt-menu .mt-aksi #btnSelesai:hover { background: #065f46; }
   .mt-menu .mt-aksi #btnSelesai:disabled { opacity: .6; }
   .mt-menu .mt-bawah { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 10px; background: #f8fafc; }
   .mt-menu .mt-isi { display: flex; flex-wrap: wrap; gap: 6px; }
   .mt-menu .mt-isi[hidden] { display: none; }
   .mt-menu .mt-isi a { color: #334155; font-size: .85rem; font-weight: 500; border: 1px solid #e2e8f0; background: #fff; border-radius: 999px; padding: 6px 14px; white-space: nowrap; }
   .mt-menu .mt-isi a:hover { border-color: #6366f1; color: #3730a3; }
   .mt-menu .mt-isi a[aria-current] { background: #4338ca; border-color: #4338ca; color: #fff; font-weight: 600; }
   .mt-menu :is(a, button):focus-visible { outline: 2px solid #4338ca; outline-offset: 2px; }
   @media (max-width: 767.98px) {
      /* layar sempit: tiap baris digeser ke samping agar menu tidak memenuhi layar */
      .mt-menu .mt-kelompok, .mt-menu .mt-isi { flex-wrap: nowrap; overflow-x: auto; max-width: 100%; }
      .mt-menu .mt-isi { width: 100%; }
      .mt-menu .mt-aksi { margin-left: 0; }
   }
</style>
<nav class="mt-menu" aria-label="<?= $mtH($mtJudul) ?>">
   <?php if (count($mtKelompok) > 1): ?>
      <div class="mt-atas">
         <div class="mt-kelompok">
            <?php foreach ($mtKelompok as $mtI => [$mtNama, $mtIkon]): ?>
               <button type="button" class="mt-kel" aria-expanded="<?= $mtI === $mtBuka ? 'true' : 'false' ?>" aria-controls="mtIsi<?= $mtI ?>"><i class="ti <?= $mtIkon ?>"></i><?= $mtH($mtNama) ?></button>
            <?php endforeach; ?>
         </div>
      </div>
   <?php endif; ?>
   <div class="mt-bawah">
      <?php foreach ($mtKelompok as $mtI => [, , $mtIsi]): ?>
         <div class="mt-isi" id="mtIsi<?= $mtI ?>" <?= $mtI === $mtBuka ? '' : 'hidden' ?>>
            <?php foreach ($mtIsi as $mtHal => $mtNamaHal): ?>
               <a href="module/admin/<?= $mtHal ?>?<?= $mtH($mtQuery) ?>" <?= $mtHal === $mtAktif ? 'aria-current="page"' : '' ?>><?= $mtH($mtNamaHal) ?></a>
            <?php endforeach; ?>
         </div>
      <?php endforeach; ?>
      <?php if ($mtSelesai || $mtKembali): ?>
         <div class="mt-aksi">
            <?php if ($mtSelesai) require 'trigger_pulang.php'; ?>
            <?php if ($mtKembali): ?><a class="nav-link" href="<?= $mtH($mtKembali) ?>"><i class="ti ti-arrow-left me-1"></i>Kembali</a><?php endif; ?>
         </div>
      <?php endif; ?>
   </div>
</nav>
<script>
   (function() {
      const menu = document.querySelector('.mt-menu');
      const tombol = menu.querySelectorAll('.mt-kel');
      tombol.forEach(b => b.addEventListener('click', () => tombol.forEach(x => {
         x.setAttribute('aria-expanded', x === b);
         document.getElementById(x.getAttribute('aria-controls')).hidden = x !== b;
      })));
      // layar sempit: geser baris sampai menu aktif terlihat
      menu.querySelectorAll('[aria-expanded="true"], [aria-current]').forEach(el => {
         el.parentElement.scrollLeft = el.offsetLeft - el.parentElement.offsetLeft - 12;
      });
   })();
</script>
