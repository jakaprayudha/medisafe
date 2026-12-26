<?php
/*
 * Menu khusus lini produk untuk peran selain admin (admin memakai grup di menu-admin.php).
 * Disisipkan sebelum </ul> di menu-admisi, menu-dokter, menu-perawat, menu-kasir dan menu-akses.
 * Butuh $role. Hak akses tiap halaman tetap diperiksa controller-nya (mis. controller/master/hwPasienController.php).
 */
$mlItem = [];
if (function_exists('klinikHewan') && klinikHewan()) {
   if (in_array($role, ['receptionis', 'dokter', 'perawat', 'bidan'], true)) {
      $mlItem['hw_pasien'] = ['Pemilik & Hewan', 'mdi:paw'];
      $mlItem['hw_vaksin'] = ['Pengingat Vaksin', 'mdi:needle'];
   }
   if (in_array($role, ['receptionis', 'dokter', 'perawat', 'bidan', 'kasir'], true)) $mlItem['hw_penitipan'] = ['Kandang & Penitipan', 'mdi:home-heart'];
   $mlJudul = 'Klinik Hewan';
}
$mlSini = basename((string) ($_SERVER['PHP_SELF'] ?? ''), '.php');
?>
<?php if ($mlItem): ?>
        <li>
           <span class="sidebar-divider lg"></span>
        </li>
        <li class="nav-small-cap">
           <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
           <span class="hide-menu"><?= htmlspecialchars($mlJudul) ?></span>
        </li>
        <?php foreach ($mlItem as $mlHal => [$mlLabel, $mlIkon]): ?>
        <li class="sidebar-item">
           <a class="sidebar-link <?= $mlSini === $mlHal ? 'active' : '' ?>" href="module/admin/<?= $mlHal ?>" aria-expanded="false">
              <iconify-icon icon="<?= $mlIkon ?>"></iconify-icon>
              <span class="hide-menu"><?= htmlspecialchars($mlLabel) ?></span>
           </a>
        </li>
        <?php endforeach; ?>
<?php endif; ?>
