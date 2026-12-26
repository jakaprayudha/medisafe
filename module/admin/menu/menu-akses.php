<?php
/* Menu user yang hak aksesnya diatur admin (module/admin/user). Katalog & aturan: utility/aksesMenu.php. Butuh $aksesMenu. */
$amGrup = [];
foreach (amKatalog($role, $layananBpjs) as $grup => $isi) {
   $isi = array_intersect_key($isi, array_flip($aksesMenu));
   if ($isi) $amGrup[$grup] = $isi;
}
$amAktif = amAktif(array_merge([], ...array_map('array_keys', array_values($amGrup))));
?>
<nav class="sidebar-nav scroll-sidebar" data-simplebar="">
   <ul id="sidebarnav">
      <?php if ($role !== 'hrd'): ?>
         <li class="nav-small-cap">
            <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
            <span class="hide-menu">Home</span>
         </li>
         <li class="sidebar-item">
            <a class="sidebar-link" href="module/admin/" aria-expanded="false">
               <iconify-icon icon="solar:widget-add-line-duotone"></iconify-icon>
               <span class="hide-menu">Dashboard</span>
            </a>
         </li>
      <?php endif; ?>
      <?php foreach ($amGrup as $grup => $isi): ?>
         <li>
            <span class="sidebar-divider lg"></span>
         </li>
         <li class="nav-small-cap">
            <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
            <span class="hide-menu"><?= htmlspecialchars($grup) ?></span>
         </li>
         <?php foreach ($isi as $hal => [$label, $ikon, $opsi]): ?>
            <li class="sidebar-item">
               <a class="sidebar-link <?= $hal === $amAktif ? 'active' : '' ?>" href="module/<?= $hal ?>" <?= !empty($opsi['tab']) ? 'target="_blank"' : '' ?> aria-expanded="false">
                  <iconify-icon icon="<?= $ikon ?>"></iconify-icon>
                  <span class="hide-menu"><?= htmlspecialchars($label) ?></span>
               </a>
            </li>
         <?php endforeach; ?>
      <?php endforeach; ?>
      <?php require __DIR__ . '/menu-lini.php'; // menu khusus lini produk (Klinik Hewan) ?>
   </ul>
</nav>
