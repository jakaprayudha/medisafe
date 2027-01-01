<?php
// menu role HRD (juga dipakai sebagai daftar halaman HRD; admin memakai grup "HRD" di menu-admin.php)
$menuHrd = [
   ['hrd_dashboard', 'HRD Dashboard', 'Dashboard HRD', 'solar:chart-2-linear'],
   ['hrd_pegawai', 'Data Pegawai', 'Data Pegawai', 'solar:users-group-rounded-linear'],
   ['hrd_jadwal', 'Jadwal Shift', 'Jadwal Shift', 'solar:calendar-linear'],
   ['hrd_absensi', 'Absensi', 'Absensi', 'solar:clock-circle-linear'],
   ['hrd_cuti', 'Cuti & Izin', 'Cuti & Izin', 'solar:suitcase-linear'],
   ['hrd_pengajuan', 'Koreksi & Lembur', 'Koreksi & Lembur', 'solar:clipboard-check-linear'],
   ['hrd_gaji', 'Penggajian', 'Penggajian', 'solar:wallet-money-linear'],
   ['hrd_laporan', 'Laporan HRD', 'Laporan HRD', 'solar:document-text-linear'],
];
?>
<nav class="sidebar-nav scroll-sidebar" data-simplebar="">
   <ul id="sidebarnav">
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">HRD</span>
      </li>
      <?php foreach ($menuHrd as [$hal, $judul, $label, $ikon]): ?>
         <li class="sidebar-item">
            <a class="sidebar-link <?= ($title ?? '') === $judul ? 'active' : '' ?>" href="module/admin/<?= $hal ?>" aria-expanded="false">
               <iconify-icon icon="<?= $ikon ?>"></iconify-icon>
               <span class="hide-menu"><?= $label ?></span>
            </a>
         </li>
      <?php endforeach; ?>
      <li>
         <span class="sidebar-divider lg"></span>
      </li>
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Saya</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?= ($title ?? '') === 'Absensi Saya' ? 'active' : '' ?>" href="module/admin/hrd_saya" aria-expanded="false">
            <iconify-icon icon="solar:user-check-linear"></iconify-icon>
            <span class="hide-menu">Absensi & Cuti Saya</span>
         </a>
      </li>
   </ul>
</nav>
